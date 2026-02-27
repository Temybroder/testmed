<?php

namespace App\Jobs;

use App\Models\Disease;
use App\Models\DiseaseImportBatch;
use App\Models\DiseaseImportFailure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProcessDiseaseImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public int $tries = 3;

    public function __construct(private readonly string $batchId)
    {
    }

    public function handle(): void
    {
        $batch = DiseaseImportBatch::find($this->batchId);
        if (!$batch) {
            return;
        }

        $batch->update([
            'status' => 'processing',
            'started_at' => now(),
            'error_message' => null,
        ]);

        $filePath = storage_path('app/' . $batch->file_path);
        if (!is_file($filePath)) {
            $this->markFailed($batch, 'Uploaded file not found on disk.');
            return;
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            $this->markFailed($batch, 'Unable to open uploaded file for reading.');
            return;
        }

        DB::disableQueryLog();

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            $this->markFailed($batch, 'CSV file is missing a header row.');
            return;
        }

        $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF");
        $header = array_map('trim', $header);

        $requiredColumns = ['catId', 'gradeCode', 'diseaseCode', 'name', 'category', 'description'];
        $indexes = [];
        foreach ($requiredColumns as $column) {
            $index = array_search($column, $header, true);
            if ($index === false) {
                fclose($handle);
                $this->markFailed($batch, "Missing required column: {$column}.");
                return;
            }
            $indexes[$column] = $index;
        }

        $totalRows = 0;
        $insertedRows = 0;
        $updatedRows = 0;
        $failedRows = 0;
        $saveCounter = 0;
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $totalRows++;

            $payload = [
                'cat_id' => $this->cell($row, $indexes['catId']),
                'grade_code' => $this->cell($row, $indexes['gradeCode']),
                'disease_code' => $this->cell($row, $indexes['diseaseCode']),
                'name' => $this->cell($row, $indexes['name']),
                'category' => $this->cell($row, $indexes['category']),
                'description' => $this->cell($row, $indexes['description']),
            ];

            if ($payload['disease_code'] === '') {
                $failedRows++;
                $this->recordFailure($batch->id, $rowNumber, $payload, 'Missing diseaseCode.');
                continue;
            }

            try {
                $model = Disease::updateOrCreate(
                    ['disease_code' => $payload['disease_code']],
                    $payload
                );

                if ($model->wasRecentlyCreated) {
                    $insertedRows++;
                } else {
                    $updatedRows++;
                }
            } catch (\Throwable $exception) {
                $failedRows++;
                $this->recordFailure($batch->id, $rowNumber, $payload, $exception->getMessage());
            }

            $saveCounter++;
            if ($saveCounter % 100 === 0) {
                $batch->update([
                    'total_rows' => $totalRows,
                    'inserted_rows' => $insertedRows,
                    'updated_rows' => $updatedRows,
                    'failed_rows' => $failedRows,
                ]);
            }
        }

        fclose($handle);

        $status = $failedRows > 0 ? 'completed_with_errors' : 'completed';
        $batch->update([
            'status' => $status,
            'total_rows' => $totalRows,
            'inserted_rows' => $insertedRows,
            'updated_rows' => $updatedRows,
            'failed_rows' => $failedRows,
            'finished_at' => now(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        DiseaseImportBatch::where('id', $this->batchId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function cell(array $row, int $index): string
    {
        return trim((string) ($row[$index] ?? ''));
    }

    private function recordFailure(string $batchId, int $rowNumber, array $payload, string $message): void
    {
        DiseaseImportFailure::create([
            'batch_id' => $batchId,
            'row_number' => $rowNumber,
            'row_data' => $payload,
            'error_message' => Str::limit($message, 1000),
        ]);
    }

    private function markFailed(DiseaseImportBatch $batch, string $message): void
    {
        $batch->update([
            'status' => 'failed',
            'error_message' => $message,
            'finished_at' => now(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DiseaseImportRequest;
use App\Jobs\ProcessDiseaseImport;
use App\Models\DiseaseImportBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DiseaseImportController extends Controller
{
    public function store(DiseaseImportRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $batchId = (string) Str::uuid();
        $storedName = 'diseases-' . $batchId . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('disease-imports', $storedName);

        $batch = DiseaseImportBatch::create([
            'id' => $batchId,
            'user_id' => auth('api')->id(),
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'queued',
        ]);

        ProcessDiseaseImport::dispatch($batch->id);

        return $this->success([
            'batch_id' => $batch->id,
            'status' => $batch->status,
            'status_url' => route('disease-imports.show', $batch->id),
        ], 'File queued for processing.', 202);
    }

    public function show(string $batchId, Request $request): JsonResponse
    {
        $batch = DiseaseImportBatch::where('id', $batchId)
            ->where('user_id', auth('api')->id())
            ->firstOrFail();

        $failuresQuery = $batch->failures()->orderBy('row_number');
        $failuresLimit = (int) $request->input('failures_limit', 0);
        if ($failuresLimit > 0) {
            $failuresQuery->limit($failuresLimit);
        }

        $failures = $failuresQuery->get()->map(function ($failure) {
            return [
                'row_number' => $failure->row_number,
                'error' => $failure->error_message,
                'row_data' => $failure->row_data,
            ];
        });

        return $this->success([
            'id' => $batch->id,
            'status' => $batch->status,
            'file_name' => $batch->file_name,
            'total_rows' => $batch->total_rows,
            'inserted_rows' => $batch->inserted_rows,
            'updated_rows' => $batch->updated_rows,
            'failed_rows' => $batch->failed_rows,
            'started_at' => $batch->started_at,
            'finished_at' => $batch->finished_at,
            'error_message' => $batch->error_message,
            'failures' => $failures,
        ]);
    }
}

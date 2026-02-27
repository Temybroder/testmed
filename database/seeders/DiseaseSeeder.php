<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DiseaseSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('statics/health_codes.csv');
        if (!is_file($path)) {
            return;
        }

        $handle = fopen($path, 'r');
        if (!$handle) {
            return;
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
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
                return;
            }
            $indexes[$column] = $index;
        }

        $now = now();
        $buffer = [];

        while (($row = fgetcsv($handle)) !== false) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $diseaseCode = trim((string) ($row[$indexes['diseaseCode']] ?? ''));
            if ($diseaseCode === '') {
                continue;
            }

            $buffer[] = [
                'cat_id' => trim((string) ($row[$indexes['catId']] ?? '')),
                'grade_code' => trim((string) ($row[$indexes['gradeCode']] ?? '')),
                'disease_code' => $diseaseCode,
                'name' => trim((string) ($row[$indexes['name']] ?? '')),
                'category' => trim((string) ($row[$indexes['category']] ?? '')),
                'description' => trim((string) ($row[$indexes['description']] ?? '')),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= 500) {
                DB::table('diseases')->upsert(
                    $buffer,
                    ['disease_code'],
                    ['cat_id', 'grade_code', 'name', 'category', 'description', 'updated_at']
                );
                $buffer = [];
            }
        }

        fclose($handle);

        if ($buffer) {
            DB::table('diseases')->upsert(
                $buffer,
                ['disease_code'],
                ['cat_id', 'grade_code', 'name', 'category', 'description', 'updated_at']
            );
        }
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
}

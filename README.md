Secured endpoints, request validation, and upload storage: api.php, DiseaseImportController.php, DiseaseImportRequest.php
Import tracking + failure logging models/tables: DiseaseImportBatch.php, DiseaseImportFailure.php, 

2026_02_27_230002_create_disease_import_batches_table.php, 2026_02_27_230003_create_disease_import_failures_table.php



Diseases table and model: Disease.php, 2026_02_27_230001_create_diseases_table.php


Queued importer with header validation, row-level failure capture, and summary counts: ProcessDiseaseImport.php


Seeder to populate from health_codes.csv: DiseaseSeeder.php, DatabaseSeeder.php


User relation for ownership: User.php



This is the typical flow:

Authenticated user uploads CSV to POST /api/diseases/imports; file is stored under storage/app/disease-imports, a batch is created, and a queue job is dispatched.
The job validates the header, reads row-by-row, upserts into diseases, and records any row failures into disease_import_failures.
Status and summary (including failed rows) are returned by GET /api/diseases/imports/{batchId}; status moves from queued → processing → completed or completed_with_errors (or failed).


API usage:

Upload: POST /api/diseases/imports (multipart form-data file, Authorization: Bearer <token>)
Status: GET /api/diseases/imports/{batchId} (optional failures_limit)


What to do Next:
Run php artisan migrate and php artisan queue:work.
(Optional) Run php artisan db:seed to populate from health_codes.csv.
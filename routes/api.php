<?php

use App\Http\Controllers\Api\DiseaseImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'App API',
        'version' => '1.0.0',
        'health-status' => 'running',
    ]);
});

Route::middleware('auth:api')->group(function () {
    Route::post('diseases/imports', [DiseaseImportController::class, 'store'])
        ->name('disease-imports.store');
    Route::get('diseases/imports/{batchId}', [DiseaseImportController::class, 'show'])
        ->name('disease-imports.show');
});

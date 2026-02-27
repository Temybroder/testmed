<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiseaseImportFailure extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'row_number',
        'row_data',
        'error_message',
    ];

    protected $casts = [
        'row_data' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DiseaseImportBatch::class, 'batch_id');
    }
}

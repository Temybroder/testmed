<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Disease extends Model
{
    use HasFactory;

    protected $fillable = [
        'cat_id',
        'grade_code',
        'disease_code',
        'name',
        'category',
        'description',
    ];
}

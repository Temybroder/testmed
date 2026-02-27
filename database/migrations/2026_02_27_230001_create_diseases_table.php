<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('diseases', function (Blueprint $table) {
            $table->id();
            $table->string('cat_id', 10);
            $table->string('grade_code', 10);
            $table->string('disease_code', 20)->unique();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('cat_id');
            $table->index('grade_code');
            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diseases');
    }
};

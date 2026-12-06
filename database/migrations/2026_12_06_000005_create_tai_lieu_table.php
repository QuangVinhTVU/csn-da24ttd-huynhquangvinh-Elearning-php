<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tai_lieu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('bai_giang')->cascadeOnDelete();
            $table->string('title');
            $table->string('original_name');
            $table->string('mime_type', 127)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->binary('file_data');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tai_lieu MODIFY file_data LONGBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tai_lieu');
    }
};

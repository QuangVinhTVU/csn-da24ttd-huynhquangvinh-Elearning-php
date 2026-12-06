<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dang_ky_hoc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained('khoa_hoc')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('nguoi_dung')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dang_ky_hoc');
    }
};

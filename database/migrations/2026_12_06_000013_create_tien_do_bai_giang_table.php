<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tien_do_bai_giang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('bai_giang')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('nguoi_dung')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lesson_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tien_do_bai_giang');
    }
};

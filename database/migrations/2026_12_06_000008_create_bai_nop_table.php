<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bai_nop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('bai_kiem_tra')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('nguoi_dung')->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->json('answers')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bai_nop');
    }
};

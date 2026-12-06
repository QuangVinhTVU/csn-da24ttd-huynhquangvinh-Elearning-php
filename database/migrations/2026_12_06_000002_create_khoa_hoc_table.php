<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khoa_hoc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('nguoi_dung')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('outcomes')->nullable();
            $table->string('category')->default('general');
            $table->string('code', 10)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('khoa_hoc');
    }
};

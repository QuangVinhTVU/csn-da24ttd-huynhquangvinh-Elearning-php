<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_muc', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon')->default('fa-solid fa-book-open');
            $table->string('gradient')->default('linear-gradient(135deg, #1e3c72, #2a5298)');
            $table->timestamps();
        });

        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->after('outcomes')
                ->constrained('danh_muc')
                ->nullOnDelete();

            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->string('category')->default('general')->after('outcomes');
        });

        Schema::dropIfExists('danh_muc');
    }
};

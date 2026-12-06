<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bai_kiem_tra', function (Blueprint $table) {
            $table->boolean('is_open')->default(true)->after('duration_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('bai_kiem_tra', function (Blueprint $table) {
            $table->dropColumn('is_open');
        });
    }
};

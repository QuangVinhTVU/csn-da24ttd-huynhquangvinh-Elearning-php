<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->string('visibility', 20)->default('public')->after('code');
            $table->string('enrollment_password')->nullable()->after('visibility');
        });

        Schema::table('dang_ky_hoc', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->after('student_id');
        });
    }

    public function down(): void
    {
        Schema::table('dang_ky_hoc', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('khoa_hoc', function (Blueprint $table) {
            $table->dropColumn(['visibility', 'enrollment_password']);
        });
    }
};

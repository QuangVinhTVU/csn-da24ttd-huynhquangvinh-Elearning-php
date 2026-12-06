<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE nguoi_dung MODIFY role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student'");
        } else {
            Schema::table('nguoi_dung', function (Blueprint $table) {
                $table->string('role', 20)->default('student')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE nguoi_dung MODIFY role ENUM('teacher', 'student') NOT NULL DEFAULT 'student'");
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->foreignId('classroom_id')
                ->nullable()
                ->after('id')
                ->constrained('khoa_hoc')
                ->cascadeOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tai_lieu DROP FOREIGN KEY tai_lieu_lesson_id_foreign');
            DB::statement('ALTER TABLE tai_lieu MODIFY lesson_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE tai_lieu ADD CONSTRAINT tai_lieu_lesson_id_foreign FOREIGN KEY (lesson_id) REFERENCES bai_giang(id) ON DELETE CASCADE');
        } else {
            Schema::table('tai_lieu', function (Blueprint $table) {
                $table->unsignedBigInteger('lesson_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classroom_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bai_giang', function (Blueprint $table) {
            $table->string('video_name')->nullable()->after('content');
            $table->string('video_mime', 127)->nullable()->after('video_name');
            $table->unsignedBigInteger('video_size')->default(0)->after('video_mime');
            $table->binary('video_data')->nullable()->after('video_size');
            $table->dropColumn('video_path');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE bai_giang MODIFY video_data LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::table('bai_giang', function (Blueprint $table) {
            $table->dropColumn(['video_name', 'video_mime', 'video_size', 'video_data']);
            $table->string('video_path')->nullable()->after('content');
        });
    }
};

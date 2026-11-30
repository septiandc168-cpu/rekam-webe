<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('laporan_kegiatans', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kegiatans', 'lat')) {
                $table->decimal('lat', 10, 8)->nullable()->after('lokasi_kegiatan');
            }
            if (!Schema::hasColumn('laporan_kegiatans', 'lng')) {
                $table->decimal('lng', 11, 8)->nullable()->after('lat');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporan_kegiatans', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kegiatans', 'lat')) {
                $table->dropColumn('lat');
            }
            if (Schema::hasColumn('laporan_kegiatans', 'lng')) {
                $table->dropColumn('lng');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive only — aman untuk database production.
     */
    public function up(): void
    {
        if (Schema::hasTable('presensi_wajah_settings')) {
            Schema::table('presensi_wajah_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('presensi_wajah_settings', 'wa_delay_min')) {
                    $table->integer('wa_delay_min')->default(8)->after('wa_api_token');
                }
                if (!Schema::hasColumn('presensi_wajah_settings', 'wa_delay_max')) {
                    $table->integer('wa_delay_max')->default(15)->after('wa_delay_min');
                }
                if (!Schema::hasColumn('presensi_wajah_settings', 'wa_batch_limit')) {
                    $table->integer('wa_batch_limit')->default(5)->after('wa_delay_max');
                }
                if (!Schema::hasColumn('presensi_wajah_settings', 'wa_kirim_masuk')) {
                    $table->boolean('wa_kirim_masuk')->default(true)->after('wa_batch_limit');
                }
                if (!Schema::hasColumn('presensi_wajah_settings', 'wa_kirim_pulang')) {
                    $table->boolean('wa_kirim_pulang')->default(true)->after('wa_kirim_masuk');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi_wajah_settings')) {
            Schema::table('presensi_wajah_settings', function (Blueprint $table) {
                $cols = [];
                foreach (['wa_delay_min', 'wa_delay_max', 'wa_batch_limit', 'wa_kirim_masuk', 'wa_kirim_pulang'] as $c) {
                    if (Schema::hasColumn('presensi_wajah_settings', $c)) {
                        $cols[] = $c;
                    }
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

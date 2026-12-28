<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 100% aman untuk database production: hanya membuat tabel baru jika belum ada,
     * tidak mengubah atau menghapus data yang sudah ada.
     */
    public function up(): void
    {
        if (!Schema::hasTable('siswa_faces')) {
            Schema::create('siswa_faces', function (Blueprint $table) {
                $table->id();
                $table->string('nis', 50)->unique();
                $table->longText('face_descriptor'); // JSON array 128 floats dari face-api.js
                $table->string('face_photo')->nullable(); // path foto di public/uploads/faces/...
                $table->string('no_wa_ortu', 30)->nullable(); // kesiapan WA Gateway nanti
                $table->unsignedBigInteger('registered_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('presensi_siswa_webcam')) {
            Schema::create('presensi_siswa_webcam', function (Blueprint $table) {
                $table->id();
                $table->string('nis', 50)->index();
                $table->string('nama');
                $table->string('kelas', 50)->index();
                $table->date('tanggal')->index();
                $table->time('jam_masuk')->nullable();
                $table->string('status_masuk', 30)->nullable(); // Tepat Waktu / Terlambat
                $table->time('jam_pulang')->nullable();
                $table->string('status_pulang', 30)->nullable(); // Pulang
                $table->string('tahun_ajaran', 30)->nullable();
                $table->string('semester', 20)->nullable();
                $table->string('wa_status_masuk', 20)->default('pending'); // pending / sent / failed / skipped
                $table->string('wa_status_pulang', 20)->default('pending');
                $table->timestamps();

                $table->unique(['nis', 'tanggal'], 'uniq_presensi_webcam_nis_tgl');
            });
        }

        if (!Schema::hasTable('presensi_wajah_settings')) {
            Schema::create('presensi_wajah_settings', function (Blueprint $table) {
                $table->id();
                $table->time('jam_batas_telat')->default('07:00:00');
                $table->time('jam_mulai_pulang')->default('11:00:00');
                $table->decimal('threshold', 3, 2)->default(0.50);
                $table->boolean('suara_aktif')->default(true);
                $table->boolean('wa_enabled')->default(false);
                $table->string('wa_provider', 50)->nullable();
                $table->string('wa_api_token')->nullable();
                $table->timestamps();
            });

            DB::table('presensi_wajah_settings')->insert([
                'jam_batas_telat' => '07:00:00',
                'jam_mulai_pulang' => '11:00:00',
                'threshold' => 0.50,
                'suara_aktif' => true,
                'wa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presensi_wajah_settings');
        Schema::dropIfExists('presensi_siswa_webcam');
        Schema::dropIfExists('siswa_faces');
    }
};

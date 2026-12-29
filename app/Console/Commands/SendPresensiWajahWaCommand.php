<?php

namespace App\Console\Commands;

use App\Helpers\FonnteHelper;
use App\Models\PresensiSiswaWebcam;
use App\Models\PresensiWajahSetting;
use App\Models\SiswaFace;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendPresensiWajahWaCommand extends Command
{
    protected $signature = 'presensi-wajah:send-wa {--limit= : Override jumlah maksimal pesan per eksekusi}';
    protected $description = 'Kirim antrean notifikasi WA presensi wajah siswa via Fonnte dengan jeda acak anti-blokir';

    public function handle()
    {
        $setting = PresensiWajahSetting::current();

        if (!$setting->wa_enabled) {
            $this->info('Pengiriman WA otomatis sedang nonaktif di pengaturan.');
            return 0;
        }

        if (empty($setting->wa_api_token)) {
            $this->warn('API Token Fonnte belum diisi.');
            return 0;
        }

        // Kunci sederhana agar proses cron tiap menit tidak tumpang tindih
        $lockFile = storage_path('app/presensi_wa_sender.lock');
        $fp = @fopen($lockFile, 'c+');
        if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
            $this->info('Proses pengiriman WA lain masih berjalan, dilewati.');
            return 0;
        }

        try {
            $limit = (int) ($this->option('limit') ?: ($setting->wa_batch_limit ?: 5));
            $delayMin = max(2, (int) ($setting->wa_delay_min ?: 8));
            $delayMax = max($delayMin, (int) ($setting->wa_delay_max ?: 15));
            $today = Carbon::today('Asia/Jakarta')->toDateString();

            $sentCount = 0;
            $failedCount = 0;
            $skippedCount = 0;

            // Ambil antrean MASUK dan PULANG hari ini
            $jobs = [];

            if ($setting->wa_kirim_masuk) {
                $masukRows = PresensiSiswaWebcam::where('tanggal', $today)
                    ->whereNotNull('jam_masuk')
                    ->where('wa_status_masuk', 'pending')
                    ->orderBy('jam_masuk', 'asc')
                    ->take($limit)
                    ->get();

                foreach ($masukRows as $r) {
                    $jobs[] = ['record' => $r, 'mode' => 'masuk'];
                }
            }

            if (count($jobs) < $limit && $setting->wa_kirim_pulang) {
                $sisa = $limit - count($jobs);
                $pulangRows = PresensiSiswaWebcam::where('tanggal', $today)
                    ->whereNotNull('jam_pulang')
                    ->where('wa_status_pulang', 'pending')
                    ->orderBy('jam_pulang', 'asc')
                    ->take($sisa)
                    ->get();

                foreach ($pulangRows as $r) {
                    $jobs[] = ['record' => $r, 'mode' => 'pulang'];
                }
            }

            if (empty($jobs)) {
                $this->info('Tidak ada antrean pesan WA pending hari ini.');
                return 0;
            }

            $facesMap = SiswaFace::whereIn('nis', collect($jobs)->pluck('record.nis')->unique()->all())
                ->get()
                ->keyBy('nis');

            foreach ($jobs as $idx => $job) {
                /** @var PresensiSiswaWebcam $rec */
                $rec = $job['record'];
                $mode = $job['mode'];
                $statusCol = $mode === 'pulang' ? 'wa_status_pulang' : 'wa_status_masuk';

                $face = $facesMap->get($rec->nis);
                $phone = $face ? FonnteHelper::normalizePhone($face->no_wa_ortu) : null;

                if (!$phone) {
                    $rec->update([$statusCol => 'skipped']);
                    $skippedCount++;
                    continue;
                }

                $tglText = $rec->tanggal ? Carbon::parse($rec->tanggal)->locale('id')->translatedFormat('d F Y') : $today;
                $jamText = $mode === 'pulang'
                    ? substr((string) $rec->jam_pulang, 0, 5)
                    : substr((string) $rec->jam_masuk, 0, 5);

                $msg = FonnteHelper::buildMessage(
                    $mode,
                    $rec->nama,
                    $rec->kelas,
                    $tglText,
                    $jamText,
                    $rec->status_masuk
                );

                $res = FonnteHelper::send($setting->wa_api_token, $phone, $msg);

                if ($res['success']) {
                    $rec->update([$statusCol => 'sent']);
                    $sentCount++;
                    $this->line("[OK] {$mode} - {$rec->nama} ({$phone})");
                } else {
                    $rec->update([$statusCol => 'failed']);
                    $failedCount++;
                    $this->warn("[GAGAL] {$mode} - {$rec->nama}: {$res['message']}");
                }

                // Jeda acak antar pesan (kecuali pesan terakhir)
                if ($idx < count($jobs) - 1) {
                    sleep(random_int($delayMin, $delayMax));
                }
            }

            $this->info("Selesai batch WA: {$sentCount} terkirim, {$failedCount} gagal, {$skippedCount} dilewati (belum ada no WA).");
            return 0;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}

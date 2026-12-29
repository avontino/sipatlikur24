<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteHelper
{
    /**
     * Normalisasi nomor WhatsApp ke format 628xxxxxxxxxx.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) < 9) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }
        return $digits;
    }

    /**
     * Buat pesan bervariasi (anti-teks identik) agar nomor WA lebih aman dari blokir.
     */
    public static function buildMessage(string $mode, string $nama, string $kelas, string $tanggalFormatted, string $jam, ?string $statusMasuk = null): string
    {
        $salamList = [
            "Assalamu'alaikum Wr. Wb. Bapak/Ibu Wali Murid,",
            "Salam sejahtera Bapak/Ibu Wali Murid,",
            "Yth. Bapak/Ibu Orang Tua/Wali,",
            "Selamat beraktivitas Bapak/Ibu Wali Murid,",
        ];
        $penutupList = [
            "Terima kasih atas perhatian dan kerja samanya.",
            "Pesan otomatis dari SIPATLIKUR SMPN 24 Malang.",
            "Semoga ananda selalu sehat dan semangat belajar.",
            "Mohon simpan nomor ini untuk informasi kehadiran ananda.",
        ];

        $salam = $salamList[array_rand($salamList)];
        $penutup = $penutupList[array_rand($penutupList)];

        if ($mode === 'pulang') {
            return "{$salam}\n\n"
                . "Kami informasikan bahwa ananda:\n"
                . "Nama : *{$nama}*\n"
                . "Kelas : *{$kelas}*\n"
                . "Tanggal : {$tanggalFormatted}\n"
                . "Status : *PULANG SEKOLAH* pukul *{$jam} WIB*\n\n"
                . "Semoga ananda tiba di rumah dengan selamat.\n{$penutup}";
        }

        $statusLabel = $statusMasuk ?: 'Hadir';
        $emoji = ($statusLabel === 'Terlambat') ? '⚠️' : '✅';

        return "{$salam}\n\n"
            . "Kami informasikan bahwa ananda:\n"
            . "Nama : *{$nama}*\n"
            . "Kelas : *{$kelas}*\n"
            . "Tanggal : {$tanggalFormatted}\n"
            . "Status : {$emoji} *MASUK ({$statusLabel})* pukul *{$jam} WIB*\n\n"
            . "{$penutup}";
    }

    /**
     * Kirim 1 pesan melalui API Fonnte.
     *
     * @return array{success: bool, message: string}
     */
    public static function send(string $token, string $target, string $message): array
    {
        $phone = self::normalizePhone($target);
        if (!$phone) {
            return ['success' => false, 'message' => 'Nomor WA tidak valid: ' . $target];
        }

        if (empty(trim($token))) {
            return ['success' => false, 'message' => 'API Token Fonnte belum diisi.'];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => trim($token),
            ])
                ->asForm()
                ->timeout(20)
                ->post('https://api.fonnte.com/send', [
                    'target'      => $phone,
                    'message'     => $message,
                    'countryCode' => '62',
                ]);

            $body = $response->json();
            if ($response->successful() && is_array($body) && !empty($body['status'])) {
                return ['success' => true, 'message' => 'Terkirim ke ' . $phone];
            }

            $reason = is_array($body) ? ($body['reason'] ?? $body['message'] ?? $response->body()) : $response->body();
            Log::warning('Fonnte send failed', ['target' => $phone, 'response' => $reason]);
            return ['success' => false, 'message' => (string) $reason];
        } catch (\Throwable $e) {
            Log::error('Fonnte exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

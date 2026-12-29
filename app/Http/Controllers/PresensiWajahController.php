<?php

namespace App\Http\Controllers;

use App\Helpers\FonnteHelper;
use App\Models\Kelas;
use App\Models\PresensiSiswaWebcam;
use App\Models\PresensiWajahSetting;
use App\Models\Siswa;
use App\Models\SiswaFace;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PresensiWajahController extends Controller
{
    /**
     * Ambil Tahun Ajaran & Semester aktif dari session atau tabel tahun_ajaran.
     */
    private function getActivePeriode(): array
    {
        $ta = session('tahun_ajaran');
        $sem = session('semester');

        if (!$ta || !$sem) {
            $active = DB::table('tahun_ajaran')->where('status', 1)->first();
            if ($active) {
                $ta = $ta ?: $active->tahun_ajaran;
                $sem = $sem ?: $active->semester;
            }
        }

        return ['tahun_ajaran' => $ta, 'semester' => $sem];
    }

    /**
     * Query dasar siswa untuk semester & tahun ajaran aktif.
     */
    private function activeSiswaQuery()
    {
        $periode = $this->getActivePeriode();
        $q = Siswa::query();

        if (!empty($periode['tahun_ajaran'])) {
            $rawTa = $periode['tahun_ajaran'];
            $cleanTa = trim(preg_replace('/\s*\(.*\)/', '', $rawTa));
            $q->where(function ($sub) use ($rawTa, $cleanTa) {
                $sub->where('tahun_ajaran', $rawTa)
                    ->orWhere('tahun_ajaran', 'LIKE', '%' . $cleanTa . '%');
            });
        }

        if (!empty($periode['semester'])) {
            $rawSem = $periode['semester'];
            $semValues = [$rawSem];
            if (strtolower($rawSem) === 'ganjil' || $rawSem === '1') {
                $semValues = array_merge($semValues, ['1', 'Ganjil', 'ganjil', '1 (Ganjil)']);
            } elseif (strtolower($rawSem) === 'genap' || $rawSem === '2') {
                $semValues = array_merge($semValues, ['2', 'Genap', 'genap', '2 (Genap)']);
            }
            $q->whereIn('semester', $semValues);
        }

        return $q;
    }

    /**
     * Cek apakah user adalah wali kelas saja (bukan admin/kesiswaan/kurikulum/kepala).
     */
    private function isOnlyWaliKelas($user): bool
    {
        $isWali = $user->hasRole('walikelas') || !empty($user->walikelas_kelas);
        $isPrivileged = $user->hasRole('admin')
            || $user->hasRole('kesiswaan')
            || $user->hasRole('kurikulum')
            || $user->hasRole('kepala');

        return $isWali && !$isPrivileged;
    }

    /**
     * 1. Halaman Kamera Pos Satpam (Kiosk Multi-Face Recognition).
     */
    public function kiosk()
    {
        $setting = PresensiWajahSetting::current();
        $today = Carbon::today()->toDateString();

        $totalFaces = SiswaFace::count();
        $recentLogs = PresensiSiswaWebcam::where('tanggal', $today)
            ->orderBy('updated_at', 'desc')
            ->take(20)
            ->get();

        $stats = [
            'total_masuk' => PresensiSiswaWebcam::where('tanggal', $today)->whereNotNull('jam_masuk')->count(),
            'tepat_waktu' => PresensiSiswaWebcam::where('tanggal', $today)->where('status_masuk', 'Tepat Waktu')->count(),
            'terlambat'   => PresensiSiswaWebcam::where('tanggal', $today)->where('status_masuk', 'Terlambat')->count(),
            'total_pulang' => PresensiSiswaWebcam::where('tanggal', $today)->whereNotNull('jam_pulang')->count(),
        ];

        return view('presensi_wajah.kiosk', compact('setting', 'totalFaces', 'recentLogs', 'stats'));
    }

    /**
     * API JSON: Ambil seluruh descriptor wajah siswa aktif untuk FaceMatcher di browser.
     */
    public function descriptors()
    {
        $siswaMap = $this->activeSiswaQuery()
            ->select('nis', 'nama', 'kelas')
            ->get()
            ->keyBy('nis');

        $faces = SiswaFace::all()->map(function ($face) use ($siswaMap) {
            $siswa = $siswaMap->get($face->nis);
            $descriptor = json_decode((string) $face->face_descriptor, true);
            if (!is_array($descriptor) || count($descriptor) !== 128) {
                return null;
            }
            return [
                'nis'        => $face->nis,
                'nama'       => $siswa ? $siswa->nama : ('NIS ' . $face->nis),
                'kelas'      => $siswa ? $siswa->kelas : '-',
                'descriptor' => $descriptor,
            ];
        })->filter()->values();

        return response()->json([
            'status' => 'ok',
            'count'  => $faces->count(),
            'data'   => $faces,
        ]);
    }

    /**
     * API JSON: Rekam presensi siswa dari webcam (anti-dobel per hari).
     */
    public function record(Request $request)
    {
        $request->validate([
            'nis'  => 'required|string|max:50',
            'mode' => 'nullable|in:auto,masuk,pulang',
        ]);

        $nis = trim($request->nis);
        $requestedMode = $request->input('mode', 'auto');

        $setting = PresensiWajahSetting::current();
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $periode = $this->getActivePeriode();

        $siswa = $this->activeSiswaQuery()->where('nis', $nis)->first();
        if (!$siswa) {
            // Fallback: cari di seluruh tabel siswa
            $siswa = Siswa::where('nis', $nis)->orderBy('id', 'desc')->first();
        }
        $nama = $siswa ? $siswa->nama : ('NIS ' . $nis);
        $kelas = $siswa ? $siswa->kelas : '-';

        // Tentukan mode masuk atau pulang
        if ($requestedMode === 'auto') {
            $mode = ($currentTime >= $setting->jam_mulai_pulang) ? 'pulang' : 'masuk';
        } else {
            $mode = $requestedMode;
        }

        $record = PresensiSiswaWebcam::where('nis', $nis)
            ->where('tanggal', $today)
            ->first();

        if ($mode === 'masuk') {
            if ($record && !empty($record->jam_masuk)) {
                return response()->json([
                    'status'       => 'already_masuk',
                    'message'      => "{$nama} ({$kelas}) sudah absen masuk hari ini pukul " . substr($record->jam_masuk, 0, 5),
                    'nis'          => $nis,
                    'nama'         => $nama,
                    'kelas'        => $kelas,
                    'jam'          => substr($record->jam_masuk, 0, 5),
                    'status_label' => $record->status_masuk,
                    'mode'         => 'masuk',
                ]);
            }

            $statusMasuk = ($currentTime <= $setting->jam_batas_telat) ? 'Tepat Waktu' : 'Terlambat';

            if (!$record) {
                $record = PresensiSiswaWebcam::create([
                    'nis'              => $nis,
                    'nama'             => $nama,
                    'kelas'            => $kelas,
                    'tanggal'          => $today,
                    'jam_masuk'        => $currentTime,
                    'status_masuk'     => $statusMasuk,
                    'tahun_ajaran'     => $periode['tahun_ajaran'],
                    'semester'         => $periode['semester'],
                    'wa_status_masuk'  => 'pending',
                    'wa_status_pulang' => 'pending',
                ]);
            } else {
                $record->update([
                    'jam_masuk'       => $currentTime,
                    'status_masuk'    => $statusMasuk,
                    'wa_status_masuk' => 'pending',
                ]);
            }

            return response()->json([
                'status'       => 'recorded_masuk',
                'message'      => "Presensi MASUK berhasil: {$nama} ({$kelas}) - {$statusMasuk}",
                'nis'          => $nis,
                'nama'         => $nama,
                'kelas'        => $kelas,
                'jam'          => substr($currentTime, 0, 5),
                'status_label' => $statusMasuk,
                'mode'         => 'masuk',
                'stats'        => $this->getTodayStats($today),
            ]);
        }

        // Mode PULANG
        if ($record && !empty($record->jam_pulang)) {
            return response()->json([
                'status'       => 'already_pulang',
                'message'      => "{$nama} ({$kelas}) sudah absen pulang hari ini pukul " . substr($record->jam_pulang, 0, 5),
                'nis'          => $nis,
                'nama'         => $nama,
                'kelas'        => $kelas,
                'jam'          => substr($record->jam_pulang, 0, 5),
                'status_label' => 'Pulang',
                'mode'         => 'pulang',
            ]);
        }

        if (!$record) {
            $record = PresensiSiswaWebcam::create([
                'nis'              => $nis,
                'nama'             => $nama,
                'kelas'            => $kelas,
                'tanggal'          => $today,
                'jam_pulang'       => $currentTime,
                'status_pulang'    => 'Pulang',
                'tahun_ajaran'     => $periode['tahun_ajaran'],
                'semester'         => $periode['semester'],
                'wa_status_masuk'  => 'skipped',
                'wa_status_pulang' => 'pending',
            ]);
        } else {
            $record->update([
                'jam_pulang'       => $currentTime,
                'status_pulang'    => 'Pulang',
                'wa_status_pulang' => 'pending',
            ]);
        }

        return response()->json([
            'status'       => 'recorded_pulang',
            'message'      => "Presensi PULANG berhasil: {$nama} ({$kelas})",
            'nis'          => $nis,
            'nama'         => $nama,
            'kelas'        => $kelas,
            'jam'          => substr($currentTime, 0, 5),
            'status_label' => 'Pulang',
            'mode'         => 'pulang',
            'stats'        => $this->getTodayStats($today),
        ]);
    }

    private function getTodayStats(string $today): array
    {
        return [
            'total_masuk'  => PresensiSiswaWebcam::where('tanggal', $today)->whereNotNull('jam_masuk')->count(),
            'tepat_waktu'  => PresensiSiswaWebcam::where('tanggal', $today)->where('status_masuk', 'Tepat Waktu')->count(),
            'terlambat'    => PresensiSiswaWebcam::where('tanggal', $today)->where('status_masuk', 'Terlambat')->count(),
            'total_pulang' => PresensiSiswaWebcam::where('tanggal', $today)->whereNotNull('jam_pulang')->count(),
        ];
    }

    /**
     * 2. Halaman Pendaftaran Wajah Siswa (Webcam per kelas + Upload Foto Massal per NIS).
     */
    public function daftar(Request $request)
    {
        $user = auth()->user();
        $isOnlyWali = $this->isOnlyWaliKelas($user);
        $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;

        $kelasOptions = $this->activeSiswaQuery()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas', 'asc')
            ->pluck('kelas');

        if ($kelasOptions->isEmpty()) {
            $kelasOptions = Kelas::orderBy('kelas', 'asc')->pluck('kelas');
        }

        $selectedKelas = $request->query('kelas');
        if ($isOnlyWali && $managedClass) {
            $selectedKelas = $managedClass;
        } elseif (!$selectedKelas && $kelasOptions->isNotEmpty()) {
            $selectedKelas = $kelasOptions->first();
        }

        $siswaQuery = $this->activeSiswaQuery();
        if ($selectedKelas && $selectedKelas !== 'all') {
            $siswaQuery->where('kelas', $selectedKelas);
        }

        $siswaList = $siswaQuery->orderBy('kelas', 'asc')->orderBy('nama', 'asc')->get();
        $facesMap = SiswaFace::whereIn('nis', $siswaList->pluck('nis')->filter()->all())
            ->get()
            ->keyBy('nis');

        $totalSiswaAktif = $this->activeSiswaQuery()->count();
        $totalWajahTerdaftar = SiswaFace::count();

        return view('presensi_wajah.daftar', compact(
            'siswaList',
            'facesMap',
            'kelasOptions',
            'selectedKelas',
            'isOnlyWali',
            'totalSiswaAktif',
            'totalWajahTerdaftar'
        ));
    }

    /**
     * API JSON: Simpan / Update descriptor wajah siswa (dari webcam maupun upload massal).
     */
    public function storeFace(Request $request)
    {
        $request->validate([
            'nis'        => 'required|string|max:50',
            'descriptor' => 'required',
            'photo'      => 'nullable|string',
            'no_wa_ortu' => 'nullable|string|max:30',
        ]);

        $nis = trim($request->nis);
        $descriptor = $request->descriptor;
        if (is_string($descriptor)) {
            $descriptor = json_decode($descriptor, true);
        }

        if (!is_array($descriptor) || count($descriptor) !== 128) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Format data vektor wajah tidak valid (harus 128 angka).',
            ], 422);
        }

        // Validasi akses jika wali kelas biasa
        $user = auth()->user();
        if ($this->isOnlyWaliKelas($user)) {
            $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;
            $siswa = $this->activeSiswaQuery()->where('nis', $nis)->first();
            if ($siswa && $managedClass && strcasecmp($siswa->kelas, $managedClass) !== 0) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Anda hanya berhak mendaftarkan wajah siswa di kelas perwalian Anda.',
                ], 403);
            }
        }

        $photoPath = null;
        if ($request->filled('photo') && str_starts_with($request->photo, 'data:image/')) {
            $dir = public_path('uploads/faces');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $parts = explode(',', $request->photo, 2);
            if (isset($parts[1])) {
                $binary = base64_decode($parts[1]);
                if ($binary !== false) {
                    $safeNis = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nis);
                    $filename = $safeNis . '.jpg';
                    file_put_contents($dir . DIRECTORY_SEPARATOR . $filename, $binary);
                    $photoPath = 'uploads/faces/' . $filename;
                }
            }
        }

        $existing = SiswaFace::where('nis', $nis)->first();
        $payload = [
            'face_descriptor' => json_encode(array_map('floatval', $descriptor)),
            'registered_by'   => $user->id,
        ];
        if ($photoPath !== null) {
            $payload['face_photo'] = $photoPath;
        }
        if ($request->has('no_wa_ortu')) {
            $payload['no_wa_ortu'] = trim((string) $request->no_wa_ortu) ?: ($existing->no_wa_ortu ?? null);
        }

        $face = SiswaFace::updateOrCreate(['nis' => $nis], $payload);

        return response()->json([
            'status'  => 'ok',
            'message' => "Data wajah siswa NIS {$nis} berhasil disimpan!",
            'data'    => [
                'id'         => $face->id,
                'nis'        => $face->nis,
                'face_photo' => $face->face_photo ? asset($face->face_photo) : null,
                'no_wa_ortu' => $face->no_wa_ortu,
            ],
        ]);
    }

    /**
     * Hapus data wajah siswa.
     */
    public function deleteFace($id)
    {
        $face = SiswaFace::findOrFail($id);
        $user = auth()->user();

        if ($this->isOnlyWaliKelas($user)) {
            $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;
            $siswa = $this->activeSiswaQuery()->where('nis', $face->nis)->first();
            if ($siswa && $managedClass && strcasecmp($siswa->kelas, $managedClass) !== 0) {
                abort(403, 'Anda hanya berhak menghapus data wajah siswa di kelas perwalian Anda.');
            }
        }

        if ($face->face_photo && file_exists(public_path($face->face_photo))) {
            @unlink(public_path($face->face_photo));
        }
        $nis = $face->nis;
        $face->delete();

        return redirect()->back()->with('sukses', "Data wajah siswa NIS {$nis} berhasil dihapus.");
    }

    /**
     * 3. Halaman Rekap Presensi Wajah & Pengaturan.
     */
    public function rekap(Request $request)
    {
        $user = auth()->user();
        $isOnlyWali = $this->isOnlyWaliKelas($user);
        $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;

        $tanggal = $request->query('tanggal', Carbon::today('Asia/Jakarta')->toDateString());
        $selectedKelas = $request->query('kelas', 'all');

        if ($isOnlyWali && $managedClass) {
            $selectedKelas = $managedClass;
        }

        $query = PresensiSiswaWebcam::where('tanggal', $tanggal);
        if ($selectedKelas && $selectedKelas !== 'all') {
            $query->where('kelas', $selectedKelas);
        }

        $logs = $query->orderBy('kelas', 'asc')->orderBy('jam_masuk', 'asc')->orderBy('nama', 'asc')->get();

        $kelasOptions = $this->activeSiswaQuery()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas', 'asc')
            ->pluck('kelas');

        $stats = [
            'total_masuk'  => $logs->whereNotNull('jam_masuk')->count(),
            'tepat_waktu'  => $logs->where('status_masuk', 'Tepat Waktu')->count(),
            'terlambat'    => $logs->where('status_masuk', 'Terlambat')->count(),
            'total_pulang' => $logs->whereNotNull('jam_pulang')->count(),
        ];

        $setting = PresensiWajahSetting::current();
        $canEditSettings = $user->hasRole('admin') || $user->hasRole('kesiswaan');

        return view('presensi_wajah.rekap', compact(
            'logs',
            'tanggal',
            'selectedKelas',
            'kelasOptions',
            'stats',
            'setting',
            'isOnlyWali',
            'canEditSettings'
        ));
    }

    /**
     * Update manual data log Presensi Wajah (oleh Admin / Kesiswaan).
     */
    public function updateRekap(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan')) {
            abort(403, 'Hanya Admin atau Kesiswaan yang berhak mengubah data presensi.');
        }

        $log = PresensiSiswaWebcam::findOrFail($id);
        $jamMasuk = $request->jam_masuk ? (strlen($request->jam_masuk) === 5 ? $request->jam_masuk . ':00' : $request->jam_masuk) : null;
        $jamPulang = $request->jam_pulang ? (strlen($request->jam_pulang) === 5 ? $request->jam_pulang . ':00' : $request->jam_pulang) : null;

        $statusMasuk = $request->status_masuk ?: null;
        if ($jamMasuk && !$statusMasuk) {
            $setting = PresensiWajahSetting::current();
            $statusMasuk = ($jamMasuk <= $setting->jam_batas_telat) ? 'Tepat Waktu' : 'Terlambat';
        } elseif (!$jamMasuk) {
            $statusMasuk = null;
        }

        $log->update([
            'jam_masuk'     => $jamMasuk,
            'status_masuk'  => $statusMasuk,
            'jam_pulang'    => $jamPulang,
            'status_pulang' => $jamPulang ? 'Pulang' : null,
        ]);

        return redirect()->back()->with('sukses', "Data presensi {$log->nama} berhasil diperbarui!");
    }

    /**
     * Hapus data log Presensi Wajah (oleh Admin / Kesiswaan).
     */
    public function destroyRekap($id)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan')) {
            abort(403, 'Hanya Admin atau Kesiswaan yang berhak menghapus data presensi.');
        }

        $log = PresensiSiswaWebcam::findOrFail($id);
        $nama = $log->nama;
        $log->delete();

        return redirect()->back()->with('sukses', "Data presensi {$nama} berhasil dihapus.");
    }

    /**
     * Simpan pengaturan Presensi Wajah & WA Gateway Fonnte.
     */
    public function updateSettings(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan')) {
            abort(403, 'Hanya Admin atau Kesiswaan yang berhak mengubah pengaturan.');
        }

        $request->validate([
            'jam_batas_telat'  => 'required',
            'jam_mulai_pulang' => 'required',
            'threshold'        => 'required|numeric|min:0.30|max:0.80',
            'wa_delay_min'     => 'nullable|integer|min:2|max:120',
            'wa_delay_max'     => 'nullable|integer|min:2|max:180',
            'wa_batch_limit'   => 'nullable|integer|min:1|max:30',
        ]);

        $setting = PresensiWajahSetting::current();
        $delayMin = (int) ($request->wa_delay_min ?? $setting->wa_delay_min ?? 8);
        $delayMax = max($delayMin, (int) ($request->wa_delay_max ?? $setting->wa_delay_max ?? 15));

        $payload = [
            'jam_batas_telat'  => strlen($request->jam_batas_telat) === 5 ? $request->jam_batas_telat . ':00' : $request->jam_batas_telat,
            'jam_mulai_pulang' => strlen($request->jam_mulai_pulang) === 5 ? $request->jam_mulai_pulang . ':00' : $request->jam_mulai_pulang,
            'threshold'        => (float) $request->threshold,
            'suara_aktif'      => $request->has('suara_aktif'),
            'wa_enabled'       => $request->has('wa_enabled'),
            'wa_provider'      => 'fonnte',
            'wa_delay_min'     => $delayMin,
            'wa_delay_max'     => $delayMax,
            'wa_batch_limit'   => (int) ($request->wa_batch_limit ?? $setting->wa_batch_limit ?? 5),
            'wa_kirim_masuk'   => $request->has('wa_kirim_masuk'),
            'wa_kirim_pulang'  => $request->has('wa_kirim_pulang'),
        ];

        // Jangan timpa token dengan kosong jika user tidak menggantinya
        if ($request->filled('wa_api_token')) {
            $payload['wa_api_token'] = trim((string) $request->wa_api_token);
        }

        $setting->update($payload);

        return redirect()->back()->with('sukses', 'Pengaturan Presensi Wajah & WA Fonnte berhasil disimpan!');
    }

    /**
     * Kirim 1 pesan tes via Fonnte untuk memastikan Token aktif.
     */
    public function testWa(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan')) {
            abort(403);
        }

        $request->validate(['test_phone' => 'required|string|min:9|max:20']);
        $setting = PresensiWajahSetting::current();

        if (empty($setting->wa_api_token)) {
            return redirect()->back()->with('gagal', 'API Token Fonnte belum disimpan. Isi token lalu klik Simpan Pengaturan terlebih dahulu.');
        }

        $msg = "Tes notifikasi WA *SIPATLIKUR SMPN 24 Malang* ✅\n"
            . "Koneksi ke Fonnte berhasil pada " . now('Asia/Jakarta')->format('d/m/Y H:i:s') . " WIB.\n"
            . "Pesan otomatis presensi wajah siap digunakan.";

        $res = FonnteHelper::send($setting->wa_api_token, $request->test_phone, $msg);

        if ($res['success']) {
            return redirect()->back()->with('sukses', 'Pesan tes WA berhasil terkirim: ' . $res['message']);
        }
        return redirect()->back()->with('gagal', 'Gagal kirim tes WA: ' . $res['message']);
    }

    /**
     * Jalankan 1 batch pengiriman antrean WA secara manual dari tombol admin.
     */
    public function triggerWaNow()
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan')) {
            abort(403);
        }

        Artisan::call('presensi-wajah:send-wa');
        $out = trim(Artisan::output());

        return redirect()->back()->with('sukses', $out ?: 'Antrean WA telah diproses.');
    }

    /**
     * Update cepat No. WA Orang Tua untuk siswa yang wajahnya sudah terdaftar.
     */
    public function updateWaOrtu(Request $request, $nis)
    {
        $user = auth()->user();
        if ($this->isOnlyWaliKelas($user)) {
            $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;
            $siswa = $this->activeSiswaQuery()->where('nis', $nis)->first();
            if ($siswa && $managedClass && strcasecmp($siswa->kelas, $managedClass) !== 0) {
                abort(403);
            }
        }

        $request->validate(['no_wa_ortu' => 'nullable|string|max:30']);
        $face = SiswaFace::where('nis', $nis)->first();
        if (!$face) {
            return redirect()->back()->with('gagal', "Wajah siswa NIS {$nis} belum terdaftar. Daftarkan wajah dulu sebelum menyimpan nomor WA.");
        }

        $face->update(['no_wa_ortu' => trim((string) $request->no_wa_ortu) ?: null]);
        return redirect()->back()->with('sukses', "Nomor WA orang tua untuk NIS {$nis} berhasil diperbarui!");
    }

    /**
     * Unduh Template Excel untuk Import Massal No. WA Orang Tua (berdasarkan NIS).
     */
    public function templateWa()
    {
        $headers = ['NIS', 'Nama Siswa (Referensi)', 'Kelas (Referensi)', 'No WA Ortu'];
        $rows = $this->activeSiswaQuery()
            ->orderBy('kelas', 'asc')
            ->orderBy('nama', 'asc')
            ->get()
            ->map(function ($s) {
                $existing = SiswaFace::where('nis', $s->nis)->value('no_wa_ortu');
                return [
                    (string) $s->nis,
                    $s->nama,
                    $s->kelas,
                    $existing ?: '',
                ];
            })->toArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('No_WA_Ortu');
        $sheet->fromArray($headers, null, 'A1');
        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
        ]);
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_No_WA_Ortu_Presensi_Wajah.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import Massal No. WA Orang Tua ke tabel siswa_faces (cocokkan berdasarkan NIS).
     */
    public function importWa(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('kesiswaan') && !$user->hasRole('kurikulum')) {
            abort(403);
        }

        $request->validate(['file_excel' => 'required|file|mimes:xls,xlsx|max:10240']);

        try {
            $spreadsheet = IOFactory::load($request->file('file_excel')->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $updated = 0;
            $skipped = 0;

            foreach ($rows as $idx => $row) {
                if ($idx === 0) continue;
                $nis = trim((string) ($row[0] ?? ''));
                $waRaw = trim((string) ($row[3] ?? ''));
                if ($nis === '' || $waRaw === '') continue;

                $face = SiswaFace::where('nis', $nis)->first();
                if ($face) {
                    $face->update(['no_wa_ortu' => $waRaw]);
                    $updated++;
                } else {
                    $skipped++;
                }
            }

            return redirect()->back()->with('sukses', "Import No. WA Ortu selesai: {$updated} nomor diperbarui, {$skipped} dilewati (wajah siswa belum terdaftar).");
        } catch (\Throwable $e) {
            return redirect()->back()->with('gagal', 'Gagal import Excel No. WA Ortu: ' . $e->getMessage());
        }
    }

    /**
     * Export Excel Rekap Presensi Wajah (menggunakan PhpSpreadsheet streamDownload agar aman di cPanel).
     */
    public function exportRekap(Request $request)
    {
        $user = auth()->user();
        $isOnlyWali = $this->isOnlyWaliKelas($user);
        $managedClass = $user->getManagedClass() ?: $user->walikelas_kelas;

        $tanggal = $request->query('tanggal', Carbon::today('Asia/Jakarta')->toDateString());
        $selectedKelas = $request->query('kelas', 'all');
        if ($isOnlyWali && $managedClass) {
            $selectedKelas = $managedClass;
        }

        $query = PresensiSiswaWebcam::where('tanggal', $tanggal);
        if ($selectedKelas && $selectedKelas !== 'all') {
            $query->where('kelas', $selectedKelas);
        }

        $logs = $query->orderBy('kelas', 'asc')->orderBy('nama', 'asc')->get();

        $headers = ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Jam Masuk', 'Status Masuk', 'Jam Pulang', 'Status WA Masuk', 'Status WA Pulang'];
        $rows = $logs->map(function ($l, $i) {
            return [
                $i + 1,
                $l->tanggal ? $l->tanggal->format('Y-m-d') : '',
                (string) $l->nis,
                $l->nama,
                $l->kelas,
                $l->jam_masuk ? substr($l->jam_masuk, 0, 5) : '-',
                $l->status_masuk ?: '-',
                $l->jam_pulang ? substr($l->jam_pulang, 0, 5) : '-',
                $l->wa_status_masuk ?: '-',
                $l->wa_status_pulang ?: '-',
            ];
        })->toArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Presensi_Wajah');
        $sheet->fromArray($headers, null, 'A1');
        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'DCFCE7'],
            ],
        ]);
        for ($c = 1; $c <= count($headers); $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $suffix = ($selectedKelas && $selectedKelas !== 'all') ? "_{$selectedKelas}" : '';
        $filename = "Presensi_Wajah_{$tanggal}{$suffix}.xlsx";

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

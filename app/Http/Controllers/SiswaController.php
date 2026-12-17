<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Exports\SiswaExport;
use App\Imports\SiswaImport;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use DB;
use App\Models\Kelas;


class SiswaController extends Controller
{

    public function index(Request $request)
    {	
        $ke_las    = Kelas::all();
        $user      = auth()->user();

        $query = \App\Models\Siswa::with('user');

        $rawTa = session('tahun_ajaran');
        $rawSem = session('semester');

        if (!$rawTa || !$rawSem) {
            $activeTaObj = DB::table('tahun_ajaran')->where('status', 1)->first();
            if ($activeTaObj) {
                if (!$rawTa) {
                    $rawTa = $activeTaObj->tahun_ajaran;
                    session(['tahun_ajaran' => $rawTa]);
                }
                if (!$rawSem) {
                    $rawSem = $activeTaObj->semester;
                    session(['semester' => $rawSem]);
                }
            }
        }

        if ($rawTa) {
            $cleanTa = trim(preg_replace('/\s*\(.*\)/', '', $rawTa));
            $query->where(function($q) use ($rawTa, $cleanTa) {
                $q->where('tahun_ajaran', $rawTa)
                  ->orWhere('tahun_ajaran', 'LIKE', '%' . $cleanTa . '%');
            });
        }

        if ($rawSem) {
            $semValues = [$rawSem];
            if (strtolower($rawSem) === 'ganjil' || $rawSem === '1') {
                $semValues = array_merge($semValues, ['1', 'Ganjil', 'ganjil', '1 (Ganjil)']);
            } elseif (strtolower($rawSem) === 'genap' || $rawSem === '2') {
                $semValues = array_merge($semValues, ['2', 'Genap', 'genap', '2 (Genap)']);
            }
            $query->whereIn('semester', $semValues);
        }

        $view = $request->query('view');
        $isWali = $user->hasRole('walikelas') || $user->walikelas_kelas;
        $isKetua = $user->role === 'ketuakelas' || $user->hasRole('ketuakelas');
        $isOnlyWaliOrKetua = ($view === 'walikelas') || (($isWali || $isKetua) && !($user->hasRole('kurikulum') || $user->hasRole('admin') || $user->hasRole('lihat')));

        if ($isOnlyWaliOrKetua && ($isWali || $isKetua)) {
            $kelas = $user->getManagedClass() ?: ($user->walikelas_kelas ?: $user->name);
            if ($kelas) {
                $query->where('kelas', $kelas);
            }
        } elseif ($user->role == 'siswa' && !$isKetua) {
            // Siswa biasa (Bukan Ketua Kelas) hanya lihat datanya sendiri
            $query->where(function($q) use ($user) {
                $q->where('nama', $user->name)->orWhere('nis', $user->username);
            });
        }

        // Load semua data — DataTables yang handle search & paginasi
        $data_siswa = $query->orderBy('nama', 'asc')->get();

        return view('siswa.index', compact('data_siswa', 'ke_las'));
    }

    public function create(Request $request)
    {	
        $rawTa = session('tahun_ajaran');
        $rawSem = session('semester');

        if (!$rawTa || !$rawSem) {
            $activeTaObj = DB::table('tahun_ajaran')->where('status', 1)->first();
            if ($activeTaObj) {
                if (!$rawTa) {
                    $rawTa = $activeTaObj->tahun_ajaran;
                    session(['tahun_ajaran' => $rawTa]);
                }
                if (!$rawSem) {
                    $rawSem = $activeTaObj->semester;
                    session(['semester' => $rawSem]);
                }
            }
        }

        $cleanTa = $rawTa ? trim(preg_replace('/\s*\(.*\)/', '', $rawTa)) : '2026/2027';
        $tahun_ajaran = $cleanTa ?: '2026/2027';
        $semester = $rawSem ?: 'Ganjil';

        // Check if NIS already exists in current year
        $existingSiswa = \App\Models\Siswa::where('nis', $request->nis)
            ->where(function($q) use ($rawTa, $cleanTa) {
                if ($rawTa) {
                    $q->where('tahun_ajaran', $rawTa)
                      ->orWhere('tahun_ajaran', 'LIKE', '%' . $cleanTa . '%');
                }
            })
            ->first();

        if ($existingSiswa) {
            return redirect('/siswa')->with('gagal', 'Siswa dengan NIS tersebut sudah terdaftar di tahun ajaran ini.');
        }

        $data = $request->all();
        $data['tahun_ajaran'] = $tahun_ajaran;
        $data['semester'] = $semester;
        if (!isset($data['sakit']) || $data['sakit'] === '') $data['sakit'] = 0;
        if (!isset($data['ijin']) || $data['ijin'] === '') $data['ijin'] = 0;
        if (!isset($data['alpha']) || $data['alpha'] === '') $data['alpha'] = 0;
        if (!isset($data['dispen']) || $data['dispen'] === '') $data['dispen'] = 0;

    	\App\Models\Siswa::create($data);

        // Sync to users table (auto-create login account or update name)
        $exists = DB::table('users')->where('username', $request->nis)->exists();
        if (!$exists) {
            DB::table('users')->insert([
                'role' => 'siswa',
                'name' => $request->nama,
                'username' => $request->nis,
                'password' => bcrypt($request->nis),
                'needs_password_change' => 0,
                'remember_token' => \Illuminate\Support\Str::random(60),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } else {
            DB::table('users')
                ->where('username', $request->nis)
                ->update([
                    'name' => $request->nama,
                    'updated_at' => now()
                ]);
        }

        \App\Helpers\AuditLog::write('Menambahkan siswa baru: ' . $request->nama . ' (NIS: ' . $request->nis . ')');

    	return redirect('/siswa')->with('sukses','Siswa Berhasil Ditambahkan');
    }

    public function update(Request $request)
    {
        $siswa=\App\Models\Siswa::findorFail($request->siswaid);
        $oldNis = $siswa->nis;

        $siswa->update($request->all());

        // Update corresponding user in users table
        DB::table('users')
            ->where('username', $oldNis)
            ->update([
                'name' => $request->nama,
                'username' => $request->nis,
                'updated_at' => now()
            ]);

        \App\Helpers\AuditLog::write('Memperbarui data siswa: ' . $request->nama . ' (NIS: ' . $request->nis . ')');

        return redirect('/siswa')->with('sukses','Siswa Berhasil Diupdate');
    }

    public function delete($id)
    {
        $siswa=\App\Models\Siswa::find($id);
        if ($siswa) {
            \App\Helpers\AuditLog::write('Menghapus data siswa: ' . $siswa->nama . ' (NIS: ' . $siswa->nis . ')');
            // Delete corresponding user in users table
            DB::table('users')->where('username', $siswa->nis)->delete();
            $siswa->delete();
        }
        return redirect('/siswa')->with('sukses','Siswa Berhasil Dihapus');
    }

    public function daftar($nis)
    {	
    	// $ekstra=auth()->user()->role;
        $pilihan=auth()->user()->name;
        // $siswa=\App\Models\Siswa::where('nis','LIKE','%'.$nis.'%');
        

        // DB::table($ekstra)->insertUsing(['id','nis','nama','kelas','kelamin','pilihan','nilai','deskripsi','created_at','updated_at'],$siswa);

        \App\Models\Siswa::where('nis','LIKE','%'.$nis.'%')->update(['pilihan'=>$pilihan]);

        

        // $siswa->delete();

  //       $newTask = $siswa->replicate();
		// $newTask->save();
        
        return redirect('/siswa')->with('sukses','Siswa Berhasil Didaftarkan');
        
    }

    public function export(Request $request)
    {
        $kelas = $request->query('kelas');
        $view = $request->query('view');
        
        $isWali = auth()->user()->hasRole('walikelas') || auth()->user()->walikelas_kelas;
        $isOnlyWaliKelas = $isWali && !(auth()->user()->hasRole('kurikulum') || auth()->user()->hasRole('admin') || auth()->user()->hasRole('lihat'));

        if ($view === 'walikelas' || $isOnlyWaliKelas) {
            $kelas = auth()->user()->walikelas_kelas ?: auth()->user()->name;
        }

        $ta = session('tahun_ajaran');
        $sem = session('semester');

        if (!$ta || !$sem) {
            $activeTaObj = DB::table('tahun_ajaran')->where('status', 1)->first();
            if ($activeTaObj) {
                if (!$ta) $ta = $activeTaObj->tahun_ajaran;
                if (!$sem) $sem = $activeTaObj->semester;
            }
        }

        $query = \App\Models\Siswa::query();
        if ($ta) {
            $cleanTa = trim(preg_replace('/\s*\(.*\)/', '', $ta));
            $query->where(function ($q) use ($ta, $cleanTa) {
                $q->where('tahun_ajaran', $ta)
                  ->orWhere('tahun_ajaran', 'LIKE', '%' . $cleanTa . '%');
            });
        }
        if ($sem) {
            $semValues = [$sem];
            if (strtolower($sem) === 'ganjil' || $sem === '1') {
                $semValues = array_merge($semValues, ['1', 'Ganjil', 'ganjil', '1 (Ganjil)']);
            } elseif (strtolower($sem) === 'genap' || $sem === '2') {
                $semValues = array_merge($semValues, ['2', 'Genap', 'genap', '2 (Genap)']);
            }
            $query->whereIn('semester', $semValues);
        }
        if ($kelas) {
            $query->where('kelas', $kelas);
        }

        $rows = $query->orderBy('kelas', 'asc')->orderBy('nama', 'asc')->get()->map(function ($item) {
            return [
                isset($item->id) ? strval($item->id) : '',
                isset($item->nis) ? strval($item->nis) : '',
                isset($item->nama) ? strval($item->nama) : '',
                isset($item->kelas) ? strval($item->kelas) : '',
                isset($item->sakit) ? strval($item->sakit) : '0',
                isset($item->ijin) ? strval($item->ijin) : '0',
                isset($item->alpha) ? strval($item->alpha) : '0',
                isset($item->dispen) ? strval($item->dispen) : '0',
                isset($item->ip) ? strval($item->ip) : '0',
                isset($item->ib) ? strval($item->ib) : '0',
                isset($item->ibr) ? strval($item->ibr) : '0',
                isset($item->ij) ? strval($item->ij) : '0',
                isset($item->ik) ? strval($item->ik) : '0',
                isset($item->created_at) ? strval($item->created_at) : '',
                isset($item->updated_at) ? strval($item->updated_at) : '',
            ];
        })->toArray();

        $headers = [
            'ID', 'NIS', 'Nama', 'Kelas', 'Sakit', 'Ijin', 'Alpha', 'Dispen', 'IP', 'IB', 'IBR', 'IJ', 'IK', 'Created At', 'Updated At'
        ];

        return $this->streamXlsx($headers, $rows, 'Siswa.xlsx', 'Data_Siswa', 'FFFF00');
    }

    public function downloadTemplate()
    {
        $headers = ['NIS', 'Nama', 'Kelas'];
        $rows = [
            ['12345', 'Budi Santoso', 'VII-A'],
            ['12346', 'Ani Wijaya', 'VII-B'],
        ];

        return $this->streamXlsx($headers, $rows, 'template_import_siswa.xlsx', 'Template_Siswa', 'FFFFCC');
    }

    private function streamXlsx(array $headers, array $rows, string $filename, string $sheetTitle, string $headerRgb = 'FFFF00')
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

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
                'startColor' => ['rgb' => $headerRgb],
            ],
        ]);

        for ($c = 1; $c <= count($headers); $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

 //    public function import() 
	// {
 //    	return Excel::import(new SiswaImport);
	// }

	public function import(Request $request) 
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:5120'
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus berupa .xlsx atau .xls.',
            'file.max' => 'Ukuran file tidak boleh lebih dari 5 MB.'
        ]);

        Excel::import(new SiswaImport, $request->file('file'));

        \App\Helpers\AuditLog::write('Mengimpor data siswa via Excel');
        
        return redirect('/siswa')->with('sukses','Siswa Berhasil Diupload');
    }

    public function updateIjin(Request $request)
{
    $jenis_ijin = $request->input('jenis_ijin');
    $jumlah = $request->input('jumlah');

    $kolom = '';

    switch ($jenis_ijin) {
        case 'Ijin Pesiar':
            $kolom = 'ip';
            break;
        case 'Ijin Bermalam':
            $kolom = 'ib';
            break;
        case 'Ijin Bermalam Resmi':
            $kolom = 'ibr';
            break;
        case 'Ijin Jalan':
            $kolom = 'ij';
            break;
        case 'Ijin Khusus':
            $kolom = 'ik';
            break;
    }

    if ($kolom != '') {
        DB::table('siswa')->update([$kolom => $jumlah]);
        return redirect('/siswa')->with('sukses','Data ijin berhasil diperbarui');
    } else {
        return back()->with('error', 'Jenis ijin tidak valid.');
    }
}

    public function resetPassword($id)
    {
        $siswa = \App\Models\Siswa::findOrFail($id);
        $user = \App\Models\User::where('username', $siswa->nis)->first();
        if ($user) {
            $tempPassword = \Illuminate\Support\Str::random(8);
            $user->password = bcrypt($tempPassword);
            $user->needs_password_change = 1;
            $user->save();
            
            \App\Helpers\AuditLog::write('Mereset password siswa: ' . $siswa->nama . ' (NIS: ' . $siswa->nis . ')');

            return redirect('/siswa')->with('sukses_reset', 'Password untuk siswa ' . $siswa->nama . ' berhasil direset sementara menjadi: ' . $tempPassword);
        }
        
        return redirect('/siswa')->with('gagal', 'Akun user untuk siswa tersebut tidak ditemukan.');
    }

}

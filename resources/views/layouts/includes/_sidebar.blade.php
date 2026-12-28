<nav class="mt-2">
  <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
    
    <!-- CATEGORY: NAVIGASI UTAMA -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-2 mb-1" style="font-size: 11px; letter-spacing: 0.8px;">Navigasi Utama</li>
    
    <li class="nav-item">
      <a href="/dashboard" class="nav-link {{ Request::is('dashboard') ? 'active' : '' }}">
        <i class="nav-icon fas fa-chart-line"></i>
        <p>Dashboard</p>
      </a>
    </li>

    @if(auth()->user()->hasRole('admin'))
    <!-- ========================================================= -->
    <!-- DEDICATED ADMIN SIDEBAR (CLEAN, NON-REDUNDANT, USER-FRIENDLY) -->
    <!-- ========================================================= -->

    <!-- CATEGORY: PENGATURAN AKSES & MASTER DATA -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #cbd5e1 !important;">Akses & Master Data</li>
    
    <li class="nav-item">
      <a href="/operator" class="nav-link {{ Request::is('operator*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-cog text-warning"></i>
        <p>Data Guru & Operator</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/tahun-ajaran" class="nav-link {{ Request::is('tahun-ajaran*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-alt text-info"></i>
        <p>Tahun Ajaran</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/kelas" class="nav-link {{ Request::is('kelas*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-school text-success"></i>
        <p>Data Kelas</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/mapel" class="nav-link {{ Request::is('mapel*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-book text-primary"></i>
        <p>Data Mapel</p>
      </a>
    </li>

    <!-- CATEGORY: PENGAWASAN KBM & GURU -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #93c5fd !important;">Pengawasan KBM & Guru</li>
    
    <li class="nav-item">
      <a href="/jurnalh?view=kurikulum" class="nav-link {{ Request::is('jurnalh', 'jurnalh/*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-day text-info"></i>
        <p>Jurnal Harian Sekolah</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/jadwal" class="nav-link {{ Request::is('jadwal*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-alt text-warning"></i>
        <p>Jadwal Pelajaran</p>
      </a>
    </li>
    
    <li class="nav-item {{ Request::is('jrekap*', 'jurnal', 'jurnalguru*', 'susulan*', 'perangkat*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('jrekap*', 'jurnal', 'jurnalguru*', 'susulan*', 'perangkat*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-clipboard-list text-primary"></i>
        <p>
          Rekap KBM & Perangkat
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/jrekap" class="nav-link {{ Request::is('jrekap*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-list-alt text-info"></i>
            <p>Rekap Jurnal Kelas</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/jurnal" class="nav-link {{ Request::is('jurnal') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book-open text-primary"></i>
            <p>Riwayat Jurnal Lengkap</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/jurnalguru" class="nav-link {{ Request::is('jurnalguru*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-clock text-warning"></i>
            <p>Rekap Jurnal Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/susulan" class="nav-link {{ Request::is('susulan*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-history text-secondary"></i>
            <p>Jurnal Susulan</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/rekap-verifikasi" class="nav-link {{ Request::is('rekap-verifikasi*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-check text-success"></i>
            <p>Rekap Verifikasi Pagi</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/rekap-pengisian-jurnal" class="nav-link {{ Request::is('rekap-pengisian-jurnal*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book-reader text-primary"></i>
            <p>Rekap Pengisian Jurnal</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/perangkat" class="nav-link {{ Request::is('perangkat*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-briefcase text-success"></i>
            <p>Perangkat Pembelajaran</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- CATEGORY: KEBERADAAN & IZIN GURU -->
    <li class="nav-item {{ Request::is('ijin*', 'tambahijin*', 'presensi-guru*') && !Request::is('ijinsiswa*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('ijin*', 'tambahijin*', 'presensi-guru*') && !Request::is('ijinsiswa*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-chalkboard-teacher text-warning"></i>
        <p>
          Presensi & Izin Guru
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/ijin/live" class="nav-link {{ Request::is('ijin/live*') || Request::is('presensi-guru/live*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-broadcast-tower text-success"></i>
            <p>Live Monitoring Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/ijin" class="nav-link {{ Request::is('ijin') ? 'active' : '' }}">
            <i class="nav-icon fas fa-clipboard-list text-info"></i>
            <p>Daftar Izin Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/tambahijin" class="nav-link {{ Request::is('tambahijin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-file-medical text-primary"></i>
            <p>Tambah Izin Guru</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- CATEGORY: PENGAWASAN SISWA & KEDISIPLINAN -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #86efac !important;">Siswa & Kedisiplinan</li>
    
    <li class="nav-item">
      <a href="/absen" class="nav-link {{ Request::is('absen*') && !request()->filled('view') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-check text-success"></i>
        <p>Absensi Seluruh Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/siswa" class="nav-link {{ Request::is('siswa*') && !request()->filled('view') ? 'active' : '' }}">
        <i class="nav-icon fas fa-users text-primary"></i>
        <p>Rekap Absensi Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/ijinsiswa" class="nav-link {{ Request::is('ijinsiswa*') && !request()->filled('view') ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-card text-info"></i>
        <p>Ijin Siswa (Semua)</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/tka" class="nav-link {{ Request::is('tka*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-graduation-cap text-warning"></i>
        <p>Data TKA Siswa (Kelas 9)</p>
      </a>
    </li>
    
    <li class="nav-item {{ Request::is('tambahkasus*', 'lihatkasus*', 'kasus*', 'kategori-poin*', 'history-poin*', 'poin-siswa*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('tambahkasus*', 'lihatkasus*', 'kasus*', 'kategori-poin*', 'history-poin*', 'poin-siswa*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-gavel text-danger"></i>
        <p>
          Pelanggaran & Poin
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/tambahkasus" class="nav-link {{ Request::is('tambahkasus*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-exclamation-triangle"></i>
            <p>Tambah Kasus</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/history-poin" class="nav-link {{ Request::is('history-poin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-search"></i>
            <p>History Poin</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/kategori-poin" class="nav-link {{ Request::is('kategori-poin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-list-ul"></i>
            <p>Kategori Poin</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/lihatkasus" class="nav-link {{ Request::is('lihatkasus*') || Request::is('kasus') ? 'active' : '' }}">
            <i class="nav-icon fas fa-folder-open"></i>
            <p>Lihat Kasus</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/poin-siswa" class="nav-link {{ Request::is('poin-siswa*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-star text-warning"></i>
            <p>Poin & SP Siswa</p>
          </a>
        </li>
      </ul>
    </li>

    {{-- Garjas & Tagihan Siswa (Disembunyikan) --}}

    <!-- CATEGORY: PRESENSI WAJAH (POS SATPAM) -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #34d399 !important;">Presensi Wajah (Satpam)</li>
    <li class="nav-item {{ Request::is('presensi-wajah*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('presensi-wajah*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-camera text-success"></i>
        <p>
          Presensi Wajah
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/presensi-wajah/kiosk" class="nav-link {{ Request::is('presensi-wajah/kiosk*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-video text-success"></i>
            <p>Kamera Pos Satpam</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/presensi-wajah/daftar" class="nav-link {{ Request::is('presensi-wajah/daftar*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-id-badge text-info"></i>
            <p>Pendaftaran Wajah</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/presensi-wajah/rekap" class="nav-link {{ Request::is('presensi-wajah/rekap*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-clipboard-list text-warning"></i>
            <p>Rekap & Pengaturan</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- CATEGORY: MANAJEMEN SDM -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #c084fc !important;">Manajemen SDM</li>
    <li class="nav-item {{ Request::is('sdm*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('sdm*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-users-cog text-info"></i>
        <p>
          Manajemen SDM
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/sdm" class="nav-link {{ Request::is('sdm') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chart-pie text-info"></i>
            <p>Dashboard Analitik SDM</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/guru" class="nav-link {{ Request::is('sdm/guru*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chalkboard-teacher"></i>
            <p>Data & Laporan Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tendik" class="nav-link {{ Request::is('sdm/tendik*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-cog"></i>
            <p>Data & Laporan Tendik</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/siswa" class="nav-link {{ Request::is('sdm/siswa*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-graduate"></i>
            <p>Demografi Siswa</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tugas-mengajar" class="nav-link {{ Request::is('sdm/tugas-mengajar*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book-reader"></i>
            <p>Tugas Mengajar (Jadwal)</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tugas-tambahan" class="nav-link {{ Request::is('sdm/tugas-tambahan*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-award"></i>
            <p>Tugas Tambahan</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/cuti" class="nav-link {{ Request::is('sdm/cuti*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-check text-warning"></i>
            <p>Cuti Pegawai</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- CATEGORY: PEMELIHARAAN SISTEM -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #f43f5e !important;">Pemeliharaan Sistem</li>
    
    <li class="nav-item">
      <a href="/admin/logs" class="nav-link {{ Request::is('admin/logs*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-history text-info"></i>
        <p>Log Aktivitas</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/admin/backup" class="nav-link {{ Request::is('admin/backup*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-database text-warning"></i>
        <p>Backup & Restore</p>
      </a>
    </li>

    @else
    <!-- ========================================================= -->
    <!-- STANDARD SIDEBAR FOR OTHER ROLES (GURU, WALIKELAS, KURIKULUM, SISWA, ETC.) -->
    <!-- ========================================================= -->

    @if(auth()->user()->hasPermission('izin_view') && !auth()->user()->hasRole('siswa') && !auth()->user()->hasRole('kurikulum') && !auth()->user()->hasRole('walikelas'))
    <li class="nav-item">
      <a href="/ijinsiswa" class="nav-link {{ Request::is('ijinsiswa*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-card text-info"></i>
        <p>Ijin Siswa</p>
      </a>
    </li>
    @endif

    {{-- Presensi Guru (Disembunyikan) --}}
    @if(auth()->user()->role !== 'siswa' && !auth()->user()->hasRole('siswa'))
    <li class="nav-item">
      <a href="/jurnalh" class="nav-link {{ Request::is('jurnalh', 'jurnalh/*') && !request()->filled('view') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-day text-success"></i>
        <p>Jurnal Harian Saya</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/jurnal" class="nav-link {{ Request::is('jurnal', 'jurnal/*') && !request()->filled('view') ? 'active' : '' }}">
        <i class="nav-icon fas fa-book-open text-primary"></i>
        <p>Riwayat Jurnal Saya</p>
      </a>
    </li>
    @endif


    <!-- CATEGORY: GURU / STAF -->
    @if(auth()->user()->hasRole('guru'))
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #a5b4fc !important;">Menu Guru & Staf</li>

    <!-- KBM & Jurnal Guru -->
    <li class="nav-item {{ Request::is('jadwal*', 'perangkat*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('jadwal*', 'perangkat*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-book text-info"></i>
        <p>
          KBM & Jurnal Guru
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/jadwal" class="nav-link {{ Request::is('jadwal*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-alt"></i>
            <p>Jadwal Pelajaran</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/perangkat" class="nav-link {{ Request::is('perangkat*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-briefcase"></i>
            <p>Perangkat Pembelajaran</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/jurnalguru" class="nav-link {{ Request::is('jurnalguru*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-file-download text-warning"></i>
            <p>Jurnal Guru (Rekap)</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- Presensi & Izin Guru (Menu Guru & Staf - Personal) -->
    @php
      $isStaffView = request()->query('view') === 'kurikulum';
      $isPresensiGuruStaffActive = (Request::is('ijin*') && !Request::is('ijinsiswa*') && !$isStaffView && !Request::is('ijin/live*'))
          || Request::is('tambahijin*');
    @endphp
    <li class="nav-item {{ $isPresensiGuruStaffActive ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ $isPresensiGuruStaffActive ? 'active' : '' }}">
        <i class="nav-icon fas fa-chalkboard-teacher text-warning"></i>
        <p>
          Presensi & Izin Guru
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        @if(!auth()->user()->hasRole('kurikulum'))
        <li class="nav-item">
          <a href="/ijin/live" class="nav-link {{ Request::is('ijin/live*') || Request::is('presensi-guru/live*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-broadcast-tower text-success"></i>
            <p>Live Monitoring Guru</p>
          </a>
        </li>
        @endif
        <li class="nav-item">
          <a href="/tambahijin" class="nav-link {{ Request::is('tambahijin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-file-medical text-info"></i>
            <p>Tambah Izin Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/ijin" class="nav-link {{ Request::is('ijin') && !$isStaffView ? 'active' : '' }}">
            <i class="nav-icon fas fa-clipboard-list text-primary"></i>
            <p>Daftar Izin Guru</p>
          </a>
        </li>
      </ul>
    </li>
    @endif

    <!-- Siswa -->
    @if((auth()->user()->hasPermission('presensi_view') || auth()->user()->hasPermission('presensi_create') || auth()->user()->hasPermission('poin_view')) && !auth()->user()->hasRole('siswa') && !auth()->user()->hasRole('walikelas') && !auth()->user()->hasRole('kurikulum'))
    <li class="nav-item {{ Request::is('absen*', 'siswa*', 'poin-siswa*') && request()->query('view') !== 'walikelas' ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('absen*', 'siswa*', 'poin-siswa*') && request()->query('view') !== 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-graduate text-success"></i>
        <p>
          Siswa
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        @if(auth()->user()->hasPermission('presensi_create'))
        <li class="nav-item">
          <a href="/absen" class="nav-link {{ Request::is('absen*') && request()->query('view') !== 'walikelas' ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-check"></i>
            <p>Absensi Siswa</p>
          </a>
        </li>
        @endif
        @if(auth()->user()->hasPermission('presensi_view'))
        <li class="nav-item">
          <a href="/siswa" class="nav-link {{ Request::is('siswa*') && request()->query('view') !== 'walikelas' ? 'active' : '' }}">
            <i class="nav-icon fas fa-users"></i>
            <p>Rekap Absensi Siswa</p>
          </a>
        </li>
        @endif
        @if(auth()->user()->hasPermission('poin_view'))
        <li class="nav-item">
          <a href="/poin-siswa" class="nav-link {{ Request::is('poin-siswa*') && request()->query('view') !== 'walikelas' ? 'active' : '' }}">
            <i class="nav-icon fas fa-star text-warning"></i>
            <p>Poin & SP Siswa</p>
          </a>
        </li>
        @endif
      </ul>
    </li>
    @endif

    {{-- Garjas (Disembunyikan) --}}


    <!-- CATEGORY: MENU SISWA -->
    @if(auth()->user()->role == 'siswa')
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #fde047 !important;">Menu Siswa</li>
    
    @php
      $uKelas = (string)(auth()->user()->kelas ?? '');
      $isSiswa9 = preg_match('/^(IX|9)[-\s]?/i', $uKelas) || \App\Models\TkaSiswa::where('nis', auth()->user()->username)->exists();
    @endphp
    @if($isSiswa9)
    <li class="nav-item">
      <a href="/tka" class="nav-link {{ Request::is('tka*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-graduation-cap text-warning"></i>
        <p>Nilai TKA Saya</p>
      </a>
    </li>
    @endif
    <li class="nav-item">
      <a href="/tambahijinsiswa" class="nav-link {{ Request::is('tambahijinsiswa*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-clock text-warning"></i>
        <p>Tambah Izin Saya</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/ijinsiswa" class="nav-link {{ Request::is('ijinsiswa') ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-card text-info"></i>
        <p>Riwayat Izin Saya</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/jadwal" class="nav-link {{ Request::is('jadwal*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-alt text-primary"></i>
        <p>Jadwal Pelajaran Saya</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/history-poin" class="nav-link {{ Request::is('history-poin*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-exclamation-triangle text-danger"></i>
        <p>Poin Pelanggaran Saya</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/absen" class="nav-link {{ Request::is('absen*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-check text-success"></i>
        <p>Absensi Saya</p>
      </a>
    </li>
    @endif


    <!-- CATEGORY: WALI KELAS / KETUA KELAS -->
    @php
      $u = auth()->user();
      $isKetuaKelas = $u->role === 'ketuakelas' || $u->hasRole('ketuakelas') || str_contains((string)$u->additional_roles, 'ketuakelas');
      $isWaliKelas = ($u->hasRole('walikelas') || $u->walikelas_kelas) && $u->role !== 'siswa';
    @endphp
    @if($isWaliKelas || $isKetuaKelas)
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #86efac !important;">
      {{ $isKetuaKelas ? 'Menu Ketua Kelas' : 'Menu Wali Kelas' }}
    </li>

    <li class="nav-item">
      <a href="/jurnalh?view=walikelas" class="nav-link {{ Request::is('jurnalh', 'jurnalh/*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-day text-success"></i>
        <p>Jurnal Harian</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/jurnalbaru" class="nav-link {{ Request::is('jurnalbaru*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-plus-circle text-success"></i>
        <p>Tambah Jurnal</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/edits" class="nav-link {{ Request::is('edits*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-edit text-success"></i>
        <p>Edit Jurnal</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/jurnal?view=walikelas" class="nav-link {{ Request::is('jurnal', 'jurnal/*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-history text-success"></i>
        <p>Riwayat Jurnal</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/absen?view=walikelas" class="nav-link {{ Request::is('absen*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-check text-success"></i>
        <p>Absensi Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/siswa?view=walikelas" class="nav-link {{ Request::is('siswa*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-users text-success"></i>
        <p>Rekap Absensi Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/ijinsiswa?view=walikelas" class="nav-link {{ Request::is('ijinsiswa*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-card text-success"></i>
        <p>Ijin Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/poin-siswa?view=walikelas" class="nav-link {{ Request::is('poin-siswa*') && request()->query('view') === 'walikelas' ? 'active' : '' }}">
        <i class="nav-icon fas fa-star text-success"></i>
        <p>Poin Siswa</p>
      </a>
    </li>
    @if($isWaliKelas && preg_match('/^(IX|9)[-\s]?/i', (string)$u->walikelas_kelas))
    <li class="nav-item">
      <a href="/tka" class="nav-link {{ Request::is('tka*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-graduation-cap text-success"></i>
        <p>Nilai TKA Kelas Saya</p>
      </a>
    </li>
    @endif
    @if($isWaliKelas)
    <li class="nav-item">
      <a href="/rekap-verifikasi" class="nav-link {{ Request::is('rekap-verifikasi*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-check text-success"></i>
        <p>Rekap Verifikasi Pagi</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/rekap-pengisian-jurnal" class="nav-link {{ Request::is('rekap-pengisian-jurnal*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-book-reader text-success"></i>
        <p>Rekap Jurnal Kelas</p>
      </a>
    </li>
    @endif
    @endif


    <!-- CATEGORY: KURIKULUM -->
    @if(auth()->user()->hasRole('kurikulum'))
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #93c5fd !important;">Menu Kurikulum</li>

    <li class="nav-item">
      <a href="/jurnalh?view=kurikulum" class="nav-link {{ Request::is('jurnalh', 'jurnalh/*') && request()->query('view') === 'kurikulum' ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-day text-info"></i>
        <p>Jurnal Harian</p>
      </a>
    </li>
    <!-- Presensi & Izin Guru (Menu Kurikulum - Pengawasan) -->
    @php
      $isPresensiKurikulumActive = Request::is('ijin/live*', 'presensi-guru/live*') 
          || (Request::is('ijin*') && !Request::is('ijinsiswa*') && request()->query('view') === 'kurikulum');
    @endphp
    <li class="nav-item {{ $isPresensiKurikulumActive ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ $isPresensiKurikulumActive ? 'active' : '' }}">
        <i class="nav-icon fas fa-chalkboard-teacher text-warning"></i>
        <p>
          Presensi & Izin Guru
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/ijin/live" class="nav-link {{ Request::is('ijin/live*') || Request::is('presensi-guru/live*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-broadcast-tower text-success"></i>
            <p>Live Monitoring Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/ijin?view=kurikulum" class="nav-link {{ Request::is('ijin*') && request()->query('view') === 'kurikulum' ? 'active' : '' }}">
            <i class="nav-icon fas fa-clipboard-list text-info"></i>
            <p>Kelola Izin Semua Guru</p>
          </a>
        </li>
      </ul>
    </li>
    <li class="nav-item">
      <a href="/ijinsiswa?view=kurikulum" class="nav-link {{ Request::is('ijinsiswa*') && request()->query('view') === 'kurikulum' ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-card text-info"></i>
        <p>Ijin Siswa</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/tka" class="nav-link {{ Request::is('tka*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-graduation-cap text-warning"></i>
        <p>Data TKA Kelas 9</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/perangkat" class="nav-link {{ Request::is('perangkat*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-briefcase text-info"></i>
        <p>Perangkat Pembelajaran</p>
      </a>
    </li>

    <!-- Rekap Jurnal & Susulan -->
    <li class="nav-item {{ Request::is('jrekap*', 'susulan*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('jrekap*', 'susulan*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-clipboard-list text-info"></i>
        <p>
          Rekap & Susulan KBM
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/jrekap" class="nav-link {{ Request::is('jrekap*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-list-alt"></i>
            <p>Rekap Jurnal Kelas</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/susulan" class="nav-link {{ Request::is('susulan*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-history"></i>
            <p>Jurnal Susulan</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/rekap-verifikasi" class="nav-link {{ Request::is('rekap-verifikasi*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-check text-info"></i>
            <p>Rekap Verifikasi Pagi</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/rekap-pengisian-jurnal" class="nav-link {{ Request::is('rekap-pengisian-jurnal*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book-reader text-info"></i>
            <p>Rekap Pengisian Jurnal</p>
          </a>
        </li>
      </ul>
    </li>

    <!-- Data Master -->
    <li class="nav-item {{ Request::is('tahun-ajaran*', 'kelas*', 'mapel*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('tahun-ajaran*', 'kelas*', 'mapel*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-folder text-teal"></i>
        <p>
          Data Master & Lokasi
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/tahun-ajaran" class="nav-link {{ Request::is('tahun-ajaran*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-alt"></i>
            <p>Tahun Ajaran</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/kelas" class="nav-link {{ Request::is('kelas*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-school"></i>
            <p>Data Kelas</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/mapel" class="nav-link {{ Request::is('mapel*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book"></i>
            <p>Data Mapel</p>
          </a>
        </li>
      </ul>
    </li>
    @endif

    <!-- CATEGORY: KASUS & LAPORAN -->
    @if(auth()->user()->hasRole('kesiswaan') || auth()->user()->hasRole('pembina'))
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #f87171 !important;">Kasus & Laporan</li>

    <li class="nav-item {{ Request::is('tambahkasus*', 'lihatkasus*', 'kasus*', 'kategori-poin*', 'history-poin*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('tambahkasus*', 'lihatkasus*', 'kasus*', 'kategori-poin*', 'history-poin*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-gavel text-danger"></i>
        <p>
          Pelanggaran & Poin
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/tambahkasus" class="nav-link {{ Request::is('tambahkasus*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-exclamation-triangle"></i>
            <p>Tambah Kasus</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/history-poin" class="nav-link {{ Request::is('history-poin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-search"></i>
            <p>History Poin</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/kategori-poin" class="nav-link {{ Request::is('kategori-poin*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-list-ul"></i>
            <p>Kategori Poin</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/lihatkasus" class="nav-link {{ Request::is('lihatkasus*') || Request::is('kasus') ? 'active' : '' }}">
            <i class="nav-icon fas fa-folder-open"></i>
            <p>Lihat Kasus</p>
          </a>
        </li>
      </ul>
    </li>
    @endif

    <!-- CATEGORY: PRESENSI WAJAH (SATPAM, KESISWAAN, KURIKULUM, KEPALA, WALIKELAS) -->
    @php
      $pwUser = auth()->user();
      $pwCanKiosk = $pwUser->hasRole('satpam') || $pwUser->hasRole('kesiswaan');
      $pwCanDaftar = ($pwUser->hasRole('kesiswaan') || $pwUser->hasRole('kurikulum') || $pwUser->hasRole('walikelas') || !empty($pwUser->walikelas_kelas)) && $pwUser->role !== 'siswa';
      $pwCanRekap = ($pwUser->hasRole('kesiswaan') || $pwUser->hasRole('kurikulum') || $pwUser->hasRole('kepala') || $pwUser->hasRole('walikelas') || !empty($pwUser->walikelas_kelas)) && $pwUser->role !== 'siswa';
    @endphp
    @if($pwCanKiosk || $pwCanDaftar || $pwCanRekap)
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #34d399 !important;">Presensi Wajah (Satpam)</li>
    <li class="nav-item {{ Request::is('presensi-wajah*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('presensi-wajah*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-camera text-success"></i>
        <p>
          Presensi Wajah
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        @if($pwCanKiosk)
        <li class="nav-item">
          <a href="/presensi-wajah/kiosk" class="nav-link {{ Request::is('presensi-wajah/kiosk*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-video text-success"></i>
            <p>Kamera Pos Satpam</p>
          </a>
        </li>
        @endif
        @if($pwCanDaftar)
        <li class="nav-item">
          <a href="/presensi-wajah/daftar" class="nav-link {{ Request::is('presensi-wajah/daftar*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-id-badge text-info"></i>
            <p>Pendaftaran Wajah</p>
          </a>
        </li>
        @endif
        @if($pwCanRekap)
        <li class="nav-item">
          <a href="/presensi-wajah/rekap" class="nav-link {{ Request::is('presensi-wajah/rekap*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-clipboard-list text-warning"></i>
            <p>Rekap & Pengaturan</p>
          </a>
        </li>
        @endif
      </ul>
    </li>
    @endif

    <!-- CATEGORY: MANAJEMEN SDM (KEPALA SEKOLAH, KURIKULUM, KESISWAAN, GURU/TENDIK) -->
    @if(auth()->user()->hasRole('kepala') || auth()->user()->hasRole('kurikulum') || auth()->user()->hasRole('kesiswaan') || auth()->user()->hasRole('lihat') || auth()->user()->hasRole('tamu'))
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #c084fc !important;">Manajemen SDM</li>
    <li class="nav-item {{ Request::is('sdm*') ? 'menu-open' : '' }}">
      <a href="#" class="nav-link {{ Request::is('sdm*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-users-cog text-info"></i>
        <p>
          Manajemen SDM
          <i class="nav-arrow fas fa-angle-left"></i>
        </p>
      </a>
      <ul class="nav nav-treeview ps-2">
        <li class="nav-item">
          <a href="/sdm" class="nav-link {{ Request::is('sdm') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chart-pie text-info"></i>
            <p>Dashboard Analitik SDM</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/guru" class="nav-link {{ Request::is('sdm/guru*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-chalkboard-teacher"></i>
            <p>Data & Laporan Guru</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tendik" class="nav-link {{ Request::is('sdm/tendik*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-cog"></i>
            <p>Data & Laporan Tendik</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/siswa" class="nav-link {{ Request::is('sdm/siswa*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-user-graduate"></i>
            <p>Demografi Siswa</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tugas-mengajar" class="nav-link {{ Request::is('sdm/tugas-mengajar*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-book-reader"></i>
            <p>Tugas Mengajar (Jadwal)</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/tugas-tambahan" class="nav-link {{ Request::is('sdm/tugas-tambahan*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-award"></i>
            <p>Tugas Tambahan</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="/sdm/cuti" class="nav-link {{ Request::is('sdm/cuti*') ? 'active' : '' }}">
            <i class="nav-icon fas fa-calendar-check text-warning"></i>
            <p>Cuti Pegawai</p>
          </a>
        </li>
      </ul>
    </li>
    @elseif(auth()->user()->hasRole('guru') || auth()->user()->hasRole('tendik'))
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px; color: #c084fc !important;">Manajemen SDM</li>
    <li class="nav-item">
      <a href="/sdm/cuti" class="nav-link {{ Request::is('sdm/cuti*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-calendar-check text-warning"></i>
        <p>Pengajuan Cuti Pegawai</p>
      </a>
    </li>
    @endif
    @endif


    <!-- CATEGORY: AKUN -->
    <li class="nav-header text-uppercase fs-7 text-white-50 px-3 mt-3 mb-1" style="font-size: 11px; letter-spacing: 0.8px;">Akun</li>
    <li class="nav-item">
      <a href="/ganti-password" class="nav-link {{ Request::is('ganti-password*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-key text-warning"></i>
        <p>Ganti Password</p>
      </a>
    </li>
    <li class="nav-item">
      <a href="/logout" class="nav-link text-danger">
        <i class="nav-icon fas fa-sign-out-alt text-danger"></i>
        <p class="fw-bold">LOGOUT</p>
      </a>
    </li>
    
    <!-- Spacer item so LOGOUT is fully visible above mobile bottom navigation bar -->
    <li class="nav-item d-block d-md-none" style="height: 90px; margin-bottom: 90px;"></li>

  </ul>
</nav>
<div class="content-header py-3 px-3 mb-3" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-radius: 16px; border: 1px solid #bbf7d0;">
  <div class="container-fluid">
    <div class="row align-items-center">
      <div class="col-md-7">
        <div class="d-flex align-items-center">
          <div class="me-3 p-3 rounded-4 shadow-sm text-white" style="background: linear-gradient(135deg, #009638, #004d1a);">
            <i class="fas fa-camera fa-lg"></i>
          </div>
          <div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 mb-1 fw-bold" style="font-size: 11px;">
              PRESENSI WAJAH &bull; POS SATPAM
            </span>
            <h3 class="m-0 text-dark fw-bolder" style="font-size: 1.4rem;">{{ $title ?? 'Presensi Wajah Siswa' }}</h3>
            @if(!empty($subtitle))
            <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
            @endif
          </div>
        </div>
      </div>
      <div class="col-md-5 mt-3 mt-md-0 text-md-end">
        <ol class="breadcrumb float-md-end bg-white px-3 py-2 rounded-pill shadow-sm border mb-0">
          <li class="breadcrumb-item"><a href="/dashboard" class="text-decoration-none text-secondary"><i class="fas fa-home me-1"></i> Dashboard</a></li>
          <li class="breadcrumb-item active text-success fw-bold">Presensi Wajah</li>
        </ol>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top border-success-subtle">
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('satpam') || auth()->user()->hasRole('kesiswaan'))
      <a href="/presensi-wajah/kiosk" class="btn btn-sm rounded-pill {{ Request::is('presensi-wajah/kiosk*') ? 'btn-success fw-bold' : 'btn-light border' }}">
        <i class="fas fa-video me-1"></i> Kamera Pos Satpam
      </a>
      @endif
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('kesiswaan') || auth()->user()->hasRole('kurikulum') || auth()->user()->hasRole('walikelas') || !empty(auth()->user()->walikelas_kelas))
      <a href="/presensi-wajah/daftar" class="btn btn-sm rounded-pill {{ Request::is('presensi-wajah/daftar*') ? 'btn-success fw-bold' : 'btn-light border' }}">
        <i class="fas fa-id-badge me-1"></i> Pendaftaran Wajah
      </a>
      @endif
      <a href="/presensi-wajah/rekap" class="btn btn-sm rounded-pill {{ Request::is('presensi-wajah/rekap*') ? 'btn-success fw-bold' : 'btn-light border' }}">
        <i class="fas fa-clipboard-list me-1"></i> Rekap & Pengaturan
      </a>
    </div>
  </div>
</div>

@if(session('sukses'))
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4" role="alert">
  <i class="fas fa-check-circle me-1"></i> {{ session('sukses') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('gagal'))
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4" role="alert">
  <i class="fas fa-exclamation-circle me-1"></i> {{ session('gagal') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

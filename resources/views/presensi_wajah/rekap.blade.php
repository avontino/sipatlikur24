@extends('layouts.master')

@section('content')
<section class="content pt-2">
  <div class="container-fluid">
    @include('presensi_wajah._nav', [
      'title' => 'Rekap & Pengaturan Presensi Wajah',
      'subtitle' => 'Riwayat jam masuk/pulang dari kamera Pos Satpam, export Excel, dan pengaturan batas keterlambatan'
    ])

    {{-- STATISTIK --}}
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3">
            <div class="small text-muted">Total Masuk</div>
            <div class="fs-3 fw-bolder text-primary">{{ $stats['total_masuk'] }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3">
            <div class="small text-muted">Tepat Waktu</div>
            <div class="fs-3 fw-bolder text-success">{{ $stats['tepat_waktu'] }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3">
            <div class="small text-muted">Terlambat</div>
            <div class="fs-3 fw-bolder text-danger">{{ $stats['terlambat'] }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3">
            <div class="small text-muted">Sudah Pulang</div>
            <div class="fs-3 fw-bolder text-info">{{ $stats['total_pulang'] }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="{{ $canEditSettings ? 'col-lg-8' : 'col-12' }}">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <form method="GET" action="/presensi-wajah/rekap" class="d-flex flex-wrap align-items-center gap-2">
              <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm" onchange="this.form.submit()">
              <select name="kelas" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()" {{ $isOnlyWali ? 'disabled' : '' }}>
                @if(!$isOnlyWali)
                  <option value="all" {{ $selectedKelas === 'all' ? 'selected' : '' }}>Semua Kelas</option>
                @endif
                @foreach($kelasOptions as $k)
                  <option value="{{ $k }}" {{ $selectedKelas === $k ? 'selected' : '' }}>{{ $k }}</option>
                @endforeach
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i></button>
            </form>
            <a href="/presensi-wajah/rekap/export?tanggal={{ $tanggal }}&kelas={{ $selectedKelas }}" class="btn btn-success btn-sm fw-bold">
              <i class="fas fa-file-excel me-1"></i> Export Excel
            </a>
          </div>

          <div class="card-body p-3">
            <div class="table-responsive">
              <table id="tableRekapWajah" class="table table-bordered table-striped table-hover align-middle mb-0 w-100">
                <thead class="table-light">
                  <tr>
                    <th class="text-center">No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th class="text-center">Kelas</th>
                    <th class="text-center">Jam Masuk</th>
                    <th class="text-center">Status Masuk</th>
                    <th class="text-center">Jam Pulang</th>
                    <th class="text-center">WA</th>
                    @if($canEditSettings)
                    <th class="text-center" style="width: 110px;">Aksi</th>
                    @endif
                  </tr>
                </thead>
                <tbody>
                  @foreach($logs as $i => $l)
                  @php
                    $waBadge = function($st) {
                      return match($st) {
                        'sent'    => '<span class="badge bg-success text-white">Terkirim</span>',
                        'failed'  => '<span class="badge bg-danger text-white">Gagal</span>',
                        'skipped' => '<span class="badge bg-secondary text-white">Lewati</span>',
                        default   => '<span class="badge bg-warning text-dark">Antre</span>',
                      };
                    };
                  @endphp
                  <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="font-monospace">{{ $l->nis }}</td>
                    <td class="fw-bold">{{ $l->nama }}</td>
                    <td class="text-center"><span class="badge bg-secondary">{{ $l->kelas }}</span></td>
                    <td class="text-center font-monospace">{{ $l->jam_masuk ? substr($l->jam_masuk, 0, 5) : '-' }}</td>
                    <td class="text-center">
                      @if($l->status_masuk === 'Tepat Waktu')
                        <span class="badge bg-success text-white">Tepat Waktu</span>
                      @elseif($l->status_masuk === 'Terlambat')
                        <span class="badge bg-danger text-white">Terlambat</span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td class="text-center font-monospace">{{ $l->jam_pulang ? substr($l->jam_pulang, 0, 5) : '-' }}</td>
                    <td class="text-center small">
                      @if($l->jam_masuk)
                        <div>M: {!! $waBadge($l->wa_status_masuk) !!}</div>
                      @endif
                      @if($l->jam_pulang)
                        <div class="mt-1">P: {!! $waBadge($l->wa_status_pulang) !!}</div>
                      @endif
                    </td>
                    @if($canEditSettings)
                    <td class="text-center">
                      <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" title="Edit Presensi"
                          onclick='openEditRekap(@json($l))'>
                          <i class="fas fa-edit"></i>
                        </button>
                        <form action="/presensi-wajah/rekap/{{ $l->id }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data presensi {{ $l->nama }}?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-outline-danger" title="Hapus Presensi">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                    @endif
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      @if($canEditSettings)
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="fas fa-cog text-primary me-2"></i>Pengaturan Kamera & Jam</h6>
          </div>
          <div class="card-body">
            <form action="/presensi-wajah/settings" method="POST">
              @csrf
              <div class="mb-3">
                <label class="form-label small fw-bold">Jam Batas Tepat Waktu</label>
                <input type="time" name="jam_batas_telat" class="form-control" value="{{ substr($setting->jam_batas_telat, 0, 5) }}" required>
                <div class="form-text small">Lewat jam ini otomatis tercatat <strong>Terlambat</strong>.</div>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold">Jam Mulai Mode Pulang (Otomatis)</label>
                <input type="time" name="jam_mulai_pulang" class="form-control" value="{{ substr($setting->jam_mulai_pulang, 0, 5) }}" required>
                <div class="form-text small">Saat mode Otomatis, mulai jam ini tercatat sebagai <strong>Pulang</strong>.</div>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold">Sensitivitas Kecocokan Wajah (Threshold)</label>
                <input type="number" step="0.05" min="0.30" max="0.80" name="threshold" class="form-control" value="{{ $setting->threshold }}" required>
                <div class="form-text small">Standar: <code>0.50</code>. Makin kecil = makin ketat.</div>
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="suara_aktif" id="suara_aktif" {{ $setting->suara_aktif ? 'checked' : '' }}>
                <label class="form-check-label small fw-bold" for="suara_aktif">Aktifkan Bunyi & Sapaan Suara</label>
              </div>
              <hr class="my-3">
              <h6 class="fw-bold mb-2 text-success"><i class="fab fa-whatsapp me-1"></i> Integrasi WA Fonnte (Anti-Blokir)</h6>

              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="wa_enabled" id="wa_enabled" {{ $setting->wa_enabled ? 'checked' : '' }}>
                <label class="form-check-label small fw-bold" for="wa_enabled">Aktifkan Pengiriman WA Otomatis</label>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-bold mb-1">
                  API Token Fonnte
                  @if(!empty($setting->wa_api_token))
                    <span class="badge bg-success text-white ms-1">Tersimpan</span>
                  @endif
                </label>
                <input type="password" name="wa_api_token" class="form-control form-control-sm" placeholder="{{ !empty($setting->wa_api_token) ? 'Biarkan kosong jika tidak diganti' : 'Paste Token dari dashboard Fonnte' }}">
              </div>

              <div class="d-flex gap-3 mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="wa_kirim_masuk" id="wa_kirim_masuk" {{ ($setting->wa_kirim_masuk ?? true) ? 'checked' : '' }}>
                  <label class="form-check-label small" for="wa_kirim_masuk">Kirim Masuk</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="wa_kirim_pulang" id="wa_kirim_pulang" {{ ($setting->wa_kirim_pulang ?? true) ? 'checked' : '' }}>
                  <label class="form-check-label small" for="wa_kirim_pulang">Kirim Pulang</label>
                </div>
              </div>

              <div class="row g-2 mb-3">
                <div class="col-4">
                  <label class="form-label small fw-bold mb-1">Jeda Min (dtk)</label>
                  <input type="number" name="wa_delay_min" min="2" max="120" class="form-control form-control-sm" value="{{ $setting->wa_delay_min ?? 8 }}">
                </div>
                <div class="col-4">
                  <label class="form-label small fw-bold mb-1">Jeda Max (dtk)</label>
                  <input type="number" name="wa_delay_max" min="2" max="180" class="form-control form-control-sm" value="{{ $setting->wa_delay_max ?? 15 }}">
                </div>
                <div class="col-4">
                  <label class="form-label small fw-bold mb-1">Maks / Batch</label>
                  <input type="number" name="wa_batch_limit" min="1" max="30" class="form-control form-control-sm" value="{{ $setting->wa_batch_limit ?? 5 }}">
                </div>
              </div>

              <button type="submit" class="btn btn-primary fw-bold w-100">
                <i class="fas fa-save me-1"></i> Simpan Pengaturan
              </button>
            </form>

            <hr class="my-3">
            <form action="/presensi-wajah/wa-test" method="POST" class="mb-2">
              @csrf
              <label class="form-label small fw-bold mb-1">Tes Kirim WA (Pastikan Token Aktif)</label>
              <div class="input-group input-group-sm">
                <input type="text" name="test_phone" class="form-control" placeholder="081234567890" required>
                <button type="submit" class="btn btn-success fw-bold"><i class="fab fa-whatsapp me-1"></i> Tes</button>
              </div>
            </form>

            <form action="/presensi-wajah/wa-send-now" method="POST" class="mb-2">
              @csrf
              <button type="submit" class="btn btn-outline-success btn-sm w-100 fw-bold">
                <i class="fas fa-paper-plane me-1"></i> Proses Antrean WA Sekarang
              </button>
            </form>

            <div class="bg-light border rounded p-2 mt-2" style="font-size: 11px;">
              <strong>Cron Job cPanel (tiap 1 menit):</strong>
              <code class="d-block mt-1 text-break">* * * * * cd {{ base_path() }} && php artisan presensi-wajah:send-wa >> /dev/null 2>&1</code>
            </div>
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>
</section>

@if($canEditSettings)
{{-- MODAL EDIT REKAP PRESENSI WAJAH --}}
<div class="modal fade" id="modalEditRekap" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Presensi Wajah</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formEditRekap" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-bold">Siswa</label>
            <input type="text" id="er-nama" class="form-control bg-light fw-bold" readonly>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-bold">Jam Masuk</label>
              <input type="time" name="jam_masuk" id="er-jam-masuk" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Status Masuk</label>
              <select name="status_masuk" id="er-status-masuk" class="form-select">
                <option value="">-- Otomatis dari Jam --</option>
                <option value="Tepat Waktu">Tepat Waktu</option>
                <option value="Terlambat">Terlambat</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Jam Pulang</label>
              <input type="time" name="jam_pulang" id="er-jam-pulang" class="form-control">
            </div>
          </div>
          <div class="form-text small mt-2">Kosongkan jam masuk/pulang jika ingin mengosongkan catatan tersebut.</div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary fw-bold"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif
@endsection

@section('scripts')
<script>
function openEditRekap(l) {
  document.getElementById('formEditRekap').action = '/presensi-wajah/rekap/' + l.id;
  document.getElementById('er-nama').value = l.nama + ' (' + l.kelas + ' - NIS ' + l.nis + ')';
  document.getElementById('er-jam-masuk').value = l.jam_masuk ? l.jam_masuk.substring(0, 5) : '';
  document.getElementById('er-status-masuk').value = l.status_masuk || '';
  document.getElementById('er-jam-pulang').value = l.jam_pulang ? l.jam_pulang.substring(0, 5) : '';
  new bootstrap.Modal(document.getElementById('modalEditRekap')).show();
}

$(document).ready(function() {
  if ($.fn.DataTable) {
    $('#tableRekapWajah').DataTable({
      pageLength: 25,
      lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
      language: {
        search: "Cari:",
        lengthMenu: "Tampilkan _MENU_ data",
        info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ data",
        paginate: { previous: "Sebelumnya", next: "Berikutnya" }
      }
    });
  }
});
</script>
@endsection

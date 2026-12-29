@extends('layouts.master')

@section('content')
<section class="content pt-2">
  <div class="container-fluid">
    @include('presensi_wajah._nav', [
      'title' => 'Pendaftaran Wajah Siswa',
      'subtitle' => 'Daftar sekali berlaku selama 3 tahun (berbasis NIS). Mendukung Webcam langsung & Upload Foto Massal per NIS.'
    ])

    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="p-2 rounded-3 bg-primary bg-opacity-10 text-primary"><i class="fas fa-users fa-lg"></i></div>
            <div>
              <div class="small text-muted">Total Siswa Aktif</div>
              <div class="fs-4 fw-bolder">{{ $totalSiswaAktif }}</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="p-2 rounded-3 bg-success bg-opacity-10 text-success"><i class="fas fa-user-check fa-lg"></i></div>
            <div>
              <div class="small text-muted">Wajah Terdaftar</div>
              <div class="fs-4 fw-bolder text-success">{{ $totalWajahTerdaftar }}</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="p-2 rounded-3 bg-warning bg-opacity-10 text-warning"><i class="fas fa-brain fa-lg"></i></div>
            <div>
              <div class="small text-muted">Status Model AI</div>
              <div class="fw-bold" id="daftar-ai-status">Memuat...</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form method="GET" action="/presensi-wajah/daftar" class="d-flex align-items-center gap-2">
          <label class="small fw-bold text-muted mb-0">Kelas:</label>
          <select name="kelas" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()" {{ $isOnlyWali ? 'disabled' : '' }}>
            @if(!$isOnlyWali)
              <option value="all" {{ $selectedKelas === 'all' ? 'selected' : '' }}>Semua Kelas</option>
            @endif
            @foreach($kelasOptions as $k)
              <option value="{{ $k }}" {{ $selectedKelas === $k ? 'selected' : '' }}>{{ $k }}</option>
            @endforeach
          </select>
        </form>

        <div class="d-flex flex-wrap gap-2">
          <a href="/presensi-wajah/wa-template" class="btn btn-outline-secondary btn-sm fw-bold">
            <i class="fas fa-download me-1"></i> Template No. WA
          </a>
          <button type="button" class="btn btn-outline-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalImportWa">
            <i class="fab fa-whatsapp me-1"></i> Import No. WA Ortu
          </button>
          <button type="button" class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalBulkUpload">
            <i class="fas fa-images me-1"></i> Upload Foto Massal (Nama File = NIS)
          </button>
        </div>
      </div>

      <div class="card-body p-3">
        <div class="table-responsive">
          <table id="tableDaftarWajah" class="table table-bordered table-striped table-hover align-middle mb-0 w-100">
            <thead class="table-light">
              <tr>
                <th class="text-center" style="width: 50px;">No</th>
                <th class="text-center" style="width: 70px;">Foto</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th class="text-center">Kelas</th>
                <th class="text-center">Status Wajah</th>
                <th>No. WA Ortu (Nanti)</th>
                <th class="text-center" style="width: 190px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($siswaList as $i => $s)
              @php $face = $facesMap->get($s->nis); @endphp
              <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">
                  @if($face && $face->face_photo)
                    <img src="{{ asset($face->face_photo) }}" alt="Foto" class="rounded-circle border" style="width: 40px; height: 40px; object-fit: cover;">
                  @else
                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center text-muted" style="width: 40px; height: 40px;">
                      <i class="fas fa-user"></i>
                    </div>
                  @endif
                </td>
                <td class="font-monospace fw-bold">{{ $s->nis }}</td>
                <td class="fw-bold">{{ $s->nama }}</td>
                <td class="text-center"><span class="badge bg-secondary">{{ $s->kelas }}</span></td>
                <td class="text-center" id="status-face-{{ $s->nis }}">
                  @if($face)
                    <span class="badge bg-success"><i class="fas fa-check me-1"></i> Terdaftar</span>
                  @else
                    <span class="badge bg-warning text-dark">Belum</span>
                  @endif
                </td>
                <td class="small font-monospace">
                  {{ $face->no_wa_ortu ?? '-' }}
                  @if($face)
                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-success" title="Edit No. WA Ortu"
                      onclick='openEditWaModal(@json($s->nis), @json($s->nama), @json($face->no_wa_ortu ?? ""))'>
                      <i class="fas fa-edit"></i>
                    </button>
                  @endif
                </td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-primary"
                      onclick='openWebcamModal(@json($s->nis), @json($s->nama), @json($s->kelas), @json($face->no_wa_ortu ?? ""))'>
                      <i class="fas fa-camera me-1"></i> {{ $face ? 'Foto Ulang' : 'Daftar Webcam' }}
                    </button>
                    @if($face)
                    <form action="/presensi-wajah/faces/{{ $face->id }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data wajah {{ $s->nama }}?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger" title="Hapus Wajah">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    </form>
                    @endif
                  </div>
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- MODAL DAFTAR WAJAH VIA WEBCAM --}}
<div class="modal fade" id="modalWebcam" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold" id="modalWebcamTitle"><i class="fas fa-camera me-2"></i>Daftar Wajah via Webcam</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-3">
          <div class="col-md-7">
            <div class="bg-dark rounded-3 overflow-hidden position-relative">
              <video id="enroll-video" autoplay muted playsinline class="w-100" style="min-height: 260px; object-fit: cover;"></video>
              <canvas id="enroll-canvas" class="d-none"></canvas>
            </div>
            <div class="small text-muted mt-2" id="enroll-feedback">
              Pastikan wajah siswa menghadap lurus ke kamera dengan pencahayaan cukup.
            </div>
          </div>
          <div class="col-md-5">
            <input type="hidden" id="enroll-nis">
            <div class="mb-2">
              <label class="small fw-bold text-muted">Nama Siswa</label>
              <div class="fw-bold fs-6" id="enroll-nama">-</div>
            </div>
            <div class="mb-3">
              <label class="small fw-bold text-muted">NIS / Kelas</label>
              <div class="font-monospace" id="enroll-meta">-</div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold">No. WA Orang Tua (Opsional)</label>
              <input type="text" id="enroll-wa" class="form-control form-control-sm" placeholder="Contoh: 081234567890">
              <div class="form-text small">Disimpan untuk integrasi kirim WA otomatis nanti.</div>
            </div>
            <button type="button" id="btn-capture-save" class="btn btn-success fw-bold w-100">
              <i class="fas fa-save me-1"></i> Ambil & Simpan Wajah
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- MODAL IMPORT NO WA ORTU --}}
<div class="modal fade" id="modalImportWa" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold"><i class="fab fa-whatsapp me-2"></i>Import Massal No. WA Orang Tua</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form action="/presensi-wajah/wa-import" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-body p-4">
          <p class="small text-muted">Unduh <a href="/presensi-wajah/wa-template" class="fw-bold">Template No. WA</a>, isi kolom <strong>No WA Ortu</strong> (contoh <code>081234567890</code>), lalu unggah kembali di sini. Nomor akan otomatis dipasangkan ke siswa yang wajahnya sudah terdaftar.</p>
          <input type="file" name="file_excel" class="form-control" accept=".xls,.xlsx" required>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success fw-bold"><i class="fas fa-upload me-1"></i> Mulai Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- MODAL EDIT CEPAT NO WA ORTU --}}
<div class="modal fade" id="modalEditWa" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold"><i class="fab fa-whatsapp me-2"></i>Edit No. WA Orang Tua</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formEditWa" method="POST">
        @csrf
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-bold">Siswa</label>
            <input type="text" id="ew-nama" class="form-control bg-light fw-bold" readonly>
          </div>
          <div class="mb-0">
            <label class="form-label small fw-bold">Nomor WhatsApp Orang Tua</label>
            <input type="text" name="no_wa_ortu" id="ew-wa" class="form-control" placeholder="081234567890">
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success fw-bold"><i class="fas fa-save me-1"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- MODAL UPLOAD FOTO MASSAL --}}
<div class="modal fade" id="modalBulkUpload" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-images me-2"></i>Upload Foto Wajah Massal (Nama File = NIS)</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="alert alert-info small mb-3">
          <i class="fas fa-info-circle me-1"></i>
          Pilih banyak file foto sekaligus (<code>.jpg</code> / <code>.jpeg</code> / <code>.png</code>) dengan nama file berupa <strong>NIS siswa</strong>, contoh: <code>4517.jpg</code>, <code>4518.png</code>. Browser akan membaca pola wajah secara otomatis lalu menyimpannya ke database.
        </div>
        <div class="mb-3">
          <input type="file" id="bulk-files-input" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
        </div>
        <button type="button" id="btn-start-bulk" class="btn btn-success fw-bold">
          <i class="fas fa-cloud-upload-alt me-1"></i> Mulai Proses & Simpan Semua Foto
        </button>
        <div class="mt-3" style="max-height: 250px; overflow-y: auto;" id="bulk-progress-log"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/face-api/face-api.min.js') }}"></script>
<script>
const MODEL_URL = "{{ asset('models/face-api') }}";
const STORE_URL = "{{ route('presensi_wajah.faces.store') }}";
const CSRF_TOKEN = "{{ csrf_token() }}";

let modelsReady = false;
let enrollStream = null;

async function initModels() {
  const el = document.getElementById('daftar-ai-status');
  try {
    el.textContent = 'Memuat model...';
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
      faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
      faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
    ]);
    modelsReady = true;
    el.textContent = 'Siap (Cepat)';
    el.classList.add('text-success');
  } catch (err) {
    el.textContent = 'Gagal memuat AI';
    el.classList.add('text-danger');
    console.error(err);
  }
}

function getDetectorOptions(inputSize = 320) {
  return new faceapi.TinyFaceDetectorOptions({ inputSize: inputSize, scoreThreshold: 0.45 });
}

function openEditWaModal(nis, nama, wa) {
  document.getElementById('formEditWa').action = '/presensi-wajah/wa/' + encodeURIComponent(nis);
  document.getElementById('ew-nama').value = nama + ' (NIS: ' + nis + ')';
  document.getElementById('ew-wa').value = wa || '';
  bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditWa')).show();
}

async function openWebcamModal(nis, nama, kelas, wa) {
  document.getElementById('enroll-nis').value = nis;
  document.getElementById('enroll-nama').textContent = nama;
  document.getElementById('enroll-meta').textContent = `${nis} • Kelas ${kelas}`;
  document.getElementById('enroll-wa').value = wa || '';
  document.getElementById('enroll-feedback').textContent = 'Pastikan wajah menghadap lurus ke kamera.';

  const modalEl = document.getElementById('modalWebcam');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  modal.show();

  try {
    enrollStream = await navigator.mediaDevices.getUserMedia({
      video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
      audio: false
    });
    const video = document.getElementById('enroll-video');
    video.srcObject = enrollStream;
    await video.play();
  } catch (err) {
    document.getElementById('enroll-feedback').innerHTML = `<span class="text-danger">Gagal buka kamera: ${err.message}</span>`;
  }
}

document.getElementById('modalWebcam').addEventListener('hidden.bs.modal', function() {
  if (enrollStream) {
    enrollStream.getTracks().forEach(t => t.stop());
    enrollStream = null;
  }
  document.getElementById('enroll-video').srcObject = null;
});

document.getElementById('btn-capture-save').addEventListener('click', async function() {
  if (!modelsReady) {
    alert('Model AI masih dimuat, silakan tunggu sebentar.');
    return;
  }
  const btn = this;
  const feedback = document.getElementById('enroll-feedback');
  const video = document.getElementById('enroll-video');
  const canvas = document.getElementById('enroll-canvas');
  const nis = document.getElementById('enroll-nis').value;
  const wa = document.getElementById('enroll-wa').value;

  btn.disabled = true;
  feedback.innerHTML = '<span class="text-primary fw-bold"><i class="fas fa-spinner fa-spin me-1"></i> Memindai wajah, mohon tunggu...</span>';

  // Beri jeda 60ms agar UI browser sempat update sebelum proses AI
  await new Promise(r => setTimeout(r, 60));

  try {
    const srcW = video.videoWidth || 640;
    const srcH = video.videoHeight || 480;
    const maxW = 480;
    const scale = Math.min(1, maxW / Math.max(srcW, srcH));
    canvas.width = Math.round(srcW * scale);
    canvas.height = Math.round(srcH * scale);
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const det = await faceapi
      .detectSingleFace(canvas, getDetectorOptions(320))
      .withFaceLandmarks()
      .withFaceDescriptor();

    if (!det) {
      feedback.innerHTML = '<span class="text-danger fw-bold">Wajah tidak terdeteksi! Coba dekatkan wajah & perbaiki pencahayaan.</span>';
      btn.disabled = false;
      return;
    }

    const photoBase64 = canvas.toDataURL('image/jpeg', 0.8);

    const res = await fetch(STORE_URL, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
      body: JSON.stringify({
        nis: nis,
        descriptor: Array.from(det.descriptor),
        photo: photoBase64,
        no_wa_ortu: wa,
      }),
    });
    const json = await res.json();
    if (json.status === 'ok') {
      feedback.innerHTML = `<span class="text-success fw-bold">${json.message}</span>`;
      const badge = document.getElementById('status-face-' + nis);
      if (badge) badge.innerHTML = '<span class="badge bg-success"><i class="fas fa-check me-1"></i> Terdaftar</span>';
      setTimeout(() => {
        bootstrap.Modal.getInstance(document.getElementById('modalWebcam')).hide();
        location.reload();
      }, 700);
    } else {
      feedback.innerHTML = `<span class="text-danger">${json.message || 'Gagal menyimpan'}</span>`;
    }
  } catch (err) {
    feedback.innerHTML = `<span class="text-danger">Error: ${err.message}</span>`;
  } finally {
    btn.disabled = false;
  }
});

// Upload Massal
document.getElementById('btn-start-bulk').addEventListener('click', async function() {
  if (!modelsReady) {
    alert('Model AI belum selesai dimuat, tunggu sebentar.');
    return;
  }
  const input = document.getElementById('bulk-files-input');
  const log = document.getElementById('bulk-progress-log');
  if (!input.files || input.files.length === 0) {
    alert('Pilih minimal 1 file foto terlebih dahulu.');
    return;
  }

  this.disabled = true;
  log.innerHTML = '';

  for (const file of input.files) {
    const nis = file.name.replace(/\.[^/.]+$/, '').trim();
    const row = document.createElement('div');
    row.className = 'small p-2 mb-1 rounded border bg-light';
    row.textContent = `Memproses ${file.name} (NIS: ${nis})...`;
    log.appendChild(row);

    try {
      const img = await faceapi.bufferToImage(file);

      // Kompres ke canvas kecil dulu agar cepat & tidak freeze browser
      const c = document.createElement('canvas');
      const maxDim = 480;
      const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
      c.width = Math.round(img.width * scale);
      c.height = Math.round(img.height * scale);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);

      const det = await faceapi
        .detectSingleFace(c, getDetectorOptions(320))
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (!det) {
        row.className = 'small p-2 mb-1 rounded border bg-danger-subtle text-danger';
        row.textContent = `GAGAL: ${file.name} — wajah tidak terdeteksi.`;
        continue;
      }

      const photoBase64 = c.toDataURL('image/jpeg', 0.8);

      const res = await fetch(STORE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify({
          nis: nis,
          descriptor: Array.from(det.descriptor),
          photo: photoBase64,
        }),
      });
      const json = await res.json();
      if (json.status === 'ok') {
        row.className = 'small p-2 mb-1 rounded border bg-success-subtle text-success';
        row.textContent = `BERHASIL: ${file.name} (NIS ${nis}) tersimpan.`;
      } else {
        row.className = 'small p-2 mb-1 rounded border bg-danger-subtle text-danger';
        row.textContent = `GAGAL: ${file.name} — ${json.message}`;
      }
    } catch (err) {
      row.className = 'small p-2 mb-1 rounded border bg-danger-subtle text-danger';
      row.textContent = `ERROR: ${file.name} — ${err.message}`;
    }
  }

  this.disabled = false;
  const done = document.createElement('div');
  done.className = 'alert alert-success small mt-2 mb-0';
  done.innerHTML = 'Selesai memproses semua file. <a href="javascript:location.reload()" class="fw-bold">Refresh halaman</a> untuk melihat status terbaru.';
  log.appendChild(done);
});

$(document).ready(function() {
  initModels();
  if ($.fn.DataTable) {
    $('#tableDaftarWajah').DataTable({
      pageLength: 25,
      lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
      language: {
        search: "Cari:",
        lengthMenu: "Tampilkan _MENU_ data",
        info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ siswa",
        paginate: { previous: "Sebelumnya", next: "Berikutnya" }
      }
    });
  }
});
</script>
@endsection

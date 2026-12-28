@extends('layouts.master')

@section('content')
<section class="content pt-2">
  <div class="container-fluid">
    @include('presensi_wajah._nav', [
      'title' => 'Kamera Presensi Wajah (Pos Satpam)',
      'subtitle' => 'Deteksi banyak wajah sekaligus secara real-time (anti-dobel 1x Masuk & 1x Pulang per hari)'
    ])

    {{-- STATISTIK HARI INI --}}
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #eff6ff; color: #1d4ed8;"><i class="fas fa-sign-in-alt fa-lg"></i></div>
            <div>
              <div class="small text-muted">Masuk Hari Ini</div>
              <div class="fs-4 fw-bolder text-dark" id="stat-masuk">{{ $stats['total_masuk'] }}</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #dcfce7; color: #15803d;"><i class="fas fa-check-circle fa-lg"></i></div>
            <div>
              <div class="small text-muted">Tepat Waktu</div>
              <div class="fs-4 fw-bolder text-success" id="stat-tepat">{{ $stats['tepat_waktu'] }}</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fee2e2; color: #b91c1c;"><i class="fas fa-clock fa-lg"></i></div>
            <div>
              <div class="small text-muted">Terlambat</div>
              <div class="fs-4 fw-bolder text-danger" id="stat-telat">{{ $stats['terlambat'] }}</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #e0f2fe; color: #0369a1;"><i class="fas fa-sign-out-alt fa-lg"></i></div>
            <div>
              <div class="small text-muted">Pulang Hari Ini</div>
              <div class="fs-4 fw-bolder text-info" id="stat-pulang">{{ $stats['total_pulang'] }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3">
      {{-- PANEL KAMERA --}}
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
          <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-secondary" id="kiosk-status-badge">Menyiapkan Model AI...</span>
              <span class="small text-muted" id="kiosk-face-count">{{ $totalFaces }} wajah terdaftar</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <select id="kiosk-mode" class="form-select form-select-sm fw-bold" style="width: auto;">
                <option value="auto">Mode: Otomatis (Masuk &lt; {{ substr($setting->jam_mulai_pulang, 0, 5) }} / Pulang)</option>
                <option value="masuk">Paksa: Presensi Masuk</option>
                <option value="pulang">Paksa: Presensi Pulang</option>
              </select>
              <button type="button" id="btn-toggle-cam" class="btn btn-sm btn-success fw-bold" disabled>
                <i class="fas fa-play me-1"></i> Mulai Kamera
              </button>
              <button type="button" id="btn-reload-faces" class="btn btn-sm btn-outline-primary" title="Muat ulang data wajah terbaru">
                <i class="fas fa-sync-alt"></i>
              </button>
            </div>
          </div>

          <div class="card-body p-2 bg-dark position-relative" style="min-height: 420px;">
            <div class="position-relative w-100 d-flex justify-content-center align-items-center" id="video-wrapper">
              <video id="kiosk-video" autoplay muted playsinline class="w-100 rounded-3" style="max-height: 540px; object-fit: cover; background: #0f172a;"></video>
              <canvas id="kiosk-overlay" class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none;"></canvas>
            </div>

            <div id="kiosk-alert-overlay" class="position-absolute bottom-0 start-0 end-0 p-3" style="pointer-events: none;"></div>
          </div>

          <div class="card-footer bg-light small d-flex flex-wrap justify-content-between gap-2">
            <div>
              <i class="fas fa-clock text-primary me-1"></i>
              Batas Tepat Waktu: <strong>{{ substr($setting->jam_batas_telat, 0, 5) }}</strong> &bull;
              Mulai Pulang: <strong>{{ substr($setting->jam_mulai_pulang, 0, 5) }}</strong> &bull;
              Threshold: <strong>{{ $setting->threshold }}</strong>
            </div>
            <div id="live-clock" class="fw-bold font-monospace text-dark">--:--:-- WIB</div>
          </div>
        </div>
      </div>

      {{-- PANEL LOG PRESENSI LIVE --}}
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="fas fa-stream text-success me-2"></i>Log Terdeteksi Hari Ini</h6>
            <span class="badge bg-success-subtle text-success">Live</span>
          </div>
          <div class="card-body p-2" style="max-height: 540px; overflow-y: auto;" id="kiosk-log-list">
            @forelse($recentLogs as $log)
            <div class="p-2 mb-2 rounded-3 border bg-light d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-bold text-dark small">{{ $log->nama }}</div>
                <div class="text-muted" style="font-size: 11px;">
                  {{ $log->kelas }} &bull; NIS {{ $log->nis }}
                </div>
              </div>
              <div class="text-end">
                @if($log->jam_pulang)
                  <span class="badge text-white" style="background: #0284c7;">Pulang {{ substr($log->jam_pulang, 0, 5) }}</span>
                @elseif($log->status_masuk === 'Terlambat')
                  <span class="badge bg-danger text-white">Telat {{ substr($log->jam_masuk, 0, 5) }}</span>
                @else
                  <span class="badge bg-success text-white">Masuk {{ substr($log->jam_masuk, 0, 5) }}</span>
                @endif
              </div>
            </div>
            @empty
            <div class="text-center py-5 text-muted small" id="empty-log-placeholder">
              <i class="fas fa-user-check fa-2x mb-2 opacity-50 d-block"></i>
              Belum ada siswa terekam hari ini.
            </div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@section('scripts')
<script src="{{ asset('js/face-api/face-api.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', async function() {
  const MODEL_URL = "{{ asset('models/face-api') }}";
  const DESCRIPTORS_URL = "{{ route('presensi_wajah.descriptors') }}";
  const RECORD_URL = "{{ route('presensi_wajah.record') }}";
  const CSRF_TOKEN = "{{ csrf_token() }}";
  const THRESHOLD = {{ (float) $setting->threshold }};
  const SUARA_AKTIF = {{ $setting->suara_aktif ? 'true' : 'false' }};

  const video = document.getElementById('kiosk-video');
  const overlay = document.getElementById('kiosk-overlay');
  const statusBadge = document.getElementById('kiosk-status-badge');
  const faceCountEl = document.getElementById('kiosk-face-count');
  const btnToggle = document.getElementById('btn-toggle-cam');
  const btnReload = document.getElementById('btn-reload-faces');
  const modeSelect = document.getElementById('kiosk-mode');
  const logList = document.getElementById('kiosk-log-list');
  const alertOverlay = document.getElementById('kiosk-alert-overlay');

  let faceMatcher = null;
  let stream = null;
  let detectTimer = null;
  let isDetecting = false;
  const studentMeta = {};
  const cooldownMap = {}; // nis => timestamp ms

  // Jam live
  setInterval(() => {
    const now = new Date();
    document.getElementById('live-clock').textContent =
      now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
  }, 1000);

  function setStatus(text, colorClass) {
    statusBadge.className = 'badge ' + colorClass;
    statusBadge.textContent = text;
  }

  function showToastBanner(text, type = 'success') {
    const cls = type === 'success' ? 'bg-success text-white' : (type === 'warning' ? 'bg-warning text-dark' : 'text-white');
    const styleBg = type === 'info' ? 'background: #0284c7;' : '';
    const div = document.createElement('div');
    div.className = `badge ${cls} d-block w-100 text-start p-3 mb-2 shadow rounded-3 fs-6`;
    div.style.cssText = `white-space: normal; ${styleBg}`;
    div.innerHTML = `<i class="fas fa-check-circle me-2"></i>${text}`;
    alertOverlay.prepend(div);
    setTimeout(() => div.remove(), 3500);
  }

  function speak(text) {
    if (!SUARA_AKTIF) return;
    try {
      // Beep singkat Web Audio
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(880, ctx.currentTime);
      osc.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.12);
    } catch (e) {}

    if ('speechSynthesis' in window) {
      try {
        window.speechSynthesis.cancel();
        const utt = new SpeechSynthesisUtterance(text);
        utt.lang = 'id-ID';
        utt.rate = 1.05;
        window.speechSynthesis.speak(utt);
      } catch (e) {}
    }
  }

  function prependLog(data) {
    const empty = document.getElementById('empty-log-placeholder');
    if (empty) empty.remove();

    let badge = `<span class="badge bg-success text-white">Masuk ${data.jam}</span>`;
    if (data.status === 'recorded_pulang') {
      badge = `<span class="badge text-white" style="background: #0284c7;">Pulang ${data.jam}</span>`;
    } else if (data.status_label === 'Terlambat') {
      badge = `<span class="badge bg-danger text-white">Telat ${data.jam}</span>`;
    }

    const row = document.createElement('div');
    row.className = 'p-2 mb-2 rounded-3 border bg-white shadow-sm d-flex justify-content-between align-items-center';
    row.innerHTML = `
      <div>
        <div class="fw-bold text-dark small">${data.nama}</div>
        <div class="text-muted" style="font-size: 11px;">${data.kelas} &bull; NIS ${data.nis}</div>
      </div>
      <div class="text-end">${badge}</div>
    `;
    logList.prepend(row);
  }

  function updateStats(stats) {
    if (!stats) return;
    document.getElementById('stat-masuk').textContent = stats.total_masuk;
    document.getElementById('stat-tepat').textContent = stats.tepat_waktu;
    document.getElementById('stat-telat').textContent = stats.terlambat;
    document.getElementById('stat-pulang').textContent = stats.total_pulang;
  }

  async function loadFaces() {
    setStatus('Memuat data wajah...', 'bg-warning text-dark');
    const res = await fetch(DESCRIPTORS_URL, { headers: { 'Accept': 'application/json' } });
    const json = await res.json();
    const list = json.data || [];
    faceCountEl.textContent = `${list.length} wajah terdaftar`;

    if (list.length === 0) {
      faceMatcher = null;
      setStatus('Belum ada wajah terdaftar', 'bg-danger');
      return;
    }

    const labeled = list.map(item => {
      studentMeta[item.nis] = { nama: item.nama, kelas: item.kelas };
      return new faceapi.LabeledFaceDescriptors(item.nis, [new Float32Array(item.descriptor)]);
    });
    faceMatcher = new faceapi.FaceMatcher(labeled, THRESHOLD);
    setStatus('Siap Digunakan', 'bg-success');
  }

  async function recordAttendance(nis) {
    const nowMs = Date.now();
    // Cooldown 15 detik di browser agar tidak spam request
    if (cooldownMap[nis] && (nowMs - cooldownMap[nis]) < 15000) {
      return;
    }
    cooldownMap[nis] = nowMs;

    try {
      const res = await fetch(RECORD_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify({
          nis: nis,
          mode: modeSelect.value,
        }),
      });
      const data = await res.json();
      if (data.status === 'recorded_masuk' || data.status === 'recorded_pulang') {
        prependLog(data);
        updateStats(data.stats);
        const type = data.status_label === 'Terlambat' ? 'warning' : 'success';
        showToastBanner(data.message, type);
        speak(data.mode === 'pulang' ? `Hati-hati di jalan, ${data.nama}` : `Terima kasih, ${data.nama}`);
      } else if (data.status === 'already_masuk' || data.status === 'already_pulang') {
        // Cooldown diperpanjang 60 detik untuk yang sudah absen
        cooldownMap[nis] = Date.now() + 45000;
        showToastBanner(data.message, 'info');
      }
    } catch (err) {
      console.error('Gagal merekam presensi:', err);
    }
  }

  const workCanvas = document.createElement('canvas');

  async function runDetection() {
    if (!stream || isDetecting || video.readyState < 2) {
      if (stream) detectTimer = setTimeout(runDetection, 350);
      return;
    }
    isDetecting = true;

    try {
      const displaySize = { width: video.clientWidth, height: video.clientHeight };
      if (overlay.width !== displaySize.width || overlay.height !== displaySize.height) {
        faceapi.matchDimensions(overlay, displaySize);
      }

      // Resize ke canvas kecil dulu agar ringan & tidak membuat browser hang
      const srcW = video.videoWidth || 640;
      const srcH = video.videoHeight || 480;
      const maxW = 480;
      const scale = Math.min(1, maxW / Math.max(srcW, srcH));
      workCanvas.width = Math.round(srcW * scale);
      workCanvas.height = Math.round(srcH * scale);
      workCanvas.getContext('2d').drawImage(video, 0, 0, workCanvas.width, workCanvas.height);

      const detections = await faceapi
        .detectAllFaces(workCanvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.4 }))
        .withFaceLandmarks()
        .withFaceDescriptors();

      // Skala ulang bounding box dari workCanvas ke ukuran tampilan video
      const scaleX = displaySize.width / workCanvas.width;
      const scaleY = displaySize.height / workCanvas.height;
      const ctx = overlay.getContext('2d');
      ctx.clearRect(0, 0, overlay.width, overlay.height);

      detections.forEach(det => {
        const b = det.detection.box;
        const scaledBox = {
          x: b.x * scaleX,
          y: b.y * scaleY,
          width: b.width * scaleX,
          height: b.height * scaleY,
        };
        if (!faceMatcher) {
          new faceapi.draw.DrawBox(scaledBox, { label: 'Wajah Terdeteksi', boxColor: '#f59e0b' }).draw(overlay);
          return;
        }
        const match = faceMatcher.findBestMatch(det.descriptor);
        if (match.label === 'unknown') {
          new faceapi.draw.DrawBox(scaledBox, { label: `Tidak Dikenal (${match.distance.toFixed(2)})`, boxColor: '#ef4444' }).draw(overlay);
        } else {
          const meta = studentMeta[match.label] || { nama: match.label, kelas: '' };
          const label = `${meta.nama} (${meta.kelas})`;
          new faceapi.draw.DrawBox(scaledBox, { label: label, boxColor: '#22c55e' }).draw(overlay);
          recordAttendance(match.label);
        }
      });

      if (detections.length > 0) {
        setStatus(`Kamera Aktif • ${detections.length} wajah terdeteksi`, 'bg-success');
      } else {
        setStatus('Kamera Aktif • Mencari wajah...', 'bg-success');
      }
    } catch (err) {
      console.error('Detection error:', err);
      setStatus('Error deteksi: ' + err.message, 'bg-danger');
    } finally {
      isDetecting = false;
      if (stream) {
        detectTimer = setTimeout(runDetection, 350);
      }
    }
  }

  async function startCamera() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
        audio: false
      });
      video.srcObject = stream;
      await video.play();
      btnToggle.innerHTML = '<i class="fas fa-stop me-1"></i> Stop Kamera';
      btnToggle.classList.remove('btn-success');
      btnToggle.classList.add('btn-danger');
      setStatus('Kamera Aktif • Mendeteksi...', 'bg-success');
      detectTimer = setTimeout(runDetection, 350);
    } catch (err) {
      alert('Gagal mengakses webcam: ' + err.message + '\nPastikan halaman dibuka lewat HTTPS atau localhost dan izin kamera diaktifkan.');
    }
  }

  function stopCamera() {
    if (detectTimer) clearTimeout(detectTimer);
    detectTimer = null;
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    video.srcObject = null;
    const ctx = overlay.getContext('2d');
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    btnToggle.innerHTML = '<i class="fas fa-play me-1"></i> Mulai Kamera';
    btnToggle.classList.remove('btn-danger');
    btnToggle.classList.add('btn-success');
    setStatus('Kamera Berhenti', 'bg-secondary');
  }

  btnToggle.addEventListener('click', () => {
    if (stream) stopCamera();
    else startCamera();
  });

  btnReload.addEventListener('click', loadFaces);

  try {
    setStatus('Memuat AI Ringan...', 'bg-warning text-dark');
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
      faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
      faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
    ]);
    await loadFaces();
    btnToggle.disabled = false;
  } catch (err) {
    console.error(err);
    setStatus('Gagal memuat model AI', 'bg-danger');
    alert('Gagal memuat model face-api.js: ' + err.message);
  }
});
</script>
@endsection

<?php
use App\Core\Csrf;
$pageTitle = 'Trạm chấm công';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">CHẤM CÔNG TRỰC TUYẾN</div>
    <h1>Trạm Check-in / Check-out</h1>
    <p class="muted">Cơ sở: <strong><?= htmlspecialchars($employee['branch_name']) ?></strong> · Thời gian hệ thống máy chủ là căn cứ chính thức.</p>
  </div>
  <div style="text-align:right;">
    <div class="muted" style="font-size:12px;">Giờ máy chủ (<?= date('d/m/Y') ?>)</div>
    <div class="clock-big" id="liveServerClock" data-ts="<?= time() ?>"><?= date('H:i:s') ?></div>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Thực hiện chấm công</h2>
    <div style="margin-bottom:16px;">
      <?php if ($openAttendance): ?>
        <div class="notice warning" style="margin-bottom:0;">
          Đang mở phiên làm việc từ <strong><?= htmlspecialchars($openAttendance['check_in_at']) ?></strong> (Phương thức: <?= strtoupper((string)$openAttendance['check_in_method']) ?>). Hãy chọn phương thức để <strong>Check-out</strong>.
        </div>
      <?php else: ?>
        <div class="notice success" style="margin-bottom:0;">
          Bạn chưa có phiên làm việc mở. Hãy chọn phương thức để <strong>Check-in</strong>.
        </div>
      <?php endif; ?>
    </div>

    <form method="post" action="/attendance/punch" enctype="multipart/form-data" id="punchForm">
      <?= Csrf::field() ?>
      <input type="hidden" name="event_type" value="<?= $openAttendance ? 'check_out' : 'check_in' ?>">
      <input type="hidden" name="method" id="selectedMethod" value="manual">
      <input type="hidden" name="latitude" id="gpsLat">
      <input type="hidden" name="longitude" id="gpsLng">
      <input type="hidden" name="accuracy_m" id="gpsAcc">
      <input type="hidden" name="photo_data" id="photoDataInput">

      <div class="method-cards">
        <?php if ((int)($employee['allow_manual_checkin'] ?? 1) === 1): ?>
        <button type="button" class="method-card active" data-method="manual">
          <strong>1. Thủ công</strong>
          <div class="muted" style="font-size:12px;">Bấm nút ghi nhận theo giờ máy chủ</div>
        </button>
        <?php endif; ?>

        <?php if ((int)($employee['allow_photo_checkin'] ?? 1) === 1): ?>
        <button type="button" class="method-card" data-method="photo">
          <strong>2. Chụp ảnh</strong>
          <div class="muted" style="font-size:12px;">Bắt buộc có ảnh cả Check-in &amp; Check-out</div>
        </button>
        <?php endif; ?>

        <?php if ((int)($employee['allow_gps_checkin'] ?? 1) === 1): ?>
        <button type="button" class="method-card" data-method="gps">
          <strong>3. GPS (50m)</strong>
          <div class="muted" style="font-size:12px;">Đối chiếu tọa độ cơ sở bán kính <?= (int)($employee['gps_radius_m'] ?? 50) ?>m</div>
        </button>
        <?php endif; ?>
      </div>

      <div id="panelManual" style="margin-bottom:16px;">
        <p class="muted">Hệ thống sẽ lưu thời điểm máy chủ hiện tại và thiết bị trình duyệt vào nhật ký sự kiện bất biến.</p>
      </div>

      <div id="panelPhoto" style="display:none;margin-bottom:16px;">
        <div style="display:grid;gap:10px;">
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" id="btnStartCam">Bật Camera</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnSnapCam" disabled>Chụp ảnh</button>
          </div>
          <video id="camVideo" class="cam-preview" autoplay playsinline style="display:none;"></video>
          <canvas id="camCanvas" style="display:none;"></canvas>
          <img id="camPreviewImg" class="cam-snap" style="display:none;" alt="Ảnh chấm công">
          <div class="form-group">
            <label>Hoặc chọn file ảnh từ thiết bị (JPG/PNG/WEBP, tối đa 5MB)</label>
            <input type="file" name="photo_file" id="photoFileInput" accept="image/jpeg,image/png,image/webp">
          </div>
        </div>
      </div>

      <div id="panelGps" style="display:none;margin-bottom:16px;">
        <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap;">
          <button type="button" class="btn btn-outline btn-sm" id="btnGetGps">Lấy vị trí GPS hiện tại</button>
          <span id="gpsStatusText" class="muted" style="font-size:12px;">Chưa lấy tọa độ</span>
        </div>
        <div style="font-size:12px;background:#F8FAFC;padding:10px;border-radius:8px;border:1px solid var(--border);">
          <strong>Điểm GPS hợp lệ tại cơ sở:</strong>
          <ul style="margin:6px 0 0;padding-left:18px;">
            <?php if ($workLocations): foreach ($workLocations as $wl): ?>
              <li><?= htmlspecialchars($wl['name']) ?>: <code><?= $wl['latitude'] ?>, <?= $wl['longitude'] ?></code> (Bán kính <?= (int)$wl['radius_m'] ?>m)</li>
            <?php endforeach; elseif ($employee['branch_lat']): ?>
              <li><?= htmlspecialchars($employee['branch_name']) ?>: <code><?= $employee['branch_lat'] ?>, <?= $employee['branch_lng'] ?></code> (Bán kính <?= (int)$employee['gps_radius_m'] ?>m)</li>
            <?php else: ?>
              <li class="muted">Cơ sở chưa cấu hình tọa độ GPS.</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>

      <button type="submit" class="btn <?= $openAttendance ? 'btn-danger' : 'btn-success' ?>" style="width:100%;padding:13px;font-size:15px;">
        <?= $openAttendance ? 'Xác nhận CHECK-OUT' : 'Xác nhận CHECK-IN' ?>
      </button>
    </form>
  </div>

  <div>
    <div class="panel">
      <h2>Lịch ca hôm nay</h2>
      <?php if ($todaySchedules): ?>
        <table>
          <thead><tr><th>Ca</th><th>Giờ bắt đầu</th><th>Giờ kết thúc</th><th>Ân hạn</th></tr></thead>
          <tbody>
          <?php foreach ($todaySchedules as $ts): ?>
            <tr>
              <td><strong><?= htmlspecialchars($ts['shift_name']) ?></strong></td>
              <td><?= htmlspecialchars($ts['scheduled_start']) ?></td>
              <td><?= htmlspecialchars($ts['scheduled_end']) ?></td>
              <td><?= (int)$ts['late_grace_minutes'] ?> phút</td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p class="muted">Hôm nay chưa có lịch phân ca cố định.</p>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Sự kiện chấm công hôm nay (Bất biến)</h2>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Sự kiện</th><th>Thời gian</th><th>Phương thức</th><th>Chi tiết / Ảnh</th></tr></thead>
          <tbody>
          <?php foreach ($todayEvents as $ev): ?>
            <tr>
              <td><span class="badge <?= $ev['event_type'] === 'check_in' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($ev['event_type']) ?></span></td>
              <td><?= htmlspecialchars($ev['occurred_at']) ?></td>
              <td><?= strtoupper($ev['method']) ?></td>
              <td>
                <?php if ($ev['photo_path']): ?>
                  <a href="/attendance/photo?path=<?= urlencode($ev['photo_path']) ?>" target="_blank">Xem ảnh</a>
                <?php elseif ($ev['distance_m'] !== null): ?>
                  Cách <?= htmlspecialchars((string)$ev['distance_m']) ?>m
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$todayEvents): ?><tr><td colspan="4" class="empty">Chưa có sự kiện nào hôm nay.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const methodInput = document.getElementById('selectedMethod');
  const panels = { manual: 'panelManual', photo: 'panelPhoto', gps: 'panelGps' };
  document.querySelectorAll('.method-card').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.method-card').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const m = btn.getAttribute('data-method');
      methodInput.value = m;
      Object.entries(panels).forEach(([k, id]) => {
        const el = document.getElementById(id);
        if (el) el.style.display = k === m ? 'block' : 'none';
      });
    });
  });

  // Camera capture
  const btnStart = document.getElementById('btnStartCam');
  const btnSnap = document.getElementById('btnSnapCam');
  const video = document.getElementById('camVideo');
  const canvas = document.getElementById('camCanvas');
  const preview = document.getElementById('camPreviewImg');
  const photoDataInput = document.getElementById('photoDataInput');
  let stream = null;

  if (btnStart && navigator.mediaDevices) {
    btnStart.addEventListener('click', async () => {
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        video.srcObject = stream;
        video.style.display = 'block';
        btnSnap.disabled = false;
      } catch (err) {
        alert('Không thể mở camera (' + err.message + '). Bạn có thể tải ảnh từ thiết bị.');
      }
    });
    btnSnap.addEventListener('click', () => {
      if (!video.videoWidth) return;
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      canvas.getContext('2d').drawImage(video, 0, 0);
      const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
      photoDataInput.value = dataUrl;
      preview.src = dataUrl;
      preview.style.display = 'block';
    });
  }

  // GPS lookup
  const btnGps = document.getElementById('btnGetGps');
  const gpsStatus = document.getElementById('gpsStatusText');
  if (btnGps) {
    btnGps.addEventListener('click', () => {
      if (!navigator.geolocation) {
        gpsStatus.textContent = 'Trình duyệt không hỗ trợ GPS.';
        return;
      }
      gpsStatus.textContent = 'Đang xác định tọa độ...';
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          document.getElementById('gpsLat').value = pos.coords.latitude.toFixed(7);
          document.getElementById('gpsLng').value = pos.coords.longitude.toFixed(7);
          document.getElementById('gpsAcc').value = pos.coords.accuracy.toFixed(1);
          gpsStatus.innerHTML = `<span class="badge badge-success">${pos.coords.latitude.toFixed(6)}, ${pos.coords.longitude.toFixed(6)} (±${Math.round(pos.coords.accuracy)}m)</span>`;
        },
        (err) => {
          gpsStatus.innerHTML = `<span class="badge badge-danger">Lỗi GPS: ${err.message}</span>`;
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
      );
    });
  }
});
</script>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

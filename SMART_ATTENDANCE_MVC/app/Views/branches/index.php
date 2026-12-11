<?php
use App\Core\Csrf;
$pageTitle = 'Quản lý Cơ sở & GPS';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">TỔ CHỨC</div>
    <h1>Cơ sở &amp; Cấu hình GPS Geofence (50m)</h1>
    <p class="muted">Thiết lập tọa độ vị trí, bán kính chấm công GPS và phương thức chấm công cho từng cơ sở.</p>
  </div>
</div>

<div class="panel">
  <h2>Thêm cơ sở mới</h2>
  <form method="post" action="/branches" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Tên cơ sở *</label><input type="text" name="name" required placeholder="Chi nhánh Quận 3"></div>
    <div class="form-group"><label>Mã cơ sở *</label><input type="text" name="code" required pattern="[A-Za-z0-9_-]{2,30}" placeholder="HCM-Q3"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone"></div>
    <div class="form-group"><label>Vĩ độ (Latitude)</label><input type="number" step="0.0000001" name="latitude" placeholder="10.7768890"></div>
    <div class="form-group"><label>Kinh độ (Longitude)</label><input type="number" step="0.0000001" name="longitude" placeholder="106.7008060"></div>
    <div class="form-group"><label>Bán kính GPS (m)</label><input type="number" name="gps_radius_m" value="50" min="10"></div>
    <div class="form-group full"><label>Địa chỉ</label><input type="text" name="address" placeholder="Số nhà, đường, quận/huyện..."></div>
    <div class="form-group full"><div><button class="btn btn-primary" type="submit">+ Tạo cơ sở</button></div></div>
  </form>
</div>

<?php foreach ($branches as $b): ?>
<div class="panel">
  <div class="table-toolbar">
    <div>
      <h2 style="margin:0;"><?= htmlspecialchars($b['name']) ?> <span class="badge"><?= htmlspecialchars($b['code']) ?></span></h2>
      <small class="muted"><?= (int)$b['active_employees'] ?> nhân viên đang làm việc</small>
    </div>
    <span class="badge <?= $b['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($b['status']) ?></span>
  </div>
  <form method="post" action="/branches/update" class="form-grid">
    <?= Csrf::field() ?>
    <input type="hidden" name="branch_id" value="<?= (int)$b['id'] ?>">
    <div class="form-group"><label>Tên cơ sở</label><input type="text" name="name" required value="<?= htmlspecialchars($b['name']) ?>"></div>
    <div class="form-group"><label>Địa chỉ</label><input type="text" name="address" value="<?= htmlspecialchars($b['address'] ?? '') ?>"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone" value="<?= htmlspecialchars($b['phone'] ?? '') ?>"></div>
    <div class="form-group"><label>Latitude</label><input type="number" step="0.0000001" name="latitude" value="<?= htmlspecialchars((string)($b['latitude'] ?? '')) ?>"></div>
    <div class="form-group"><label>Longitude</label><input type="number" step="0.0000001" name="longitude" value="<?= htmlspecialchars((string)($b['longitude'] ?? '')) ?>"></div>
    <div class="form-group"><label>Bán kính GPS (m)</label><input type="number" name="gps_radius_m" value="<?= (int)$b['gps_radius_m'] ?>" min="10"></div>
    <div class="form-group"><label>Độ sai số GPS tối đa (m)</label><input type="number" name="max_gps_accuracy_m" value="<?= (int)($b['max_gps_accuracy_m'] ?? 150) ?>" min="20"></div>
    <div class="form-group">
      <label>Trạng thái</label>
      <select name="status">
        <option value="active" <?= $b['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $b['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <div class="form-group full" style="display:flex;flex-direction:row;flex-wrap:wrap;gap:16px;padding-top:6px;">
      <label class="checkbox-inline"><input type="checkbox" name="allow_manual_checkin" <?= ($b['allow_manual_checkin'] ?? 1) ? 'checked' : '' ?>> Cho phép bấm nút thủ công</label>
      <label class="checkbox-inline"><input type="checkbox" name="allow_photo_checkin" <?= ($b['allow_photo_checkin'] ?? 1) ? 'checked' : '' ?>> Cho phép chụp ảnh</label>
      <label class="checkbox-inline"><input type="checkbox" name="allow_gps_checkin" <?= ($b['allow_gps_checkin'] ?? 1) ? 'checked' : '' ?>> Cho phép GPS</label>
      <label class="checkbox-inline"><input type="checkbox" name="allow_unscheduled_checkin" <?= ($b['allow_unscheduled_checkin'] ?? 1) ? 'checked' : '' ?>> Cho phép chấm công ngoài lịch</label>
      <label class="checkbox-inline"><input type="checkbox" name="require_checkout_photo" <?= ($b['require_checkout_photo'] ?? 1) ? 'checked' : '' ?>> Bắt buộc ảnh khi Check-out (Photo)</label>
    </div>
    <div class="form-group full"><div><button class="btn btn-primary btn-sm" type="submit">Lưu cấu hình cơ sở</button></div></div>
  </form>
</div>
<?php endforeach; ?>

<div class="panel">
  <h2>Điểm chấm công GPS mở rộng (Work Locations)</h2>
  <form method="post" action="/branches/locations" class="form-grid" style="margin-bottom:18px;">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label>Cơ sở *</label>
      <select name="branch_id" required>
        <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Tên địa điểm *</label><input type="text" name="name" required placeholder="Kho hàng số 2"></div>
    <div class="form-group"><label>Latitude *</label><input type="number" step="0.0000001" name="latitude" required></div>
    <div class="form-group"><label>Longitude *</label><input type="number" step="0.0000001" name="longitude" required></div>
    <div class="form-group"><label>Bán kính (m)</label><input type="number" name="radius_m" value="50" min="10"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-outline" type="submit">+ Thêm điểm GPS</button></div>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Cơ sở</th><th>Tên điểm GPS</th><th>Tọa độ</th><th>Bán kính</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($locations as $loc): ?>
        <tr>
          <td><?= htmlspecialchars($loc['branch_name']) ?></td>
          <td><strong><?= htmlspecialchars($loc['name']) ?></strong></td>
          <td><code><?= htmlspecialchars($loc['latitude'] . ', ' . $loc['longitude']) ?></code></td>
          <td><?= (int)$loc['radius_m'] ?> m</td>
          <td><span class="badge badge-success"><?= htmlspecialchars($loc['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

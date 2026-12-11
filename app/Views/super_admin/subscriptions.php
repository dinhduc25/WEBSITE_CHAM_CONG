<?php
use App\Core\Csrf;
use App\Core\Validator;
$pageTitle = 'Gói dịch vụ Tenant';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PLATFORM SUPER ADMIN</div><h1>Quản lý gói dịch vụ (Subscriptions)</h1></div>
</div>

<div class="panel">
  <h2>Cấp mới / Gia hạn gói cho công ty</h2>
  <form method="post" action="/platform/subscriptions" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label>Công ty *</label>
      <select name="company_id" required>
        <?php foreach ($companies as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'] . ' (' . $c['code'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Mã gói</label><input type="text" name="plan_code" value="enterprise"></div>
    <div class="form-group"><label>Tên gói</label><input type="text" name="plan_name" value="Enterprise Pro"></div>
    <div class="form-group"><label>Số cơ sở tối đa</label><input type="number" name="max_branches" value="20" min="1"></div>
    <div class="form-group"><label>Số nhân viên tối đa</label><input type="number" name="max_employees" value="500" min="1"></div>
    <div class="form-group"><label>Giá / tháng (VNĐ)</label><input type="number" name="price_monthly" value="4900000" step="1000"></div>
    <div class="form-group">
      <label>Trạng thái</label>
      <select name="status">
        <option value="active">Active</option><option value="trial">Trial</option><option value="past_due">Past Due</option><option value="suspended">Suspended</option>
      </select>
    </div>
    <div class="form-group"><label>Ngày bắt đầu</label><input type="date" name="starts_at" value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group"><label>Ngày kết thúc</label><input type="date" name="ends_at"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Lưu gói dịch vụ</button></div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách gói đang áp dụng</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Công ty</th><th>Gói</th><th>Cơ sở</th><th>Nhân viên</th><th>Phí/tháng</th><th>Hiệu lực</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($subscriptions as $s): ?>
        <tr>
          <td><strong><?= htmlspecialchars($s['company_name']) ?></strong> <span class="badge"><?= htmlspecialchars($s['company_code']) ?></span></td>
          <td><?= htmlspecialchars($s['plan_name']) ?> (<?= htmlspecialchars($s['plan_code']) ?>)</td>
          <td><?= (int)$s['current_branches'] ?> / <?= (int)$s['max_branches'] ?></td>
          <td><?= (int)$s['current_employees'] ?> / <?= (int)$s['max_employees'] ?></td>
          <td><?= Validator::formatMoney($s['price_monthly']) ?></td>
          <td><?= htmlspecialchars($s['starts_at']) ?> → <?= htmlspecialchars($s['ends_at'] ?? 'Không giới hạn') ?></td>
          <td><span class="badge <?= $s['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($s['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

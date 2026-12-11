<?php
use App\Core\Csrf;
$pageTitle = 'Quản lý Công ty';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">PLATFORM SUPER ADMIN</div>
    <h1>Quản lý công ty (Tenants)</h1>
    <p class="muted">Tạo mới, kích hoạt hoặc tạm ngưng không gian làm việc của từng doanh nghiệp.</p>
  </div>
</div>

<div class="panel">
  <h2>Tạo công ty mới</h2>
  <form method="post" action="/companies" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Tên công ty *</label><input type="text" name="name" required placeholder="Công ty TNHH ABC"></div>
    <div class="form-group"><label>Mã công ty *</label><input type="text" name="code" required pattern="[A-Za-z0-9_-]{2,30}" placeholder="ABC_TECH"></div>
    <div class="form-group"><label>Mã số thuế</label><input type="text" name="tax_code" placeholder="0312345678"></div>
    <div class="form-group"><label>Email liên hệ</label><input type="email" name="email" placeholder="contact@abc.vn"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone" placeholder="028..."></div>
    <div class="form-group"><label>Địa chỉ</label><input type="text" name="address" placeholder="Quận 1, TP.HCM"></div>
    <div class="form-group"><label>Múi giờ</label><input type="text" name="timezone" value="Asia/Ho_Chi_Minh"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">+ Tạo công ty</button></div>
  </form>
</div>

<div class="panel">
  <div class="table-toolbar">
    <h2>Danh sách công ty</h2>
    <input type="text" placeholder="Tìm nhanh..." data-table-search="tblCompanies" style="max-width:260px;">
  </div>
  <div class="table-wrap">
    <table id="tblCompanies">
      <thead><tr><th>ID</th><th>Tên công ty</th><th>Mã</th><th>Gói</th><th>Cơ sở</th><th>Nhân sự</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($companies as $c): ?>
        <tr>
          <td><?= (int)$c['id'] ?></td>
          <td><strong><?= htmlspecialchars($c['name']) ?></strong><br><small class="muted"><?= htmlspecialchars($c['email'] ?? '') ?></small></td>
          <td><span class="badge"><?= htmlspecialchars($c['code']) ?></span></td>
          <td><?= htmlspecialchars($c['plan_name'] ?? 'Standard') ?></td>
          <td><?= (int)$c['branch_count'] ?></td>
          <td><?= (int)$c['employee_count'] ?></td>
          <td><span class="badge <?= $c['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($c['status']) ?></span></td>
          <td>
            <form method="post" action="/companies/status" style="margin:0;">
              <?= Csrf::field() ?>
              <input type="hidden" name="company_id" value="<?= (int)$c['id'] ?>">
              <?php if ($c['status'] === 'active'): ?>
                <input type="hidden" name="status" value="suspended">
                <button class="btn btn-danger btn-sm" data-confirm="Tạm ngưng công ty này? Nhân viên công ty sẽ không thể đăng nhập.">Tạm ngưng</button>
              <?php else: ?>
                <input type="hidden" name="status" value="active">
                <button class="btn btn-success btn-sm">Kích hoạt</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

<?php
use App\Core\Csrf;
$pageTitle = 'Hồ sơ cá nhân';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">TÀI KHOẢN</div>
    <h1>Hồ sơ cá nhân &amp; Bảo mật</h1>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Thông tin tài khoản</h2>
    <table>
      <tr><th>Họ tên</th><td><?= htmlspecialchars($user['name']) ?></td></tr>
      <tr><th>Email</th><td><?= htmlspecialchars($user['email']) ?></td></tr>
      <tr><th>Vai trò chính</th><td><span class="badge"><?= htmlspecialchars($user['role']) ?></span></td></tr>
      <tr><th>Trạng thái</th><td><span class="badge badge-success"><?= htmlspecialchars($user['status']) ?></span></td></tr>
      <tr><th>Đăng nhập gần nhất</th><td><?= htmlspecialchars($user['last_login_at'] ?? '—') ?></td></tr>
    </table>
    <?php if ($employee): ?>
      <h3 style="margin-top:18px;">Thông tin nhân sự</h3>
      <table>
        <tr><th>Mã nhân viên</th><td><?= htmlspecialchars($employee['employee_code']) ?></td></tr>
        <tr><th>Cơ sở</th><td><?= htmlspecialchars($employee['branch_name'] ?? '') ?></td></tr>
        <tr><th>Phòng ban</th><td><?= htmlspecialchars($employee['department_name'] ?? '—') ?></td></tr>
        <tr><th>Chức vụ</th><td><?= htmlspecialchars($employee['position_name'] ?? $employee['job_title'] ?? '—') ?></td></tr>
        <tr><th>Ngày vào làm</th><td><?= htmlspecialchars($employee['hire_date'] ?? '—') ?></td></tr>
      </table>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2>Đổi mật khẩu</h2>
    <form method="post" action="/profile/password" class="form-grid" style="grid-template-columns:1fr;">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Mật khẩu hiện tại</label>
        <input type="password" name="current_password" required>
      </div>
      <div class="form-group">
        <label>Mật khẩu mới (tối thiểu 8 ký tự)</label>
        <input type="password" name="new_password" required minlength="8">
      </div>
      <div class="form-group">
        <label>Xác nhận mật khẩu mới</label>
        <input type="password" name="confirm_password" required minlength="8">
      </div>
      <div><button class="btn btn-primary" type="submit">Cập nhật mật khẩu</button></div>
    </form>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

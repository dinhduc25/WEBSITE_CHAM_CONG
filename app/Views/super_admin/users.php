<?php
use App\Core\Csrf;
$pageTitle = 'Tài khoản nền tảng';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PLATFORM SUPER ADMIN</div><h1>Quản lý tài khoản nền tảng &amp; Company Admin</h1></div>
</div>

<div class="panel">
  <h2>Tạo tài khoản Company Admin / Super Admin</h2>
  <form method="post" action="/platform/users" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label>Vai trò *</label>
      <select name="role">
        <option value="company_admin">Company Admin</option>
        <option value="super_admin">Platform Super Admin</option>
      </select>
    </div>
    <div class="form-group">
      <label>Thuộc công ty (nếu là Company Admin)</label>
      <select name="company_id">
        <option value="">-- Hệ thống (Super Admin) --</option>
        <?php foreach ($companies as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Họ tên *</label><input type="text" name="name" required></div>
    <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
    <div class="form-group"><label>Mật khẩu (tối thiểu 8 ký tự) *</label><input type="password" name="password" required minlength="8"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">+ Tạo tài khoản</button></div>
  </form>
</div>

<div class="panel">
  <div class="table-toolbar">
    <h2>Danh sách tài khoản</h2>
    <form method="get" action="/platform/users" style="display:flex;gap:8px;">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm tên hoặc email...">
      <button class="btn btn-outline btn-sm" type="submit">Lọc</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>Họ tên</th><th>Email</th><th>Công ty</th><th>Vai trò</th><th>Trạng thái</th><th>Đăng nhập cuối</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars($u['company_name'] ?? 'Platform') ?></td>
          <td><span class="badge"><?= htmlspecialchars($u['role']) ?></span></td>
          <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($u['status']) ?></span></td>
          <td><?= htmlspecialchars($u['last_login_at'] ?? '—') ?></td>
          <td>
            <form method="post" action="/platform/users/status" style="margin:0;">
              <?= Csrf::field() ?>
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'locked' : 'active' ?>">
              <button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>"><?= $u['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

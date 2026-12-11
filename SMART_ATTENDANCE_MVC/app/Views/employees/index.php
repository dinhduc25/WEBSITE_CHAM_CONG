<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
$pageTitle = 'Danh sách nhân viên';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">NHÂN SỰ &amp; TÀI KHOẢN</div>
    <h1>Quản lý nhân viên &amp; Cấp tài khoản</h1>
    <p class="muted">Admin và HR tạo hồ sơ, cấp TK/MK cho nhân viên. Hệ thống tự động thông báo chéo giữa Admin &amp; HR và báo lỗi nếu trùng.</p>
  </div>
  <a class="btn btn-outline" href="/attendance/team">Lịch sử chấm công NV →</a>
</div>

<?php if (Auth::hasPermission('employees.manage')): ?>
<div class="panel">
  <div class="table-toolbar" style="margin-bottom:10px;">
    <div>
      <h2 style="margin:0;">Thêm nhân viên &amp; Cấp TK/MK mới</h2>
      <small class="muted">Nếu nhập Email &amp; Mật khẩu, hệ thống tạo luôn tài khoản đăng nhập cho nhân viên và gửi thông báo cho Admin/HR còn lại.</small>
    </div>
    <span class="badge">Chống trùng mã NV &amp; Email</span>
  </div>
  <form method="post" action="/employees" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Mã NV *</label><input type="text" name="employee_code" required placeholder="BX-005"></div>
    <div class="form-group"><label>Họ và tên *</label><input type="text" name="full_name" required placeholder="Nguyễn Văn B"></div>
    <div class="form-group">
      <label>Cơ sở *</label>
      <select name="branch_id" required>
        <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Phòng ban</label>
      <select name="department_id"><option value="">-- Chọn --</option><?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group">
      <label>Chức vụ</label>
      <select name="position_id"><option value="">-- Chọn --</option><?php foreach ($positions as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group"><label>Email đăng nhập (TK nhân viên)</label><input type="email" name="email" placeholder="nv@company.vn"></div>
    <div class="form-group"><label>Mật khẩu khởi tạo (&ge; 8 ký tự)</label><input type="password" name="password" minlength="8" placeholder="Tối thiểu 8 ký tự"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone" placeholder="090..."></div>
    <div class="form-group"><label>Ngày vào làm</label><input type="date" name="hire_date" value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group">
      <label>Chế độ lương</label>
      <select name="salary_mode">
        <option value="monthly">Theo tháng</option><option value="daily">Theo ngày công</option><option value="hourly">Theo giờ</option>
      </select>
    </div>
    <div class="form-group"><label>Lương cơ bản tháng (VNĐ)</label><input type="number" name="base_salary" value="15000000" step="100000"></div>
    <div class="form-group"><label>Đơn giá ngày công (VNĐ)</label><input type="number" name="daily_rate" value="600000" step="10000"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">+ Tạo nhân viên &amp; TK</button></div>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <form method="get" action="/employees" class="form-grid" style="margin-bottom:16px;">
    <div class="form-group"><label>Tìm kiếm</label><input type="text" name="q" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Mã NV, tên, email, SĐT..."></div>
    <div class="form-group">
      <label>Cơ sở</label>
      <select name="branch_id"><option value="">Tất cả</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)($filters['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group">
      <label>Trạng thái</label>
      <select name="status">
        <option value="">Tất cả</option>
        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Đang làm việc</option>
        <option value="on_leave" <?= ($filters['status'] ?? '') === 'on_leave' ? 'selected' : '' ?>>Nghỉ phép</option>
        <option value="resigned" <?= ($filters['status'] ?? '') === 'resigned' ? 'selected' : '' ?>>Đã nghỉ việc</option>
      </select>
    </div>
    <div class="form-group" style="justify-content:flex-end;"><div><button class="btn btn-outline" type="submit">Lọc danh sách</button></div></div>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã NV</th><th>Họ tên</th><th>Tài khoản (TK/MK)</th><th>Cơ sở</th><th>Phòng ban / Chức vụ</th><th>Lương cơ bản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($employees as $e): ?>
        <?php
          $creator = $e['account_creator'] ?? null;
          $creatorLabel = $creator ? (($creator['actor_role'] === 'company_admin' ? 'Admin ' : ($creator['actor_role'] === 'hr' ? 'HR ' : '')) . $creator['actor_name']) : null;
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($e['employee_code']) ?></strong></td>
          <td><?= htmlspecialchars($e['full_name']) ?><br><small class="muted"><?= htmlspecialchars($e['phone'] ?? '') ?></small></td>
          <td>
            <?php if (!empty($e['user_id'])): ?>
              <strong><?= htmlspecialchars($e['email'] ?? '') ?></strong><br>
              <span class="badge badge-success">Đã cấp TK · <?= htmlspecialchars(strtoupper($e['user_role'] ?? 'employee')) ?></span>
              <?php if ($creatorLabel): ?>
                <br><small class="muted">Tạo bởi: <?= htmlspecialchars($creatorLabel) ?></small>
              <?php endif; ?>
            <?php else: ?>
              <span class="badge badge-warning">Chưa cấp TK</span><br>
              <a href="/employees/<?= (int)$e['id'] ?>#account-box" style="font-size:12px;">+ Cấp TK/MK ngay</a>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($e['branch_name'] ?? '') ?></td>
          <td><?= htmlspecialchars($e['department_name'] ?? '—') ?> · <?= htmlspecialchars($e['position_name'] ?? $e['job_title'] ?? '—') ?></td>
          <td><?= $e['salary_mode'] === 'daily' ? Validator::formatMoney($e['daily_rate']) . '/ngày' : Validator::formatMoney($e['base_salary']) . '/tháng' ?></td>
          <td><span class="badge <?= $e['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($e['status']) ?></span></td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <a class="btn btn-outline btn-sm" href="/employees/<?= (int)$e['id'] ?>">Hồ sơ</a>
              <a class="btn btn-primary btn-sm" href="/attendance/team?employee_id=<?= (int)$e['id'] ?>">Lịch sử CC</a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$employees): ?><tr><td colspan="8" class="empty">Không có nhân viên nào phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

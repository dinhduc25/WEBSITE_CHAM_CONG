<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
$pageTitle = 'Hồ sơ nhân viên ' . $employee['full_name'];
$baseUrl = '/employees/' . (int)$employee['id'];
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">HỒ SƠ NHÂN VIÊN · <?= htmlspecialchars($employee['employee_code']) ?></div>
    <h1><?= htmlspecialchars($employee['full_name']) ?></h1>
    <p class="muted"><?= htmlspecialchars($employee['branch_name'] ?? '') ?> · <?= htmlspecialchars($employee['department_name'] ?? '—') ?> · <?= htmlspecialchars($employee['position_name'] ?? $employee['job_title'] ?? '—') ?></p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a class="btn btn-primary btn-sm" href="/attendance/team?employee_id=<?= (int)$employee['id'] ?>">Lịch sử chấm công →</a>
    <a class="btn btn-outline btn-sm" href="/employees">← Danh sách nhân viên</a>
  </div>
</div>

<div class="panel" id="account-box">
  <div class="table-toolbar" style="margin-bottom:8px;">
    <div>
      <h2 style="margin:0;">Tài khoản đăng nhập (TK &amp; MK)</h2>
      <small class="muted">Do Admin hoặc HR tạo cho nhân viên. Nếu 1 trong 2 đã tạo, bên còn lại sẽ nhận thông báo và không thể tạo trùng.</small>
    </div>
    <?php if (!empty($employee['user_id'])): ?>
      <span class="badge badge-success">Đã cấp tài khoản</span>
    <?php else: ?>
      <span class="badge badge-warning">Chưa có tài khoản</span>
    <?php endif; ?>
  </div>
  <?php if (!empty($employee['user_id'])): ?>
    <?php
      $creatorText = '';
      if (!empty($accountCreator)) {
          $rLabel = $accountCreator['actor_role'] === 'company_admin' ? 'Admin' : ($accountCreator['actor_role'] === 'hr' ? 'HR' : 'Quản lý');
          $creatorText = " · Tạo bởi <strong>{$rLabel} " . htmlspecialchars($accountCreator['actor_name']) . "</strong> lúc " . htmlspecialchars($accountCreator['created_at']);
      }
    ?>
    <div class="notice success" style="margin-bottom:0;">
      Nhân viên đã được cấp tài khoản đăng nhập: <strong><?= htmlspecialchars($employee['email'] ?? '') ?></strong>
      (Vai trò: <strong><?= htmlspecialchars(strtoupper($employee['user_role'] ?? 'employee')) ?></strong>)<?= $creatorText ?>.
      <br><small>Tài khoản đã tồn tại, hệ thống chặn tạo trùng tài khoản cho nhân viên này.</small>
    </div>
  <?php elseif (Auth::hasPermission('employees.manage')): ?>
    <form method="post" action="<?= $baseUrl ?>/account" class="form-grid" style="align-items:end;">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Email đăng nhập (TK) *</label>
        <input type="email" name="email" required placeholder="nv@company.vn">
      </div>
      <div class="form-group">
        <label>Mật khẩu khởi tạo (&ge; 8 ký tự) *</label>
        <input type="password" name="password" required minlength="8" placeholder="Tối thiểu 8 ký tự">
      </div>
      <div class="form-group">
        <button class="btn btn-primary" type="submit">Cấp TK/MK &amp; Thông báo Admin/HR</button>
      </div>
    </form>
  <?php else: ?>
    <p class="muted">Nhân viên này chưa được cấp tài khoản đăng nhập.</p>
  <?php endif; ?>
</div>

<div class="tabs">
  <a class="tab-link <?= $tab === 'profile' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=profile">1. Hồ sơ &amp; Lương</a>
  <a class="tab-link <?= $tab === 'history' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=history">2. Lịch sử công tác</a>
  <a class="tab-link <?= $tab === 'schedule' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=schedule">3. Lịch làm việc</a>
  <a class="tab-link <?= $tab === 'attendance' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=attendance">4. Chấm công</a>
  <a class="tab-link <?= $tab === 'leave' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=leave">5. Nghỉ phép</a>
  <a class="tab-link <?= $tab === 'payroll' ? 'active' : '' ?>" href="<?= $baseUrl ?>?tab=payroll">6. Phiếu lương</a>
</div>

<?php if ($tab === 'profile'): ?>
<div class="panel">
  <h2>Thông tin chi tiết &amp; Cập nhật hồ sơ</h2>
  <form method="post" action="<?= $baseUrl ?>" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Họ tên *</label><input type="text" name="full_name" required value="<?= htmlspecialchars($employee['full_name']) ?>"></div>
    <div class="form-group">
      <label>Cơ sở *</label>
      <select name="branch_id" required>
        <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$employee['branch_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Phòng ban</label>
      <select name="department_id"><option value="">-- Chọn --</option><?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)($employee['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group">
      <label>Chức vụ</label>
      <select name="position_id"><option value="">-- Chọn --</option><?php foreach ($positions as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)($employee['position_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group">
      <label>Quản lý trực tiếp</label>
      <select name="manager_id"><option value="">-- Không --</option><?php foreach ($managers as $m): if ((int)$m['id'] === (int)$employee['id']) continue; ?><option value="<?= (int)$m['id'] ?>" <?= (int)($employee['manager_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['full_name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group"><label>Chức danh hiển thị</label><input type="text" name="job_title" value="<?= htmlspecialchars($employee['job_title'] ?? '') ?>"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone" value="<?= htmlspecialchars($employee['phone'] ?? '') ?>"></div>
    <div class="form-group"><label>Email cá nhân</label><input type="email" name="personal_email" value="<?= htmlspecialchars($employee['personal_email'] ?? '') ?>"></div>
    <div class="form-group"><label>Ngày sinh</label><input type="date" name="date_of_birth" value="<?= htmlspecialchars($employee['date_of_birth'] ?? '') ?>"></div>
    <div class="form-group">
      <label>Loại hợp đồng</label>
      <select name="employment_type">
        <?php foreach (['full_time'=>'Toàn thời gian','part_time'=>'Bán thời gian','contract'=>'Hợp đồng','intern'=>'Thực tập'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= $employee['employment_type'] === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Ngày vào làm</label><input type="date" name="hire_date" value="<?= htmlspecialchars($employee['hire_date'] ?? '') ?>"></div>
    <div class="form-group">
      <label>Trạng thái</label>
      <select name="status">
        <option value="active" <?= $employee['status'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="on_leave" <?= $employee['status'] === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
        <option value="resigned" <?= $employee['status'] === 'resigned' ? 'selected' : '' ?>>Resigned</option>
      </select>
    </div>
    <div class="form-group">
      <label>Chế độ lương</label>
      <select name="salary_mode">
        <option value="monthly" <?= $employee['salary_mode'] === 'monthly' ? 'selected' : '' ?>>Theo tháng</option>
        <option value="daily" <?= $employee['salary_mode'] === 'daily' ? 'selected' : '' ?>>Theo ngày</option>
        <option value="hourly" <?= $employee['salary_mode'] === 'hourly' ? 'selected' : '' ?>>Theo giờ</option>
      </select>
    </div>
    <div class="form-group"><label>Lương tháng (VNĐ)</label><input type="number" name="base_salary" step="10000" value="<?= htmlspecialchars((string)$employee['base_salary']) ?>"></div>
    <div class="form-group"><label>Đơn giá ngày (VNĐ)</label><input type="number" name="daily_rate" step="1000" value="<?= htmlspecialchars((string)$employee['daily_rate']) ?>"></div>
    <div class="form-group"><label>Đơn giá giờ (VNĐ)</label><input type="number" name="hourly_rate" step="1000" value="<?= htmlspecialchars((string)$employee['hourly_rate']) ?>"></div>
    <div class="form-group"><label>Ngân hàng</label><input type="text" name="bank_name" value="<?= htmlspecialchars($employee['bank_name'] ?? '') ?>"></div>
    <div class="form-group"><label>Số tài khoản</label><input type="text" name="bank_account" value="<?= htmlspecialchars($employee['bank_account'] ?? '') ?>"></div>
    <div class="form-group full"><label>Ghi chú thay đổi (lưu vào lịch sử công tác)</label><input type="text" name="change_note" placeholder="VD: Điều chỉnh lương định kỳ / Điều chuyển cơ sở..."></div>
    <?php if (Auth::hasPermission('employees.manage')): ?>
      <div class="form-group full"><div><button class="btn btn-primary" type="submit">Lưu thay đổi &amp; Ghi lịch sử</button></div></div>
    <?php endif; ?>
  </form>
</div>

<?php elseif ($tab === 'history'): ?>
<div class="grid-2">
  <div class="panel">
    <h2>Lịch sử thay đổi hồ sơ &amp; lương</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày hiệu lực</th><th>Loại</th><th>Giá trị cũ → mới</th><th>Ghi chú</th><th>Người thực hiện</th></tr></thead>
        <tbody>
        <?php foreach ($histories as $h): ?>
          <tr>
            <td><?= htmlspecialchars($h['effective_at']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($h['event_type']) ?></span></td>
            <td style="font-size:11px;white-space:normal;"><code><?= htmlspecialchars((string)$h['old_value']) ?></code> → <code><?= htmlspecialchars((string)$h['new_value']) ?></code></td>
            <td><?= htmlspecialchars($h['note'] ?? '') ?></td>
            <td><?= htmlspecialchars($h['actor_name'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="panel">
    <h2>Lịch sử phân công cơ sở</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Cơ sở</th><th>Từ ngày</th><th>Đến ngày</th><th>Ghi chú</th></tr></thead>
        <tbody>
        <?php foreach ($branchHistories as $bh): ?>
          <tr>
            <td><strong><?= htmlspecialchars($bh['branch_name']) ?></strong></td>
            <td><?= htmlspecialchars($bh['effective_from']) ?></td>
            <td><?= htmlspecialchars($bh['effective_to'] ?? 'Hiện tại') ?></td>
            <td><?= htmlspecialchars($bh['note'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'schedule'): ?>
<div class="panel">
  <h2>Lịch làm việc gần đây</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ngày</th><th>Ca</th><th>Giờ dự kiến</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($schedules as $ws): ?>
        <tr>
          <td><?= htmlspecialchars($ws['work_date']) ?></td>
          <td><strong><?= htmlspecialchars($ws['shift_name']) ?></strong></td>
          <td><?= htmlspecialchars($ws['scheduled_start']) ?> → <?= htmlspecialchars($ws['scheduled_end']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($ws['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($tab === 'attendance'): ?>
<div class="panel">
  <div class="table-toolbar">
    <h2 style="margin:0;">Lịch sử chấm công (30 ngày gần nhất)</h2>
    <a class="btn btn-primary btn-sm" href="/attendance/team?employee_id=<?= (int)$employee['id'] ?>">Xem đầy đủ theo tháng →</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ngày</th><th>Check-in</th><th>Check-out</th><th>Muộn (p)</th><th>Sớm (p)</th><th>Làm (p)</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($attendances as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a['work_date']) ?></td>
          <td><?= htmlspecialchars($a['check_in_at'] ?? '—') ?></td>
          <td><?= htmlspecialchars($a['check_out_at'] ?? '—') ?></td>
          <td><?= (int)$a['late_minutes'] ?></td>
          <td><?= (int)$a['early_leave_minutes'] ?></td>
          <td><?= (int)$a['worked_minutes'] ?></td>
          <td><span class="badge <?= $a['status'] === 'present' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($a['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($tab === 'leave'): ?>
<div class="panel">
  <h2>Số dư phép năm <?= date('Y') ?></h2>
  <div class="grid-3" style="margin-bottom:16px;">
    <?php foreach ($leaveBalances as $lb): ?>
      <div class="kpi-card">
        <div class="kpi-label"><?= htmlspecialchars($lb['leave_type_name']) ?></div>
        <div class="kpi-value"><?= htmlspecialchars((string)$lb['remaining_days']) ?> ngày</div>
        <div class="kpi-sub">Đã dùng <?= htmlspecialchars((string)$lb['used_days']) ?> / <?= htmlspecialchars((string)$lb['entitled_days']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <h3>Đơn nghỉ phép gần đây</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Loại phép</th><th>Từ</th><th>Đến</th><th>Số ngày</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($leaveRequests as $lr): ?>
        <tr>
          <td><?= htmlspecialchars($lr['leave_type_name']) ?></td>
          <td><?= htmlspecialchars($lr['start_at']) ?></td>
          <td><?= htmlspecialchars($lr['end_at']) ?></td>
          <td><?= htmlspecialchars((string)$lr['total_days']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($lr['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($tab === 'payroll'): ?>
<div class="panel">
  <h2>Phiếu lương các kỳ gần đây</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kỳ lương</th><th>Ngày công tính lương</th><th>Lương cơ bản</th><th>Tăng ca</th><th>Thưởng</th><th>Phạt</th><th>Thực lĩnh</th><th>Phiếu</th></tr></thead>
      <tbody>
      <?php foreach ($payslips as $ps): ?>
        <tr>
          <td><strong><?= (int)$ps['period_month'] ?>/<?= (int)$ps['period_year'] ?></strong> <span class="badge"><?= htmlspecialchars($ps['payroll_status']) ?></span></td>
          <td><?= htmlspecialchars((string)$ps['payable_days']) ?></td>
          <td><?= Validator::formatMoney($ps['base_pay_amount']) ?></td>
          <td><?= Validator::formatMoney($ps['overtime_amount']) ?></td>
          <td><?= Validator::formatMoney($ps['bonus_amount']) ?></td>
          <td><?= Validator::formatMoney($ps['penalty_amount']) ?></td>
          <td><strong><?= Validator::formatMoney($ps['net_amount']) ?></strong></td>
          <td><a class="btn btn-outline btn-sm" href="/payroll/payslip/<?= (int)$ps['id'] ?>">Xem phiếu</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payslips): ?><tr><td colspan="8" class="empty">Chưa có phiếu lương nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

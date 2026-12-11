<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Validator;
$pageTitle = 'Bảng lương & Thưởng phạt';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">BẢNG LƯƠNG</div>
    <h1>Tính lương, Duyệt, Khóa kỳ &amp; Thưởng/Phạt</h1>
    <p class="muted">Luồng kỳ lương: Draft → Reviewed → Approved → Locked → Paid. Kỳ đã khóa không thể tính đè.</p>
  </div>
  <?php if (Auth::hasPermission('payroll.policies.manage')): ?>
    <a class="btn btn-outline" href="/payroll/policies">Cấu hình chính sách lương →</a>
  <?php endif; ?>
</div>

<?php if (Auth::hasPermission('payroll.manage')): ?>
<div class="grid-2">
  <div class="panel">
    <h2>Tính bảng lương theo cơ sở</h2>
    <form method="post" action="/payroll/generate" class="form-grid">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Cơ sở *</label>
        <select name="branch_id" required>
          <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Tháng *</label><select name="period_month"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m===$month?'selected':'' ?>>Tháng <?= $m ?></option><?php endfor; ?></select></div>
      <div class="form-group"><label>Năm *</label><input type="number" name="period_year" value="<?= $year ?>"></div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Tính &amp; Tạo bảng lương</button></div>
    </form>
  </div>

  <div class="panel">
    <h2>Thêm Thưởng / Phạt trong kỳ</h2>
    <form method="post" action="/payroll/bonus-penalty" class="form-grid">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Loại</label>
        <select name="kind"><option value="bonus">Thưởng / Phụ cấp (+)</option><option value="penalty">Phạt / Khấu trừ (-)</option></select>
      </div>
      <div class="form-group">
        <label>Nhân viên *</label>
        <select name="employee_id" required>
          <?php foreach ($employees as $e): ?><option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['employee_code'] . ' - ' . $e['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Tháng</label><input type="number" name="payroll_month" min="1" max="12" value="<?= $month ?>"></div>
      <div class="form-group"><label>Năm</label><input type="number" name="payroll_year" value="<?= $year ?>"></div>
      <div class="form-group"><label>Khoản mục *</label><input type="text" name="title" required placeholder="Thưởng KPI / Phạt vi phạm"></div>
      <div class="form-group"><label>Số tiền (VNĐ) *</label><input type="number" name="amount" required min="1000" step="1000"></div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-outline" type="submit">+ Ghi nhận</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Các kỳ bảng lương đã tạo</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Cơ sở</th><th>Kỳ lương</th><th>Nhân sự</th><th>Tổng Gross</th><th>Tổng Thực lĩnh</th><th>Trạng thái</th><th>Xem</th></tr></thead>
      <tbody>
      <?php foreach ($payrolls as $pr): ?>
        <tr>
          <td><strong><?= htmlspecialchars($pr['branch_name']) ?></strong></td>
          <td>Tháng <?= (int)$pr['period_month'] ?>/<?= (int)$pr['period_year'] ?></td>
          <td><?= (int)$pr['total_employees'] ?></td>
          <td><?= Validator::formatMoney($pr['total_gross']) ?></td>
          <td><strong><?= Validator::formatMoney($pr['total_net']) ?></strong></td>
          <td><span class="badge <?= in_array($pr['status'], ['locked','paid'], true) ? 'badge-success' : ($pr['status'] === 'draft' ? 'badge-warning' : '') ?>"><?= htmlspecialchars(strtoupper($pr['status'])) ?></span></td>
          <td><a class="btn btn-outline btn-sm" href="/payroll?payroll_id=<?= (int)$pr['id'] ?>">Mở bảng lương</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payrolls): ?><tr><td colspan="7" class="empty">Chưa có kỳ bảng lương nào. Hãy chọn cơ sở và nhấn "Tính &amp; Tạo bảng lương".</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($currentPayroll): ?>
<div class="panel">
  <div class="table-toolbar">
    <div>
      <h2 style="margin:0;">Chi tiết bảng lương: <?= htmlspecialchars($currentPayroll['branch_name']) ?> — Tháng <?= (int)$currentPayroll['period_month'] ?>/<?= (int)$currentPayroll['period_year'] ?></h2>
      <small class="muted">Trạng thái hiện tại: <strong><?= strtoupper($currentPayroll['status']) ?></strong> · Tổng thực lĩnh: <strong><?= Validator::formatMoney($currentPayroll['total_net']) ?></strong></small>
    </div>
    <?php if (Auth::hasPermission('payroll.manage')): ?>
      <form method="post" action="/payroll/transition" style="display:flex;gap:8px;flex-wrap:wrap;margin:0;">
        <?= Csrf::field() ?>
        <input type="hidden" name="payroll_id" value="<?= (int)$currentPayroll['id'] ?>">
        <?php if ($currentPayroll['status'] === 'draft'): ?>
          <button class="btn btn-primary btn-sm" name="next_status" value="reviewed">Chuyển Kiểm tra (Reviewed)</button>
        <?php elseif ($currentPayroll['status'] === 'reviewed'): ?>
          <button class="btn btn-outline btn-sm" name="next_status" value="draft">Trả về Nháp</button>
          <button class="btn btn-success btn-sm" name="next_status" value="approved">Phê duyệt (Approved)</button>
        <?php elseif ($currentPayroll['status'] === 'approved'): ?>
          <button class="btn btn-outline btn-sm" name="next_status" value="reviewed">Mở lại Kiểm tra</button>
          <button class="btn btn-danger btn-sm" name="next_status" value="locked" data-confirm="Khóa kỳ lương này? Sau khi khóa không thể tính lại trực tiếp.">Khóa kỳ lương (Lock)</button>
        <?php elseif ($currentPayroll['status'] === 'locked'): ?>
          <button class="btn btn-success btn-sm" name="next_status" value="paid" data-confirm="Đánh dấu kỳ lương này đã chi trả?">Đánh dấu Đã trả (Paid)</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã NV</th><th>Họ tên</th><th>Mô hình</th><th>Công / Chuẩn</th><th>Muộn / Sớm</th><th>OT (p)</th><th>Lương gốc</th><th>Đ/C công</th><th>Tăng ca</th><th>Thưởng</th><th>Phạt</th><th>Thực lĩnh</th><th>Phiếu</th></tr></thead>
      <tbody>
      <?php foreach ($details as $d): ?>
        <tr>
          <td><?= htmlspecialchars($d['employee_code']) ?></td>
          <td><strong><?= htmlspecialchars($d['full_name']) ?></strong></td>
          <td><span class="badge"><?= $d['base_calculation_model'] === 'monthly_fixed_adjusted' ? 'Cố định' : 'Ngày công' ?></span></td>
          <td><?= htmlspecialchars((string)$d['payable_days']) ?> / <?= htmlspecialchars((string)$d['scheduled_days']) ?></td>
          <td><?= (int)$d['late_minutes'] ?>p / <?= (int)$d['early_leave_minutes'] ?>p</td>
          <td><?= (int)$d['overtime_minutes'] ?></td>
          <td><?= Validator::formatMoney($d['base_pay_amount']) ?></td>
          <td><?= Validator::formatMoney($d['attendance_adjustment_amount']) ?></td>
          <td><?= Validator::formatMoney($d['overtime_amount']) ?></td>
          <td style="color:var(--success);"><?= Validator::formatMoney($d['bonus_amount']) ?></td>
          <td style="color:var(--danger);"><?= Validator::formatMoney($d['penalty_amount']) ?></td>
          <td><strong><?= Validator::formatMoney($d['net_amount']) ?></strong></td>
          <td><a class="btn btn-outline btn-sm" href="/payroll/payslip/<?= (int)$d['id'] ?>">Phiếu lương</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (Auth::hasPermission('payroll.manage') && in_array($currentPayroll['status'], ['locked', 'paid'], true) && $details): ?>
    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);">
      <h3>Điều chỉnh có kiểm soát sau khi khóa kỳ lương (Payroll Adjustments)</h3>
      <form method="post" action="/payroll/adjustment" class="form-grid">
        <?= Csrf::field() ?>
        <input type="hidden" name="payroll_id" value="<?= (int)$currentPayroll['id'] ?>">
        <div class="form-group">
          <label>Nhân viên</label>
          <select name="payroll_detail_id" required>
            <?php foreach ($details as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['employee_code'] . ' - ' . $d['full_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Loại</label><select name="adjustment_type"><option value="addition">Bù lương (+)</option><option value="deduction">Khấu trừ (-)</option></select></div>
        <div class="form-group"><label>Số tiền (VNĐ)</label><input type="number" name="amount" required min="1000" step="1000"></div>
        <div class="form-group"><label>Lý do điều chỉnh *</label><input type="text" name="reason" required></div>
        <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary btn-sm" type="submit">Ghi nhận điều chỉnh</button></div>
      </form>
      <?php if ($adjustments): ?>
        <table style="margin-top:12px;">
          <thead><tr><th>Nhân viên</th><th>Loại</th><th>Số tiền</th><th>Lý do</th><th>Người tạo</th><th>Ngày</th></tr></thead>
          <tbody>
          <?php foreach ($adjustments as $adj): ?>
            <tr><td><?= htmlspecialchars($adj['full_name']) ?></td><td><?= htmlspecialchars($adj['adjustment_type']) ?></td><td><?= Validator::formatMoney($adj['amount']) ?></td><td><?= htmlspecialchars($adj['reason']) ?></td><td><?= htmlspecialchars($adj['creator_name'] ?? '') ?></td><td><?= htmlspecialchars($adj['created_at']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Thưởng &amp; Phạt kỳ <?= $month ?>/<?= $year ?></h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nhân viên</th><th>Loại</th><th>Khoản mục</th><th>Số tiền</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($bonusPenalties as $bp): ?>
        <tr>
          <td><?= htmlspecialchars($bp['employee_code'] . ' - ' . $bp['full_name']) ?></td>
          <td><span class="badge <?= $bp['kind'] === 'bonus' ? 'badge-success' : 'badge-danger' ?>"><?= $bp['kind'] === 'bonus' ? 'Thưởng' : 'Phạt' ?></span></td>
          <td><?= htmlspecialchars($bp['title']) ?></td>
          <td><?= Validator::formatMoney($bp['amount']) ?></td>
          <td><?= htmlspecialchars($bp['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$bonusPenalties): ?><tr><td colspan="5" class="empty">Chưa có khoản thưởng/phạt nào trong kỳ này.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

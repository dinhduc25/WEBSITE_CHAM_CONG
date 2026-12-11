<?php
use App\Core\Validator;
$pageTitle = 'Phiếu lương chi tiết';
ob_start();
?>
<div class="page-header no-print">
  <div><div class="eyebrow">PHIẾU LƯƠNG</div><h1>Phiếu lương Tháng <?= (int)$detail['period_month'] ?>/<?= (int)$detail['period_year'] ?></h1></div>
  <div style="display:flex;gap:8px;">
    <button class="btn btn-primary" type="button" onclick="window.print()">In / Xuất PDF</button>
    <a class="btn btn-outline" href="javascript:history.back()">← Quay lại</a>
  </div>
</div>

<div class="panel" style="max-width:860px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--navy);padding-bottom:14px;margin-bottom:18px;">
    <div>
      <div class="eyebrow"><?= htmlspecialchars($detail['company_name']) ?></div>
      <h2 style="margin:4px 0;">PHIẾU LƯƠNG NHÂN VIÊN</h2>
      <div class="muted">Kỳ lương: <?= htmlspecialchars($detail['period_start']) ?> → <?= htmlspecialchars($detail['period_end']) ?></div>
    </div>
    <div style="text-align:right;">
      <span class="badge badge-success"><?= strtoupper($detail['payroll_status']) ?></span>
      <div class="muted" style="margin-top:6px;">Cơ sở: <?= htmlspecialchars($detail['branch_name']) ?></div>
    </div>
  </div>

  <div class="grid-3" style="margin-bottom:18px;">
    <div><small class="muted">Nhân viên</small><br><strong><?= htmlspecialchars($detail['full_name']) ?> (<?= htmlspecialchars($detail['employee_code']) ?>)</strong></div>
    <div><small class="muted">Phòng ban / Chức vụ</small><br><strong><?= htmlspecialchars(($detail['department_name'] ?? '—') . ' · ' . ($detail['job_title'] ?? '—')) ?></strong></div>
    <div><small class="muted">Mô hình tính lương</small><br><strong><?= $detail['base_calculation_model'] === 'monthly_fixed_adjusted' ? 'Lương cố định tháng' : 'Theo ngày công thực tế' ?></strong></div>
  </div>

  <div class="grid-4" style="margin-bottom:18px;background:#F8FAFC;padding:12px;border-radius:10px;border:1px solid var(--border);">
    <div><small class="muted">Ngày công thực tế</small><br><strong><?= htmlspecialchars((string)$detail['worked_days']) ?> ngày</strong></div>
    <div><small class="muted">Phép hưởng lương + Lễ</small><br><strong><?= htmlspecialchars((string)((float)$detail['paid_leave_days'] + (float)$detail['holiday_days'])) ?> ngày</strong></div>
    <div><small class="muted">Đi muộn / Về sớm</small><br><strong><?= (int)$detail['late_minutes'] ?>p / <?= (int)$detail['early_leave_minutes'] ?>p</strong></div>
    <div><small class="muted">Tăng ca được duyệt</small><br><strong><?= (int)$detail['overtime_minutes'] ?> phút</strong></div>
  </div>

  <h3>Chi tiết các khoản thu nhập &amp; khấu trừ</h3>
  <table>
    <thead><tr><th>Khoản mục</th><th>Số lượng</th><th>Đơn giá</th><th style="text-align:right;">Thành tiền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= htmlspecialchars($it['description']) ?></td>
        <td><?= htmlspecialchars((string)$it['quantity']) ?></td>
        <td><?= Validator::formatMoney($it['unit_rate']) ?></td>
        <td style="text-align:right;font-weight:600;color:<?= (float)$it['amount'] < 0 ? 'var(--danger)' : 'var(--text)' ?>;">
          <?= Validator::formatMoney($it['amount']) ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="3" style="text-align:right;">Tổng thu nhập (Gross)</th><th style="text-align:right;"><?= Validator::formatMoney($detail['gross_amount']) ?></th></tr>
      <tr><th colspan="3" style="text-align:right;">Tổng khấu trừ / Phạt</th><th style="text-align:right;color:var(--danger);">-<?= Validator::formatMoney($detail['penalty_amount']) ?></th></tr>
      <tr style="background:#EFF4FF;"><th colspan="3" style="text-align:right;font-size:16px;color:var(--navy);">THỰC LĨNH (NET PAY)</th><th style="text-align:right;font-size:18px;color:var(--primary);"><?= Validator::formatMoney($detail['net_amount']) ?></th></tr>
    </tfoot>
  </table>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

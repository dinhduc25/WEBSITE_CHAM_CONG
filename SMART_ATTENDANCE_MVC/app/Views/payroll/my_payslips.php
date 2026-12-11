<?php
use App\Core\Validator;
$pageTitle = 'Phiếu lương của tôi';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">CÁ NHÂN</div><h1>Phiếu lương của tôi</h1><p class="muted">Chỉ hiển thị bảng lương thuộc tài khoản của bạn.</p></div>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kỳ lương</th><th>Cơ sở</th><th>Ngày công tính lương</th><th>Lương gốc</th><th>Tăng ca</th><th>Thưởng</th><th>Phạt</th><th>Thực lĩnh</th><th>Trạng thái</th><th>Chi tiết</th></tr></thead>
      <tbody>
      <?php foreach ($payslips as $ps): ?>
        <tr>
          <td><strong>Tháng <?= (int)$ps['period_month'] ?>/<?= (int)$ps['period_year'] ?></strong></td>
          <td><?= htmlspecialchars($ps['branch_name']) ?></td>
          <td><?= htmlspecialchars((string)$ps['payable_days']) ?> ngày</td>
          <td><?= Validator::formatMoney($ps['base_pay_amount']) ?></td>
          <td><?= Validator::formatMoney($ps['overtime_amount']) ?></td>
          <td style="color:var(--success);"><?= Validator::formatMoney($ps['bonus_amount']) ?></td>
          <td style="color:var(--danger);"><?= Validator::formatMoney($ps['penalty_amount']) ?></td>
          <td><strong><?= Validator::formatMoney($ps['net_amount']) ?></strong></td>
          <td><span class="badge"><?= htmlspecialchars(strtoupper($ps['payroll_status'])) ?></span></td>
          <td><a class="btn btn-primary btn-sm" href="/payroll/payslip/<?= (int)$ps['id'] ?>">Xem phiếu lương</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payslips): ?><tr><td colspan="10" class="empty">Bạn chưa có phiếu lương nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

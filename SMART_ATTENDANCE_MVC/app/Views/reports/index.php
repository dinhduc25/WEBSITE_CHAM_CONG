<?php
$pageTitle = 'Báo cáo & Xuất CSV';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">BÁO CÁO</div><h1>Bảng công tổng hợp tháng <?= $month ?>/<?= $year ?></h1></div>
  <a class="btn btn-success" href="/reports/export?month=<?= $month ?>&year=<?= $year ?>">Xuất CSV (Excel UTF-8)</a>
</div>

<div class="panel">
  <form method="get" action="/reports" class="form-grid" style="margin-bottom:16px;">
    <div class="form-group"><label>Tháng</label><select name="month"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m===$month?'selected':'' ?>>Tháng <?= $m ?></option><?php endfor; ?></select></div>
    <div class="form-group"><label>Năm</label><input type="number" name="year" value="<?= $year ?>"></div>
    <div class="form-group">
      <label>Cơ sở</label>
      <select name="branch_id"><option value="">Tất cả</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="justify-content:flex-end;"><div><button class="btn btn-primary" type="submit">Xem báo cáo</button></div></div>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã NV</th><th>Họ tên</th><th>Cơ sở</th><th>Ngày làm việc</th><th>Nghỉ phép (ngày)</th><th>Đi muộn (lần / p)</th><th>Về sớm (lần / p)</th><th>OT duyệt (p)</th><th>Tổng giờ làm</th></tr></thead>
      <tbody>
      <?php foreach ($timesheet as $row): ?>
        <tr>
          <td><strong><?= htmlspecialchars($row['employee_code']) ?></strong></td>
          <td><a href="/employees/<?= (int)$row['employee_id'] ?>"><?= htmlspecialchars($row['full_name']) ?></a></td>
          <td><?= htmlspecialchars($row['branch_name']) ?></td>
          <td><?= (int)$row['worked_days'] ?></td>
          <td><?= htmlspecialchars((string)$row['approved_leave_days']) ?></td>
          <td><?= (int)$row['late_count'] ?> lần (<?= (int)$row['total_late_minutes'] ?>p)</td>
          <td><?= (int)$row['early_count'] ?> lần (<?= (int)$row['total_early_minutes'] ?>p)</td>
          <td><?= (int)$row['approved_ot_minutes'] ?></td>
          <td><strong><?= round(((int)$row['total_worked_minutes']) / 60, 1) ?> giờ</strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

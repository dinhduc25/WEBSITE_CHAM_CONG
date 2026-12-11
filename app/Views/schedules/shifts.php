<?php
use App\Core\Csrf;
$pageTitle = 'Quản lý Ca làm việc';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">LỊCH &amp; CA LÀM VIỆC</div><h1>Danh mục Ca làm việc</h1><p class="muted">Định nghĩa giờ bắt đầu, kết thúc, nghỉ giữa ca, thời gian ân hạn đi muộn/về sớm và ca qua đêm.</p></div>
</div>

<div class="panel">
  <h2>Tạo ca làm việc mới</h2>
  <form method="post" action="/shifts" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Tên ca *</label><input type="text" name="name" required placeholder="Ca Sáng"></div>
    <div class="form-group"><label>Mã ca</label><input type="text" name="code" placeholder="CA-SANG"></div>
    <div class="form-group">
      <label>Áp dụng cho cơ sở</label>
      <select name="branch_id"><option value="">Toàn công ty</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group"><label>Giờ bắt đầu *</label><input type="time" name="start_time" required value="08:00"></div>
    <div class="form-group"><label>Giờ kết thúc *</label><input type="time" name="end_time" required value="17:00"></div>
    <div class="form-group"><label>Nghỉ giữa ca (phút)</label><input type="number" name="break_minutes" value="60" min="0"></div>
    <div class="form-group"><label>Ân hạn đi muộn (phút)</label><input type="number" name="late_grace_minutes" value="15" min="0"></div>
    <div class="form-group"><label>Ân hạn về sớm (phút)</label><input type="number" name="early_leave_grace_minutes" value="10" min="0"></div>
    <div class="form-group" style="justify-content:center;">
      <label class="checkbox-inline"><input type="checkbox" name="crosses_midnight"> Ca làm việc qua nửa đêm (hôm sau)</label>
    </div>
    <div class="form-group full"><div><button class="btn btn-primary" type="submit">+ Tạo ca làm việc</button></div></div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách ca làm việc</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mã</th><th>Tên ca</th><th>Cơ sở</th><th>Khung giờ</th><th>Nghỉ (p)</th><th>Ân hạn muộn/sớm</th><th>Qua đêm</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($shifts as $s): ?>
        <tr>
          <td><span class="badge"><?= htmlspecialchars($s['code'] ?? '—') ?></span></td>
          <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
          <td><?= htmlspecialchars($s['branch_name'] ?? 'Toàn công ty') ?></td>
          <td><?= substr($s['start_time'], 0, 5) ?> → <?= substr($s['end_time'], 0, 5) ?></td>
          <td><?= (int)$s['break_minutes'] ?></td>
          <td><?= (int)$s['late_grace_minutes'] ?>p / <?= (int)$s['early_leave_grace_minutes'] ?>p</td>
          <td><?= $s['crosses_midnight'] ? '<span class="badge badge-warning">Qua ngày</span>' : 'Trong ngày' ?></td>
          <td><span class="badge badge-success"><?= htmlspecialchars($s['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

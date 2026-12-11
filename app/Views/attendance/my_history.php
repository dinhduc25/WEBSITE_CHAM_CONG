<?php
use App\Core\Csrf;
$pageTitle = 'Lịch sử chấm công của tôi';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">CÁ NHÂN</div><h1>Lịch sử chấm công &amp; Đề xuất chỉnh sửa</h1><p class="muted">Dữ liệu chấm công gốc luôn được bảo toàn; yêu cầu sửa giờ được ghi nhận riêng.</p></div>
  <form method="get" action="/my-attendance" style="display:flex;gap:8px;align-items:center;">
    <select name="month" style="width:auto;"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m===$month?'selected':'' ?>>Tháng <?= $m ?></option><?php endfor; ?></select>
    <input type="number" name="year" value="<?= $year ?>" style="width:90px;">
    <button class="btn btn-outline btn-sm" type="submit">Xem</button>
  </form>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Bảng chấm công tháng <?= $month ?>/<?= $year ?></h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Ca</th><th>Check-in</th><th>Check-out</th><th>Muộn/Sớm</th><th>Làm (p)</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($attendances as $a): ?>
          <tr>
            <td><strong><?= htmlspecialchars($a['work_date']) ?></strong></td>
            <td><?= htmlspecialchars($a['shift_name'] ?? 'Ngoài lịch') ?></td>
            <td><?= htmlspecialchars($a['check_in_at'] ?? '—') ?><br><small class="muted"><?= htmlspecialchars((string)$a['check_in_method']) ?></small></td>
            <td><?= htmlspecialchars($a['check_out_at'] ?? '—') ?><br><small class="muted"><?= htmlspecialchars((string)$a['check_out_method']) ?></small></td>
            <td><?= (int)$a['late_minutes'] ?>p / <?= (int)$a['early_leave_minutes'] ?>p</td>
            <td><?= (int)$a['worked_minutes'] ?></td>
            <td>
              <span class="badge <?= $a['status'] === 'present' ? 'badge-success' : ($a['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($a['status']) ?></span>
              <?= $a['is_adjusted'] ? '<span class="badge">Đã điều chỉnh</span>' : '' ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$attendances): ?><tr><td colspan="7" class="empty">Không có dữ liệu trong tháng này.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Gửi yêu cầu chỉnh sửa giờ công</h2>
    <form method="post" action="/corrections" class="form-grid" style="grid-template-columns:1fr;">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Chọn ngày chấm công cần chỉnh *</label>
        <select name="attendance_id" required>
          <?php foreach ($attendances as $a): ?>
            <option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['work_date'] . ' · CI: ' . ($a['check_in_at'] ?? '—') . ' · CO: ' . ($a['check_out_at'] ?? '—')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Mục cần chỉnh *</label>
        <select name="field_name" id="corrFieldName">
          <option value="check_in_at">Giờ Check-in</option>
          <option value="check_out_at">Giờ Check-out</option>
          <option value="both">Cả Check-in &amp; Check-out</option>
        </select>
      </div>
      <div class="form-group" id="wrapReqCi">
        <label>Giờ Check-in đề xuất</label>
        <input type="datetime-local" name="requested_check_in_at">
      </div>
      <div class="form-group" id="wrapReqCo" style="display:none;">
        <label>Giờ Check-out đề xuất</label>
        <input type="datetime-local" name="requested_check_out_at">
      </div>
      <div class="form-group">
        <label>Lý do chỉnh sửa *</label>
        <textarea name="reason" required placeholder="VD: Quên bấm check-in/out, có mặt họp lúc 08:00..."></textarea>
      </div>
      <div><button class="btn btn-primary" type="submit" <?= !$attendances ? 'disabled' : '' ?>>Gửi yêu cầu chỉnh sửa</button></div>
    </form>

    <h3 style="margin-top:22px;">Yêu cầu đã gửi</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Loại</th><th>Trạng thái</th><th>Ghi chú duyệt</th></tr></thead>
        <tbody>
        <?php foreach ($myCorrections as $mc): ?>
          <tr>
            <td><?= htmlspecialchars($mc['work_date']) ?></td>
            <td><?= htmlspecialchars($mc['field_name']) ?></td>
            <td><span class="badge <?= $mc['status'] === 'approved' ? 'badge-success' : ($mc['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($mc['status']) ?></span></td>
            <td><?= htmlspecialchars($mc['review_note'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$myCorrections): ?><tr><td colspan="4" class="empty">Chưa có yêu cầu chỉnh sửa nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.getElementById('corrFieldName')?.addEventListener('change', (e) => {
  const v = e.target.value;
  document.getElementById('wrapReqCi').style.display = (v === 'check_in_at' || v === 'both') ? 'flex' : 'none';
  document.getElementById('wrapReqCo').style.display = (v === 'check_out_at' || v === 'both') ? 'flex' : 'none';
});
</script>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

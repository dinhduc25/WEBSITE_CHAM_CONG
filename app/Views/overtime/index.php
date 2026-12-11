<?php
use App\Core\Auth;
use App\Core\Csrf;
$pageTitle = 'Duyệt tăng ca';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PHÊ DUYỆT</div><h1>Duyệt đơn làm thêm giờ (Overtime)</h1></div>
  <div style="display:flex;gap:6px;">
    <a class="btn btn-sm <?= $status === 'pending' ? 'btn-primary' : 'btn-outline' ?>" href="/overtime?status=pending">Chờ duyệt</a>
    <a class="btn btn-sm <?= $status === 'approved' ? 'btn-primary' : 'btn-outline' ?>" href="/overtime?status=approved">Đã duyệt</a>
    <a class="btn btn-sm <?= $status === 'rejected' ? 'btn-primary' : 'btn-outline' ?>" href="/overtime?status=rejected">Từ chối</a>
  </div>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nhân viên</th><th>Ngày</th><th>Khoảng giờ</th><th>Phút đề xuất</th><th>Lý do</th><th>Trạng thái</th><th>Phê duyệt</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <?php $isSelf = ((int)$r['requested_by'] === (int)Auth::id() || (int)$r['employee_id'] === (int)(Auth::employeeId() ?? 0)); ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($r['employee_code'] . ' · ' . $r['branch_name']) ?></small></td>
          <td><?= htmlspecialchars($r['work_date']) ?></td>
          <td><?= substr($r['start_at'],11,5) ?> → <?= substr($r['end_at'],11,5) ?></td>
          <td><?= (int)$r['requested_minutes'] ?> phút</td>
          <td style="max-width:220px;white-space:normal;"><?= htmlspecialchars($r['reason'] ?? '') ?></td>
          <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <?php if ($isSelf): ?>
                <span class="badge badge-danger">Không thể tự duyệt</span>
              <?php else: ?>
                <form method="post" action="/overtime/review" style="display:grid;gap:6px;min-width:210px;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                  <input type="number" name="approved_minutes" value="<?= (int)$r['requested_minutes'] ?>" min="0" placeholder="Phút duyệt">
                  <input type="text" name="review_note" required placeholder="Ghi chú duyệt...">
                  <div style="display:flex;gap:6px;">
                    <button class="btn btn-success btn-sm" name="decision" value="approved" type="submit">Duyệt</button>
                    <button class="btn btn-danger btn-sm" name="decision" value="rejected" type="submit">Từ chối</button>
                  </div>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <small class="muted">Duyệt <?= (int)($r['approved_minutes'] ?? 0) ?>p · <?= htmlspecialchars(($r['reviewer_name'] ?? '') . ': ' . ($r['review_note'] ?? '')) ?></small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="7" class="empty">Không có đơn tăng ca nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

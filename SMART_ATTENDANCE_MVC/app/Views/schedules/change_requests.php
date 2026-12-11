<?php
use App\Core\Auth;
use App\Core\Csrf;
$pageTitle = 'Duyệt yêu cầu đổi lịch';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PHÊ DUYỆT</div><h1>Yêu cầu đổi lịch làm việc</h1><p class="muted">Lưu giữ đầy đủ lịch cũ và lịch mới đề xuất. Không thể tự duyệt yêu cầu của bản thân.</p></div>
  <div style="display:flex;gap:6px;">
    <a class="btn btn-sm <?= $status === 'pending' ? 'btn-primary' : 'btn-outline' ?>" href="/schedule-changes?status=pending">Chờ duyệt</a>
    <a class="btn btn-sm <?= $status === 'approved' ? 'btn-primary' : 'btn-outline' ?>" href="/schedule-changes?status=approved">Đã duyệt</a>
    <a class="btn btn-sm <?= $status === 'rejected' ? 'btn-primary' : 'btn-outline' ?>" href="/schedule-changes?status=rejected">Từ chối</a>
  </div>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nhân viên</th><th>Ngày</th><th>Dữ liệu cũ → Đề xuất mới</th><th>Lý do</th><th>Trạng thái</th><th>Thao tác duyệt</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <?php $isSelf = ((int)$r['requested_by'] === (int)Auth::id() || (int)$r['employee_id'] === (int)(Auth::employeeId() ?? 0)); ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($r['employee_code'] . ' · ' . $r['branch_name']) ?></small></td>
          <td><?= htmlspecialchars($r['target_work_date']) ?></td>
          <td style="min-width:250px;white-space:normal;">
            <div class="diff-box">
              <div><strong>Cũ:</strong><br><code><?= htmlspecialchars((string)($r['old_data'] ?? 'Không có ca')) ?></code></div>
              <div><strong>Mới:</strong><br><code><?= htmlspecialchars((string)$r['requested_data']) ?></code></div>
            </div>
          </td>
          <td style="max-width:220px;white-space:normal;"><?= htmlspecialchars($r['reason']) ?></td>
          <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <?php if ($isSelf): ?>
                <span class="badge badge-danger">Không thể tự duyệt</span>
              <?php else: ?>
                <form method="post" action="/schedule-changes/review" style="display:grid;gap:6px;min-width:200px;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                  <input type="text" name="review_note" required placeholder="Ghi chú duyệt...">
                  <div style="display:flex;gap:6px;">
                    <button class="btn btn-success btn-sm" name="decision" value="approved" type="submit">Duyệt</button>
                    <button class="btn btn-danger btn-sm" name="decision" value="rejected" type="submit">Từ chối</button>
                  </div>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <small class="muted"><?= htmlspecialchars(($r['reviewer_name'] ?? '') . ': ' . ($r['review_note'] ?? '')) ?></small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="6" class="empty">Không có yêu cầu đổi lịch nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

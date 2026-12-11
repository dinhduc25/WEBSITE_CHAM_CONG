<?php
use App\Core\Csrf;
use App\Core\Validator;
$pageTitle = 'Chính sách lương cơ sở';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">TÍNH LƯƠNG</div>
    <h1>Chính sách lương theo từng Cơ sở</h1>
    <p class="muted">Mỗi cơ sở chọn đúng 01 mô hình lương gốc (Cố định tháng điều chỉnh hoặc Theo ngày công) để tránh tính trùng lương cơ bản. Chính sách được snapshot vào từng kỳ lương.</p>
  </div>
</div>

<div class="panel">
  <h2>Tạo / Cập nhật chính sách lương mới cho cơ sở</h2>
  <form method="post" action="/payroll/policies" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label>Cơ sở *</label>
      <select name="branch_id" required>
        <?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Tên chính sách *</label><input type="text" name="name" required placeholder="Chính sách lương Q1 2026"></div>
    <div class="form-group">
      <label>Mô hình lương gốc (chọn 1) *</label>
      <select name="base_calculation_model" required>
        <option value="monthly_fixed_adjusted">1. Lương cố định tháng (điều chỉnh theo ngày vắng)</option>
        <option value="attendance_based">2. Lương theo ngày công thực tế + phép hưởng lương</option>
      </select>
    </div>
    <div class="form-group"><label>Mức mặc định (tháng hoặc ngày)</label><input type="number" name="default_fixed_salary" value="15000000" step="10000"></div>
    <div class="form-group"><label>Ngày công chuẩn/tháng</label><input type="number" step="0.5" name="standard_workdays" value="22"></div>
    <div class="form-group"><label>Giờ chuẩn/ngày</label><input type="number" step="0.5" name="standard_hours_per_day" value="8"></div>
    <div class="form-group"><label>Hệ số tăng ca ngày thường</label><input type="number" step="0.1" name="overtime_multiplier" value="1.5"></div>
    <div class="form-group"><label>Hệ số tăng ca cuối tuần</label><input type="number" step="0.1" name="weekend_overtime_multiplier" value="2.0"></div>
    <div class="form-group"><label>Hệ số tăng ca ngày lễ</label><input type="number" step="0.1" name="holiday_overtime_multiplier" value="3.0"></div>
    <div class="form-group">
      <label>Phạt đi muộn</label>
      <select name="late_penalty_mode">
        <option value="per_minute">Theo phút</option><option value="fixed">Cố định mỗi lần</option><option value="none">Không phạt</option>
      </select>
    </div>
    <div class="form-group"><label>Mức phạt đi muộn (VNĐ)</label><input type="number" name="late_penalty_amount" value="2000" step="500"></div>
    <div class="form-group">
      <label>Phạt về sớm</label>
      <select name="early_leave_penalty_mode">
        <option value="per_minute">Theo phút</option><option value="fixed">Cố định mỗi lần</option><option value="none">Không phạt</option>
      </select>
    </div>
    <div class="form-group"><label>Mức phạt về sớm (VNĐ)</label><input type="number" name="early_leave_penalty_amount" value="2000" step="500"></div>
    <div class="form-group">
      <label>Khấu trừ ngày vắng (với lương cố định)</label>
      <select name="absence_deduction_mode">
        <option value="prorated_day">Chia theo ngày công chuẩn</option><option value="fixed">Số tiền cố định/ngày</option><option value="none">Không trừ</option>
      </select>
    </div>
    <div class="form-group"><label>Mức trừ cố định/ngày vắng</label><input type="number" name="absence_deduction_amount" value="0" step="10000"></div>
    <div class="form-group">
      <label>Làm tròn thực lĩnh</label>
      <select name="rounding_rule">
        <option value="nearest_1000">Làm tròn 1.000₫</option><option value="nearest_100">Làm tròn 100₫</option><option value="nearest_1">Làm tròn 1₫</option><option value="none">Không làm tròn</option>
      </select>
    </div>
    <div class="form-group"><label>Hiệu lực từ ngày *</label><input type="date" name="effective_from" required value="<?= date('Y-m-01') ?>"></div>
    <div class="form-group"><label>Đến ngày (tùy chọn)</label><input type="date" name="effective_to"></div>
    <div class="form-group" style="justify-content:center;"><label class="checkbox-inline"><input type="checkbox" name="is_active" checked> Đặt làm chính sách đang kích hoạt</label></div>
    <div class="form-group full"><div><button class="btn btn-primary" type="submit">Lưu chính sách lương</button></div></div>
  </form>
</div>

<div class="panel">
  <h2>Danh sách chính sách lương các cơ sở</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Cơ sở</th><th>Tên chính sách</th><th>Mô hình lương gốc</th><th>Chuẩn công</th><th>OT</th><th>Phạt muộn</th><th>Hiệu lực</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($policies as $p): ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['branch_name']) ?></strong></td>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><span class="badge"><?= $p['base_calculation_model'] === 'monthly_fixed_adjusted' ? 'Cố định tháng' : 'Theo ngày công' ?></span></td>
          <td><?= htmlspecialchars((string)$p['standard_workdays']) ?> ngày · <?= htmlspecialchars((string)$p['standard_hours_per_day']) ?>h</td>
          <td>x<?= htmlspecialchars((string)$p['overtime_multiplier']) ?></td>
          <td><?= htmlspecialchars($p['late_penalty_mode']) ?> (<?= Validator::formatMoney($p['late_penalty_amount']) ?>)</td>
          <td><?= htmlspecialchars($p['effective_from']) ?> → <?= htmlspecialchars($p['effective_to'] ?? 'Hiện tại') ?></td>
          <td><span class="badge <?= $p['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>

<?php
use App\Core\Csrf;

$activeTab = ($activeTab ?? ($_GET['tab'] ?? 'login')) === 'register' ? 'register' : 'login';
$oldReg = $oldReg ?? [];
$loginEmail = $loginEmail ?? '';
$pageTitle = 'Trang chủ · Đăng nhập & Đăng ký';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= htmlspecialchars($pageTitle . ' · SMART ATTENDANCE') ?></title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="home-body">
  <header class="home-nav">
    <div class="home-container home-nav-inner">
      <a class="home-brand" href="/">
        <span class="logo-mark">SA</span>
        <span>
          <strong>SMART ATTENDANCE</strong>
          <small>HRM · Chấm công · Bảng lương</small>
        </span>
      </a>

      <nav class="home-links" aria-label="Điều hướng trang chủ">
        <a href="#features">Tính năng</a>
        <a href="#roles">Luồng vai trò</a>
        <a href="#auth-portal" data-switch-tab="login">Đăng nhập</a>
        <a href="#auth-portal" class="btn btn-primary btn-sm" data-switch-tab="register">Đăng ký doanh nghiệp</a>
      </nav>

      <button class="menu-toggle home-menu-btn" id="homeNavToggle" type="button" aria-label="Mở menu">☰</button>
    </div>
    <div class="home-mobile-menu" id="homeMobileMenu">
      <a href="#features">Tính năng nổi bật</a>
      <a href="#roles">Luồng Admin · HR · Nhân viên</a>
      <a href="#auth-portal" data-switch-tab="login">Đăng nhập tài khoản</a>
      <a href="#auth-portal" data-switch-tab="register">Đăng ký doanh nghiệp</a>
    </div>
  </header>

  <main>
    <section class="home-hero">
      <div class="home-container home-hero-grid">
        <div class="hero-banner-card">
          <div class="hero-pill">● HỆ THỐNG CHẤM CÔNG &amp; QUẢN LÝ NHÂN SỰ ĐA NỀN TẢNG</div>
          <h1>Một luồng quản trị thông minh cho <span class="text-gradient">Admin, HR và Nhân viên</span></h1>
          <p class="hero-desc">
            Tối ưu trải nghiệm trên cả <strong>máy tính</strong> lẫn <strong>điện thoại</strong>. Đồng bộ xuyên suốt từ cấp tài khoản nhân sự, phân ca làm việc, chấm công GPS/Ảnh, duyệt đơn đến bảng lương tự động.
          </p>

          <div class="hero-cta-row">
            <a href="#auth-portal" class="btn btn-primary btn-lg" data-switch-tab="login">Đăng nhập ngay</a>
            <a href="#auth-portal" class="btn btn-hero-outline btn-lg" data-switch-tab="register">Tạo không gian doanh nghiệp</a>
          </div>

          <div class="hero-metrics">
            <div class="hero-metric">
              <strong>3 Giao diện riêng</strong>
              <span>Admin · HR · Nhân viên</span>
            </div>
            <div class="hero-metric">
              <strong>PC &amp; Mobile</strong>
              <span>Tương thích mọi màn hình</span>
            </div>
            <div class="hero-metric">
              <strong>Đồng bộ tức thì</strong>
              <span>Thông báo cấp TK tự động</span>
            </div>
          </div>

          <div class="hero-flow-strip">
            <div class="flow-chip"><strong>1. Admin / HR</strong><span>Tạo TK &amp; MK cho nhân viên</span></div>
            <span class="flow-arrow">→</span>
            <div class="flow-chip"><strong>2. Nhân viên</strong><span>Chấm công &amp; gửi đơn từ</span></div>
            <span class="flow-arrow">→</span>
            <div class="flow-chip"><strong>3. Quản lý</strong><span>Theo dõi lịch sử &amp; tính lương</span></div>
          </div>
        </div>

        <div class="auth-portal-card" id="auth-portal">
          <div class="auth-tabs" role="tablist">
            <button type="button" class="auth-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>" data-auth-tab="login" role="tab">
              Đăng nhập
            </button>
            <button type="button" class="auth-tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>" data-auth-tab="register" role="tab">
              Đăng ký công ty
            </button>
          </div>

          <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="notice success"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
          <?php endif; ?>
          <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="notice error"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
          <?php endif; ?>

          <!-- Tab: Đăng nhập -->
          <div class="auth-tab-panel <?= $activeTab === 'login' ? 'active' : '' ?>" id="panel-login">
            <div class="auth-panel-head">
              <h2>Chào mừng trở lại</h2>
              <p class="muted">Đăng nhập để tự động chuyển vào giao diện theo vai trò của bạn.</p>
            </div>

            <?php if (!empty($error)): ?>
              <div class="notice error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" action="/login" class="form-grid" style="grid-template-columns:1fr;">
              <?= Csrf::field() ?>
              <div class="form-group">
                <label for="loginEmail">Email đăng nhập</label>
                <input id="loginEmail" type="email" name="email" required autocomplete="username" value="<?= htmlspecialchars($loginEmail) ?>" placeholder="name@company.vn">
              </div>
              <div class="form-group">
                <label for="loginPassword">Mật khẩu</label>
                <div class="password-wrap">
                  <input id="loginPassword" type="password" name="password" required autocomplete="current-password" placeholder="Nhập mật khẩu...">
                  <button type="button" class="pw-toggle" data-toggle-pw="loginPassword" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
                </div>
              </div>
              <button class="btn btn-primary btn-block btn-lg" type="submit">Đăng nhập vào hệ thống</button>
            </form>

            <div class="auth-links-row">
              <a href="/forgot-password">Quên mật khẩu?</a>
              <button type="button" class="link-btn" data-switch-tab="register">Chưa có công ty? Đăng ký →</button>
            </div>

            <div class="auth-hint-box">
              <strong>Lưu ý cho Nhân viên:</strong> Tài khoản &amp; mật khẩu đăng nhập do <strong>Admin</strong> hoặc <strong>HR</strong> của công ty tạo và cấp phát.
            </div>
          </div>

          <!-- Tab: Đăng ký doanh nghiệp -->
          <div class="auth-tab-panel <?= $activeTab === 'register' ? 'active' : '' ?>" id="panel-register">
            <div class="auth-panel-head">
              <h2>Đăng ký không gian doanh nghiệp</h2>
              <p class="muted">Khởi tạo tài khoản <strong>Admin công ty</strong> để bắt đầu quản lý nhân sự.</p>
            </div>

            <?php if (!empty($regError)): ?>
              <div class="notice error"><?= htmlspecialchars($regError) ?></div>
            <?php endif; ?>

            <form method="post" action="/register" class="form-grid auth-reg-grid">
              <?= Csrf::field() ?>
              <div class="form-group full">
                <label for="regCompanyName">Tên công ty / Doanh nghiệp *</label>
                <input id="regCompanyName" type="text" name="company_name" required value="<?= htmlspecialchars($oldReg['company_name'] ?? '') ?>" placeholder="VD: Công ty TNHH Công Nghệ Biển Xanh">
              </div>
              <div class="form-group">
                <label for="regCompanyCode">Mã công ty (A-Z, 0-9)</label>
                <input id="regCompanyCode" type="text" name="company_code" value="<?= htmlspecialchars($oldReg['company_code'] ?? '') ?>" placeholder="Tự tạo nếu để trống">
              </div>
              <div class="form-group">
                <label for="regBranchName">Tên trụ sở chính</label>
                <input id="regBranchName" type="text" name="branch_name" value="<?= htmlspecialchars($oldReg['branch_name'] ?? 'Trụ sở chính') ?>" placeholder="Trụ sở chính">
              </div>
              <div class="form-group">
                <label for="regAdminName">Họ tên Quản trị viên *</label>
                <input id="regAdminName" type="text" name="name" required value="<?= htmlspecialchars($oldReg['name'] ?? '') ?>" placeholder="Nguyễn Văn A">
              </div>
              <div class="form-group">
                <label for="regPhone">Số điện thoại</label>
                <input id="regPhone" type="text" name="phone" value="<?= htmlspecialchars($oldReg['phone'] ?? '') ?>" placeholder="0901234567">
              </div>
              <div class="form-group full">
                <label for="regEmail">Email đăng nhập Admin *</label>
                <input id="regEmail" type="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($oldReg['email'] ?? '') ?>" placeholder="admin@company.vn">
              </div>
              <div class="form-group">
                <label for="regPassword">Mật khẩu (&ge; 8 ký tự) *</label>
                <div class="password-wrap">
                  <input id="regPassword" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự">
                  <button type="button" class="pw-toggle" data-toggle-pw="regPassword">Hiện</button>
                </div>
              </div>
              <div class="form-group">
                <label for="regPasswordConfirm">Xác nhận mật khẩu *</label>
                <div class="password-wrap">
                  <input id="regPasswordConfirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Nhập lại mật khẩu">
                  <button type="button" class="pw-toggle" data-toggle-pw="regPasswordConfirm">Hiện</button>
                </div>
              </div>
              <div class="form-group full">
                <button class="btn btn-success btn-block btn-lg" type="submit">Đăng ký &amp; Mở trang Admin</button>
              </div>
            </form>

            <div class="auth-links-row">
              <span class="muted">Đã có tài khoản?</span>
              <button type="button" class="link-btn" data-switch-tab="login">← Quay lại Đăng nhập</button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="home-section" id="roles">
      <div class="home-container">
        <div class="section-head">
          <div class="eyebrow">3 GIAO DIỆN CHUYÊN BIỆT</div>
          <h2>Thiết kế riêng biệt, liên kết chặt chẽ theo từng vai trò</h2>
          <p class="muted">Mỗi tài khoản sau khi đăng nhập sẽ vào đúng không gian làm việc phù hợp trên cả máy tính và điện thoại.</p>
        </div>

        <div class="grid-3">
          <article class="role-showcase-card role-card-admin">
            <div class="role-badge-pill admin">ADMIN CÔNG TY</div>
            <h3>Quản trị &amp; Giám sát tập trung</h3>
            <ul class="clean-list">
              <li>Tạo tài khoản &amp; mật khẩu cho nhân viên, tự động báo cho HR và chặn tạo trùng.</li>
              <li>Quản lý <strong>lịch sử chấm công từng nhân viên</strong> theo ngày, tháng, cơ sở.</li>
              <li>Không thực hiện chấm công cá nhân, giao diện tinh gọn không nhật ký rườm rà.</li>
              <li>Phân quyền HR, cơ cấu phòng ban, chính sách &amp; kỳ lương.</li>
            </ul>
          </article>

          <article class="role-showcase-card role-card-hr">
            <div class="role-badge-pill hr">PHÒNG NHÂN SỰ (HR)</div>
            <h3>Vận hành nhân sự &amp; Duyệt đơn</h3>
            <ul class="clean-list">
              <li>Tạo hồ sơ &amp; cấp TK/MK cho nhân viên, đồng bộ thông báo ngay với Admin.</li>
              <li>Xây dựng ca làm việc, phân lịch trực tiếp và duyệt yêu cầu đổi ca.</li>
              <li>Giám sát chấm công theo thời gian thực, duyệt sửa công, nghỉ phép &amp; tăng ca.</li>
              <li>Tổng hợp báo cáo công và chuẩn bị dữ liệu tính lương hàng tháng.</li>
            </ul>
          </article>

          <article class="role-showcase-card role-card-emp">
            <div class="role-badge-pill emp">NHÂN VIÊN</div>
            <h3>Tự phục vụ nhanh trên mọi thiết bị</h3>
            <ul class="clean-list">
              <li>Đăng nhập bằng TK/MK do Admin hoặc HR cấp phát.</li>
              <li>Check-in / Check-out bằng Thủ công, Chụp ảnh hoặc GPS bán kính 50m.</li>
              <li>Xem lịch làm việc, lịch sử chấm công cá nhân và gửi yêu cầu sửa giờ công.</li>
              <li>Đăng ký nghỉ phép, tăng ca và theo dõi phiếu lương minh bạch.</li>
            </ul>
          </article>
        </div>
      </div>
    </section>

    <section class="home-section home-section-alt" id="features">
      <div class="home-container">
        <div class="section-head">
          <div class="eyebrow">TỐI ƯU VẬN HÀNH</div>
          <h2>Quy trình khép kín, không bỏ sót thông tin</h2>
        </div>
        <div class="grid-4">
          <div class="feature-tile">
            <div class="feature-icon">🔐</div>
            <h3>Chống trùng TK/MK</h3>
            <p class="muted">Khi Admin hoặc HR đã tạo tài khoản cho nhân viên, người còn lại nhận thông báo và hệ thống báo lỗi nếu tạo trùng.</p>
          </div>
          <div class="feature-tile">
            <div class="feature-icon">📍</div>
            <h3>Chấm công GPS &amp; Ảnh</h3>
            <p class="muted">Xác thực vị trí theo tọa độ cơ sở 50m, chụp ảnh camera trực tiếp trên điện thoại hoặc máy tính.</p>
          </div>
          <div class="feature-tile">
            <div class="feature-icon">📱</div>
            <h3>Responsive PC &amp; Mobile</h3>
            <p class="muted">Thanh điều hướng gọn nhẹ, nút bấm lớn dễ chạm trên điện thoại, bảng dữ liệu cuộn mượt trên màn hình nhỏ.</p>
          </div>
          <div class="feature-tile">
            <div class="feature-icon">💳</div>
            <h3>Bảng lương chính xác</h3>
            <p class="muted">Tự động liên kết ngày công, đi muộn, về sớm, nghỉ phép, tăng ca và thưởng phạt vào phiếu lương từng kỳ.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="home-footer">
    <div class="home-container home-footer-inner">
      <span><strong>SMART ATTENDANCE</strong> · Hệ thống Quản lý Nhân sự, Chấm công &amp; Tính lương</span>
      <span class="muted">Hỗ trợ Desktop &amp; Mobile</span>
    </div>
  </footer>

  <script src="/assets/js/app.js"></script>
</body>
</html>

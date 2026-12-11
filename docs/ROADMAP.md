# Lộ trình hoàn thiện chức năng

## V1 - Nền tảng MVC
- MVC/OOP, Router, PDO prepared statements, session, CSRF.
- Đăng nhập/đăng xuất.
- Tenant schema: company_id, branch_id.
- Super Admin tạo công ty; HR/Admin xem danh sách nhân viên cùng tenant.

## V2 - Nhân sự
- CRUD công ty/cơ sở/phòng ban/chức vụ/nhân viên.
- Gán vai trò HR trên user nhưng vẫn giữ employee profile.
- Hồ sơ nhân viên và lịch sử công tác.

## V3 - Lịch và chấm công
- Tạo ca, xếp lịch theo ngày.
- Check-in/out bằng manual/photo/GPS.
- GPS kiểm tra server-side theo bán kính cấu hình (mặc định 50m).
- Đối chiếu ca để tính đi muộn/về sớm.

## V4 - Yêu cầu chỉnh sửa
- Nhân viên gửi yêu cầu sửa lịch/giờ công.
- HR/Admin duyệt; không tự duyệt yêu cầu của chính mình.
- Lưu dữ liệu cũ/mới và audit log bất biến ở tầng ứng dụng.

## V5 - Lương
- Chính sách lương theo cơ sở, có ngày hiệu lực.
- Lương cố định + ngày công + tăng ca + thưởng - phạt.
- Snapshot chính sách vào payroll_details để không thay đổi kỳ lương cũ.

## V6 - Báo cáo và vận hành
- Báo cáo Excel/PDF, thông báo, audit viewer.
- Kiểm thử bảo mật tenant isolation, upload, CSRF, quyền duyệt.

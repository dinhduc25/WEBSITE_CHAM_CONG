<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class AttendanceService
{
    /**
     * Authoritative server-side Check-in / Check-out workflow.
     */
    public static function recordPunch(
        int $companyId,
        int $employeeId,
        string $eventType,
        string $method,
        ?float $lat,
        ?float $lng,
        ?float $accuracyM,
        ?array $uploadedFile,
        ?string $base64Photo
    ): array {
        if (!in_array($eventType, ['check_in', 'check_out'], true)) {
            throw new \RuntimeException('Loại sự kiện chấm công không hợp lệ.');
        }
        if (!in_array($method, ['manual', 'photo', 'gps'], true)) {
            throw new \RuntimeException('Phương thức chấm công không hợp lệ.');
        }

        $pdo = Database::connection();
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Load employee & branch settings
        $empStmt = $pdo->prepare(
            'SELECT e.*, b.name AS branch_name, b.latitude AS branch_lat, b.longitude AS branch_lng, b.gps_radius_m,
                    bs.allow_manual_checkin, bs.allow_photo_checkin, bs.allow_gps_checkin,
                    bs.allow_unscheduled_checkin, bs.max_gps_accuracy_m, bs.require_checkout_photo
             FROM employees e
             JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
             LEFT JOIN branch_settings bs ON bs.company_id = e.company_id AND bs.branch_id = e.branch_id
             WHERE e.company_id = ? AND e.id = ? LIMIT 1'
        );
        $empStmt->execute([$companyId, $employeeId]);
        $emp = $empStmt->fetch();
        if (!$emp || $emp['status'] !== 'active') {
            throw new \RuntimeException('Nhân viên không ở trạng thái đang làm việc.');
        }

        $branchId = (int)$emp['branch_id'];
        if ($method === 'manual' && (int)($emp['allow_manual_checkin'] ?? 1) !== 1) {
            throw new \RuntimeException('Cơ sở của bạn không cho phép chấm công thủ công.');
        }
        if ($method === 'photo' && (int)($emp['allow_photo_checkin'] ?? 1) !== 1) {
            throw new \RuntimeException('Cơ sở của bạn không bật chấm công bằng ảnh.');
        }
        if ($method === 'gps' && (int)($emp['allow_gps_checkin'] ?? 1) !== 1) {
            throw new \RuntimeException('Cơ sở của bạn không bật chấm công bằng GPS.');
        }

        // Validate Photo method (required on BOTH check-in and check-out)
        $photoPath = null;
        if ($method === 'photo') {
            $photoPath = ImageService::saveAttendancePhoto($companyId, $employeeId, $uploadedFile, $base64Photo);
        }

        // Validate GPS method against active work_locations or branch coordinates
        $workLocationId = null;
        $distanceM = null;
        if ($method === 'gps') {
            if ($lat === null || $lng === null || !GPSService::isValidCoordinate($lat, $lng)) {
                throw new \RuntimeException('Vui lòng cấp quyền truy cập GPS hợp lệ từ trình duyệt.');
            }
            $maxAcc = (int)($emp['max_gps_accuracy_m'] ?? 150);
            if ($accuracyM !== null && $accuracyM > $maxAcc) {
                throw new \RuntimeException("Độ chính xác GPS ({$accuracyM}m) vượt ngưỡng cho phép ({$maxAcc}m). Vui lòng thử lại ở nơi thoáng hơn.");
            }

            $locStmt = $pdo->prepare(
                'SELECT id, name, latitude, longitude, radius_m FROM work_locations
                 WHERE company_id = ? AND branch_id = ? AND status = "active"'
            );
            $locStmt->execute([$companyId, $branchId]);
            $locations = $locStmt->fetchAll();

            if (!$locations && $emp['branch_lat'] !== null && $emp['branch_lng'] !== null) {
                $locations = [[
                    'id' => null,
                    'name' => $emp['branch_name'],
                    'latitude' => $emp['branch_lat'],
                    'longitude' => $emp['branch_lng'],
                    'radius_m' => $emp['gps_radius_m'] ?? 50,
                ]];
            }

            if (!$locations) {
                throw new \RuntimeException('Cơ sở chưa cấu hình tọa độ GPS. Vui lòng liên hệ Admin.');
            }

            $bestDist = null;
            $bestLoc = null;
            foreach ($locations as $loc) {
                $d = GPSService::distanceMeters($lat, $lng, (float)$loc['latitude'], (float)$loc['longitude']);
                if ($bestDist === null || $d < $bestDist) {
                    $bestDist = $d;
                    $bestLoc = $loc;
                }
            }
            $allowedRadius = (int)($bestLoc['radius_m'] ?? 50);
            $within = $bestDist <= $allowedRadius ? 1 : 0;
            $workLocationId = $bestLoc['id'] ? (int)$bestLoc['id'] : null;
            $distanceM = $bestDist;

            // Log GPS attempt before potential rejection
            $pdo->prepare(
                'INSERT INTO location_logs(company_id, branch_id, employee_id, work_location_id, latitude, longitude, reported_accuracy_m, distance_m, allowed_radius_m, within_geofence)
                 VALUES(?,?,?,?,?,?,?,?,?,?)'
            )->execute([$companyId, $branchId, $employeeId, $workLocationId, $lat, $lng, $accuracyM, $bestDist, $allowedRadius, $within]);

            if (!$within) {
                throw new \RuntimeException(sprintf(
                    'Vị trí của bạn cách "%s" %.1fm, vượt quá bán kính cho phép %dm.',
                    $bestLoc['name'],
                    $bestDist,
                    $allowedRadius
                ));
            }
        }

        return Database::transaction(function () use (
            $pdo, $companyId, $branchId, $employeeId, $eventType, $method, $now, $today,
            $lat, $lng, $accuracyM, $distanceM, $workLocationId, $photoPath, $emp
        ): array {
            if ($eventType === 'check_in') {
                // Prevent duplicate check-in: check any open attendance session today or overnight yesterday
                $openStmt = $pdo->prepare(
                    'SELECT id, work_date FROM attendances
                     WHERE company_id = ? AND employee_id = ? AND check_in_at IS NOT NULL AND check_out_at IS NULL
                       AND work_date >= DATE_SUB(?, INTERVAL 1 DAY)
                     LIMIT 1 FOR UPDATE'
                );
                $openStmt->execute([$companyId, $employeeId, $today]);
                if ($openStmt->fetch()) {
                    throw new \RuntimeException('Bạn đang có phiên làm việc chưa Check-out. Không thể Check-in trùng.');
                }

                // Find applicable active schedule for today that doesn't already have an attendance row
                $wsStmt = $pdo->prepare(
                    'SELECT ws.*, s.break_minutes, s.late_grace_minutes, s.early_leave_grace_minutes
                     FROM work_schedules ws
                     JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
                     LEFT JOIN attendances a ON a.company_id = ws.company_id AND a.work_schedule_id = ws.id
                     WHERE ws.company_id = ? AND ws.employee_id = ? AND ws.work_date = ? AND ws.status = "scheduled"
                       AND a.id IS NULL
                     ORDER BY ABS(TIMESTAMPDIFF(SECOND, ws.scheduled_start, ?)) ASC
                     LIMIT 1'
                );
                $wsStmt->execute([$companyId, $employeeId, $today, $now]);
                $schedule = $wsStmt->fetch() ?: null;

                if (!$schedule && (int)($emp['allow_unscheduled_checkin'] ?? 1) !== 1) {
                    throw new \RuntimeException('Hôm nay bạn không có lịch làm việc được phân công.');
                }

                $scheduleId = $schedule ? (int)$schedule['id'] : null;

                // Check existing attendance row for unscheduled slot
                if ($scheduleId === null) {
                    $dupUnsched = $pdo->prepare(
                        'SELECT id FROM attendances WHERE company_id = ? AND employee_id = ? AND work_date = ? AND work_schedule_id IS NULL LIMIT 1'
                    );
                    $dupUnsched->execute([$companyId, $employeeId, $today]);
                    if ($dupUnsched->fetch()) {
                        throw new \RuntimeException('Bạn đã hoàn thành ca chấm công ngoài lịch trong ngày hôm nay.');
                    }
                }

                $lateMinutes = 0;
                if ($schedule) {
                    $graceEnd = strtotime($schedule['scheduled_start']) + ((int)$schedule['late_grace_minutes'] * 60);
                    $actualCi = strtotime($now);
                    if ($actualCi > $graceEnd) {
                        $lateMinutes = (int)floor(($actualCi - strtotime($schedule['scheduled_start'])) / 60);
                    }
                }

                $pdo->prepare(
                    'INSERT INTO attendances(company_id, branch_id, employee_id, work_schedule_id, work_date, check_in_at, check_in_method, check_in_lat, check_in_lng, check_in_photo, late_minutes, status)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?,"incomplete")'
                )->execute([
                    $companyId, $branchId, $employeeId, $scheduleId, $today, $now, $method,
                    $lat, $lng, $photoPath, $lateMinutes,
                ]);
                $attendanceId = (int)$pdo->lastInsertId();

                $pdo->prepare(
                    'INSERT INTO attendance_events(company_id, branch_id, attendance_id, employee_id, event_type, occurred_at, method, work_location_id, latitude, longitude, gps_accuracy_m, distance_m, photo_path, ip_address, device_info)
                     VALUES(?,?,?,?,"check_in",?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $companyId, $branchId, $attendanceId, $employeeId, $now, $method, $workLocationId,
                    $lat, $lng, $accuracyM, $distanceM, $photoPath, $_SERVER['REMOTE_ADDR'] ?? null,
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                ]);

                AuditService::log($companyId, $_SESSION['user']['id'] ?? null, 'check_in', 'attendance', $attendanceId, [], [
                    'occurred_at' => $now, 'method' => $method, 'late_minutes' => $lateMinutes,
                ]);

                return ['attendance_id' => $attendanceId, 'occurred_at' => $now, 'late_minutes' => $lateMinutes];
            }

            // CHECK-OUT: must have an open check-in
            $openStmt = $pdo->prepare(
                'SELECT * FROM attendances
                 WHERE company_id = ? AND employee_id = ? AND check_in_at IS NOT NULL AND check_out_at IS NULL
                   AND work_date >= DATE_SUB(?, INTERVAL 1 DAY)
                 ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $openStmt->execute([$companyId, $employeeId, $today]);
            $att = $openStmt->fetch();
            if (!$att) {
                throw new \RuntimeException('Không tìm thấy phiên Check-in đang mở để Check-out.');
            }
            $attendanceId = (int)$att['id'];

            $pdo->prepare(
                'UPDATE attendances
                 SET check_out_at = ?, check_out_method = ?, check_out_lat = ?, check_out_lng = ?, check_out_photo = ?
                 WHERE company_id = ? AND id = ?'
            )->execute([$now, $method, $lat, $lng, $photoPath, $companyId, $attendanceId]);

            $pdo->prepare(
                'INSERT INTO attendance_events(company_id, branch_id, attendance_id, employee_id, event_type, occurred_at, method, work_location_id, latitude, longitude, gps_accuracy_m, distance_m, photo_path, ip_address, device_info)
                 VALUES(?,?,?,?,"check_out",?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $companyId, $branchId, $attendanceId, $employeeId, $now, $method, $workLocationId,
                $lat, $lng, $accuracyM, $distanceM, $photoPath, $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);

            $summary = self::recalculateSummary($companyId, $attendanceId);

            AuditService::log($companyId, $_SESSION['user']['id'] ?? null, 'check_out', 'attendance', $attendanceId, [], [
                'occurred_at' => $now, 'method' => $method, 'status' => $summary['status'], 'worked_minutes' => $summary['worked_minutes'],
            ]);

            return ['attendance_id' => $attendanceId, 'occurred_at' => $now] + $summary;
        });
    }

    /**
     * Recalculates late_minutes, early_leave_minutes, worked_minutes, and status from attendance & linked schedule.
     */
    public static function recalculateSummary(int $companyId, int $attendanceId, bool $markAdjusted = false): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT a.*, ws.scheduled_start, ws.scheduled_end,
                    s.break_minutes, s.late_grace_minutes, s.early_leave_grace_minutes
             FROM attendances a
             LEFT JOIN work_schedules ws ON ws.company_id = a.company_id AND ws.id = a.work_schedule_id
             LEFT JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE a.company_id = ? AND a.id = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $attendanceId]);
        $att = $stmt->fetch();
        if (!$att) {
            throw new \RuntimeException('Không tìm thấy bản ghi chấm công.');
        }

        $lateMin = 0;
        $earlyMin = 0;
        $workedMin = 0;
        $status = 'incomplete';

        if (!empty($att['check_in_at']) && !empty($att['scheduled_start'])) {
            $graceEnd = strtotime($att['scheduled_start']) + ((int)($att['late_grace_minutes'] ?? 0) * 60);
            $ciTs = strtotime($att['check_in_at']);
            if ($ciTs > $graceEnd) {
                $lateMin = (int)floor(($ciTs - strtotime($att['scheduled_start'])) / 60);
            }
        }

        if (!empty($att['check_in_at']) && !empty($att['check_out_at'])) {
            $ciTs = strtotime($att['check_in_at']);
            $coTs = strtotime($att['check_out_at']);
            $rawMin = max(0, (int)floor(($coTs - $ciTs) / 60));
            $breakMin = (int)($att['break_minutes'] ?? 0);
            $workedMin = $rawMin > ($breakMin + 120) ? ($rawMin - $breakMin) : $rawMin;

            if (!empty($att['scheduled_end'])) {
                $earlyThreshold = strtotime($att['scheduled_end']) - ((int)($att['early_leave_grace_minutes'] ?? 0) * 60);
                if ($coTs < $earlyThreshold) {
                    $earlyMin = (int)floor((strtotime($att['scheduled_end']) - $coTs) / 60);
                }
            }

            if ($lateMin > 0 && $earlyMin > 0) {
                $status = 'late_and_early';
            } elseif ($lateMin > 0) {
                $status = 'late';
            } elseif ($earlyMin > 0) {
                $status = 'early_leave';
            } else {
                $status = 'present';
            }
        }

        $isAdj = $markAdjusted ? 1 : (int)$att['is_adjusted'];
        $pdo->prepare(
            'UPDATE attendances
             SET worked_minutes = ?, late_minutes = ?, early_leave_minutes = ?, is_adjusted = ?, status = ?
             WHERE company_id = ? AND id = ?'
        )->execute([$workedMin, $lateMin, $earlyMin, $isAdj, $status, $companyId, $attendanceId]);

        return [
            'worked_minutes' => $workedMin,
            'late_minutes' => $lateMin,
            'early_leave_minutes' => $earlyMin,
            'status' => $status,
        ];
    }
}

<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class Branch extends Model
{
    public function allForCompany(int $companyId, bool $respectBranchScope = true): array
    {
        $sql = 'SELECT b.*,
                       bs.allow_manual_checkin, bs.allow_photo_checkin, bs.allow_gps_checkin,
                       bs.allow_unscheduled_checkin, bs.max_gps_accuracy_m, bs.require_checkout_photo,
                       (SELECT COUNT(*) FROM employees e WHERE e.company_id = b.company_id AND e.branch_id = b.id AND e.status = "active") AS active_employees
                FROM branches b
                LEFT JOIN branch_settings bs ON bs.company_id = b.company_id AND bs.branch_id = b.id
                WHERE b.company_id = ?';
        $params = [$companyId];
        if ($respectBranchScope) {
            [$scopeSql, $scopeParams] = $this->branchScopeSql('b', 'id');
            $sql .= $scopeSql;
            $params = array_merge($params, $scopeParams);
        }
        $sql .= ' ORDER BY b.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findForCompany(int $companyId, int $branchId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, bs.allow_manual_checkin, bs.allow_photo_checkin, bs.allow_gps_checkin,
                    bs.allow_unscheduled_checkin, bs.max_gps_accuracy_m, bs.require_checkout_photo
             FROM branches b
             LEFT JOIN branch_settings bs ON bs.company_id = b.company_id AND bs.branch_id = b.id
             WHERE b.company_id = ? AND b.id = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $branchId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $companyId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO branches(company_id, name, code, address, phone, timezone, latitude, longitude, gps_radius_m, status)
             VALUES(?,?,?,?,?,?,?,?,?,"active")'
        );
        $stmt->execute([
            $companyId,
            $data['name'],
            $data['code'],
            $data['address'] ?: null,
            $data['phone'] ?: null,
            $data['timezone'] ?: 'Asia/Ho_Chi_Minh',
            $data['latitude'] !== null ? (float)$data['latitude'] : null,
            $data['longitude'] !== null ? (float)$data['longitude'] : null,
            (int)($data['gps_radius_m'] ?: 50),
        ]);
        $branchId = (int)$this->db->lastInsertId();

        $this->db->prepare('INSERT INTO branch_settings(company_id, branch_id) VALUES(?,?)')->execute([$companyId, $branchId]);
        if ($data['latitude'] !== null && $data['longitude'] !== null) {
            $this->db->prepare(
                'INSERT INTO work_locations(company_id, branch_id, name, address, latitude, longitude, radius_m, is_primary, status)
                 VALUES(?,?,?,?,?,?,?,1,"active")'
            )->execute([
                $companyId, $branchId, $data['name'] . ' (Vị trí chính)', $data['address'] ?: null,
                (float)$data['latitude'], (float)$data['longitude'], (int)($data['gps_radius_m'] ?: 50),
            ]);
        }
        return $branchId;
    }

    public function update(int $companyId, int $branchId, array $data, int $actorId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE branches
             SET name = ?, address = ?, phone = ?, timezone = ?, latitude = ?, longitude = ?, gps_radius_m = ?, status = ?
             WHERE company_id = ? AND id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['address'] ?: null,
            $data['phone'] ?: null,
            $data['timezone'] ?: 'Asia/Ho_Chi_Minh',
            $data['latitude'] !== null ? (float)$data['latitude'] : null,
            $data['longitude'] !== null ? (float)$data['longitude'] : null,
            (int)($data['gps_radius_m'] ?: 50),
            $data['status'] ?: 'active',
            $companyId,
            $branchId,
        ]);

        $this->db->prepare(
            'INSERT INTO branch_settings(company_id, branch_id, allow_manual_checkin, allow_photo_checkin, allow_gps_checkin, allow_unscheduled_checkin, max_gps_accuracy_m, require_checkout_photo, updated_by)
             VALUES(?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               allow_manual_checkin = VALUES(allow_manual_checkin),
               allow_photo_checkin = VALUES(allow_photo_checkin),
               allow_gps_checkin = VALUES(allow_gps_checkin),
               allow_unscheduled_checkin = VALUES(allow_unscheduled_checkin),
               max_gps_accuracy_m = VALUES(max_gps_accuracy_m),
               require_checkout_photo = VALUES(require_checkout_photo),
               updated_by = VALUES(updated_by)'
        )->execute([
            $companyId, $branchId,
            $data['allow_manual_checkin'] ?? 1,
            $data['allow_photo_checkin'] ?? 1,
            $data['allow_gps_checkin'] ?? 1,
            $data['allow_unscheduled_checkin'] ?? 1,
            (int)($data['max_gps_accuracy_m'] ?? 150),
            $data['require_checkout_photo'] ?? 1,
            $actorId,
        ]);
    }

    public function workLocations(int $companyId, ?int $branchId = null): array
    {
        $sql = 'SELECT wl.*, b.name AS branch_name
                FROM work_locations wl
                JOIN branches b ON b.company_id = wl.company_id AND b.id = wl.branch_id
                WHERE wl.company_id = ?';
        $params = [$companyId];
        if ($branchId !== null) {
            $sql .= ' AND wl.branch_id = ?';
            $params[] = $branchId;
        }
        $sql .= ' ORDER BY wl.branch_id ASC, wl.is_primary DESC, wl.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createWorkLocation(int $companyId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO work_locations(company_id, branch_id, name, address, latitude, longitude, radius_m, is_primary, status)
             VALUES(?,?,?,?,?,?,?,?,"active")'
        );
        $stmt->execute([
            $companyId,
            (int)$data['branch_id'],
            $data['name'],
            $data['address'] ?: null,
            (float)$data['latitude'],
            (float)$data['longitude'],
            (int)($data['radius_m'] ?: 50),
            (int)($data['is_primary'] ?? 0),
        ]);
        return (int)$this->db->lastInsertId();
    }
}

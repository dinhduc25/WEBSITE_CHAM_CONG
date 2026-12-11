<?php
declare(strict_types=1);
namespace App\Services;

final class ImageService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function storageBaseDir(): string
    {
        return dirname(__DIR__, 2) . '/storage/private_uploads/attendance';
    }

    /**
     * Stores either an uploaded file ($_FILES['photo']) or a base64 data URL (from live webcam canvas).
     * Files are saved OUTSIDE public/ with randomized names and MIME validation.
     */
    public static function saveAttendancePhoto(int $companyId, int $employeeId, ?array $uploadedFile, ?string $base64Data): string
    {
        $dir = self::storageBaseDir() . '/' . $companyId . '/' . date('Y-m');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không thể tạo thư mục lưu ảnh chấm công.');
        }

        $maxBytes = 5 * 1024 * 1024;
        $binary = null;
        $mime = null;

        if ($uploadedFile && ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if (($uploadedFile['size'] ?? 0) > $maxBytes) {
                throw new \RuntimeException('Ảnh tải lên vượt quá dung lượng tối đa 5MB.');
            }
            $tmpPath = (string)$uploadedFile['tmp_name'];
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath) ?: '';
            if (!isset(self::ALLOWED_MIMES[$mime])) {
                throw new \RuntimeException('Định dạng ảnh không hợp lệ (chỉ chấp nhận JPG, PNG, WEBP).');
            }
            $binary = file_get_contents($tmpPath);
        } elseif ($base64Data && str_starts_with($base64Data, 'data:image/')) {
            if (!preg_match('/^data:(image\/(?:jpeg|png|webp));base64,(.+)$/s', $base64Data, $matches)) {
                throw new \RuntimeException('Dữ liệu ảnh camera không hợp lệ.');
            }
            $decoded = base64_decode($matches[2], true);
            if ($decoded === false || strlen($decoded) > $maxBytes) {
                throw new \RuntimeException('Ảnh chụp camera quá lớn hoặc bị lỗi.');
            }
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->buffer($decoded) ?: '';
            if (!isset(self::ALLOWED_MIMES[$mime])) {
                throw new \RuntimeException('Nội dung ảnh không hợp lệ.');
            }
            $binary = $decoded;
        } else {
            throw new \RuntimeException('Phương thức chấm công bằng ảnh bắt buộc phải có ảnh hợp lệ.');
        }

        if ($binary === false || $binary === null) {
            throw new \RuntimeException('Không thể đọc dữ liệu ảnh.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = sprintf('att_%d_%s_%s.%s', $employeeId, date('Ymd_His'), bin2hex(random_bytes(8)), $ext);
        $fullPath = $dir . '/' . $filename;
        if (file_put_contents($fullPath, $binary) === false) {
            throw new \RuntimeException('Không thể ghi tệp ảnh vào bộ nhớ.');
        }

        return $companyId . '/' . date('Y-m') . '/' . $filename;
    }

    public static function resolveSafePath(string $relativePath, int $companyId): ?string
    {
        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
        if (!str_starts_with($clean, $companyId . '/')) {
            return null;
        }
        $full = self::storageBaseDir() . '/' . $clean;
        return is_file($full) ? $full : null;
    }
}

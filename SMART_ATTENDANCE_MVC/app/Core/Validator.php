<?php
declare(strict_types=1);
namespace App\Core;

final class Validator
{
    public static function isValidDate(string $date): bool
    {
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    public static function isValidDateTime(string $dt): bool
    {
        $dt = str_replace('T', ' ', trim($dt));
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $d = \DateTimeImmutable::createFromFormat($fmt, $dt);
            if ($d !== false && $d->format($fmt) === $dt) {
                return true;
            }
        }
        return false;
    }

    public static function normalizeDateTime(string $dt): string
    {
        $dt = str_replace('T', ' ', trim($dt));
        if (strlen($dt) === 16) {
            $dt .= ':00';
        }
        return $dt;
    }

    public static function isValidTime(string $time): bool
    {
        foreach (['H:i:s', 'H:i'] as $fmt) {
            $d = \DateTimeImmutable::createFromFormat($fmt, $time);
            if ($d !== false && $d->format($fmt) === $time) {
                return true;
            }
        }
        return false;
    }

    public static function formatMoney(float|string $amount): string
    {
        return number_format((float)$amount, 0, ',', '.') . ' ₫';
    }
}

<?php

declare(strict_types=1);

/**
 * Helper format waktu dengan locale Persia (fa_IR) — tanpa ekstensi intl.
 *
 * @package App\Support
 */

namespace App\Support;

final class TimeFormatter
{
    /** @var array<int, string> */
    private const FA_MONTHS = [
        1 => 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن',
        'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر',
    ];

    /** @var array<int, string> */
    private const FA_MONTHS_GEN = [
        1 => 'ژانویهٔ', 'فوریهٔ', 'مارس', 'آوریل', 'مهٔ', 'ژوئن',
        'ژوئیهٔ', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر',
    ];

    /** @var array<int, string> */
    private const FA_WEEKDAYS = [
        0 => 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه',
    ];

    public static function date(string $datetime, string $format = 'j F Y'): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $month = (int) date('n', $ts);
        $day   = (int) date('j', $ts);
        $year  = date('Y', $ts);
        $months = self::FA_MONTHS;
        return $day . ' ' . $months[$month] . ' ' . $year;
    }

    public static function dateTime(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $wd    = (int) date('w', $ts);
        $month = (int) date('n', $ts);
        $day   = (int) date('j', $ts);
        $year  = date('Y', $ts);
        $hour  = (int) date('H', $ts);
        $min   = date('i', $ts);
        $months = self::FA_MONTHS;
        $weekdays = self::FA_WEEKDAYS;
        return $weekdays[$wd] . '، ' . $day . ' ' . $months[$month] . ' ' . $year
            . ' - ' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT)
            . ':' . $min;
    }

    /** Relative time: "3 ساعت پیش". */
    public static function ago(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'لحظاتی پیش';
        }
        if ($diff < 3600) {
            $m = (int) ($diff / 60);
            return $m . ' دقیقه پیش';
        }
        if ($diff < 86400) {
            $h = (int) ($diff / 3600);
            return $h . ' ساعت پیش';
        }
        if ($diff < 2592000) {
            $d = (int) ($diff / 86400);
            return $d . ' روز پیش';
        }
        return self::date($datetime);
    }

    public static function toRfc3339(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }

        return date('c', $ts);
    }
}

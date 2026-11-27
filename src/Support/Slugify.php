<?php

declare(strict_types=1);

/**
 * Helper untuk mengubah judul menjadi slug URL-friendly.
 *
 * Mendukung transliterasi UTF-8 dasar (Persian, dll) menjadi ASCII aman.
 *
 * @package App\Support
 */

namespace App\Support;

final class Slugify
{
    /** Persian/Arabic digits to ASCII digits. */
    private const DIGIT_MAP = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /** Persian/Arabic letters commonly transliterated. */
    private const LETTER_MAP = [
        'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ا' => 'a', 'ب' => 'b',
        'پ' => 'p', 'ت' => 't', 'ث' => 's', 'ج' => 'j', 'چ' => 'ch',
        'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'z', 'ر' => 'r',
        'ز' => 'z', 'ژ' => 'zh', 'س' => 's', 'ش' => 'sh', 'ص' => 's',
        'ض' => 'z', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh',
        'ف' => 'f', 'ق' => 'q', 'ک' => 'k', 'گ' => 'g', 'ل' => 'l',
        'م' => 'm', 'ن' => 'n', 'و' => 'v', 'ه' => 'h', 'ی' => 'y',
        'ك' => 'k', 'ي' => 'y', 'ئ' => 'y', 'ء' => '',
    ];

    public static function make(string $text): string
    {
        // Normalize Persian digits and letters first
        $text = strtr($text, self::DIGIT_MAP);
        $text = strtr($text, self::LETTER_MAP);
        // Transliterate via ICU if available, else fallback to ASCII
        if (function_exists('transliterator_transliterate')) {
            $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
        } else {
            $text = strtolower($text);
        }
        // Replace non-alphanumerics with single dash
        $text = preg_replace('/[^a-z0-9]+/', '-', (string) $text);
        if ($text === null) {
            $text = '';
        }
        // Trim and collapse dashes
        $text = trim($text, '-');
        $text = preg_replace('/-+/', '-', $text) ?? $text;
        if ($text === '') {
            // Fallback: timestamp-based slug if input was empty after stripping
            $text = 'post-' . dechex(time());
        }

        return substr($text, 0, 80);
    }
}

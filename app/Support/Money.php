<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * كل المبالغ في النظام مخزنة بالقرش (عدد صحيح) عشان نتجنب أخطاء الـ float.
 * هنا التحويل بين اللي المستخدم بيكتبه والنص المخزن.
 */
final class Money
{
    /**
     * "1,250.75" => 125075
     */
    public static function toMinor(string|int|null $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        $raw = str_replace([',', ' ', '٫'], '', $raw);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException('قيمة مالية غير صحيحة: '.$value);
        }

        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '-');

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');

        $fraction = substr(str_pad($fraction, 3, '0'), 0, 3);

        $minor = ((int) $whole) * 100
            + (int) substr($fraction, 0, 2)
            + ((int) $fraction[2] >= 5 ? 1 : 0);

        return $negative ? -$minor : $minor;
    }

    /**
     * 125075 => "1,250.75 EGP"
     */
    public static function format(int|string|null $minor, ?string $currency = null): string
    {
        $minor = (int) ($minor ?? 0);
        $currency = $currency ?? config('donations.currency', 'EGP');

        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);

        $whole = intdiv($absolute, 100);
        $cents = $absolute % 100;

        return $sign.number_format($whole).'.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT).' '.$currency;
    }

    /**
     * نفس القيمة لكن من غير رمز العملة، للاستخدام في حقول الإدخال.
     */
    public static function toInput(int|string|null $minor): string
    {
        $minor = (int) ($minor ?? 0);

        return number_format($minor / 100, 2, '.', '');
    }
}

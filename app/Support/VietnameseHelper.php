<?php

namespace App\Support;

class VietnameseHelper
{
    public static function normalizeSearch(?string $text): string
    {
        $str = mb_strtolower(trim((string) $text), 'UTF-8');
        $accents = [
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
            'd' => 'đ',
            'e' => 'éèẻẽẹêếềểễệ',
            'i' => 'íìỉĩị',
            'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'u' => 'úùủũụưứừửữự',
            'y' => 'ýỳỷỹỵ',
        ];
        foreach ($accents as $ascii => $chars) {
            $pattern = '/[' . $chars . ']/u';
            $str = (string) preg_replace($pattern, $ascii, $str);
        }

        return (string) preg_replace('/\s+/u', ' ', $str);
    }

    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    public static function money(int|float|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 0, ',', '.') . ' đ';
    }
}

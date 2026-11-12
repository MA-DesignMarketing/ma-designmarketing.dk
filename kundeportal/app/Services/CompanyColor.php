<?php
declare(strict_types=1);
namespace App\Services;

final class CompanyColor
{
    public const DEFAULT = '#A65D3B';
    public static function normalize(string $value): ?string
    {
        $value = strtoupper(trim($value));
        if (preg_match('/^#[0-9A-F]{3}$/D', $value)) {
            $value = '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3];
        }
        return preg_match('/^#[0-9A-F]{6}$/D', $value) ? $value : null;
    }
    public static function suggested(int $count): string
    {
        $palette = [self::DEFAULT, '#577C68', '#716396', '#387F95', '#AD654D', '#86702F'];
        return $palette[$count % count($palette)];
    }
    public static function isLight(string $color): bool
    {
        $color = self::normalize($color) ?? self::DEFAULT;
        $channels = array_map(static function (int $offset) use ($color): float {
            $v = hexdec(substr($color, $offset, 2)) / 255;
            return $v <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
        }, [1, 3, 5]);
        $luminance = .2126*$channels[0] + .7152*$channels[1] + .0722*$channels[2];
        return 1.05 / ($luminance + .05) < 3;
    }
}

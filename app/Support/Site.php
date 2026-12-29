<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Site-wide values for the public pages: admin settings with safe fallbacks.
 */
class Site
{
    public static function name(): string
    {
        return setting('community.name') ?: config('samaj.name');
    }

    public static function logo(): string
    {
        return self::media(setting('community.logo')) ?? asset('theme_1/img/logo.webp');
    }

    public static function favicon(): string
    {
        return self::media(setting('community.favicon')) ?? asset('theme_1/images/favicon.ico');
    }

    public static function media(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }

    public static function email(): string
    {
        return setting('contact.email') ?: config('samaj.email');
    }

    /** @return array<int, string> */
    public static function phones(): array
    {
        $phones = preg_split('/\s*[,;|]\s*/', (string) setting('contact.phone'), -1, PREG_SPLIT_NO_EMPTY);

        return $phones ?: config('samaj.phones');
    }

    public static function address(): ?string
    {
        return collect(['street', 'city', 'state', 'zip', 'country'])
            ->map(fn (string $part) => setting("contact.address.$part"))
            ->filter()
            ->implode(', ') ?: null;
    }

    /** Only http(s) links are usable as hrefs. */
    public static function social(string $network): ?string
    {
        $url = setting("social.$network");

        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    public static function color(string $which): string
    {
        $color = setting("theme.{$which}_color");

        return is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color)
            ? $color
            : config("samaj.colors.$which");
    }

    /** Readable text colour (white or dark ink) on top of the given hex colour. */
    public static function textOn(string $hex): string
    {
        [$r, $g, $b] = array_map(function (string $c) {
            $v = hexdec($c) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) > 0.24 ? '#2a1210' : '#ffffff';
    }

    public static function now(): Carbon
    {
        return Carbon::now(config('samaj.timezone'));
    }

    public static function date(mixed $date): string
    {
        return $date ? Carbon::parse($date)->translatedFormat(setting('time.date_format') ?: 'j F Y') : '';
    }

    public static function dateRange(mixed $start, mixed $end): string
    {
        $from = self::date($start);
        $to = self::date($end);

        return $to === '' || $from === $to ? $from : "$from – $to";
    }

    public static function time(mixed $time): string
    {
        if (! $time) {
            return '';
        }

        return Carbon::parse($time)->format(setting('time.time_format') === '24-hour' ? 'H:i' : 'g:i A');
    }

    /**
     * Sunrise and sunset for Jodhpur, calculated locally (no third-party API).
     *
     * @return array{sunrise: CarbonInterface, sunset: CarbonInterface, progress: float}
     */
    public static function sun(): array
    {
        $now = self::now();
        $info = date_sun_info($now->copy()->setTime(12, 0)->timestamp, config('samaj.latitude'), config('samaj.longitude'));
        $sunrise = Carbon::createFromTimestamp($info['sunrise'], $now->tz);
        $sunset = Carbon::createFromTimestamp($info['sunset'], $now->tz);
        $progress = ($now->timestamp - $info['sunrise']) / max(1, $info['sunset'] - $info['sunrise']);

        return ['sunrise' => $sunrise, 'sunset' => $sunset, 'progress' => max(0, min(1, $progress))];
    }
}

<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Mpdf\QrCode\Output\Svg;
use Mpdf\QrCode\QrCode;

/**
 * Site-wide values for the public pages: admin settings with safe fallbacks.
 */
class Site
{
    /** Whether a part of the site is switched on, see FEATURE_... in .env. */
    public static function has(string $feature): bool
    {
        return (bool) config("samaj.features.$feature");
    }

    public static function name(): string
    {
        return __(setting('community.name') ?: config('samaj.name'));
    }

    /** A tithi, vrat or festival name. Compound names such as "कार्तिक शुक्ल दशमी" are translated word by word. */
    public static function term(string $name): string
    {
        $whole = __($name);

        return $whole !== $name ? $whole : implode(' ', array_map(fn (string $word) => __($word), explode(' ', $name)));
    }

    /** On the English site, the English half of a "हिंदी / English" label. */
    public static function label(?string $label): ?string
    {
        return $label !== null && app()->isLocale('en') ? Str::afterLast($label, ' / ') : $label;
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

    /** Membership fee in rupees, as set in Admin > Settings > Membership. */
    public static function fee(string $plan): int
    {
        return (int) setting("membership.{$plan}_fee") ?: config("samaj.fees.$plan");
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

    /** A QR code as inline SVG that scales with its box. */
    public static function qr(string $text): string
    {
        $code = new QrCode($text, 'M');
        $code->disableBorder();
        $svg = (new Svg)->output($code, 300);

        return str_replace('width="300" height="300"><', 'viewBox="0 0 300 300" shape-rendering="crispEdges" aria-hidden="true"><', substr($svg, strpos($svg, '<svg')));
    }

    public static function date(mixed $date): string
    {
        return $date ? Carbon::parse($date)->translatedFormat(setting('time.date_format') ?: 'j F Y') : '';
    }

    public static function dateRange(mixed $start, mixed $end): string
    {
        $from = self::date($start);
        $to = self::date($end);

        if ($from === '') {
            return $to;
        }

        return $to === '' || $from === $to ? $from : "$from – $to";
    }

    public static function time(mixed $time): string
    {
        if (! $time) {
            return '';
        }

        return Carbon::parse($time)->format(setting('time.time_format') === '24-hour' ? 'H:i' : 'g:i A');
    }

    /** Clock time with the part of the day (AM or PM in English). Adds the date when it is not today, unless told not to. */
    public static function clock(?CarbonInterface $time, bool $withDate = true): string
    {
        if (! $time) {
            return '–';
        }

        $part = app()->isLocale('en') ? $time->format('A') : match (true) {
            $time->hour < 4, $time->hour >= 20 => 'रात्रि',
            $time->hour < 12 => 'प्रातः',
            $time->hour < 16 => 'दोपहर',
            default => 'सायं',
        };
        $date = ! $withDate || $time->isSameDay(self::now()) ? '' : $time->translatedFormat('j F').', ';

        return $date.$time->format('g:i').' '.$part;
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

    /**
     * Day length, Abhijit muhurta and Rahu Kaal, all measured from the day's sunrise and sunset.
     *
     * @return array{length: string, abhijit: ?string, rahu: string}
     */
    public static function daytime(CarbonInterface $sunrise, CarbonInterface $sunset): array
    {
        $seconds = $sunset->timestamp - $sunrise->timestamp;
        $minutes = intdiv($seconds, 60);
        $at = fn (float $share) => $sunrise->copy()->addSeconds((int) round($seconds * $share));
        // Which eighth of the day is Rahu Kaal, Sunday first
        $eighth = [8, 2, 7, 5, 6, 4, 3][$sunrise->dayOfWeek];

        return [
            'length' => __(':hours घंटे :minutes मिनट', ['hours' => intdiv($minutes, 60), 'minutes' => $minutes % 60]),
            // The middle one of the day's 15 muhurtas; by tradition not used on Wednesday
            'abhijit' => $sunrise->isWednesday() ? null : self::span($at(7 / 15), $at(8 / 15)),
            'rahu' => self::span($at(($eighth - 1) / 8), $at($eighth / 8)),
        ];
    }

    /** "12:19 – 1:01 दोपहर", naming the part of the day once when both ends share it. */
    private static function span(CarbonInterface $from, CarbonInterface $to): string
    {
        [$start, $end] = [self::clock($from, false), self::clock($to, false)];
        [$time, $part] = explode(' ', $start);

        return (str_ends_with($end, $part) ? $time : $start).' – '.$end;
    }
}

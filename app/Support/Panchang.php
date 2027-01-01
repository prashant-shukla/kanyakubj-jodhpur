<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Tithi, Hindu month, moonrise and moonset, calculated locally (no third-party API).
 *
 * Positions follow Meeus, "Astronomical Algorithms" (chapters 25 and 47). Months are
 * purnimanta (they end at the full moon), as used in Rajasthan, with the Lahiri ayanamsa.
 */
class Panchang
{
    public const TITHIS = ['प्रतिपदा', 'द्वितीया', 'तृतीया', 'चतुर्थी', 'पंचमी', 'षष्ठी', 'सप्तमी', 'अष्टमी', 'नवमी', 'दशमी', 'एकादशी', 'द्वादशी', 'त्रयोदशी', 'चतुर्दशी'];

    public const MONTHS = ['चैत्र', 'वैशाख', 'ज्येष्ठ', 'आषाढ़', 'श्रावण', 'भाद्रपद', 'आश्विन', 'कार्तिक', 'मार्गशीर्ष', 'पौष', 'माघ', 'फाल्गुन'];

    /** The moon gains about this many degrees on the sun each day. */
    private const DAILY_GAIN = 12.19075;

    /** Moon longitude terms: D, M, M', F, coefficient (millionths of a degree). */
    private const LONGITUDE = [
        [0, 0, 1, 0, 6288774], [2, 0, -1, 0, 1274027], [2, 0, 0, 0, 658314], [0, 0, 2, 0, 213618], [0, 1, 0, 0, -185116],
        [0, 0, 0, 2, -114332], [2, 0, -2, 0, 58793], [2, -1, -1, 0, 57066], [2, 0, 1, 0, 53322], [2, -1, 0, 0, 45758],
        [0, 1, -1, 0, -40923], [1, 0, 0, 0, -34720], [0, 1, 1, 0, -30383], [2, 0, 0, -2, 15327], [0, 0, 1, 2, -12528],
        [0, 0, 1, -2, 10980], [4, 0, -1, 0, 10675], [0, 0, 3, 0, 10034], [4, 0, -2, 0, 8548], [2, 1, -1, 0, -7888],
        [2, 1, 0, 0, -6766], [1, 0, -1, 0, -5163], [1, 1, 0, 0, 4987], [2, -1, 1, 0, 4036], [2, 0, 2, 0, 3994],
        [4, 0, 0, 0, 3861], [2, 0, -3, 0, 3665], [0, 1, -2, 0, -2689], [2, 0, -1, 2, -2602], [2, -1, -2, 0, 2390],
        [1, 0, 1, 0, -2348], [2, -2, 0, 0, 2236], [0, 1, 2, 0, -2120], [0, 2, 0, 0, -2069], [2, -2, -1, 0, 2048],
        [2, 0, 1, -2, -1773], [2, 0, 0, 2, -1595], [4, -1, -1, 0, 1215], [0, 0, 2, 2, -1110],
    ];

    /** Moon latitude terms, same layout. */
    private const LATITUDE = [
        [0, 0, 0, 1, 5128122], [0, 0, 1, 1, 280602], [0, 0, 1, -1, 277693], [2, 0, 0, -1, 173237], [2, 0, -1, 1, 55413],
        [2, 0, -1, -1, 46271], [2, 0, 0, 1, 32573], [0, 0, 2, 1, 17198], [2, 0, 1, -1, 9266], [0, 0, 2, -1, 8822],
        [2, -1, 0, -1, 8216], [2, 0, -2, -1, 4324], [2, 0, 1, 1, 4200],
    ];

    /**
     * @return array{number: int, name: string, next: string, paksha: string, month: string, samvat: int, ends: Carbon, angle: float, lit: int}
     */
    public static function tithi(Carbon $at): array
    {
        $time = (float) $at->timestamp;
        $angle = self::elongation($time);
        $number = (int) floor($angle / 12) + 1;

        // Walk to the moment the moon is exactly number x 12 degrees ahead of the sun
        $ends = $time;
        for ($i = 0; $i < 6; $i++) {
            $ends += self::signed($number * 12 - self::elongation($ends)) / self::DAILY_GAIN * 86400;
        }

        return [
            'number' => $number,
            'name' => self::tithiName($number),
            'next' => self::tithiName($number % 30 + 1),
            'paksha' => $number <= 15 ? 'शुक्ल' : 'कृष्ण',
            ...self::month($at, $number),
            'ends' => self::minute($ends, $at),
            'angle' => $angle,
            'lit' => (int) round((1 - cos(deg2rad($angle))) * 50),
        ];
    }

    /**
     * Every tithi that touches the given period, in order, with the time it starts.
     *
     * @return array<int, array{starts: Carbon, ends: Carbon, number: int, name: string, paksha: string, month: string, samvat: int}>
     */
    public static function tithis(Carbon $from, Carbon $to): array
    {
        $list = [];
        $starts = self::tithi($from)['ends'];

        while ($starts < $to) {
            // An hour in, clear of rounding at the changeover
            $tithi = self::tithi($starts->copy()->addHour());
            $list[] = ['starts' => $starts, ...$tithi];
            $starts = $tithi['ends'];
        }

        return $list;
    }

    /** The moon's nakshatra, 1 = Ashwini to 27 = Revati. */
    public static function nakshatra(Carbon $at): int
    {
        return (int) floor(self::moonLongitude($at) / (360 / 27)) + 1;
    }

    /** Degrees of the moon along the sidereal zodiac, from 0 at the start of Mesha. */
    public static function moonLongitude(Carbon $at): float
    {
        $time = (float) $at->timestamp;

        return self::circle(self::moonPosition($time)[0] - self::ayanamsa($time));
    }

    /** The moment the sun enters a sidereal sign (0 = Mesha, 9 = Makara) within the 30 days after $from, if it does. */
    public static function sankranti(int $sign, Carbon $from): ?Carbon
    {
        [$a, $b] = [(float) $from->timestamp, $from->timestamp + 30 * 86400.0];

        if (self::sunSign($a) === $sign || self::sunSign($b) !== $sign) {
            return null;
        }
        while ($b - $a > 30) {
            $middle = ($a + $b) / 2;
            self::sunSign($middle) === $sign ? $b = $middle : $a = $middle;
        }

        return self::minute($b, $from);
    }

    /**
     * The moon's passage across the sky now, or the next one if it is below the horizon.
     *
     * @return array{up: bool, rise: ?Carbon, set: ?Carbon}
     */
    public static function moon(Carbon $at, float $latitude, float $longitude): array
    {
        $time = (float) $at->timestamp;
        $up = self::moonHeight($time, $latitude, $longitude) > 0;
        $rise = self::crossing($time, $up ? -1 : 1, $latitude, $longitude);
        $set = $rise ? self::crossing($up ? $time : $rise + 60, 1, $latitude, $longitude) : null;
        $local = fn (?float $t) => $t ? self::minute($t, $at) : null;

        return ['up' => $up, 'rise' => $local($rise), 'set' => $local($set)];
    }

    /** SVG path of the lit part of a moon centred on 0,0. North up, so a growing moon is lit on the right. */
    public static function litPath(float $angle, float $radius): string
    {
        $growing = $angle <= 180;
        $curve = round($radius * abs(cos(deg2rad($angle))), 2);
        $crescent = cos(deg2rad($angle)) > 0;

        return sprintf('M0 -%1$sA%1$s %1$s 0 0 %2$d 0 %1$sA%3$s %1$s 0 0 %4$d 0 -%1$sZ', $radius, $growing, $curve, $growing xor $crescent);
    }

    /** Rounded to the nearest minute, so the shown time does not flicker between page loads. */
    private static function minute(float $time, Carbon $at): Carbon
    {
        return Carbon::createFromTimestamp((int) round($time / 60) * 60, $at->tz);
    }

    private static function tithiName(int $number): string
    {
        return match ($number) {
            15 => 'पूर्णिमा',
            30 => 'अमावस्या',
            default => self::TITHIS[($number - 1) % 15],
        };
    }

    /** @return array{month: string, samvat: int} */
    private static function month(Carbon $at, int $tithi): array
    {
        // A lunar month is named by the sign the sun is in at its first new moon.
        // If the sun is still in that sign at the next new moon, it is an extra (adhik) month.
        $start = self::newMoon($at->timestamp - self::elongation($at->timestamp) / self::DAILY_GAIN * 86400);
        $sign = self::sunSign($start);
        $extra = $sign === self::sunSign(self::newMoon($start + 29.530589 * 86400));
        $amanta = ($sign + 1) % 12;

        // The year changes at Chaitra Shukla 1, after any extra Chaitra
        $lastYear = $at->month <= 4 && ($amanta >= 8 || ($amanta === 0 && $extra));
        $index = $tithi > 15 && ! $extra ? ($amanta + 1) % 12 : $amanta;

        return [
            'month' => ($extra ? 'अधिक ' : '').self::MONTHS[$index],
            'samvat' => $at->year + ($lastYear ? 56 : 57),
        ];
    }

    private static function newMoon(float $near): float
    {
        for ($i = 0; $i < 6; $i++) {
            $near -= self::signed(self::elongation($near)) / self::DAILY_GAIN * 86400;
        }

        return $near;
    }

    /** Sidereal sign of the sun: 0 = Mesha. */
    private static function sunSign(float $time): int
    {
        return (int) floor(self::circle(self::sunLongitude($time) - self::ayanamsa($time)) / 30);
    }

    /** Lahiri: how far the sidereal zodiac lags the seasonal one, in degrees. */
    private static function ayanamsa(float $time): float
    {
        return 23.853 + 1.39697 * self::centuries($time);
    }

    private static function elongation(float $time): float
    {
        return self::circle(self::moonPosition($time)[0] - self::sunLongitude($time));
    }

    /** Next (or, with direction -1, previous) moment the moon's upper edge is on the horizon. */
    private static function crossing(float $from, int $direction, float $latitude, float $longitude): ?float
    {
        $step = 900 * $direction;
        $wasUp = self::moonHeight($from, $latitude, $longitude) > 0;

        for ($i = 1; $i <= 120; $i++) {
            $a = $from + ($i - 1) * $step;
            $b = $a + $step;

            if ((self::moonHeight($b, $latitude, $longitude) > 0) !== $wasUp) {
                while (abs($b - $a) > 5) {
                    $middle = ($a + $b) / 2;
                    (self::moonHeight($middle, $latitude, $longitude) > 0) === $wasUp ? $a = $middle : $b = $middle;
                }

                return $b;
            }
        }

        return null;
    }

    /** Degrees of the moon's upper edge above the visible horizon, allowing for refraction and parallax. */
    private static function moonHeight(float $time, float $latitude, float $longitude): float
    {
        [$lon, $lat, $parallax] = self::moonPosition($time);
        $tilt = deg2rad(23.4393 - 0.0130042 * self::centuries($time));
        [$l, $b, $phi] = [deg2rad($lon), deg2rad($lat), deg2rad($latitude)];

        $ascension = atan2(sin($l) * cos($tilt) - tan($b) * sin($tilt), cos($l));
        $declination = asin(sin($b) * cos($tilt) + cos($b) * sin($tilt) * sin($l));
        $sidereal = 280.46061837 + 360.98564736629 * ($time / 86400 - 10957.5) + $longitude;
        $altitude = asin(sin($phi) * sin($declination) + cos($phi) * cos($declination) * cos(deg2rad($sidereal) - $ascension));

        return rad2deg($altitude) - (0.7275 * $parallax - 0.5667);
    }

    /** @return array{float, float, float} ecliptic longitude, latitude and horizontal parallax in degrees */
    private static function moonPosition(float $time): array
    {
        $t = self::centuries($time);
        $mean = 218.3164477 + 481267.88123421 * $t - 0.0015786 * $t ** 2;
        $args = array_map(deg2rad(...), [
            297.8501921 + 445267.1114034 * $t - 0.0018819 * $t ** 2,
            357.5291092 + 35999.0502909 * $t - 0.0001536 * $t ** 2,
            134.9633964 + 477198.8675055 * $t + 0.0087414 * $t ** 2,
            93.2720950 + 483202.0175233 * $t - 0.0036539 * $t ** 2,
        ]);
        [$d, , $m, $f] = $args;
        $shrink = 1 - 0.002516 * $t;
        $sum = function (array $terms) use ($args, $shrink): float {
            $total = 0;
            foreach ($terms as [$a, $b, $c, $e, $size]) {
                $total += $size * $shrink ** abs($b) * sin($a * $args[0] + $b * $args[1] + $c * $args[2] + $e * $args[3]);
            }

            return $total / 1e6;
        };

        $longitude = $mean + $sum(self::LONGITUDE)
            + 0.003958 * sin(deg2rad(119.75 + 131.849 * $t))
            + 0.001962 * sin(deg2rad($mean) - $f)
            + 0.000318 * sin(deg2rad(53.09 + 479264.29 * $t));
        $parallax = 0.9508 + 0.0518 * cos($m) + 0.0095 * cos(2 * $d - $m) + 0.0078 * cos(2 * $d) + 0.0028 * cos(2 * $m);

        return [self::circle($longitude), $sum(self::LATITUDE), $parallax];
    }

    private static function sunLongitude(float $time): float
    {
        $t = self::centuries($time);
        $m = deg2rad(357.52911 + 35999.05029 * $t);

        return self::circle(280.46646 + 36000.76983 * $t - 0.00569
            + (1.914602 - 0.004817 * $t) * sin($m) + 0.019993 * sin(2 * $m) + 0.000289 * sin(3 * $m));
    }

    /** Julian centuries since 2000, in the uniform time that orbits follow (about 70 seconds ahead of clock time). */
    private static function centuries(float $time): float
    {
        return (($time + 70) / 86400 - 10957.5) / 36525;
    }

    private static function circle(float $degrees): float
    {
        return $degrees - 360 * floor($degrees / 360);
    }

    private static function signed(float $degrees): float
    {
        return self::circle($degrees + 180) - 180;
    }
}

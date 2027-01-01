<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Ashtakoot guna milan: eight comparisons of two birth stars and moon signs, 36 points in all.
 *
 * Stars run from 0 (Ashwini) to 26 (Revati), signs from 0 (Mesh) to 11 (Meen). Traditions differ in a few cells of the
 * vashya and gana tables; these are the values that most published North Indian tables share. Exceptions are only
 * mentioned, never added to the points.
 */
class Gunas
{
    public const MAX = ['varna' => 1, 'vashya' => 2, 'tara' => 3, 'yoni' => 4, 'maitri' => 5, 'gana' => 6, 'bhakoot' => 7, 'nadi' => 8];

    public const NAMES = [
        'varna' => 'वर्ण / Varna', 'vashya' => 'वश्य / Vashya', 'tara' => 'तारा / Tara', 'yoni' => 'योनि / Yoni',
        'maitri' => 'ग्रह मैत्री / Graha Maitri', 'gana' => 'गण / Gana', 'bhakoot' => 'भकूट / Bhakoot', 'nadi' => 'नाड़ी / Nadi',
    ];

    /** Commonly taken as the least for a marriage. */
    public const ENOUGH = 18;

    /** Four-footed, human, water, forest, insect. Dhanu and Makar are split in the middle. */
    private const VASHYA_OF = [0, 0, 1, 2, 3, 1, 1, 4, [1, 0], [0, 2], 1, 2];

    /** Groom down, bride across. */
    private const VASHYA = [[2, 1, 1, 0, 1], [1, 2, .5, 0, 1], [1, .5, 2, 1, 1], [0, 0, 0, 2, 0], [1, 1, 1, 0, 2]];

    /** Horse, elephant, sheep, serpent, dog, cat, rat, cow, buffalo, tiger, deer, monkey, mongoose, lion. */
    private const YONI_OF = [0, 1, 2, 3, 3, 4, 5, 2, 5, 6, 6, 7, 8, 9, 8, 9, 10, 10, 4, 11, 12, 11, 13, 0, 13, 7, 1];

    private const YONI = [
        [4, 2, 2, 3, 2, 2, 2, 1, 0, 1, 3, 3, 2, 1],
        [2, 4, 3, 3, 2, 2, 2, 2, 3, 1, 2, 3, 2, 0],
        [2, 3, 4, 2, 1, 2, 1, 3, 3, 1, 2, 0, 3, 1],
        [3, 3, 2, 4, 2, 1, 1, 1, 1, 2, 2, 2, 0, 2],
        [2, 2, 1, 2, 4, 2, 1, 2, 2, 1, 0, 2, 1, 1],
        [2, 2, 2, 1, 2, 4, 0, 2, 2, 1, 3, 3, 2, 1],
        [2, 2, 1, 1, 1, 0, 4, 2, 2, 2, 2, 2, 1, 2],
        [1, 2, 3, 1, 2, 2, 2, 4, 3, 0, 3, 2, 2, 1],
        [0, 3, 3, 1, 2, 2, 2, 3, 4, 1, 2, 2, 2, 1],
        [1, 1, 1, 2, 1, 1, 2, 0, 1, 4, 1, 1, 2, 1],
        [3, 2, 2, 2, 0, 3, 2, 3, 2, 1, 4, 2, 2, 1],
        [3, 3, 0, 2, 2, 3, 2, 2, 2, 1, 2, 4, 3, 2],
        [2, 2, 3, 0, 1, 2, 1, 2, 2, 2, 2, 3, 4, 2],
        [1, 0, 1, 2, 1, 1, 2, 1, 1, 1, 1, 2, 2, 4],
    ];

    /** Rulers of the signs: 0 sun, 1 moon, 2 mars, 3 mercury, 4 jupiter, 5 venus, 6 saturn. */
    private const LORD_OF = [2, 5, 3, 1, 0, 3, 5, 2, 4, 6, 6, 4];

    /** How each planet sees the others: 1 friend, 0 neutral, -1 enemy. */
    private const FRIENDS = [
        [1, 1, 1, 0, 1, -1, -1],
        [1, 1, 0, 1, 0, 0, 0],
        [1, 1, 1, -1, 1, 0, 0],
        [1, -1, 0, 1, 0, 1, 0],
        [1, 1, 1, -1, 1, -1, 0],
        [-1, -1, 0, 1, 0, 1, 1],
        [-1, -1, -1, 1, 0, 1, 1],
    ];

    /** Deva, manushya, rakshasa. */
    private const GANA_OF = [0, 1, 2, 1, 0, 1, 0, 0, 2, 2, 1, 1, 0, 2, 0, 2, 0, 2, 2, 1, 1, 0, 2, 2, 1, 1, 0];

    /** Groom down, bride across. */
    private const GANA = [[6, 6, 1], [5, 6, 0], [1, 0, 6]];

    /**
     * @param  array{star: int, sign: int, second: bool}  $groom  "second": the moon is in the second half of the sign
     * @param  array{star: int, sign: int, second: bool}  $bride
     * @return array{total: float, points: array<string, float>, notes: array<int, string>}
     */
    public static function match(array $groom, array $bride): array
    {
        $varna = fn (array $one) => [2, 1, 0, 3][$one['sign'] % 4];
        $vashya = fn (array $one) => is_array($group = self::VASHYA_OF[$one['sign']]) ? $group[(int) $one['second']] : $group;
        $tara = fn (array $from, array $to) => in_array((($to['star'] - $from['star'] + 27) % 27 + 1) % 9, [3, 5, 7], true) ? 0 : 1.5;
        $nadi = fn (array $one) => [0, 1, 2, 2, 1, 0][$one['star'] % 6];
        [$a, $b] = [self::LORD_OF[$groom['sign']], self::LORD_OF[$bride['sign']]];
        $distance = ($bride['sign'] - $groom['sign'] + 12) % 12;
        $friendship = self::FRIENDS[$a][$b] + self::FRIENDS[$b][$a];

        $points = [
            'varna' => (float) ($varna($groom) >= $varna($bride)),
            'vashya' => (float) self::VASHYA[$vashya($groom)][$vashya($bride)],
            'tara' => (float) ($tara($groom, $bride) + $tara($bride, $groom)),
            'yoni' => (float) self::YONI[self::YONI_OF[$groom['star']]][self::YONI_OF[$bride['star']]],
            'maitri' => match (true) {
                $friendship === 2 => 5.0,
                $friendship === 1 => 4.0,
                $friendship === 0 => self::FRIENDS[$a][$b] === 0 ? 3.0 : 1.0,
                $friendship === -1 => .5,
                default => 0.0,
            },
            'gana' => (float) self::GANA[self::GANA_OF[$groom['star']]][self::GANA_OF[$bride['star']]],
            'bhakoot' => in_array($distance, [1, 11, 4, 8, 5, 7], true) ? 0.0 : 7.0,
            'nadi' => $nadi($groom) === $nadi($bride) ? 0.0 : 8.0,
        ];

        $notes = [];
        if (! $points['nadi']) {
            $notes[] = ($groom['star'] === $bride['star']) !== ($groom['sign'] === $bride['sign'])
                ? __('नाड़ी दोष है, पर राशि और नक्षत्र में से एक ही समान होने पर कई परंपराएँ इसे नहीं मानतीं।')
                : __('नाड़ी दोष है: दोनों की नाड़ी एक है।');
        }
        if (! $points['bhakoot']) {
            $notes[] = $friendship === 2
                ? __('भकूट दोष है, पर दोनों राशियों के स्वामी एक या मित्र होने पर कई परंपराएँ इसे नहीं मानतीं।')
                : __('भकूट दोष है: दोनों राशियों की दूरी शुभ नहीं मानी जाती।');
        }

        return ['total' => array_sum($points), 'points' => $points, 'notes' => $notes];
    }

    /** The signs a star lies in, one or two. */
    public static function signsOf(int $star): array
    {
        return array_values(array_unique([intdiv($star * 4, 9), intdiv($star * 4 + 3, 9)]));
    }

    /**
     * Star and sign of the moon at a birth in India. "unsure": a quarter of an hour either way would change them.
     *
     * @return array{star: int, sign: int, second: bool, unsure: bool}
     */
    public static function atBirth(string $date, string $time): array
    {
        $at = Carbon::parse(substr($date, 0, 10).' '.substr($time, 0, 5), 'Asia/Kolkata');
        $read = function (Carbon $when): array {
            $moon = Panchang::moonLongitude($when);

            return ['star' => (int) floor($moon * 27 / 360), 'sign' => (int) floor($moon / 30), 'second' => fmod($moon, 30) >= 15];
        };
        $place = fn (Carbon $when) => array_slice($read($when), 0, 2);

        return [...$read($at), 'unsure' => $place($at->copy()->subMinutes(15)) !== $place($at->copy()->addMinutes(15))];
    }

    /** 18 and 18.5, without a trailing zero. */
    public static function show(float $points): string
    {
        return rtrim(rtrim(number_format($points, 1), '0'), '.');
    }
}

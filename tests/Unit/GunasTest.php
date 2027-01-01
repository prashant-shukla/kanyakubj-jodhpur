<?php

namespace Tests\Unit;

use App\Support\Gunas;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GunasTest extends TestCase
{
    /** @return array<string, array<int, mixed>> groom star, sign, half; bride the same; points in the usual order */
    public static function pairs(): array
    {
        return [
            // The same star and sign: everything but nadi
            'Rohini twice' => [[3, 1, false], [3, 1, false], [1, 2, 3, 4, 5, 6, 7, 0]],
            // Worked example at hindutone.com: varna 1, tara 1.5, maitri 0.5, bhakoot 7, nadi 8
            'Pushya and Rohini' => [[7, 3, false], [3, 1, false], [1, 1, 1.5, 2, .5, 6, 7, 8]],
            // Worked example at ishvaram.com, which gives gana 5 for the same pair the other way round
            'Rohini and Swati' => [[3, 1, false], [14, 6, false], [1, 1, 1.5, 1, 5, 5, 0, 0]],
            'deva groom, manushya bride' => [[14, 6, false], [3, 1, false], [0, 1, 1.5, 1, 5, 6, 0, 0]],
            'sun and saturn, cow and tiger' => [[11, 4, false], [22, 10, false], [1, 0, 1.5, 1, 0, 0, 7, 8]],
        ];
    }

    #[DataProvider('pairs')]
    public function test_known_pairs(array $groom, array $bride, array $points): void
    {
        $keys = ['star', 'sign', 'second'];
        $match = Gunas::match(array_combine($keys, $groom), array_combine($keys, $bride));
        $this->assertEquals(array_combine(array_keys(Gunas::MAX), $points), $match['points']);
        $this->assertEquals(array_sum($points), $match['total']);
    }

    public function test_every_pair_stays_within_the_limits(): void
    {
        foreach (range(0, 26) as $a) {
            foreach (range(0, 26) as $b) {
                foreach (Gunas::signsOf($a) as $signA) {
                    foreach (Gunas::signsOf($b) as $signB) {
                        $match = Gunas::match(['star' => $a, 'sign' => $signA, 'second' => false], ['star' => $b, 'sign' => $signB, 'second' => true]);
                        foreach ($match['points'] as $key => $points) {
                            $this->assertTrue($points >= 0 && $points <= Gunas::MAX[$key], "$key for $a and $b");
                        }
                    }
                }
            }
        }
    }

    public function test_signs_of_a_star(): void
    {
        $this->assertSame([[0], [0, 1], [1], [11]], array_map(Gunas::signsOf(...), [0, 2, 3, 26]));
    }

    public function test_moon_at_birth(): void
    {
        // Both births are the worked example at ishvaram.com
        $this->assertSame([3, 1], array_slice(array_values(Gunas::atBirth('1992-10-16', '08:30')), 0, 2));
        $this->assertSame([14, 6], array_slice(array_values(Gunas::atBirth('1995-05-14 00:00:00', '08:30:00')), 0, 2));
    }
}

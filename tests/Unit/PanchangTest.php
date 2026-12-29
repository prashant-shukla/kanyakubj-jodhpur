<?php

namespace Tests\Unit;

use App\Support\Panchang;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PanchangTest extends TestCase
{
    public static function days(): array
    {
        return [
            'Holi' => ['2026-03-03 12:00', 'फाल्गुन शुक्ल पूर्णिमा 2082'],
            'after the new year' => ['2026-03-20 12:00', 'चैत्र शुक्ल द्वितीया 2083'],
            'extra month' => ['2026-06-05 12:00', 'अधिक ज्येष्ठ कृष्ण पंचमी 2083'],
            'Janmashtami' => ['2026-09-04 12:00', 'भाद्रपद कृष्ण अष्टमी 2083'],
            'Diwali' => ['2026-11-08 18:00', 'कार्तिक कृष्ण अमावस्या 2083'],
            'January keeps the samvat' => ['2027-01-10 12:00', 'पौष शुक्ल तृतीया 2083'],
            'Ram Navami' => ['2027-04-15 09:00', 'चैत्र शुक्ल नवमी 2084'],
        ];
    }

    #[DataProvider('days')]
    public function test_known_days(string $at, string $expected): void
    {
        $tithi = Panchang::tithi(Carbon::parse($at, 'Asia/Kolkata'));

        $this->assertSame($expected, "{$tithi['month']} {$tithi['paksha']} {$tithi['name']} {$tithi['samvat']}");
    }

    public function test_the_next_tithi_starts_when_this_one_ends(): void
    {
        $tithi = Panchang::tithi(Carbon::parse('2026-12-29 19:30', 'Asia/Kolkata'));
        $this->assertSame('सप्तमी', $tithi['name']);
        $this->assertSame('अष्टमी', Panchang::tithi($tithi['ends']->addMinute())['name']);
    }

    /** Times from NASA JPL Horizons for Jodhpur. */
    public function test_moonrise_and_moonset(): void
    {
        $moon = Panchang::moon(Carbon::parse('2026-12-01 19:00', 'UTC'), 26.2389, 73.0243);
        $this->assertFalse($moon['up']);
        $this->assertEqualsWithDelta(Carbon::parse('2026-12-01 19:27', 'UTC')->timestamp, $moon['rise']->timestamp, 120);

        $moon = Panchang::moon(Carbon::parse('2026-12-01 05:00', 'UTC'), 26.2389, 73.0243);
        $this->assertTrue($moon['up']);
        $this->assertEqualsWithDelta(Carbon::parse('2026-12-01 07:23', 'UTC')->timestamp, $moon['set']->timestamp, 120);
    }
}

<?php

namespace Tests\Unit;

use App\Support\Festivals;
use App\Support\Site;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FestivalsTest extends TestCase
{
    /** Published panchang dates, chosen to cover every rule. */
    public static function dates(): array
    {
        return [
            'sun enters Makara after sunset' => ['मकर संक्रांति', '2027-01-15'],
            'ekadashi, next tithi misses sunrise' => ['पौष पुत्रदा एकादशी', '2027-01-18'],
            'no moonrise in the tithi' => ['संकष्टी चतुर्थी', '2027-02-24'],
            'ekadashi over two sunrises' => ['विजया एकादशी', '2027-03-04'],
            'midnight' => ['महाशिवरात्रि', '2027-03-06'],
            'day after Holika' => ['होली', '2027-03-22'],
            'midday' => ['राम नवमी', '2027-04-15'],
            'evening before the sunrise day' => ['परशुराम जयंती', '2027-05-08'],
            'forenoon' => ['अक्षय तृतीया', '2027-05-09'],
            'rakhi' => ['रक्षाबंधन', '2027-08-17'],
            'rakhi, too little left after sunrise' => ['रक्षाबंधन', '2029-08-23'],
            'ashtami with Rohini' => ['श्रीकृष्ण जन्माष्टमी', '2027-08-25'],
            'ashtami at midnight' => ['श्रीकृष्ण जन्माष्टमी', '2025-08-15'],
            'afternoon' => ['दशहरा', '2027-10-09'],
            'moonrise' => ['करवा चौथ', '2027-10-18'],
            'evening' => ['दीपावली', '2027-10-29'],
            'extra month' => ['पद्मिनी एकादशी', '2029-03-26'],
        ];
    }

    #[DataProvider('dates')]
    public function test_published_dates(string $name, string $date): void
    {
        $day = Carbon::parse($date, 'Asia/Kolkata');
        $found = array_filter(Festivals::between($day->copy()->subDays(5), $day->copy()->addDays(5)), fn (array $row) => $row['name'] === $name);

        $this->assertSame([$date], array_values(array_map(fn (array $row) => $row['date']->toDateString(), $found)));
    }

    /** Three years, so that extra months are covered too. */
    public function test_everything_has_an_english_name(): void
    {
        app()->setLocale('en');
        $from = Carbon::parse('2028-01-01', 'Asia/Kolkata');

        foreach (Festivals::between($from, $from->copy()->addYears(3)) as $row) {
            $english = Site::term($row['name']).__($row['note']).Site::term((string) $row['tithi']);
            $this->assertDoesNotMatchRegularExpression('/[\x{0900}-\x{097F}]/u', $english);
        }
    }
}

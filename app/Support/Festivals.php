<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Vrats and festivals for Jodhpur, worked out from the tithi.
 *
 * Each one belongs to the day on which its tithi covers a particular part of the day:
 * Diwali goes by the evening, Janmashtami by midnight, Karwa Chauth by moonrise.
 */
class Festivals
{
    private const EKADASHI = [
        'चैत्र' => ['पापमोचनी', 'कामदा'], 'वैशाख' => ['वरूथिनी', 'मोहिनी'], 'ज्येष्ठ' => ['अपरा', 'निर्जला'],
        'आषाढ़' => ['योगिनी', 'देवशयनी'], 'श्रावण' => ['कामिका', 'श्रावण पुत्रदा'], 'भाद्रपद' => ['अजा', 'परिवर्तिनी'],
        'आश्विन' => ['इंदिरा', 'पापांकुशा'], 'कार्तिक' => ['रमा', 'देवउठनी'], 'मार्गशीर्ष' => ['उत्पन्ना', 'मोक्षदा'],
        'पौष' => ['सफला', 'पौष पुत्रदा'], 'माघ' => ['षटतिला', 'जया'], 'फाल्गुन' => ['विजया', 'आमलकी'],
    ];

    /** Month, tithi (1-15 shukla, 16-30 krishna), part of the day (+ takes the later of two days), name, note. Months end at the full moon. */
    private const YEARLY = [
        ['माघ', 30, 'sunrise', 'मौनी अमावस्या', 'मौन, स्नान और दान का दिन'],
        ['माघ', 5, 'forenoon', 'वसंत पंचमी', 'माँ सरस्वती की पूजा'],
        ['माघ', 7, 'sunrise', 'रथ सप्तमी', 'सूर्य देव की आराधना'],
        ['फाल्गुन', 29, 'midnight', 'महाशिवरात्रि', 'भगवान शिव का व्रत और रात्रि पूजन'],
        ['फाल्गुन', 15, 'evening', 'होलिका दहन', 'सायंकाल होलिका पूजन और दहन'],
        ['चैत्र', 23, 'sunrise', 'शीतला अष्टमी', 'माता शीतला का पूजन, बासोड़ा'],
        ['चैत्र', 1, 'sunrise', 'चैत्र नवरात्रि और नव संवत्सर', 'घटस्थापना और हिंदू नव वर्ष'],
        ['चैत्र', 3, 'sunrise', 'गणगौर', 'ईसर और गौरी का पूजन'],
        ['चैत्र', 9, 'midday+', 'राम नवमी', 'भगवान श्रीराम का जन्मोत्सव'],
        ['चैत्र', 15, 'sunrise', 'हनुमान जन्मोत्सव', 'श्री हनुमान का जन्मोत्सव'],
        ['वैशाख', 3, 'forenoon', 'अक्षय तृतीया', 'दान और शुभ कार्यों का दिन, आखा तीज'],
        ['वैशाख', 3, 'evening', 'परशुराम जयंती', 'भगवान परशुराम का जन्मोत्सव'],
        ['वैशाख', 15, 'sunrise', 'बुद्ध पूर्णिमा', 'भगवान बुद्ध की जयंती'],
        ['ज्येष्ठ', 30, 'afternoon', 'वट सावित्री व्रत', 'वट वृक्ष का पूजन'],
        ['ज्येष्ठ', 10, 'sunrise', 'गंगा दशहरा', 'माँ गंगा के अवतरण का पर्व'],
        ['आषाढ़', 2, 'sunrise', 'जगन्नाथ रथ यात्रा', 'भगवान जगन्नाथ की रथ यात्रा'],
        ['आषाढ़', 15, 'sunrise', 'गुरु पूर्णिमा', 'गुरु का पूजन और सम्मान'],
        ['श्रावण', 3, 'sunrise', 'हरियाली तीज', 'शिव और पार्वती का पूजन'],
        ['श्रावण', 5, 'sunrise', 'नाग पंचमी', 'नाग देवता का पूजन'],
        ['श्रावण', 15, 'rakhi', 'रक्षाबंधन', 'भाई और बहन के स्नेह का पर्व'],
        ['भाद्रपद', 18, 'sunrise', 'कजली तीज', 'बड़ी तीज, नीमड़ी माता का पूजन'],
        ['भाद्रपद', 23, 'krishna', 'श्रीकृष्ण जन्माष्टमी', 'भगवान श्रीकृष्ण का जन्मोत्सव'],
        ['भाद्रपद', 3, 'sunrise+', 'हरतालिका तीज', 'शिव और पार्वती का निर्जला व्रत'],
        ['भाद्रपद', 4, 'midday', 'गणेश चतुर्थी', 'श्री गणेश की स्थापना और पूजन'],
        ['भाद्रपद', 5, 'midday', 'ऋषि पंचमी', 'सप्त ऋषियों का पूजन'],
        ['भाद्रपद', 8, 'sunrise', 'राधा अष्टमी', 'श्री राधा का जन्मोत्सव'],
        ['भाद्रपद', 14, 'sunrise', 'अनंत चतुर्दशी', 'भगवान अनंत का पूजन, गणेश विसर्जन'],
        ['आश्विन', 16, 'afternoon', 'पितृ पक्ष आरंभ', 'प्रतिपदा श्राद्ध'],
        ['आश्विन', 30, 'afternoon', 'सर्वपितृ अमावस्या', 'सभी पितरों का श्राद्ध'],
        ['आश्विन', 1, 'sunrise', 'शारदीय नवरात्रि', 'घटस्थापना और माँ दुर्गा की आराधना'],
        ['आश्विन', 8, 'sunrise', 'दुर्गा अष्टमी', 'माँ महागौरी का पूजन, कन्या पूजन'],
        ['आश्विन', 9, 'afternoon', 'महानवमी', 'माँ सिद्धिदात्री का पूजन'],
        ['आश्विन', 10, 'afternoon', 'दशहरा', 'विजयादशमी, शस्त्र पूजन और रावण दहन'],
        ['आश्विन', 15, 'midnight', 'शरद पूर्णिमा', 'चाँदनी में खीर का भोग'],
        ['कार्तिक', 19, 'moonrise', 'करवा चौथ', 'चंद्र दर्शन के बाद व्रत पूरा'],
        ['कार्तिक', 23, 'evening', 'अहोई अष्टमी', 'संतान के कल्याण का व्रत'],
        ['कार्तिक', 28, 'evening+', 'धनतेरस', 'भगवान धन्वंतरि और कुबेर का पूजन'],
        ['कार्तिक', 29, 'dawn', 'रूप चौदस', 'नरक चतुर्दशी, प्रातः अभ्यंग स्नान'],
        ['कार्तिक', 30, 'evening', 'दीपावली', 'सायंकाल लक्ष्मी और गणेश का पूजन'],
        ['कार्तिक', 1, 'sunrise', 'गोवर्धन पूजा', 'गोवर्धन पूजन और अन्नकूट'],
        ['कार्तिक', 2, 'afternoon', 'भाई दूज', 'यम द्वितीया, भाई को तिलक'],
        ['कार्तिक', 6, 'sunrise', 'छठ पूजा', 'अस्त होते सूर्य को अर्घ्य'],
        ['कार्तिक', 8, 'sunrise', 'गोपाष्टमी', 'गौ माता का पूजन'],
        ['कार्तिक', 12, 'sunrise', 'तुलसी विवाह', 'तुलसी और शालिग्राम का विवाह'],
        ['कार्तिक', 15, 'sunrise', 'कार्तिक पूर्णिमा', 'पवित्र स्नान और दीपदान'],
        ['मार्गशीर्ष', 23, 'midnight', 'काल भैरव जयंती', 'भगवान काल भैरव का पूजन'],
        ['मार्गशीर्ष', 5, 'sunrise', 'विवाह पंचमी', 'श्रीराम और सीता का विवाहोत्सव'],
    ];

    /**
     * Upcoming days in date order, for the given number of days from today.
     *
     * @return array<int, array{date: Carbon, name: string, note: string, type: string, tithi: ?string, number: ?int, starts: ?Carbon, ends: ?Carbon}>
     */
    public static function upcoming(int $days = 365): array
    {
        $today = Site::now()->startOfDay();
        // Kept as plain text and numbers; the file time makes a new release recalculate
        $key = 'festivals:'.$today->toDateString().":$days:".max(filemtime(__FILE__), filemtime(__DIR__.'/Panchang.php'));
        $rows = Cache::remember($key, 86400, fn () => array_map(fn (array $row) => [
            ...$row,
            'date' => $row['date']->toDateString(),
            'starts' => $row['starts']?->timestamp,
            'ends' => $row['ends']?->timestamp,
        ], self::between($today, $today->copy()->addDays($days))));
        $time = fn (?int $stamp) => $stamp ? Carbon::createFromTimestamp($stamp, $today->tz) : null;

        return array_map(fn (array $row) => [
            ...$row,
            'date' => Carbon::parse($row['date'], $today->tz),
            'starts' => $time($row['starts']),
            'ends' => $time($row['ends']),
        ], $rows);
    }

    /** @return array<int, array<string, mixed>> */
    public static function between(Carbon $from, Carbon $to): array
    {
        $rows = [];

        foreach (Panchang::tithis($from->copy()->subDays(4), $to->copy()->addDays(2)) as $tithi) {
            foreach (self::on($tithi) as [$part, $type, $name, $note]) {
                $date = self::day($tithi, $part);
                $row = [
                    'type' => $type,
                    'tithi' => "{$tithi['month']} {$tithi['paksha']} {$tithi['name']}",
                    'number' => $tithi['number'],
                    'starts' => $tithi['starts'],
                    'ends' => $tithi['ends'],
                ];
                $rows[] = ['date' => $date, 'name' => $name, 'note' => $note, ...$row];

                if ($name === 'होलिका दहन') {
                    $rows[] = ['date' => $date->copy()->addDay(), 'name' => 'होली', 'note' => 'धुलंडी, रंगों का पर्व', 'type' => 'festival', 'tithi' => null, 'number' => null, 'starts' => null, 'ends' => null];
                }
            }
        }

        for ($start = $from->copy()->subDays(4); $start < $to; $start = $start->copy()->addDays(30)) {
            if ($enters = Panchang::sankranti(9, $start)) {
                // After sunset the holy time falls on the next day
                $date = $enters->copy()->startOfDay();
                $rows[] = ['date' => $enters->timestamp > self::sun($date)[1] ? $date->addDay() : $date, 'name' => 'मकर संक्रांति', 'note' => 'सूर्य का मकर राशि में प्रवेश, स्नान और दान', 'type' => 'festival', 'tithi' => null, 'number' => null, 'starts' => $enters, 'ends' => null];
            }
        }

        $rows = array_filter($rows, fn (array $row) => $row['date'] >= $from && $row['date'] <= $to);
        usort($rows, fn (array $a, array $b) => [$a['date'], $a['type']] <=> [$b['date'], $b['type']]);

        return $rows;
    }

    /** What is observed on a tithi: part of the day, type, name, note. */
    private static function on(array $tithi): array
    {
        $extra = str_starts_with($tithi['month'], 'अधिक');
        $number = $tithi['number'];
        $bright = $number <= 15;
        $list = [];

        foreach (self::YEARLY as [$month, $day, $part, $name, $note]) {
            if ($month === $tithi['month'] && $day === $number) {
                $list[] = [$part, 'festival', $name, $note];
            }
        }

        $vrat = match ($number) {
            11, 26 => ['ekadashi', ($extra ? ($bright ? 'पद्मिनी' : 'परमा') : self::EKADASHI[$tithi['month']][$bright ? 1 : 0]).' एकादशी', 'भगवान विष्णु का व्रत'],
            13, 28 => ['evening', 'प्रदोष व्रत', 'सायंकाल भगवान शिव का पूजन'],
            19 => $tithi['month'] === 'कार्तिक' ? null : ['moonrise', $tithi['month'] === 'माघ' ? 'सकट चौथ' : 'संकष्टी चतुर्थी', 'श्री गणेश का व्रत, चंद्रोदय पर अर्घ्य'],
            15 => ['sunrise', 'पूर्णिमा', 'स्नान, दान और सत्यनारायण पूजन'],
            30 => ['sunrise', 'अमावस्या', 'स्नान, दान और पितृ तर्पण'],
            default => null,
        };
        // A full or new moon already named by its festival is not listed twice
        $named = array_filter($list, fn (array $item) => in_array($item[0], ['sunrise', 'rakhi']));
        if ($vrat && ! (in_array($number, [15, 30]) && $named)) {
            $list[] = [$vrat[0], 'vrat', $vrat[1], $vrat[2]];
        }

        return $list;
    }

    /** The day whose given part the tithi covers most. Of two equal days, the first. */
    private static function day(array $tithi, string $part): Carbon
    {
        if ($part === 'ekadashi') {
            return self::ekadashi($tithi);
        }
        if ($part === 'krishna') {
            return self::janmashtami($tithi);
        }

        if ($part === 'rakhi') {
            // The sunrise day, unless less than three muhurtas of the full moon are left in it
            $day = self::day($tithi, 'sunrise');

            return $tithi['ends']->timestamp - self::sun($day)[0] < 8640 ? $day->subDay() : $day;
        }

        $later = str_ends_with($part, '+');
        $part = rtrim($part, '+');
        $best = null;
        $most = 0;

        for ($day = $tithi['starts']->copy()->startOfDay(); $day <= $tithi['ends']; $day = $day->copy()->addDay()) {
            [$from, $to] = self::part($day, $part);
            $covered = min($to, $tithi['ends']->timestamp) - max($from, $tithi['starts']->timestamp);
            if ($covered > $most || ($later && $covered > 0)) {
                [$best, $most] = [$day, $covered];
            }
        }

        // A short tithi can miss its part of the day altogether: use the day it begins,
        // or for a moonrise fast the day it ends
        return $best ?? $tithi[$part === 'moonrise' ? 'ends' : 'starts']->copy()->startOfDay();
    }

    /**
     * The householder (smarta) day for Ekadashi. Normally the sunrise it covers. If it covers two, the second,
     * and if the next tithi (dwadashi) covers no sunrise at all, one day earlier so the fast can be broken in it.
     */
    private static function ekadashi(array $tithi): Carbon
    {
        $sunrises = self::sunrises($tithi);
        $short = self::sunrises(Panchang::tithi($tithi['ends']->copy()->addHour()) + ['starts' => $tithi['ends']]) === [];

        return match (count($sunrises)) {
            0 => $tithi['starts']->copy()->startOfDay(),
            1 => $short ? $sunrises[0]->copy()->subDay() : $sunrises[0],
            default => $sunrises[$short ? 0 : 1],
        };
    }

    /** By midnight, unless only the next day joins the ashtami at sunrise with the moon in Rohini at midnight. */
    private static function janmashtami(array $tithi): Carbon
    {
        $day = self::day($tithi, 'midnight');
        $next = $day->copy()->addDay();
        $rohini = fn (Carbon $date) => Panchang::nakshatra(Carbon::createFromTimestamp(self::part($date, 'midnight')[0], $date->tz)) === 4;

        return ! $rohini($day) && $rohini($next) && in_array($next, self::sunrises($tithi)) ? $next : $day;
    }

    /** @return array<int, Carbon> days on which the tithi is running at sunrise */
    private static function sunrises(array $tithi): array
    {
        $days = [];
        for ($day = $tithi['starts']->copy()->startOfDay(); $day <= $tithi['ends']; $day = $day->copy()->addDay()) {
            $rise = self::sun($day)[0];
            if ($rise >= $tithi['starts']->timestamp && $rise < $tithi['ends']->timestamp) {
                $days[] = $day;
            }
        }

        return $days;
    }

    /** @return array{int, int} start and end of a part of the day */
    private static function part(Carbon $day, string $part): array
    {
        [$rise, $set] = self::sun($day);
        $fifth = intdiv($set - $rise, 5);

        if ($part === 'moonrise') {
            $moon = Panchang::moon($day->copy()->setTime(12, 0), config('samaj.latitude'), config('samaj.longitude'));

            return [$moon['rise']->timestamp, $moon['rise']->timestamp + 60];
        }
        if ($part === 'midnight') {
            $night = self::sun($day->copy()->addDay())[0] - $set;

            return [$set + intdiv($night * 7, 15), $set + intdiv($night * 8, 15)];
        }

        return match ($part) {
            'dawn' => [$rise - 5400, $rise],
            'sunrise' => [$rise, $rise + 60],
            'forenoon' => [$rise, $rise + intdiv($set - $rise, 2)],
            'midday' => [$rise + 2 * $fifth, $rise + 3 * $fifth],
            'afternoon' => [$rise + 3 * $fifth, $rise + 4 * $fifth],
            'evening' => [$set, $set + 8640],
        };
    }

    /** @return array{int, int} sunrise and sunset in Jodhpur */
    private static function sun(Carbon $day): array
    {
        $info = date_sun_info($day->copy()->setTime(12, 0)->timestamp, config('samaj.latitude'), config('samaj.longitude'));

        return [$info['sunrise'], $info['sunset']];
    }
}

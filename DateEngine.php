<?php
declare(strict_types=1);

/**
 * Chronos DateEngine - Production Temporal Engine
 * Handles precise micro-differences, planetary mechanics, calendar analysis, and physiological models.
 */
class DateEngine
{
    private const PLANETARY_ORBITAL_DAYS = [
        'mercury' => 87.969,
        'venus'   => 224.701,
        'earth'   => 365.25636,
        'mars'    => 686.980,
        'jupiter' => 4332.589,
        'saturn'  => 10759.22,
        'uranus'  => 30685.4,
        'neptune' => 60189.0
    ];

    private const ZODIAC_SIGNS = [
        ['name' => 'Capricorn', 'start' => '01-01', 'end' => '01-19', 'element' => 'Earth', 'symbol' => '♑'],
        ['name' => 'Aquarius',  'start' => '01-20', 'end' => '02-18', 'element' => 'Air',   'symbol' => '♒'],
        ['name' => 'Pisces',    'start' => '02-19', 'end' => '03-20', 'element' => 'Water', 'symbol' => '♓'],
        ['name' => 'Aries',     'start' => '03-21', 'end' => '04-19', 'element' => 'Fire',  'symbol' => '♈'],
        ['name' => 'Taurus',    'start' => '04-20', 'end' => '05-20', 'element' => 'Earth', 'symbol' => '♉'],
        ['name' => 'Gemini',    'start' => '05-21', 'end' => '06-20', 'element' => 'Air',   'symbol' => '♊'],
        ['name' => 'Cancer',    'start' => '06-21', 'end' => '07-22', 'element' => 'Water', 'symbol' => '♋'],
        ['name' => 'Leo',       'start' => '07-23', 'end' => '08-22', 'element' => 'Fire',  'symbol' => '♌'],
        ['name' => 'Virgo',     'start' => '08-23', 'end' => '09-22', 'element' => 'Earth', 'symbol' => '♍'],
        ['name' => 'Libra',     'start' => '09-23', 'end' => '10-22', 'element' => 'Air',   'symbol' => '♎'],
        ['name' => 'Scorpio',   'start' => '10-23', 'end' => '11-21', 'element' => 'Water', 'symbol' => '♏'],
        ['name' => 'Sagittarius','start'=> '11-22', 'end' => '12-21', 'element' => 'Fire',  'symbol' => '♐'],
        ['name' => 'Capricorn', 'start' => '12-22', 'end' => '12-31', 'element' => 'Earth', 'symbol' => '♑'],
    ];

    private const CHINESE_ZODIAC = [
        'Rat', 'Ox', 'Tiger', 'Rabbit', 'Dragon', 'Snake', 
        'Horse', 'Goat', 'Monkey', 'Rooster', 'Dog', 'Pig'
    ];

    private const BIRTHSTONES = [
        1 => 'Garnet', 2 => 'Amethyst', 3 => 'Aquamarine', 4 => 'Diamond',
        5 => 'Emerald', 6 => 'Pearl/Alexandrite', 7 => 'Ruby', 8 => 'Peridot',
        9 => 'Sapphire', 10 => 'Opal/Tourmaline', 11 => 'Topaz/Citrine', 12 => 'Tanzanite/Zircon'
    ];

    /**
     * Compute full analytical suite between two timestamps.
     */
    public function computeFullAnalysis(string $startStr, string $endStr, string $timezone = 'UTC'): array
    {
        $tz = new DateTimeZone($timezone);
        $start = new DateTimeImmutable($startStr, $tz);
        $end = new DateTimeImmutable($endStr, $tz);

        $isReversed = $start > $end;
        if ($isReversed) {
            [$start, $end] = [$end, $start];
        }

        $diff = $start->diff($end);
        $totalSeconds = $end->getTimestamp() - $start->getTimestamp();
        $totalDays = (int)floor($totalSeconds / 86400);

        return [
            'reversed'      => $isReversed,
            'breakdown'     => [
                'years'   => $diff->y,
                'months'  => $diff->m,
                'days'    => $diff->d,
                'hours'   => $diff->h,
                'minutes' => $diff->i,
                'seconds' => $diff->s,
                'total_weeks' => (int)floor($diff->days / 7),
                'remaining_days' => $diff->days % 7
            ],
            'aggregates'    => [
                'total_days'    => $diff->days,
                'total_weeks'   => round($diff->days / 7, 2),
                'total_hours'   => ($diff->days * 24) + $diff->h,
                'total_minutes' => ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i,
                'total_seconds' => $totalSeconds
            ],
            'milestones'    => $this->computeMilestones($start, $end, $tz),
            'weekday_stats' => $this->analyzeWeekdays($start, 50),
            'planetary'     => $this->computePlanetaryAges((float)$totalDays),
            'biology'       => $this->computeBiologicalMetrics($totalSeconds),
            'cultural'      => $this->computeCulturalContext($start)
        ];
    }

    /**
     * Date manipulation and Business Day calculations.
     */
    public function manipulateDate(
        string $baseDateStr,
        int $years,
        int $months,
        int $days,
        string $operation = 'add',
        bool $businessDaysOnly = false,
        array $holidays = [],
        string $timezone = 'UTC'
    ): array {
        $tz = new DateTimeZone($timezone);
        $current = new DateTimeImmutable($baseDateStr, $tz);

        if (!$businessDaysOnly) {
            $spec = sprintf("P%dY%dM%dD", abs($years), abs($months), abs($days));
            $interval = new DateInterval($spec);
            $result = ($operation === 'add') ? $current->add($interval) : $current->sub($interval);
            return [
                'result_date' => $result->format('Y-m-d H:i:s'),
                'iso_format'  => $result->format(DateTimeInterface::ATOM),
                'day_of_week' => $result->format('l')
            ];
        }

        // Business Days Logic (Monday to Friday excluding holidays)
        $totalDaysToAdd = $days;
        $step = ($operation === 'add') ? 1 : -1;
        $holidaySet = array_flip($holidays);

        while ($totalDaysToAdd > 0) {
            $current = $current->modify("{$step} day");
            $dayOfWeek = (int)$current->format('N'); // 1 (Mon) -> 7 (Sun)
            $formatted = $current->format('Y-m-d');

            if ($dayOfWeek < 6 && !isset($holidaySet[$formatted])) {
                $totalDaysToAdd--;
            }
        }

        return [
            'result_date' => $current->format('Y-m-d H:i:s'),
            'iso_format'  => $current->format(DateTimeInterface::ATOM),
            'day_of_week' => $current->format('l')
        ];
    }

    private function computeMilestones(DateTimeImmutable $dob, DateTimeImmutable $now, DateTimeZone $tz): array
    {
        $currentYear = (int)$now->format('Y');
        $birthMonth = (int)$dob->format('m');
        $birthDay = (int)$dob->format('d');

        // Handle leap day birthdays on non-leap years
        $targetYear = $currentYear;
        if ($birthMonth === 2 && $birthDay === 29 && !checkdate(2, 29, $targetYear)) {
            $nextBday = new DateTimeImmutable("{$targetYear}-03-01 00:00:00", $tz);
        } else {
            $nextBday = new DateTimeImmutable(sprintf("%04d-%02d-%02d 00:00:00", $targetYear, $birthMonth, $birthDay), $tz);
        }

        if ($nextBday < $now) {
            $targetYear++;
            if ($birthMonth === 2 && $birthDay === 29 && !checkdate(2, 29, $targetYear)) {
                $nextBday = new DateTimeImmutable("{$targetYear}-03-01 00:00:00", $tz);
            } else {
                $nextBday = new DateTimeImmutable(sprintf("%04d-%02d-%02d 00:00:00", $targetYear, $birthMonth, $birthDay), $tz);
            }
        }

        $bdayDiff = $now->diff($nextBday);

        // Golden Birthday: turning N on day N
        $goldenYear = (int)$dob->format('Y') + $birthDay;
        $goldenDate = $dob->setDate($goldenYear, $birthMonth, $birthDay);

        // 10,000 days milestone
        $tenKDays = $dob->add(new DateInterval('P10000D'));

        return [
            'next_birthday_in' => [
                'days'    => $bdayDiff->days,
                'hours'   => $bdayDiff->h,
                'minutes' => $bdayDiff->i,
                'turning_age' => $targetYear - (int)$dob->format('Y')
            ],
            'golden_birthday'  => [
                'date' => $goldenDate->format('Y-m-d'),
                'turning_age' => $birthDay,
                'passed' => $now > $goldenDate
            ],
            'ten_thousand_days' => [
                'date' => $tenKDays->format('Y-m-d'),
                'passed' => $now > $tenKDays
            ]
        ];
    }

    private function analyzeWeekdays(DateTimeImmutable $dob, int $yearsHorizon): array
    {
        $distribution = ['Monday' => 0, 'Tuesday' => 0, 'Wednesday' => 0, 'Thursday' => 0, 'Friday' => 0, 'Saturday' => 0, 'Sunday' => 0];
        $birthMonth = (int)$dob->format('m');
        $birthDay = (int)$dob->format('d');
        $startYear = (int)$dob->format('Y');

        for ($i = 0; $i <= $yearsHorizon; $i++) {
            $year = $startYear + $i;
            $day = ($birthMonth === 2 && $birthDay === 29 && !checkdate(2, 29, $year)) ? 1 : $birthDay;
            $month = ($birthMonth === 2 && $birthDay === 29 && !checkdate(2, 29, $year)) ? 3 : $birthMonth;
            
            $d = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
            $distribution[$d->format('l')]++;
        }

        return [
            'born_on'      => $dob->format('l'),
            'distribution' => $distribution
        ];
    }

    private function computePlanetaryAges(float $earthDays): array
    {
        $planetary = [];
        foreach (self::PLANETARY_ORBITAL_DAYS as $planet => $orbitalDays) {
            $planetary[$planet] = [
                'age'              => round($earthDays / $orbitalDays, 2),
                'orbital_period_d' => $orbitalDays
            ];
        }
        return $planetary;
    }

    private function computeBiologicalMetrics(int $totalSeconds): array
    {
        $totalMinutes = $totalSeconds / 60;
        $totalHours = $totalSeconds / 3600;

        return [
            'heartbeats'    => (int)round($totalMinutes * 80),    // ~80 bpm resting avg
            'breaths'       => (int)round($totalMinutes * 16),    // ~16 breaths/min
            'sleep_hours'   => round($totalHours * 0.33, 1),      // ~8 hrs/day
            'blinks'        => (int)round($totalMinutes * 17)     // ~17 blinks/min
        ];
    }

    private function computeCulturalContext(DateTimeImmutable $dob): array
    {
        $monthDay = $dob->format('m-d');
        $month = (int)$dob->format('n');
        $year = (int)$dob->format('Y');

        $westernZodiac = ['name' => 'Unknown', 'element' => 'N/A', 'symbol' => '✨'];
        foreach (self::ZODIAC_SIGNS as $z) {
            if ($monthDay >= $z['start'] && $monthDay <= $z['end']) {
                $westernZodiac = $z;
                break;
            }
        }

        // Chinese Zodiac offset calculation (1900 was Year of the Rat)
        $chineseIndex = ($year - 1900) % 12;
        if ($chineseIndex < 0) $chineseIndex += 12;
        $chineseSign = self::CHINESE_ZODIAC[$chineseIndex];

        // Life Path Number (Numerology)
        $digits = str_split($dob->format('Ymd'));
        $sum = array_sum(array_map('intval', $digits));
        while ($sum > 9 && $sum !== 11 && $sum !== 22 && $sum !== 33) {
            $sum = array_sum(array_map('intval', str_split((string)$sum)));
        }

        return [
            'western_zodiac' => $westernZodiac,
            'chinese_zodiac' => $chineseSign,
            'birthstone'     => self::BIRTHSTONES[$month] ?? 'Unknown',
            'life_path'      => $sum
        ];
    }
}
<?php

use PHPUnit\Framework\TestCase;

// The labels go through _(): use Spotweb's own fallback (SpotTranslation defines it when the
// gettext extension isn't loaded) with an English catalogue, so nothing gets declared twice
class_exists('SpotTranslation');
if (!extension_loaded('gettext') && !isset($GLOBALS['_gt_obj'])) {
    $GLOBALS['_gt_obj'] = new Gettext_PHP(__DIR__.'/../../../locales', 'messages', 'en_US');
}

class ServicesProvidersStatisticsTest extends TestCase
{
    private $oldest;

    // A database with 6349 days of retention, like a long-running install
    protected function setUp(): void
    {
        $this->oldest = time() - 6349 * 86400;
    }

    private function provider(array $timelineRows = [], array $subcatRows = [], $timelineCallback = null)
    {
        $spotDao = $this->createMock(Dao_Spot::class);
        $spotDao->method('getOldestSpotTimestamp')->willReturn($this->oldest);
        $spotDao->method('getNewestSpotTimestamp')->willReturn(time());
        $spotDao->method('statsPeriod')->willReturnCallback(function ($limit) {
            if ($limit === '') {
                return null;
            }
            if (preg_match('/^(\d{4})(\d{2})(\d{2})-(\d{4})(\d{2})(\d{2})$/', $limit, $matches)) {
                $from = mktime(0, 0, 0, (int) $matches[2], (int) $matches[3], (int) $matches[1]);
                $to = mktime(0, 0, 0, (int) $matches[5], (int) $matches[6] + 1, (int) $matches[4]);

                return [$from - 1, $to];
            }

            return [($limit === '5years') ? strtotime('-5 years') : strtotime('-1 '.$limit), null];
        });
        if ($timelineCallback === null) {
            $spotDao->method('getSpotCountOverTime')->willReturn($timelineRows);
        } else {
            $spotDao->method('getSpotCountOverTime')->willReturnCallback($timelineCallback);
        }
        $spotDao->method('getSpotCountPerSubcat')->willReturn($subcatRows);

        $cacheDao = $this->createMock(Dao_Cache::class);
        $cacheDao->method('getCachedStats')->willReturn(false);

        return new Services_Providers_Statistics($spotDao, $cacheDao, time());
    }

    // Day slot number as the DAO returns it for a local date
    private function daySlot($date)
    {
        return (int) floor((strtotime($date.' 12:00') + (int) date('Z')) / 86400);
    }

    public function testLongRetentionOffersEverythingAndFiveYears()
    {
        $limits = array_keys($this->provider()->getValidStatisticsLimits());

        $this->assertSame(['', '5years', 'year', 'month', 'week', 'day'], $limits);
    }

    public function testEverythingIsATimelinePerYearFromTheOldestSpot()
    {
        $rows = [
            ['data' => $this->daySlot(date('Y', $this->oldest).'-06-01'), 'amount' => 5],
            ['data' => $this->daySlot('2020-03-01'), 'amount' => 2],
            ['data' => $this->daySlot('2020-12-31'), 'amount' => 3],
        ];
        $chart = $this->provider($rows)->getTimelineData('');

        $this->assertSame('year', $chart['unit']);
        $this->assertSame(date('Y', $this->oldest), $chart['labels'][0]);
        $this->assertSame(date('Y'), end($chart['labels']));
        $this->assertCount((int) date('Y') - (int) date('Y', $this->oldest) + 1, $chart['values']);
        $this->assertEquals(5, $chart['values'][0]);
        $this->assertEquals(5, $chart['values'][array_search('2020', $chart['labels'])]);
        $this->assertEquals(10, array_sum($chart['values']));
    }

    public function testFiveYearsIsATimelinePerMonth()
    {
        $chart = $this->provider([['data' => $this->daySlot(date('Y-m').'-01'), 'amount' => 7]])->getTimelineData('5years');

        $this->assertSame('month', $chart['unit']);
        $this->assertGreaterThanOrEqual(60, count($chart['values']));
        $this->assertLessThanOrEqual(61, count($chart['values']));
        $this->assertEquals(7, end($chart['values']));
    }

    public function testTimelineUsesTimezoneOffsetsAcrossDst()
    {
        $previousTimezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Amsterdam');
        $offsets = [];
        $events = [
            [(new DateTimeImmutable('2026-03-28 22:30:00', new DateTimeZone('UTC')))->getTimestamp(), 1],
            [(new DateTimeImmutable('2026-03-29 22:30:00', new DateTimeZone('UTC')))->getTimestamp(), 2],
        ];
        $timelineCallback = function ($limit, $slotSeconds, $offset, $category, $from, $to) use (&$offsets, $events) {
            $offsets[] = $offset;
            $rows = [];
            foreach ($events as $event) {
                if (($event[0] >= $from) && ($event[0] < $to)) {
                    $rows[] = ['data' => floor(($event[0] + $offset) / $slotSeconds), 'amount' => $event[1]];
                }
            }

            return $rows;
        };

        try {
            $chart = $this->provider([], [], $timelineCallback)->getTimelineData('20260328-20260330');
        } finally {
            date_default_timezone_set($previousTimezone);
        }

        $this->assertSame([3600, 7200], array_values(array_unique($offsets)));
        $this->assertSame('day', $chart['unit']);
        $this->assertSame([1.0, 0, 2.0], $chart['values']);
    }

    public function testTimelineCombinesRepeatedLocalHourWhenDstEnds()
    {
        $previousTimezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Amsterdam');
        $offsets = [];
        $events = [
            [(new DateTimeImmutable('2026-10-25 00:30:00', new DateTimeZone('UTC')))->getTimestamp(), 1],
            [(new DateTimeImmutable('2026-10-25 01:30:00', new DateTimeZone('UTC')))->getTimestamp(), 2],
            [(new DateTimeImmutable('2026-10-25 02:30:00', new DateTimeZone('UTC')))->getTimestamp(), 3],
        ];
        $timelineCallback = function ($limit, $slotSeconds, $offset, $category, $from, $to) use (&$offsets, $events) {
            $offsets[] = $offset;
            $rows = [];
            foreach ($events as $event) {
                if (($event[0] >= $from) && ($event[0] < $to)) {
                    $rows[] = ['data' => floor(($event[0] + $offset) / $slotSeconds), 'amount' => $event[1]];
                }
            }

            return $rows;
        };

        try {
            $chart = $this->provider([], [], $timelineCallback)->getTimelineData('20261025-20261025');
        } finally {
            date_default_timezone_set($previousTimezone);
        }

        $this->assertSame([7200, 3600], array_values(array_unique($offsets)));
        $this->assertSame('hour', $chart['unit']);
        $this->assertCount(24, $chart['values']);
        $this->assertSame(3.0, $chart['values'][2]);
        $this->assertSame(3.0, $chart['values'][3]);
    }

    public function testMultiValueSubcategoriesCountForEachValueLargestFirst()
    {
        $rows = [['data' => 'd2|d6|', 'amount' => 3], ['data' => 'd2|', 'amount' => 1], ['data' => '', 'amount' => 9]];
        $chart = $this->provider([], $rows)->getSubcatChartData('', 0, 'd');

        $this->assertSame([4.0, 3.0], $chart['values']);
        $this->assertSame(0, $chart['more']);
    }

    public function testImageBreakdownStartsWithTypeFormatAndGenre()
    {
        $this->assertSame(['z', 'a', 'd', 'b', 'c'], $this->provider()->getSubcatTypes(0));
        $this->assertSame(['z', 'a', 'b'], $this->provider()->getSubcatTypes(3));
    }
}

<?php

use PHPUnit\Framework\TestCase;

class_exists('Bootstrap'); // schema version constants

/*
 * The statistics and retrieve-lock queries against a real database. Each engine
 * gets a subclass; all engines must give the same answers for the same spots.
 */
abstract class SpotStatisticsQueriesTestCase extends TestCase
{
    private static $dbs = []; // per engine class
    private static $schemaDone = [];
    private $oldTimezone;
    private $now;

    // A new connection, session time zone UTC; null when the engine isn't available
    abstract protected static function connect();

    abstract protected function spotDao(dbeng_abs $db);

    abstract protected static function struct(dbeng_abs $db);

    protected function db()
    {
        return self::$dbs[static::class];
    }

    // "host=...;port=...;dbname=...;user=...;password=..." from an environment variable
    protected static function config($envName, $extension)
    {
        $dsn = getenv($envName);
        if (!extension_loaded($extension) || empty($dsn)) {
            return null;
        }
        $cfg = ['host' => 'localhost', 'port' => '', 'dbname' => '', 'user' => '', 'password' => ''];
        foreach (explode(';', $dsn) as $part) {
            list($key, $value) = array_pad(explode('=', $part, 2), 2, '');
            $cfg[trim($key)] = $value;
        }

        return $cfg;
    }

    // Spots that aren't this test's (a missing table, on a new database, counts as none)
    private static function hasOtherSpots(dbeng_abs $db)
    {
        try {
            return (int) $db->singleQuery("SELECT COUNT(*) FROM spots WHERE messageid NOT LIKE 'stat%@test'") > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    // Leave no test spots behind
    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$dbs[static::class])) {
            self::$dbs[static::class]->rawExec("DELETE FROM spots WHERE messageid LIKE 'stat%@test'");
        }
    }

    protected function setUp(): void
    {
        $this->oldTimezone = date_default_timezone_get();
        date_default_timezone_set('UTC');

        if (!isset(self::$schemaDone[static::class])) {
            self::$dbs[static::class] = static::connect();
            if (self::$dbs[static::class] === null) {
                self::$schemaDone[static::class] = false;
            } elseif (static::hasOtherSpots(self::$dbs[static::class])) {
                // The counts need an empty spots table; never touch a database with real spots
                self::$dbs[static::class] = null;
                self::$schemaDone[static::class] = 'the database has spots of its own: use an empty test database';
            } else {
                ob_start();
                static::struct(self::$dbs[static::class])->updateSchema();
                ob_end_clean();
                self::$schemaDone[static::class] = true;
            }
        }
        if (self::$schemaDone[static::class] !== true) {
            $this->markTestSkipped(static::class.': '.(self::$schemaDone[static::class] ?: 'database not available'));
        }

        $this->db()->rawExec("DELETE FROM spots WHERE messageid LIKE 'stat%@test'");
        $this->now = time();
        $this->insertSpots();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->oldTimezone);
    }

    private function insertSpots()
    {
        $spots = [
            // Fixed dates (UTC): stamp, category, subcata, subcatb, subcatd, subcatz
            ['2001-01-15 10:30', 0, 'a0|', 'b4|', 'd2|d6|', 'z0|'], // Mon
            ['2001-01-15 23:30', 0, 'a0|', 'b4|', 'd2|', 'z0|'],    // Mon
            ['2001-01-16 02:00', 0, 'a1|', 'b3|', 'd6|', 'z1|'],    // Tue
            ['2001-04-01 10:00', 1, 'a0|', '', '', 'z0|'],          // Sun
            ['2001-07-04 12:00', 2, 'a0|', '', '', 'z0|'],          // Wed
            ['2001-12-31 23:00', 3, 'a0|', '', '', 'z0|'],          // Mon
            ['2002-02-28 05:00', 1, 'a1|', 'b2|', '', 'z0|'],       // Thu
            // Relative to now, for the preset periods
            ['-1 hour', 0, 'a0|', '', '', 'z0|'],
            ['-3 days', 1, 'a0|', '', '', 'z0|'],
            ['-20 days', 2, 'a0|', '', '', 'z0|'],
            ['-200 days', 0, 'a0|', '', '', 'z0|'],
            ['-3 years', 1, 'a0|', '', '', 'z0|'],
            ['-10 years', 2, 'a0|', '', '', 'z0|'],
        ];
        foreach ($spots as $i => $spot) {
            list($when, $cat, $a, $b, $d, $z) = $spot;
            $stamp = ($when[0] === '-') ? strtotime($when, $this->now) : strtotime($when);
            $this->db()->rawExec(
                'INSERT INTO spots(messageid, poster, title, tag, category, subcata, subcatb, subcatc, subcatd, subcatz,
                    stamp, reversestamp, filesize, moderated, commentcount, spotrating, reportcount, spotterid)
                 VALUES('."'stat".$i."@test', 'poster', 'title', '', ".$cat.", '".$a."', '".$b."', '', '".$d."', '".$z."', "
                    .$stamp.', '.(-$stamp).', 1000, FALSE, 0, 0, 0, '."'spotter')"
            );
        }
    }

    // Rows as [data => amount], numeric data as int (engines return '05', '5' or 5)
    private function counts(array $rows, $numericData = true)
    {
        $result = [];
        foreach ($rows as $row) {
            $result[$numericData ? (int) $row['data'] : (string) $row['data']] = (int) $row['amount'];
        }
        ksort($result);

        return $result;
    }

    private function day($date)
    {
        return intdiv(strtotime($date), 86400);
    }

    const FIXED = '20010101-20021231';

    public function testPresetPeriodsCountFromNow()
    {
        $dao = $this->spotDao($this->db());
        $totals = [];
        foreach (['day', 'week', 'month', 'year', '5years', ''] as $limit) {
            $totals[$limit] = array_sum($this->counts($dao->getSpotCountPerCategory($limit)));
        }

        $this->assertSame(['day' => 1, 'week' => 2, 'month' => 3, 'year' => 4, '5years' => 5, '' => 13], $totals);
    }

    public function testCountPerCategory()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame([0 => 5, 1 => 4, 2 => 3, 3 => 1], $this->counts($dao->getSpotCountPerCategory('')));
        $this->assertSame([0 => 3, 1 => 2, 2 => 1, 3 => 1], $this->counts($dao->getSpotCountPerCategory(self::FIXED)));
    }

    public function testDateRangeIncludesBothDays()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame([0 => 2], $this->counts($dao->getSpotCountPerCategory('20010115-20010115')));
        $this->assertSame([0 => 1], $this->counts($dao->getSpotCountPerCategory('20010116-20010116')));
    }

    public function testCountPerHourWeekdayAndMonth()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame([2 => 1, 5 => 1, 10 => 2, 12 => 1, 23 => 2], $this->counts($dao->getSpotCountPerHour(self::FIXED)));
        $this->assertSame([0 => 1, 1 => 3, 2 => 1, 3 => 1, 4 => 1], $this->counts($dao->getSpotCountPerWeekday(self::FIXED)));
        $this->assertSame([1 => 3, 2 => 1, 4 => 1, 7 => 1, 12 => 1], $this->counts($dao->getSpotCountPerMonth(self::FIXED)));
    }

    public function testCountOverTimePerDay()
    {
        $dao = $this->spotDao($this->db());
        $expected = [
            $this->day('2001-01-15') => 2, $this->day('2001-01-16') => 1, $this->day('2001-04-01') => 1,
            $this->day('2001-07-04') => 1, $this->day('2001-12-31') => 1, $this->day('2002-02-28') => 1,
        ];

        $this->assertSame($expected, $this->counts($dao->getSpotCountOverTime(self::FIXED, 86400, 0)));
    }

    // The offset moves spots near midnight to the neighbouring local day
    public function testCountOverTimeWithOffset()
    {
        $dao = $this->spotDao($this->db());
        $jan = '20010115-20010116';

        $this->assertSame(
            [$this->day('2001-01-15') => 1, $this->day('2001-01-16') => 2],
            $this->counts($dao->getSpotCountOverTime($jan, 86400, 3600))
        );
        $this->assertSame(
            [$this->day('2001-01-15') => 3],
            $this->counts($dao->getSpotCountOverTime($jan, 86400, -5 * 3600))
        );
    }

    public function testCountOverTimeWithinTimestampBounds()
    {
        $dao = $this->spotDao($this->db());
        $from = strtotime('2001-01-15 12:00:00 UTC');
        $to = strtotime('2001-01-16 00:00:00 UTC');

        $this->assertSame(
            [$this->day('2001-01-15') => 1],
            $this->counts($dao->getSpotCountOverTime(self::FIXED, 86400, 0, null, $from, $to))
        );
    }

    public function testCountOverTimeForOneCategory()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame(
            [$this->day('2001-04-01') => 1, $this->day('2002-02-28') => 1],
            $this->counts($dao->getSpotCountOverTime(self::FIXED, 86400, 0, 1))
        );
    }

    public function testCountPerSubcat()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame(['a0|' => 2, 'a1|' => 1], $this->counts($dao->getSpotCountPerSubcat(self::FIXED, 0, 'a'), false));
        $this->assertSame(['d2|' => 1, 'd2|d6|' => 1, 'd6|' => 1], $this->counts($dao->getSpotCountPerSubcat(self::FIXED, 0, 'd'), false));
        $this->assertSame(['' => 1, 'b2|' => 1], $this->counts($dao->getSpotCountPerSubcat(self::FIXED, 1, 'b'), false));
    }

    // getSpotCount only joins spotsfull and spotstatelist when the filter needs them
    public function testSpotCountWithAndWithoutStateJoins()
    {
        $dao = $this->spotDao($this->db());
        $mine = "(s.messageid LIKE 'stat%@test')";

        $this->assertSame(5, (int) $dao->getSpotCount($mine.' AND (s.category = 0) AND (s.filesize > 0)', ''));
        $this->assertSame(5, (int) $dao->getSpotCount($mine.' AND (s.category = 0) AND (l.download IS NULL)', ''));
        $this->assertSame(13, (int) $dao->getSpotCount($mine.' AND (f.verified IS NULL)', ''));
    }

    // getSpotCount leaves out spotters on the global blacklist (ouruserid -1, idtype 1), and only those
    public function testSpotCountLeavesOutGloballyBlacklistedSpotters()
    {
        $db = $this->db();
        $dao = $this->spotDao($db);
        $mine = "(s.messageid LIKE 'stat%@test')";

        try {
            foreach (['statbad', 'statbad', 'statown', 'statgood'] as $i => $spotterId) {
                $db->rawExec("UPDATE spots SET spotterid = '".$spotterId."' WHERE messageid = 'stat".$i."@test'");
            }
            foreach ([
                ['statbad', -1, 1],  // the global blacklist: left out
                ['statown', 7, 1],   // one user's own blacklist: still counted
                ['statgood', -1, 2], // the global whitelist: still counted
            ] as $entry) {
                $db->rawExec(
                    'INSERT INTO spotteridblacklist(spotterid, ouruserid, idtype, origin, doubled)
                     VALUES('."'".$entry[0]."', ".$entry[1].', '.$entry[2].", 'test', FALSE)"
                );
            }

            $this->assertSame(11, (int) $dao->getSpotCount($mine, ''));
            $this->assertSame(0, (int) $dao->getSpotCount($mine." AND (s.spotterid = 'statbad')", ''));
            $this->assertSame(1, (int) $dao->getSpotCount($mine." AND (s.spotterid = 'statown')", ''));
            $this->assertSame(1, (int) $dao->getSpotCount($mine." AND (s.spotterid = 'statgood')", ''));
        } finally {
            $db->rawExec("DELETE FROM spotteridblacklist WHERE spotterid IN ('statbad', 'statown', 'statgood')");
        }
    }

    // The index that lets a category count read only the index, after updateSchema
    public function testCategoryCountIndexExists()
    {
        $this->assertTrue(static::struct($this->db())->compareIndex(
            'idx_spots_7',
            '',
            'spots',
            ['category', 'subcatz', 'subcata', 'subcatb', 'subcatc', 'subcatd', 'filesize', 'stamp', 'spotterid']
        ));
    }

    public function testOldestAndNewestSpot()
    {
        $dao = $this->spotDao($this->db());

        $this->assertSame(strtotime('2001-01-15 10:30'), (int) $dao->getOldestSpotTimestamp());
        $this->assertSame(strtotime('-1 hour', $this->now), (int) $dao->getNewestSpotTimestamp());
    }

    public function testInvalidInputIsRefused()
    {
        $dao = $this->spotDao($this->db());

        foreach (['fortnight', '20010231-20010301'] as $limit) {
            try {
                $dao->getSpotCountPerCategory($limit);
                $this->fail('Period '.$limit.' was accepted');
            } catch (InvalidArgumentException $x) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $dao->getSpotCountPerSubcat('', 0, 'x');
    }

    // A lock taken on one connection (the retrieve) is seen from another (the web page)
    public function testRetrieveLockIsSeenFromAnotherConnection()
    {
        $name = 'spotweb.test.'.uniqid();
        $retrieve = new Services_Retriever_CommandLock($this->db(), $name, sys_get_temp_dir());
        $page = new Services_Retriever_CommandLock(static::connect(), $name, sys_get_temp_dir());

        // PostgreSQL ignores the name: this is the real retrieve lock
        if ($page->isHeld()) {
            $this->markTestSkipped('a retrieve is running on this database');
        }
        $this->assertFalse($page->isHeld());
        $this->assertTrue($retrieve->acquire());

        try {
            $this->assertTrue($page->isHeld());
        } finally {
            $retrieve->release();
        }
        $this->assertFalse($page->isHeld());
    }
}

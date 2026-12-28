<?php

use PHPUnit\Framework\TestCase;

class DaoBaseSpotCountTest extends TestCase
{
    private $queries = [];

    public function testCountWithoutFilterCountsAllSpots()
    {
        $this->countQuery('');

        $this->assertSame(['SELECT COUNT(1) FROM spots AS s'], $this->queries);
    }

    // A filter on spots only (such as the newznab API's) needs neither spotsfull nor spotstatelist
    public function testCountOnSpotColumnsDoesNotJoinStateTables()
    {
        $query = $this->countQuery("((s.category = 0) AND (s.subcatz = 'z1|')) AND ( (s.filesize > 0) )");

        $this->assertStringNotContainsString('spotsfull', $query);
        $this->assertStringNotContainsString('spotstatelist', $query);
        $this->assertStringContainsString("WHERE ((s.category = 0) AND (s.subcatz = 'z1|')) AND ( (s.filesize > 0) ) AND NOT EXISTS", $query);
    }

    // The global blacklist is an anti-join (NOT EXISTS), not a LEFT JOIN looked up for every spot
    public function testCountLeavesOutGlobalBlacklistWithNotExists()
    {
        $query = $this->countQuery("(s.category = 0) AND (s.subcatz = 'z1|')");

        $this->assertStringNotContainsString('LEFT JOIN spotteridblacklist', $query);
        $this->assertStringEndsWith(
            ' AND NOT EXISTS (SELECT 1 FROM spotteridblacklist AS bl WHERE bl.spotterid = s.spotterid AND bl.ouruserid = -1 AND bl.idtype = 1)',
            $query
        );
    }

    public function testCountOnStateColumnsJoinsSpotStateList()
    {
        $query = $this->countQuery('(s.category = 0) AND (l.download IS NOT NULL)');

        $this->assertStringContainsString('LEFT JOIN spotstatelist AS l ON s.messageid = l.messageid', $query);
        $this->assertStringNotContainsString('spotsfull', $query);
    }

    public function testCountOnFullSpotColumnsJoinsSpotsFull()
    {
        $query = $this->countQuery('(f.verified = 1)');

        $this->assertStringContainsString('LEFT JOIN spotsfull AS f ON s.messageid = f.messageid', $query);
        $this->assertStringNotContainsString('spotstatelist', $query);
    }

    // Column names that merely end in 'f' or 'l' are not the aliases
    public function testColumnNamesEndingInAliasLetterDoNotJoin()
    {
        $query = $this->countQuery("(s.title = 'self.test') AND (s.spotterid = 'cool.l')");

        $this->assertStringNotContainsString('spotsfull', $query);
        $this->assertStringNotContainsString('spotstatelist', $query);
    }

    public function testAdditionalTablesComeBeforeTheJoins()
    {
        $query = $this->countQuery('(l.seen IS NULL)', ', extra AS x');

        $this->assertMatchesRegularExpression('/FROM spots AS s , extra AS x LEFT JOIN spotstatelist AS l /', $query);
    }

    private function countQuery($filter, $additionalTables = '')
    {
        $db = $this->getMockForAbstractClass(dbeng_abs::class);
        $db->method('singleQuery')->willReturnCallback(function ($sql) {
            $this->queries[] = preg_replace('/\s+/', ' ', $sql);

            return '0';
        });

        $this->assertSame(0, (int) (new Dao_Base_Spot($db))->getSpotCount($filter, $additionalTables));

        return end($this->queries);
    }
}

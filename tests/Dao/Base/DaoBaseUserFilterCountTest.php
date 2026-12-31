<?php

use PHPUnit\Framework\TestCase;

class DaoBaseUserFilterCountTest extends TestCase
{
    private $db;
    private $dao;

    protected function setUp(): void
    {
        $this->db = new class() extends dbeng_pdo_sqlite {
            public $statements = 0;
            public $stampReads = 0;

            public function exec($s, $p = [])
            {
                $this->statements++;
                if (stripos($s, 'MAX(stamp)') !== false) {
                    $this->stampReads++;
                }

                return parent::exec($s, $p);
            }
        };
        $this->db->connect('', '', '', ':memory:', '', '');
        $this->db->rawExec('CREATE TABLE users (id INTEGER PRIMARY KEY)');
        $this->db->rawExec('CREATE TABLE filters (id INTEGER PRIMARY KEY, userid INTEGER, filtertype TEXT, title TEXT,
            icon TEXT, torder INTEGER, tparent INTEGER, tree TEXT, valuelist TEXT, sorton TEXT, sortorder TEXT, enablenotify INTEGER)');
        $this->db->rawExec('CREATE TABLE spots (stamp INTEGER)');
        $this->db->rawExec('CREATE TABLE filtercounts (userid INTEGER, filterhash TEXT,
            currentspotcount INTEGER, lastvisitspotcount INTEGER, lastupdate INTEGER, UNIQUE(userid, filterhash))');
        $this->db->rawExec('INSERT INTO spots VALUES (1234)');
        $this->db->rawExec('INSERT INTO users VALUES (-1), (5), (6), (7)');
        $this->dao = new Dao_Sqlite_UserFilterCount($this->db);
    }

    public function testInitializesOnlyMissingCountsAndKeepsExistingProgress()
    {
        $this->db->rawExec("INSERT INTO filters (userid, tree, valuelist) VALUES
            (5, 'cat0', 'Title%3Afoo+bar'), (6, 'cat0', 'Title:foo%20bar'),
            (6, 'cat1', NULL), (6, 'cat1', ''), (8, 'cat2', 'orphan')");
        $shared = sha1('cat0|Title:foo bar');
        $allNew = sha1('|New:0');
        $this->db->rawExec("INSERT INTO filtercounts VALUES
            (5, '$shared', 17, 11, 42), (-1, '$shared', 21, 12, 43)");

        $this->dao->createFilterCountsForEveryone();

        $empty = ['currentspotcount' => 0, 'lastvisitspotcount' => 0, 'lastupdate' => 1234];
        $this->assertSame([$allNew => $empty], $this->dao->getCachedFilterCount(7));
        $this->assertEquals([
            $shared => ['currentspotcount' => 17, 'lastvisitspotcount' => 11, 'lastupdate' => 42],
            $allNew => $empty,
        ], $this->dao->getCachedFilterCount(5));
        $this->assertEquals([
            $shared           => $empty,
            sha1('cat1|NULL') => $empty,
            sha1('cat1|')     => $empty,
            $allNew           => $empty,
        ], $this->dao->getCachedFilterCount(6));
        $this->assertSame([$shared => [
            'currentspotcount' => 21, 'lastvisitspotcount' => 12, 'lastupdate' => 43,
        ]], $this->dao->getCachedFilterCount(-1));
        $this->assertSame([], $this->dao->getCachedFilterCount(8));
    }

    public function testRefreshReadsOneRangePerThousandUsersWithSparseIds()
    {
        // The fixture already has three users and the baseline user.
        $this->db->rawExec('WITH RECURSIVE ids(n) AS (
            SELECT 1 UNION ALL SELECT n + 1 FROM ids WHERE n < 997
        ) INSERT INTO users SELECT n * 10 FROM ids');
        $allNew = sha1('|New:0');
        $this->db->rawExec("INSERT INTO filtercounts
            SELECT id, '$allNew', 17, 11, 42 FROM users WHERE id <> -1");

        $this->dao->createFilterCountsForEveryone();

        $this->assertSame(2, $this->db->statements);
        $this->assertSame(0, $this->db->stampReads);
        $this->db->rawExec('INSERT INTO users VALUES (20000)');
        $this->db->rawExec("INSERT INTO filters (userid, tree, valuelist) VALUES
            (5, 'cat0', 'foo+bar'), (9970, 'cat0', 'foo+bar'),
            (20000, 'cat0', 'foo+bar'), (20000, 'cat0', 'foo%20bar')");
        $shared = sha1('cat0|foo bar');
        $this->db->rawExec("INSERT INTO filtercounts VALUES (9970, '$shared', 17, 11, 42)");

        $this->dao->createFilterCountsForEveryone();

        $this->assertSame(1, $this->db->stampReads);
        $this->assertSame(1234, $this->dao->getCachedFilterCount(5)[$shared]['lastupdate']);
        $this->assertSame(17, $this->dao->getCachedFilterCount(9970)[$shared]['currentspotcount']);
        $newUser = $this->dao->getCachedFilterCount(20000);
        $this->assertSame(1234, $newUser[$shared]['lastupdate']);
        $this->assertSame(0, $newUser[$shared]['currentspotcount']);
        $this->assertSame(0, $newUser[$allNew]['currentspotcount']);
        $this->db->statements = 0;

        $this->dao->createFilterCountsForEveryone();

        $this->assertSame(3, $this->db->statements);
    }

    public function testLaterRefreshUsesLatestStampOnlyForMissingCounts()
    {
        $this->dao->createFilterCountsForEveryone();
        $this->db->rawExec('INSERT INTO spots VALUES (5678)');
        $this->db->rawExec("INSERT INTO filters (userid, tree, valuelist) VALUES (5, 'cat0', 'new')");

        $this->dao->createFilterCountsForEveryone();

        $counts = $this->dao->getCachedFilterCount(5);
        $this->assertSame(1234, $counts[sha1('|New:0')]['lastupdate']);
        $this->assertSame(5678, $counts[sha1('cat0|new')]['lastupdate']);
        $this->assertSame(2, $this->db->stampReads);
    }

    public function testCountsOfUnknownUsersAreIgnoredAndLeftUntouched()
    {
        $this->db->rawExec("INSERT INTO filters (userid, tree, valuelist) VALUES (5, 'cat0', 'x'), (8, 'cat0', 'x')");
        $hash = sha1('cat0|x');
        $this->db->rawExec("INSERT INTO filtercounts VALUES (8, '$hash', 9, 9, 99)");

        $this->dao->createFilterCountsForEveryone();

        $this->assertSame(0, $this->dao->getCachedFilterCount(5)[$hash]['currentspotcount']);
        $this->assertSame(9, $this->dao->getCachedFilterCount(8)[$hash]['currentspotcount']);
        $this->assertSame(
            [[0], [9]],
            [
                array_column($this->db->arrayQuery("SELECT currentspotcount FROM filtercounts WHERE filterhash = '$hash' AND userid = 5"), 'currentspotcount'),
                array_column($this->db->arrayQuery("SELECT currentspotcount FROM filtercounts WHERE filterhash = '$hash' AND userid = 8"), 'currentspotcount'),
            ]
        );
    }

    public function testStreamQueryClosesCursorWhenAbandonedAndAfterFailure()
    {
        foreach ($this->db->streamQuery('SELECT id FROM users ORDER BY id') as $row) {
            break;
        }
        $this->assertSame(4, (int) $this->db->singleQuery('SELECT COUNT(*) FROM users'));

        try {
            iterator_to_array($this->db->streamQuery('SELECT * FROM missing_table'));
            $this->fail('Expected the invalid query to throw');
        } catch (Throwable $e) {
            $this->assertSame(4, (int) $this->db->singleQuery('SELECT COUNT(*) FROM users'));
        }
    }
}

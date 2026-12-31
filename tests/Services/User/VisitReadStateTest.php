<?php

use PHPUnit\Framework\TestCase;

class VisitReadStateTest extends TestCase
{
    private $db;
    private $factory;
    private $auth;

    protected function setUp(): void
    {
        if (!defined('SPOTWEB_ANONYMOUS_USERID')) {
            define('SPOTWEB_ANONYMOUS_USERID', 1);
        }

        $this->db = new dbeng_pdo_sqlite();
        $this->db->connect('', '', '', ':memory:', '', '');
        $this->db->rawExec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, firstname TEXT, lastname TEXT,
            mail TEXT, apikey TEXT, deleted INTEGER, lastlogin INTEGER, lastvisit INTEGER, lastread INTEGER,
            visithit INTEGER, visitstamp INTEGER, lastapiusage INTEGER)');
        $this->db->rawExec('CREATE TABLE usersettings (userid INTEGER, publickey TEXT, avatar TEXT, otherprefs TEXT)');
        $this->db->rawExec('CREATE TABLE sessions (sessionid TEXT, userid INTEGER, hitcount INTEGER, lasthit INTEGER, ipaddr TEXT, devicetype TEXT)');
        $this->db->rawExec('CREATE TABLE spots (messageid TEXT, stamp INTEGER)');
        $this->db->rawExec('CREATE TABLE filtercounts (userid INTEGER, filterhash TEXT, currentspotcount INTEGER, lastvisitspotcount INTEGER, lastupdate INTEGER)');
        $this->db->rawExec('CREATE TABLE spotstatelist (messageid TEXT, ouruserid INTEGER, seen INTEGER, download INTEGER, watch INTEGER)');
        $this->db->rawExec("INSERT INTO users VALUES (3, 'user', '', '', '', '', 0, 1, 0, 90, 0, 0, 0)");
        $prefs = serialize(['auto_markasread' => true, 'keep_seenlist' => true]);
        $this->db->modify('INSERT INTO usersettings VALUES (3, :key, :avatar, :prefs)', [
            ':key'    => ['', PDO::PARAM_STR],
            ':avatar' => ['', PDO::PARAM_STR],
            ':prefs'  => [$prefs, PDO::PARAM_STR],
        ]);
        $this->db->rawExec("INSERT INTO sessions VALUES ('session', 3, 1, 1, '', 'full')");
        $this->db->rawExec("INSERT INTO spots VALUES ('old', 100)");
        $this->db->rawExec("INSERT INTO filtercounts VALUES (-1, 'all', 10, 0, 100), (3, 'all', 10, 10, 100)");

        $this->factory = new Dao_Sqlite_Factory();
        $this->factory->setConnection($this->db);
        $settings = $this->createMock(Services_Settings_Container::class);
        $this->auth = new Services_User_Authentication($this->factory, $settings);
    }

    public function testMultipleRetrievesRemainUnreadUntilFollowingVisit()
    {
        $first = $this->request();
        $this->assertSame(90, (int) $first['user']['lastread']);

        $this->retrieve('first', 110, 11);
        $this->retrieve('second', 120, 12);
        $this->expireVisit();

        $returned = $this->request();
        $this->assertSame(100, (int) $returned['user']['lastread']);
        $this->assertSame(2, (int) $this->newCount());
        $this->assertSame(0, (int) $this->db->singleQuery('SELECT COUNT(*) FROM spotstatelist'));

        $returned['security'] = $this->getMockBuilder(SpotSecurity::class)->disableOriginalConstructor()->getMock();
        $helper = new SpotTemplateHelper($this->createMock(Services_Settings_Container::class), $returned, $this->factory, []);
        $this->assertTrue($helper->isSpotNew(['stamp' => 110, 'seenstamp' => null]));
        $this->factory->getSpotStateListDao()->addToSeenList('first', 3);
        $this->assertSame(1, (int) $this->db->singleQuery('SELECT COUNT(*) FROM spotstatelist WHERE messageid = \'first\' AND seen IS NOT NULL'));
        $seen = $this->db->singleQuery('SELECT seen FROM spotstatelist WHERE messageid = \'first\'');
        $this->assertFalse($helper->isSpotNew(['stamp' => 110, 'seenstamp' => $seen]));
        $this->assertTrue($helper->isSpotNew(['stamp' => 120, 'seenstamp' => null]));
        $this->assertSame(100, (int) $this->request()['user']['lastread']);

        $this->expireVisit();
        $next = $this->request();
        $this->assertSame(120, (int) $next['user']['lastread']);
        $this->assertSame(0, (int) $this->newCount());
    }

    public function testMarkAllAsReadIsScopedToTheCurrentUser()
    {
        $this->db->rawExec("INSERT INTO spotstatelist (messageid, ouruserid, seen, download, watch) VALUES
            ('watched', 3, NULL, NULL, 10),
            ('downloaded', 3, NULL, 20, NULL),
            ('seen', 3, 30, NULL, NULL),
            ('watched', 4, 40, NULL, 10),
            ('downloaded', 4, 50, 20, NULL),
            ('seen', 4, 60, NULL, NULL)");
        $otherUser = 'SELECT * FROM spotstatelist WHERE ouruserid = 4 ORDER BY messageid';
        $before = $this->db->arrayQuery($otherUser);

        $this->factory->getSpotStateListDao()->markAllAsRead(3);

        $this->assertSame($before, $this->db->arrayQuery($otherUser));
        $this->assertSame(2, (int) $this->db->singleQuery("SELECT COUNT(*) FROM spotstatelist
            WHERE ouruserid = 3 AND messageid IN ('watched', 'downloaded') AND seen IS NOT NULL"));
        $this->assertSame(1, (int) $this->db->singleQuery("SELECT COUNT(*) FROM spotstatelist
            WHERE ouruserid = 3 AND messageid = 'seen' AND seen IS NULL"));
    }

    public function testFreshLoginUsesPreviousVisitSnapshot()
    {
        $this->request();
        $this->retrieve('new', 110, 11);
        $this->expireVisit();
        $this->db->rawExec('DELETE FROM sessions');

        $session = $this->auth->createNewSession(3);

        $this->assertSame(100, (int) $session['user']['lastread']);
        $this->assertSame(1, (int) $this->newCount());
    }

    public function testActiveVisitCapturesNewSpotsWithoutMarkingThemImmediately()
    {
        $this->request();
        $this->retrieve('during-visit', 110, 11);
        $this->assertSame(90, (int) $this->request()['user']['lastread']);
        $this->retrieve('after-visit', 120, 12);
        $this->expireVisit();

        $returned = $this->request();
        $this->assertSame(110, (int) $returned['user']['lastread']);
        $this->assertSame(1, (int) $this->newCount());
    }

    public function testAutomaticMarkingDisabledDoesNotAdvanceReadBoundary()
    {
        $user = $this->factory->getUserDao()->getUser(3);
        $user['prefs']['auto_markasread'] = false;
        $this->factory->getUserDao()->setUser($user);
        $this->request();
        $this->retrieve('new', 110, 11);
        $this->expireVisit();

        $this->assertSame(90, (int) $this->request()['user']['lastread']);
        $this->assertSame(1, (int) $this->newCount());
    }

    public function testEmptyPreviousVisitDoesNotMarkNewSpotsRead()
    {
        $this->db->rawExec('DELETE FROM spots');
        $this->db->rawExec('UPDATE users SET lastread = 0');
        $this->request();
        $this->retrieve('new', 110, 11);
        $this->expireVisit();

        $this->assertSame(0, (int) $this->request()['user']['lastread']);
    }

    public function testFirstLoginDoesNotResetUnreadCounts()
    {
        $this->db->rawExec('UPDATE users SET lastlogin = 0');
        $this->db->rawExec('UPDATE filtercounts SET currentspotcount = 12 WHERE userid = -1');

        $this->auth->createNewSession(3);

        $this->assertSame(2, (int) $this->newCount());
    }

    public function testAutomaticMarkingNeverMovesReadBoundaryBackwards()
    {
        $this->request();
        $this->db->rawExec('UPDATE users SET lastread = 200');
        $this->expireVisit();

        $this->assertSame(200, (int) $this->request()['user']['lastread']);
    }

    public function testOldSessionDoesNotEndAnActiveVisitOnAnotherDevice()
    {
        $this->db->rawExec("INSERT INTO sessions VALUES ('other', 3, 1, 1, '', 'full')");
        $this->request();
        $this->retrieve('new', 110, 11);

        $this->assertSame(90, (int) $this->request('other')['user']['lastread']);
        $this->assertSame(1, (int) $this->newCount());
    }

    public function testVisitExpiresAtFifteenMinutes()
    {
        $this->request();
        $this->db->modify('UPDATE users SET visithit = :hit WHERE id = 3', [
            ':hit' => [time() - 900, PDO::PARAM_INT],
        ]);

        $this->assertSame(100, (int) $this->request()['user']['lastread']);
    }

    private function request($sessionId = 'session')
    {
        $method = new ReflectionMethod(Services_User_Authentication::class, 'validSession');
        $method->setAccessible(true);

        return $method->invoke($this->auth, $sessionId.'.3');
    }

    private function retrieve($messageId, $stamp, $count)
    {
        $this->db->modify('INSERT INTO spots VALUES (:messageid, :stamp)', [
            ':messageid' => [$messageId, PDO::PARAM_STR],
            ':stamp'     => [$stamp, PDO::PARAM_INT],
        ]);
        $this->factory->getUserFilterCountDao()->clampFilterCountsAfterRemoval();
        $this->db->modify('UPDATE filtercounts SET currentspotcount = :count, lastupdate = :stamp WHERE userid = -1', [
            ':count' => [$count, PDO::PARAM_INT],
            ':stamp' => [$stamp, PDO::PARAM_INT],
        ]);
    }

    private function expireVisit()
    {
        $this->db->modify('UPDATE users SET visithit = :hit WHERE id = 3', [
            ':hit' => [time() - 901, PDO::PARAM_INT],
        ]);
    }

    private function newCount()
    {
        return $this->factory->getUserFilterCountDao()->getNewCountForFilters(3)['all']['newspotcount'];
    }
}

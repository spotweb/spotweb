<?php

use PHPUnit\Framework\TestCase;

class SessionExpirationTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Session expiration tests require pdo_sqlite');
        }

        $this->db = new dbeng_pdo_sqlite();
        $this->db->connect('', '', '', ':memory:', '', '');
    }

    /**
     * @dataProvider cookieLifetimes
     */
    public function testRoutineCleanupKeepsSessionsWithinCookieLifetime($cookieDays, $expectedDays)
    {
        $this->db->rawExec('CREATE TABLE sessions (sessionid TEXT, hitcount INTEGER, lasthit INTEGER)');
        $this->insertSession('expired', 3, $expectedDays * 86400 + 60);
        $this->insertSession('recent', 1, $expectedDays * 86400 - 60);
        $factory = new Dao_Sqlite_Factory();
        $factory->setConnection($this->db);

        $factory->getSessionDao()->deleteExpiredSessions(Services_User_Util::sessionLifetime((int) $cookieDays));

        $this->assertSame(['recent'], $this->remainingSessions());
    }

    public static function cookieLifetimes(): array
    {
        return [
            'configured lifetime' => ['30', 30],
            'minimum lifetime'    => [0, 1],
        ];
    }

    public function testSchemaUpgradeRespectsBothCleanupWindowsAndLongerCookies()
    {
        class_exists('Bootstrap');
        $this->updateSchema();
        $this->db->rawExec("INSERT INTO settings (name, value) VALUES ('cookie_expires', '30')");
        $this->insertSession('recent', 1, 2 * 86400);
        $this->insertSession('one-hit', 1, 31 * 86400);
        $this->insertSession('multiple', 2, 31 * 86400);
        $this->insertSession('old', 2, 181 * 86400);

        $this->updateSchema();

        $this->assertSame(['multiple', 'recent'], $this->remainingSessions());

        $this->db->rawExec("UPDATE settings SET value = '365' WHERE name = 'cookie_expires'");
        $this->insertSession('long-lived', 2, 181 * 86400);

        $this->updateSchema();

        $this->assertSame(['long-lived', 'multiple', 'recent'], $this->remainingSessions());
    }

    public function testUpgradeUsesCookieLifetimeOverrideInsteadOfDatabaseValue()
    {
        class_exists('Bootstrap');
        $this->updateSchema();
        $this->db->rawExec("INSERT INTO settings (name, value) VALUES ('cookie_expires', '30')");
        $this->insertSession('one-hit', 1, 31 * 86400);
        $this->insertSession('multiple', 2, 181 * 86400);
        $this->insertSession('expired', 2, 366 * 86400);

        $factory = new Dao_Sqlite_Factory();
        $factory->setConnection($this->db);
        $settings = $this->createMock(Services_Settings_Container::class);
        $settings->method('get')->with('cookie_expires')->willReturn('365');
        $upgrade = new Services_Upgrade_Base($factory, $settings, 'pdo_sqlite');
        ob_start();

        try {
            $upgrade->database();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(['multiple', 'one-hit'], $this->remainingSessions());
    }

    private function updateSchema(): void
    {
        ob_start();

        try {
            (new SpotStruct_sqlite($this->db))->updateSchema();
        } finally {
            ob_end_clean();
        }
    }

    private function insertSession($sessionId, $hits, $age)
    {
        $this->db->modify('INSERT INTO sessions (sessionid, hitcount, lasthit) VALUES (:id, :hits, :last)', [
            ':id'   => [$sessionId, PDO::PARAM_STR],
            ':hits' => [$hits, PDO::PARAM_INT],
            ':last' => [time() - $age, PDO::PARAM_INT],
        ]);
    }

    private function remainingSessions(): array
    {
        return array_column($this->db->arrayQuery('SELECT sessionid FROM sessions ORDER BY sessionid'), 'sessionid');
    }
}

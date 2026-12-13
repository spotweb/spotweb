<?php

require_once __DIR__.'/SpotStatisticsQueriesTestCase.php';

// Needs pdo_sqlite: php -d extension=pdo_sqlite vendor/bin/phpunit tests/Dao
class SpotStatisticsQueriesSqliteTest extends SpotStatisticsQueriesTestCase
{
    private static $file;

    protected static function connect()
    {
        if (!extension_loaded('pdo_sqlite')) {
            return null;
        }
        // A file, not :memory:, so a second connection sees the same database
        if (self::$file === null) {
            self::$file = tempnam(sys_get_temp_dir(), 'spotweb-stats-');
            register_shutdown_function(function () {
                @unlink(self::$file);
                @unlink(self::$file.'-wal');
                @unlink(self::$file.'-shm');
            });
        }
        $db = new dbeng_pdo_sqlite();
        $db->connect('', '', '', self::$file, '', '');

        return $db;
    }

    protected function spotDao(dbeng_abs $db)
    {
        return new Dao_Sqlite_Spot($db);
    }

    protected static function struct(dbeng_abs $db)
    {
        return new SpotStruct_sqlite($db);
    }
}

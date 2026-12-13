<?php

require_once __DIR__.'/SpotStatisticsQueriesTestCase.php';

/*
 * Needs pdo_mysql and a database whose spots may be deleted, eg.
 * SPOTWEB_TEST_MYSQL="host=localhost;port=3306;dbname=spotweb_test;user=spotweb;password=..."
 */
class SpotStatisticsQueriesMysqlTest extends SpotStatisticsQueriesTestCase
{
    protected static function connect()
    {
        $cfg = static::config('SPOTWEB_TEST_MYSQL', 'pdo_mysql');
        if ($cfg === null) {
            return null;
        }

        $db = new dbeng_pdo_mysql();
        $db->connect($cfg['host'], $cfg['user'], $cfg['password'], $cfg['dbname'], $cfg['port'] ?: '3306', '');
        $db->rawExec("SET time_zone = '+00:00'");

        return $db;
    }

    protected function spotDao(dbeng_abs $db)
    {
        return new Dao_Mysql_Spot($db);
    }

    protected static function struct(dbeng_abs $db)
    {
        return new SpotStruct_mysql($db);
    }
}

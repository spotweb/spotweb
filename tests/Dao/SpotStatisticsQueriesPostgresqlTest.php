<?php

require_once __DIR__.'/SpotStatisticsQueriesTestCase.php';

/*
 * Needs pdo_pgsql and a scratch database (its spots table is emptied), eg.
 * SPOTWEB_TEST_PGSQL="host=localhost;port=5432;dbname=spotweb_test;user=postgres;password=..."
 */
class SpotStatisticsQueriesPostgresqlTest extends SpotStatisticsQueriesTestCase
{
    protected static function connect()
    {
        $cfg = static::config('SPOTWEB_TEST_PGSQL', 'pdo_pgsql');
        if ($cfg === null) {
            return null;
        }

        $db = new dbeng_pdo_pgsql();
        $db->connect($cfg['host'], $cfg['user'], $cfg['password'], $cfg['dbname'], $cfg['port'], '');
        $db->rawExec("SET TIME ZONE 'UTC'");

        return $db;
    }

    protected function spotDao(dbeng_abs $db)
    {
        return new Dao_Postgresql_Spot($db);
    }

    protected static function struct(dbeng_abs $db)
    {
        return new SpotStruct_pgsql($db);
    }
}

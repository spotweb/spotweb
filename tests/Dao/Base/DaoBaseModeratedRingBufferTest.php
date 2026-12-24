<?php

use PHPUnit\Framework\TestCase;

class DaoBaseModeratedRingBufferTestDb extends dbeng_abs
{
    public $rows = [];
    public $modifySql;
    public $modifyParams;

    public function arrayQuery($sql, $params = [])
    {
        if (strpos($sql, 'MIN(id)') !== false) {
            if (count($this->rows) === 0) {
                return [['min' => null, 'max' => null]];
            }

            $ids = array_column($this->rows, 'id');

            return [['min' => min($ids), 'max' => max($ids)]];
        }

        return [];
    }

    public function modify($sql, $params = [])
    {
        $this->modifySql = $sql;
        $this->modifyParams = $params;

        $cutoff = $params[':id'][0];
        $this->rows = array_values(array_filter($this->rows, function ($row) use ($cutoff) {
            return $row['id'] >= $cutoff;
        }));
    }

    public function connect($host, $user, $pass, $db, $port, $schema)
    {
    }

    public function rawExec($sql)
    {
    }

    public function singleQuery($sql, $params = [])
    {
    }

    public function safe($s)
    {
        return $s;
    }

    public function rows()
    {
        return 0;
    }

    public function beginTransaction()
    {
    }

    public function commit()
    {
    }

    public function rollback()
    {
    }

    public function lastInsertId($tableName)
    {
    }

    public function batchInsert($ar, $sql, $typs, $fields, $sql2)
    {
    }

    public function exec($s, $p = [])
    {
    }
}

class DaoBaseModeratedRingBufferTest extends TestCase
{
    public function testDeleteOldestRemovesOnlyRowsBeforeCutoff()
    {
        $db = new DaoBaseModeratedRingBufferTestDb();
        $db->rows = [
            ['id' => 100],
            ['id' => 249],
            ['id' => 250],
            ['id' => 150250],
        ];

        $dao = new Dao_Base_ModeratedRingBuffer($db);
        $dao->deleteOldest();

        $this->assertSame(
            'DELETE FROM moderatedringbuffer WHERE id <:id',
            $db->modifySql
        );
        $this->assertSame(250, $db->modifyParams[':id'][0]);
        $this->assertSame(PDO::PARAM_INT, $db->modifyParams[':id'][1]);
        $this->assertSame(
            [250, 150250],
            array_column($db->rows, 'id')
        );

        $db->modifySql = null;
        $db->modifyParams = null;
        $dao->deleteOldest();
        $this->assertNull($db->modifySql);
    }

    public function testDeleteOldestDoesNothingAtExactRetentionBoundary()
    {
        $db = new DaoBaseModeratedRingBufferTestDb();
        $db->rows = [
            ['id' => 100],
            ['id' => 150100],
        ];

        $dao = new Dao_Base_ModeratedRingBuffer($db);
        $dao->deleteOldest();

        $this->assertNull($db->modifySql);
        $this->assertSame([100, 150100], array_column($db->rows, 'id'));
    }
}

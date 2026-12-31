<?php

use PHPUnit\Framework\TestCase;

class SpotStructSqliteTest extends TestCase
{
    private function connect()
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('SQLite tests require pdo_sqlite');
        }

        $db = new dbeng_pdo_sqlite();
        $db->connect('', '', '', ':memory:', '', '');
        if (version_compare($db->singleQuery('SELECT sqlite_version()'), '3.35.5', '<')) {
            $this->markTestSkipped('Dropping columns requires SQLite 3.35.5 or newer');
        }

        return $db;
    }

    public function testUpgradeRemovesLegacyCacheColumnsAndPreservesRows()
    {
        class_exists('Bootstrap'); // schema version constants
        $db = $this->connect();
        $db->rawExec('CREATE TABLE cache (id INTEGER PRIMARY KEY, content TEXT, resourceid TEXT, serialized INTEGER)');
        $db->rawExec("INSERT INTO cache VALUES (1, 'old', 'first', 1), (2, 'old', 'second', 0)");
        $struct = new SpotStruct_sqlite($db);

        ob_start();

        try {
            $struct->updateSchema();
            $struct->updateSchema();
        } finally {
            ob_end_clean();
        }

        $this->assertFalse($struct->columnExists('cache', 'content'));
        $this->assertFalse($struct->columnExists('cache', 'serialized'));
        $this->assertSame(['first', 'second'], array_column($db->arrayQuery('SELECT resourceid FROM cache ORDER BY id'), 'resourceid'));
    }

    public function testIndexedColumnCannotBeDropped()
    {
        $db = $this->connect();
        $db->rawExec('CREATE TABLE cache (id INTEGER PRIMARY KEY, content TEXT)');
        $db->rawExec('CREATE INDEX idx_content ON cache (content)');

        $this->expectException(SqlErrorException::class);
        (new SpotStruct_sqlite($db))->dropColumn('content', 'cache');
    }

    public function testOlderSqliteOnlyRejectsExistingColumns()
    {
        $db = $this->createMock(dbeng_pdo_sqlite::class);
        $db->method('arrayQuery')->willReturn([['name' => 'content']]);
        $db->expects($this->once())->method('singleQuery')->willReturn('3.35.4');
        $db->expects($this->never())->method('rawExec');
        $struct = new SpotStruct_sqlite($db);

        $struct->dropColumn('serialized', 'cache');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('SQLite 3.35.5');
        $struct->dropColumn('content', 'cache');
    }
}

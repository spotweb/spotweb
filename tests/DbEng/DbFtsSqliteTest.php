<?php

use PHPUnit\Framework\TestCase;

class DbFtsSqliteTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('SQLite tests require pdo_sqlite');
        }

        $this->db = new dbeng_pdo_sqlite();
        $this->db->connect('', '', '', ':memory:', '', '');
        $this->db->rawExec('CREATE TABLE spots (title TEXT)');
        $this->db->rawExec('CREATE VIRTUAL TABLE idx_fts_spots USING fts5(title, poster, tag)');
        foreach (['Show Seizoen 2', 'Show Season 2', 'Show S02E01', 'Show S2', 'Show SE02', 'Other Season 2', 'Show Season 3'] as $title) {
            $quotedTitle = $this->db->safe($title);
            $this->db->rawExec('INSERT INTO spots(title) VALUES ('.$quotedTitle.')');
            $this->db->rawExec('INSERT INTO idx_fts_spots(title) VALUES ('.$quotedTitle.')');
        }
    }

    private function matchingTitles(array $searchFields)
    {
        $result = (new dbfts_sqlite($this->db))->createTextQuery($searchFields, []);
        $sql = 'SELECT s.title FROM spots s, '.implode(',', $result['additionalTables']).
            ' WHERE '.implode(' AND ', $result['filterValueSql']).' ORDER BY s.rowid';

        return array_column($this->db->arrayQuery($sql), 'title');
    }

    public function testSeasonAlternativesMatchAnyBranch()
    {
        $fields = [];
        foreach (['+"Show" +"Seizoen 2"', '+"Show" +"Season 2"', '+"Show" +S2', '+"Show" +SE02', '+"Show" +S02*'] as $value) {
            $fields[] = ['fieldname' => 's.title', 'value' => $value, 'booloper' => 'OR'];
        }

        $this->assertSame(
            ['Show Seizoen 2', 'Show Season 2', 'Show S02E01', 'Show S2', 'Show SE02'],
            $this->matchingTitles($fields)
        );
    }

    public function testAndSearchStillRequiresEveryTerm()
    {
        $fields = [
            ['fieldname' => 's.title', 'value' => 'Show', 'booloper' => 'AND'],
            ['fieldname' => 's.title', 'value' => 'Season', 'booloper' => 'AND'],
        ];

        $this->assertSame(['Show Season 2', 'Show Season 3'], $this->matchingTitles($fields));
    }

    public function testSingleSearchWithoutBooleanOperatorStillWorks()
    {
        $fields = [['fieldname' => 's.title', 'value' => 'S02*']];

        $this->assertSame(['Show S02E01'], $this->matchingTitles($fields));
    }
}

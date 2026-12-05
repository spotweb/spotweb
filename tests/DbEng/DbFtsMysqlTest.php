<?php

use PHPUnit\Framework\TestCase;

class DbFtsMysqlTest extends TestCase
{
    private function createFilterSql($searchValue)
    {
        $database = $this->getMockForAbstractClass(dbeng_abs::class);
        $database->method('arrayQuery')->willReturn([['Value' => 3]]);
        $database->method('safe')->willReturnCallback(function ($value) {
            return "'".str_replace("'", "''", $value)."'";
        });

        $fts = new dbfts_mysql($database);
        $result = $fts->createTextQuery([[
            'fieldname' => 's.title',
            'value'     => $searchValue,
        ]], []);

        return implode(' ', $result['filterValueSql']);
    }

    public function testBooleanSearchExcludesStopwordFromFulltextMatch()
    {
        $sql = $this->createFilterSql('+in +matrix');

        $this->assertStringContainsString('s.title LIKE', $sql);
        $this->assertStringContainsString("AGAINST ('+matrix' IN BOOLEAN MODE)", $sql);
        $this->assertStringNotContainsString("AGAINST ('+in +matrix' IN BOOLEAN MODE)", $sql);
    }

    public function testBooleanSearchWithShortPartOfApostropheWordUsesLikeFallback()
    {
        $sql = $this->createFilterSql("+O'Shea");

        $this->assertStringContainsString("LIKE '%O''Shea%'", $sql);
        $this->assertStringNotContainsString('MATCH(', $sql);
    }
}

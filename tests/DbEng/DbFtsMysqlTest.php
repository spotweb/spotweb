<?php

use PHPUnit\Framework\TestCase;

class DbFtsMysqlTest extends TestCase
{
    private function createFts(array $variables = [], $engine = 'InnoDB', $legacyMinWordLen = null)
    {
        $database = $this->getMockForAbstractClass(dbeng_abs::class);
        $database->method('arrayQuery')->willReturnCallback(function ($sql) use ($variables, $engine, $legacyMinWordLen) {
            if (stripos($sql, 'SHOW VARIABLES') !== false) {
                if ($legacyMinWordLen !== null) {
                    return [['Value' => $legacyMinWordLen]];
                }
                $rows = [];
                foreach ($variables as $name => $value) {
                    $rows[] = ['Variable_name' => $name, 'Value' => (string) $value];
                }

                return $rows;
            }
            if (stripos($sql, 'information_schema.tables') !== false) {
                if ($engine === null) {
                    return [];
                }

                return [['engine' => $engine]];
            }

            return [];
        });
        $database->method('safe')->willReturnCallback(function ($value) {
            return "'".str_replace("'", "''", $value)."'";
        });

        return new dbfts_mysql($database);
    }

    private function createFilterSql($searchValue, array $variables = [], $engine = 'InnoDB', $legacyMinWordLen = null)
    {
        if ($legacyMinWordLen === null && empty($variables)) {
            $variables = [
                'innodb_ft_min_token_size'  => 3,
                'innodb_ft_enable_stopword' => 'ON',
            ];
        }
        $fts = $this->createFts($variables, $engine, $legacyMinWordLen);
        $result = $fts->createTextQuery([[
            'fieldname' => 's.title',
            'value'     => $searchValue,
        ]], []);

        return implode(' ', $result['filterValueSql']);
    }

    public function testBooleanSearchExcludesStopwordFromFulltextMatch()
    {
        $sql = $this->createFilterSql('+in +matrix', [], 'InnoDB', 3);

        $this->assertStringContainsString('s.title LIKE', $sql);
        $this->assertStringContainsString("AGAINST ('+matrix' IN BOOLEAN MODE)", $sql);
        $this->assertStringNotContainsString("AGAINST ('+in +matrix' IN BOOLEAN MODE)", $sql);
    }

    public function testBooleanSearchWithShortPartOfApostropheWordUsesLikeFallback()
    {
        $sql = $this->createFilterSql("+O'Shea", [], 'InnoDB', 3);

        $this->assertStringContainsString("LIKE '%O''Shea%'", $sql);
        $this->assertStringNotContainsString('MATCH(', $sql);
    }

    public function testConsecutiveQuotedPhrasesAreSplitAndIndexed()
    {
        $sql = $this->createFilterSql('+"Show" +"Seizoen 2"');

        $this->assertStringContainsString("s.title LIKE '%Show%'", $sql);
        $this->assertStringContainsString("s.title LIKE '%Seizoen_2%'", $sql);
        $this->assertStringNotContainsString('Show_Seizoen_2', $sql);
        $this->assertStringContainsString('AGAINST (\'+"Show" +"Seizoen 2"\' IN BOOLEAN MODE)', $sql);
    }

    public function testQuotedPhraseWithHyphenUsesPureFulltextWhenAllWordsAreIndexed()
    {
        $sql = $this->createFilterSql('+"Spider-Man"');

        $this->assertStringNotContainsString('LIKE', $sql);
        $this->assertStringContainsString('MATCH(s.title) AGAINST (\'+"Spider-Man"\' IN BOOLEAN MODE)', $sql);
    }

    public function testQuotedPhraseWithStopwordsOrShortWordsKeepsLikeAndDoesNotEmitBareOperator()
    {
        $gotSql = $this->createFilterSql('+"Game of Thrones"');
        $this->assertStringContainsString("s.title LIKE '%Game_of_Thrones%'", $gotSql);
        $this->assertStringContainsString('AGAINST (\'+"Game of Thrones"\' IN BOOLEAN MODE)', $gotSql);
        $this->assertStringNotContainsString("AGAINST ('+' IN BOOLEAN MODE)", $gotSql);

        $nwhSql = $this->createFilterSql('+"Spider-Man: No Way Home"');
        $this->assertStringContainsString("s.title LIKE '%Spider-Man:_No_Way_Home%'", $nwhSql);
        $this->assertStringContainsString('AGAINST (\'+"Spider-Man: No Way Home"\' IN BOOLEAN MODE)', $nwhSql);

        $aTeamSql = $this->createFilterSql('+"A-Team"');
        $this->assertStringContainsString("s.title LIKE '%A-Team%'", $aTeamSql);
        $this->assertStringContainsString('AGAINST (\'+"A-Team"\' IN BOOLEAN MODE)', $aTeamSql);
    }

    public function testQuotedPhraseWithOnlyShortWordsFallsBackToLikeOnly()
    {
        $sql = $this->createFilterSql('+"X-Men"', [
            'innodb_ft_min_token_size'  => 4,
            'innodb_ft_enable_stopword' => 'ON',
        ]);

        $this->assertStringContainsString("s.title LIKE '%X-Men%'", $sql);
        $this->assertStringNotContainsString('MATCH(', $sql);
    }

    public function testInnoDbDisabledStopwordsSkipsStopwordLikeFallback()
    {
        $sql = $this->createFilterSql('+"Game of Thrones"', [
            'innodb_ft_min_token_size'  => 2,
            'innodb_ft_enable_stopword' => 'OFF',
        ], 'InnoDB');

        $this->assertStringNotContainsString('LIKE', $sql);
        $this->assertStringContainsString('MATCH(s.title) AGAINST (\'+"Game of Thrones"\' IN BOOLEAN MODE)', $sql);
    }

    public function testInnoDbEnabledStopwordsUsesInnoDbStopwordsWhenMinTokenIsSmall()
    {
        $sql = $this->createFilterSql('+who +matrix', [
            'innodb_ft_min_token_size'  => 2,
            'innodb_ft_enable_stopword' => 'ON',
        ], 'InnoDB');

        $this->assertStringContainsString("s.title LIKE '%who%'", $sql);
        $this->assertStringContainsString("AGAINST ('+matrix' IN BOOLEAN MODE)", $sql);
    }

    public function testMyIsamOnlyStopwordUsesFulltextOnInnoDb()
    {
        $sql = $this->createFilterSql('+also +matrix', [
            'innodb_ft_min_token_size'  => 3,
            'innodb_ft_enable_stopword' => 'ON',
        ], 'InnoDB');

        $this->assertStringNotContainsString('LIKE', $sql);
        $this->assertStringContainsString("AGAINST ('+also +matrix' IN BOOLEAN MODE)", $sql);
    }

    public function testMyIsamStopwordStillUsesLikeOnMyIsam()
    {
        $sql = $this->createFilterSql('+also +matrix', [
            'ft_min_word_len'  => 4,
            'ft_stopword_file' => '(built-in)',
        ], 'MyISAM');

        $this->assertStringContainsString("s.title LIKE '%also%'", $sql);
        $this->assertStringContainsString("AGAINST ('+matrix' IN BOOLEAN MODE)", $sql);
    }

    public function testMyIsamEmptyStopwordFileSkipsStopwordLikeFallback()
    {
        $sql = $this->createFilterSql('+"Everything Everywhere All at Once"', [
            'ft_min_word_len'  => 2,
            'ft_stopword_file' => '',
        ], 'MyISAM');

        $this->assertStringNotContainsString('LIKE', $sql);
        $this->assertStringContainsString('MATCH(s.title) AGAINST (\'+"Everything Everywhere All at Once"\' IN BOOLEAN MODE)', $sql);
    }

    public function testOrBooleanBranchesAddCombinedIndexPrefilter()
    {
        $fts = $this->createFts([
            'innodb_ft_min_token_size'  => 3,
            'innodb_ft_enable_stopword' => 'ON',
        ]);
        $result = $fts->createTextQuery([
            ['fieldname' => 's.title', 'value' => '+"Show" +"Seizoen 2"', 'booloper' => 'OR'],
            ['fieldname' => 's.title', 'value' => '+"Show" +"Season 2"', 'booloper' => 'OR'],
            ['fieldname' => 's.title', 'value' => '+"Show" +S02*', 'booloper' => 'OR'],
        ], []);

        $this->assertCount(1, $result['filterValueSql']);
        $sql = $result['filterValueSql'][0];
        $this->assertStringContainsString(
            'MATCH(s.title) AGAINST (\'(+"Show" +"Seizoen 2") (+"Show" +"Season 2") (+"Show" +S02*)\' IN BOOLEAN MODE) AND (',
            $sql
        );
        $this->assertStringContainsString(' OR ', $sql);
    }

    public function testOrBranchesDoNotCombineWhenOneBranchFallsBackToLikeOnly()
    {
        $fts = $this->createFts([
            'innodb_ft_min_token_size'  => 4,
            'innodb_ft_enable_stopword' => 'ON',
        ]);
        $result = $fts->createTextQuery([
            ['fieldname' => 's.title', 'value' => '+"X-Men"', 'booloper' => 'OR'],
            ['fieldname' => 's.title', 'value' => '+"Spider-Man"', 'booloper' => 'OR'],
        ], []);

        $this->assertCount(2, $result['filterValueSql']);
        $this->assertStringNotContainsString('MATCH(', $result['filterValueSql'][0]);
        $this->assertStringContainsString('MATCH(', $result['filterValueSql'][1]);
    }

    public function testOrBranchesDoNotCombineWithUnbalancedQuotes()
    {
        $fts = $this->createFts([
            'innodb_ft_min_token_size'  => 3,
            'innodb_ft_enable_stopword' => 'ON',
        ]);
        $result = $fts->createTextQuery([
            ['fieldname' => 's.title', 'value' => '+"Broken', 'booloper' => 'OR'],
            ['fieldname' => 's.title', 'value' => '+"Show"', 'booloper' => 'OR'],
        ], []);

        $this->assertCount(2, $result['filterValueSql']);
    }
}

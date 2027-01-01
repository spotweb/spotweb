<?php

use PHPUnit\Framework\TestCase;

class DbFtsMysqlTest extends TestCase
{
    // InnoDB's stopwords; null makes the query for them fail
    private ?array $innoDbStopWords = ['of', 'the'];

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
            if (stripos($sql, 'INNODB_FT_DEFAULT_STOPWORD') !== false) {
                if ($this->innoDbStopWords === null) {
                    throw new SqlErrorException('Access denied', -1);
                }

                return array_map(fn ($word) => ['stopword' => $word], $this->innoDbStopWords);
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

    private function createVersionSql(string $searchValue, string $version, string $engine = 'InnoDB', array $variables = []): string
    {
        return $this->createFilterSql($searchValue, $variables + [
            'innodb_ft_min_token_size'  => 3,
            'innodb_ft_enable_stopword' => 'ON',
            'version'                   => $version,
        ], $engine);
    }

    public static function versionsWithPhraseCheck(): array
    {
        return [
            'MySQL 8.0.17' => ['8.0.17'],
            'MariaDB 10.0' => ['10.0.38-MariaDB'],
            'MariaDB 11.4' => ['11.4.2-MariaDB'],
        ];
    }

    /**
     * @dataProvider versionsWithPhraseCheck
     */
    public function testRequiredPhraseSearchesForItsWordsAndChecksThePhrase(string $version): void
    {
        $sql = $this->createVersionSql('+"Monkey Business" +S02*', $version);

        $this->assertStringContainsString("AGAINST ('+Monkey +Business +S02*' IN BOOLEAN MODE)", $sql);
        $this->assertStringContainsString("WEIGHT_STRING(' Monkey Business ' COLLATE", $sql);
    }

    public static function phraseWords(): array
    {
        return [
            'stopword'           => ['+"The Matrix"', ['the'], 'ON', '+Matrix'],
            'server\'s own list' => ['+"The Monkey Business"', ['monkey'], 'ON', '+The +Business'],
            'stopwords disabled' => ['+"The Matrix"', ['the'], 'OFF', '+The +Matrix'],
            'too short word'     => ['+"Game of Thrones"', ['the'], 'ON', '+Game +Thrones'],
        ];
    }

    /**
     * @dataProvider phraseWords
     */
    public function testOnlyIndexedWordsOfAPhraseAreSearched(string $searchValue, array $stopWords, string $stopwordsEnabled, string $words): void
    {
        $this->innoDbStopWords = $stopWords;
        $sql = $this->createVersionSql($searchValue, '8.0.36', 'InnoDB', ['innodb_ft_enable_stopword' => $stopwordsEnabled]);

        $this->assertStringContainsString("AGAINST ('".$words."' IN BOOLEAN MODE)", $sql);
        $this->assertStringContainsString("WEIGHT_STRING(' ".trim($searchValue, '+"')." ' COLLATE", $sql);
    }

    public static function unknownStopwords(): array
    {
        return [
            'query fails'           => [null, []],
            'server stopword table' => [['the'], ['innodb_ft_server_stopword_table' => 'spotweb/stopwords']],
            'user stopword table'   => [['the'], ['innodb_ft_user_stopword_table' => 'spotweb/stopwords']],
        ];
    }

    /**
     * @dataProvider unknownStopwords
     */
    public function testPhraseIsKeptWhenTheStopwordsAreUnknown(?array $stopWords, array $variables): void
    {
        $this->innoDbStopWords = $stopWords;
        $sql = $this->createVersionSql('+"The Matrix"', '8.0.36', 'InnoDB', $variables);

        $this->assertStringContainsString("s.title LIKE '%The_Matrix%'", $sql);
        $this->assertStringContainsString("AGAINST ('+\"The Matrix\"' IN BOOLEAN MODE)", $sql);
        $this->assertStringNotContainsString('WEIGHT_STRING', $sql);
    }

    public static function searchesForTheWholePhrase(): array
    {
        return [
            'MySQL without REGEXP_REPLACE' => ['+"Monkey Business" +S02*', '5.7.44', 'InnoDB'],
            'MySQL 8.0.16'                 => ['+"Monkey Business" +S02*', '8.0.16', 'InnoDB'],
            'MyISAM'                       => ['+"Monkey Business" +S02*', '8.0.36', 'MyISAM'],
            'optional phrase'              => ['"Monkey Business" +S02*', '8.0.36', 'InnoDB'],
            'optional word'                => ['+"Monkey Business" Show', '8.0.36', 'InnoDB'],
            'excluded phrase'              => ['+Monkey -"Monkey Business"', '8.0.36', 'InnoDB'],
        ];
    }

    /**
     * @dataProvider searchesForTheWholePhrase
     */
    public function testPhraseIsKeptWhenItCannotBeSplit(string $searchValue, string $version, string $engine): void
    {
        $sql = $this->createVersionSql($searchValue, $version, $engine);

        $this->assertStringContainsString("AGAINST ('".$searchValue."' IN BOOLEAN MODE)", $sql);
        $this->assertStringNotContainsString('WEIGHT_STRING', $sql);
    }
}

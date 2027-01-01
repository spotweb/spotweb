<?php

use PHPUnit\Framework\TestCase;

class_exists('Bootstrap'); // schema version constants

/*
 * Searches in a real MySQL or MariaDB database. Needs pdo_mysql and a test database, eg.
 * SPOTWEB_TEST_MYSQL="host=localhost;port=3306;dbname=spotweb_test;user=spotweb;password=..."
 */
class DbFtsMysqlSearchTest extends TestCase
{
    private static ?dbeng_pdo_mysql $db = null;

    public static function setUpBeforeClass(): void
    {
        $dsn = getenv('SPOTWEB_TEST_MYSQL');
        if (!extension_loaded('pdo_mysql') || empty($dsn)) {
            self::markTestSkipped('MySQL search tests require pdo_mysql and SPOTWEB_TEST_MYSQL');
        }

        $cfg = ['host' => 'localhost', 'port' => '3306', 'dbname' => '', 'user' => '', 'password' => ''];
        foreach (explode(';', $dsn) as $part) {
            list($key, $value) = array_pad(explode('=', $part, 2), 2, '');
            $cfg[trim($key)] = $value;
        }

        self::$db = new dbeng_pdo_mysql();
        self::$db->connect($cfg['host'], $cfg['user'], $cfg['password'], $cfg['dbname'], $cfg['port'], '');

        ob_start();
        (new SpotStruct_mysql(self::$db))->updateSchema();
        ob_end_clean();
    }

    protected function setUp(): void
    {
        $this->deleteTestSpots();
    }

    // Other tests need an empty spots table
    protected function tearDown(): void
    {
        $this->deleteTestSpots();
    }

    private function deleteTestSpots(): void
    {
        self::$db->rawExec("DELETE FROM spots WHERE messageid LIKE 'fts%@test'");
    }

    private function insertSpots(array $titles): void
    {
        foreach ($titles as $i => $title) {
            self::$db->rawExec(
                "INSERT INTO spots(messageid, poster, title, category, stamp)
                 VALUES('fts".$i."@test', 'poster', ".self::$db->safe($title).', 0, 0)'
            );
        }
    }

    // Every search is an alternative: a spot has to match at least one of them
    private function matchingTitles(array $searches): array
    {
        $fields = [];
        foreach ($searches as $search) {
            $fields[] = ['fieldname' => 's.title', 'value' => $search, 'booloper' => 'OR'];
        }
        $result = (new dbfts_mysql(self::$db))->createTextQuery($fields, []);
        $sql = "SELECT s.title FROM spots s WHERE s.messageid LIKE 'fts%@test'".
            ' AND ('.implode(' OR ', $result['filterValueSql']).') ORDER BY s.id';

        return array_column(self::$db->arrayQuery($sql), 'title');
    }

    public static function titleSearches(): array
    {
        return [
            'series with a season' => [
                '+"Monkey Business" +S02*',
                ['Monkey Business S02E01', 'Monkey.Business-S02E02'],
                ['Business Monkey S02E03', 'Monkey Big Business S02E04', 'Monkey Businessman S02E05', 'Monkey Business S03E01'],
            ],
            'movie with a year' => [
                '+"Taken 2" +(2012)',
                ['Taken 2 (2012)', 'Taken.2.2012.1080p'],
                ['Taken 20 2012', 'Taken 2 (2013)'],
            ],
            'title at the start and the end' => [
                '+"Monkey Business"',
                ['Monkey Business', 'The Monkey Business'],
                ['Business Monkey', 'Monkey Businessman'],
            ],
            'stopword in the title' => [
                '+"Game of Thrones"',
                ['Game of Thrones S01', 'Game.of.Thrones.S02'],
                ['Game Thrones', 'Thrones of Game', 'Game: Endgame of Thrones'],
            ],
            'stopword long enough to be indexed' => [
                '+"The Matrix"',
                ['The Matrix', 'The.Matrix.1999'],
                ['Matrix', 'Matrix The', 'The Big Matrix'],
            ],
            'hyphen in the title' => [
                '+"Spider-Man"',
                ['Spider-Man', 'Spider Man'],
                ['Spider and Man'],
            ],
            'apostrophe in the title' => [
                '+"Grey\'s Anatomy"',
                ["Grey's Anatomy S01"],
                ["Anatomy Grey's"],
            ],
            'title without its accents' => [
                '+"creme brulee"',
                ['Crème Brûlée'],
                ['Brûlée Crème'],
            ],
            'ss for ß' => [
                '+"grosse strasse"',
                ['Große Straße'],
                ['Straße Große'],
            ],
            'excluded title' => [
                '+Monkey -"Monkey Business"',
                ['Monkey Island', 'Business Monkey'],
                ['Monkey Business'],
            ],
        ];
    }

    /**
     * @dataProvider titleSearches
     */
    public function testSearchFindsOnlyTheExactTitle(string $search, array $matching, array $notMatching): void
    {
        $this->insertSpots(array_merge($notMatching, $matching));

        $this->assertSame($matching, $this->matchingTitles([$search]));
    }

    public function testRequiredWildcardInParenthesesFindsTheTitle(): void
    {
        if (version_compare(self::$db->singleQuery('SELECT VERSION()'), '8.0.17', '<')) {
            $this->markTestSkipped('Older MySQL versions search for the whole phrase, and then find nothing');
        }

        $this->insertSpots(['Business Monkey S02E03', 'Monkey Business S03E01', 'Monkey Business S02E01']);

        $this->assertSame(['Monkey Business S02E01'], $this->matchingTitles(['+"Monkey Business" +(S02*)']));
    }

    public function testSeasonAlternativesMatchAnyBranch(): void
    {
        $matching = ['Show Seizoen 2', 'Show Season 2', 'Show S02E01', 'Show S2', 'Show SE02'];
        $notMatching = ['Other Season 2', 'Show Season 3', 'Show Seizoen 20'];
        $this->insertSpots(array_merge($notMatching, $matching));

        $this->assertSame($matching, $this->matchingTitles([
            '+"Show" +"Seizoen 2"',
            '+"Show" +"Season 2"',
            '+"Show" +S2',
            '+"Show" +SE02',
            '+"Show" +S02*',
        ]));
    }
}

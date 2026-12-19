<?php

use PHPUnit\Framework\TestCase;

// Answers TMDB requests from a list instead of the network, and remembers what was asked
class FakeTmdbCard extends Services_MediaInformation_TmdbCard
{
    public $answers = [];
    public $asked = [];

    protected function request($path, $token)
    {
        $this->asked[] = $path;
        foreach ($this->answers as $prefix => $answer) {
            if (strpos($path, $prefix) === 0) {
                return $answer;
            }
        }

        return [404, []];
    }
}

class ServicesMediaInformationTmdbCardTest extends TestCase
{
    private $cache = [];

    private function card()
    {
        $dao = $this->createMock(Dao_Cache::class);
        $dao->method('getCachedHttp')->willReturnCallback(function ($id) {
            return $this->cache[$id] ?? false;
        });
        $dao->method('saveHttpcache')->willReturnCallback(function ($id, $content) {
            $this->cache[$id] = ['stamp' => time(), 'content' => $content];
        });

        return new FakeTmdbCard($dao);
    }

    private function matrix()
    {
        return [200, ['id'          => 603, 'title' => 'De Matrix', 'original_title' => 'The Matrix', 'release_date' => '1999-03-30',
            'runtime'               => 136, 'genres' => [['name' => 'Actie'], ['name' => 'Sciencefiction']], 'overview' => '',
            'vote_average'          => 8.234, 'vote_count' => 26000, 'poster_path' => '/abc.jpg', 'imdb_id' => 'tt0133093',
            'tagline'               => 'Welcome to the Real World.', 'backdrop_path' => '/bd.jpg', 'budget' => 63000000, 'revenue' => 463517383,
            'belongs_to_collection' => ['name' => 'The Matrix Collection'], 'production_countries' => [['name' => 'United States of America']],
            'release_dates'         => ['results' => [['iso_3166_1' => 'US', 'release_dates' => [['type' => 3, 'certification' => 'R']]],
                ['iso_3166_1' => 'NL', 'release_dates' => [['type' => 5, 'certification' => ''], ['type' => 4, 'certification' => '16'], ['type' => 3, 'certification' => '12']]], ]],
            'credits' => ['cast' => [['name' => 'Keanu Reeves', 'character' => 'Neo', 'profile_path' => '/kr.jpg'], ['name' => 'Carrie-Anne Moss']],
                'crew'           => [['job' => 'Director', 'name' => 'Lana Wachowski'], ['job' => 'Editor', 'name' => 'Zach Staenberg']], ],
            'videos' => ['results' => [['site' => 'YouTube', 'type' => 'Teaser', 'key' => 'teaser1'],
                ['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'trailerA', 'official' => false],
                ['site' => 'YouTube', 'type' => 'Trailer', 'key' => 'trailerB', 'official' => true], ]], ]];
    }

    public function testFindsTheReferenceWebsiteFirst()
    {
        $this->assertSame('imdb:tt0133093', Services_MediaInformation_TmdbCard::findReference('https://www.imdb.com/title/tt0133093/', 'see themoviedb.org/movie/1'));
        $this->assertSame('movie:603', Services_MediaInformation_TmdbCard::findReference('', 'Info: https://www.themoviedb.org/movie/603-the-matrix'));
        $this->assertSame('tv:109804', Services_MediaInformation_TmdbCard::findReference('https://www.themoviedb.org/tv/109804-fair-trade', ''));
        $this->assertSame('imdb:tt0133093', Services_MediaInformation_TmdbCard::findReference('https://m.imdb.com/nl/title/TT0133093', ''));
        $this->assertNull(Services_MediaInformation_TmdbCard::findReference('https://www.themoviedb.org/search/tv?query=x', 'imdb.com/name/nm0000206'));
    }

    public function testBuildsTheCardFromAnImdbId()
    {
        $svc = $this->card();
        $svc->answers = [
            'find/tt0133093'           => [200, ['movie_results' => [['id' => 603]], 'tv_results' => []]],
            'movie/603?language=nl-NL' => $this->matrix(),
            'movie/603?language=en-US' => [200, ['overview' => 'A hacker learns the truth.']],
        ];

        $card = $svc->getCard('imdb:tt0133093', 'token', 'nl-NL');
        $this->assertSame(['movie', 603, 'De Matrix', 'The Matrix', '1999', 136], [$card['type'], $card['id'], $card['title'], $card['originalTitle'], $card['year'], $card['runtime']]);
        $this->assertSame(['Actie', 'Sciencefiction'], $card['genres']);
        $this->assertSame('A hacker learns the truth.', $card['overview'], 'no Dutch plot: the English one');
        $this->assertSame([8.2, 26000, '/abc.jpg', 'tt0133093'], [$card['rating'], $card['votes'], $card['poster'], $card['imdb']]);
        $this->assertSame(['Lana Wachowski'], $card['makers']);
        $this->assertSame([['name' => 'Keanu Reeves', 'character' => 'Neo', 'photo' => '/kr.jpg'], ['name' => 'Carrie-Anne Moss', 'character' => '', 'photo' => '']], $card['cast']);
        $this->assertSame(['country' => 'NL', 'rating' => '12'], $card['certification'], 'Dutch theatrical rating first');
        $this->assertSame(
            ['Welcome to the Real World.', '/bd.jpg', 'The Matrix Collection', 63000000, 463517383, ['United States of America']],
            [$card['tagline'], $card['backdrop'], $card['collection'], $card['budget'], $card['revenue'], $card['countries']]
        );
        $this->assertSame('trailerB', $card['trailer'], 'official trailer first');

        // A second look comes from the cache
        $asked = count($svc->asked);
        $this->assertSame($card, $svc->getCard('imdb:tt0133093', 'token', 'nl-NL'));
        $this->assertCount($asked, $svc->asked);
    }

    public function testSeriesUseTheirOwnFields()
    {
        $svc = $this->card();
        $svc->answers = ['tv/1399' => [200, ['id' => 1399, 'name' => 'Game of Thrones', 'original_name' => 'Game of Thrones',
            'first_air_date'                      => '2011-04-17', 'episode_run_time' => [60], 'number_of_seasons' => 8, 'overview' => 'Zeven koninkrijken.',
            'created_by'                          => [['name' => 'David Benioff'], ['name' => 'D.B. Weiss']], 'poster_path' => '/../x"y.jpg',
            'networks'                            => [['name' => 'HBO']], 'status' => 'Ended', 'next_episode_to_air' => null,
            'last_episode_to_air'                 => ['season_number' => 8, 'episode_number' => 6, 'air_date' => '2019-05-19'],
            'content_ratings'                     => ['results' => [['iso_3166_1' => 'US', 'rating' => 'TV-MA']]], ]]];

        $card = $svc->getCard('tv:1399', 'token', 'nl-NL');
        $this->assertSame(['tv', 'Game of Thrones', '2011', 60, 8], [$card['type'], $card['title'], $card['year'], $card['runtime'], $card['seasons']]);
        $this->assertSame(['David Benioff', 'D.B. Weiss'], $card['makers']);
        $this->assertSame('', $card['poster'], 'an odd poster path is dropped');
        $this->assertSame(['HBO'], $card['networks']);
        $this->assertSame(['Ended', null, ['season' => 8, 'episode' => 6, 'date' => '2019-05-19']], [$card['status'], $card['nextEpisode'], $card['lastEpisode']]);
        $this->assertSame(['country' => 'US', 'rating' => 'TV-MA'], $card['certification'], 'no Dutch rating: the US one');
        $this->assertSame(['tv/1399?language=nl-NL&append_to_response=credits,videos,content_ratings&include_video_language=nl,en,null'], $svc->asked);
    }

    public function testTitleReferenceForMoviesAndSeriesOnly()
    {
        $ref = function ($title, $subcatz, $category = 0) {
            return Services_MediaInformation_TmdbCard::titleReference($title, $category, $subcatz);
        };
        $this->assertSame('title:movie:1952:Monkey business', $ref('Monkey business (1952) NLsub', 'z0|'));
        $this->assertSame('title:movie:2026:Resident Evil', $ref('Resident.Evil.2026.2160p.UHD.BluRay.REMUX-[Ben The Men]', 'z0|'));
        $this->assertSame('title:movie:1954:Jesse James vs. the Daltons', $ref('Jesse James vs. the Daltons (1954) NLsub', 'z0|'));
        $this->assertSame('title:movie::The Hamburg Bluesband', $ref('The Hamburg Bluesband', 'z0|'));
        $this->assertSame('title:tv:2026:Shetland', $ref('(BBC) Shetland (2026) S11E04 - 1080p.iP.WEB-DL', 'z1|'));
        $this->assertSame('title:tv::De Ronde', $ref('De.Ronde.S01E01.FLEMISH.1080p.WEB.h264-SOLEMATE tm De.Ronde.S01E09', 'z1|'));
        $this->assertSame('title:tv:2016:Designated survivor', $ref('Designated survivor-s1 (2016)', 'z1|'));
        $this->assertSame('title:tv:1977:Mind Your Language', $ref('Mind Your Language - Seizoen 1 (1977) (HEVC.x265 1080p)', 'z1|'));
        $this->assertNull($ref('Monkey business (1952)', 'z2|'), 'books, music etc. are not looked up');
        $this->assertNull($ref('Monkey business (1952)', 'z0|', 1));
        $this->assertNull($ref('1080p', 'z0|'));
    }

    public function testTitleSearchNeedsAnExactTitleAndYear()
    {
        $svc = $this->card();
        $svc->answers = [
            'search/movie' => [200, ['results' => [
                ['id' => 1, 'title' => 'Monkey Business 2', 'original_title' => 'Monkey Business 2', 'release_date' => '1952-01-01'],
                ['id' => 2, 'title' => 'Monkey Business', 'original_title' => 'Monkey Business', 'release_date' => '1931-09-19'],
                ['id' => 3, 'title' => 'Apenstreken', 'original_title' => 'Monkey Business', 'release_date' => '1952-09-05'],
            ]]],
            'movie/3?' => [200, ['id' => 3, 'title' => 'Apenstreken', 'original_title' => 'Monkey Business', 'release_date' => '1952-09-05']],
        ];
        $card = $svc->getCard('title:movie:1952:Monkey business', 'token', 'nl-NL');
        $this->assertSame([3, true], [$card['id'], $card['byTitle']], 'original title and year match');
        $this->assertSame('search/movie?query=Monkey%20business&language=nl-NL&include_adult=false', $svc->asked[0]);

        // One year off is fine for a movie, three is not
        $this->assertSame(3, $svc->getCard('title:movie:1953:Monkey business', 'token', 'nl-NL')['id']);
        $this->assertSame(['notfound' => true], $svc->getCard('title:movie:1955:Monkey business', 'token', 'nl-NL'));
        // No exact title: nothing, even though TMDB found something
        $this->assertSame(['notfound' => true], $svc->getCard('title:movie:1952:Monkey', 'token', 'nl-NL'));
    }

    public function testSeriesYearOnlyBreaksTies()
    {
        $svc = $this->card();
        $svc->answers = [
            'search/tv' => [200, ['results' => [
                ['id' => 10, 'name' => 'Shetland', 'original_name' => 'Shetland', 'first_air_date' => '2013-03-10'],
                ['id' => 11, 'name' => 'Shetland Diaries', 'original_name' => 'Shetland Diaries', 'first_air_date' => '2026-01-01'],
            ]]],
            'tv/10?' => [200, ['id' => 10, 'name' => 'Shetland', 'first_air_date' => '2013-03-10']],
        ];
        $this->assertSame(10, $svc->getCard('title:tv:2026:Shetland', 'token', 'en-US')['id'], 'season 11 from 2026 is still the 2013 show');
    }

    public function testFailuresAreNotCachedButNotFoundIs()
    {
        $svc = $this->card();
        $svc->answers = ['find/' => [401, ['status_message' => 'Invalid API key']]];
        $this->assertSame(['error' => 'token'], $svc->getCard('imdb:tt1234567', 'bad', 'en-US'));
        $svc->answers = ['find/' => [0, []]];
        $this->assertSame(['error' => 'unavailable'], $svc->getCard('imdb:tt1234567', 'token', 'en-US'));
        $this->assertSame([], $this->cache);

        $svc->answers = ['find/' => [200, ['movie_results' => [], 'tv_results' => []]]];
        $this->assertSame(['notfound' => true], $svc->getCard('imdb:tt1234567', 'token', 'en-US'));
        $this->assertCount(1, $this->cache);

        $this->assertSame(['error' => 'invalid'], $svc->getCard('imdb:tt1"><script>', 'token', 'en-US'));
    }
}

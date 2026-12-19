<?php

/*
 * Movie or series details from TMDB for the spot page: poster, year, rating,
 * genres, plot, cast and a trailer. Results are cached, as are "not found"s.
 */
class Services_MediaInformation_TmdbCard
{
    const CACHE_SECONDS = 30 * 24 * 60 * 60;
    const NOT_FOUND_SECONDS = 7 * 24 * 60 * 60;

    /**
     * @var Dao_Cache
     */
    private $_cacheDao;

    public function __construct(Dao_Cache $cacheDao)
    {
        $this->_cacheDao = $cacheDao;
    }

    /*
     * The IMDb or TMDB title a spot links to, website first:
     * 'imdb:tt0133093', 'movie:603', 'tv:1399', or null
     */
    public static function findReference($website, $description)
    {
        foreach ([(string) $website, (string) $description] as $text) {
            if (preg_match('~imdb\.com/(?:[a-z]{2}/)?title/(tt\d{5,10})~i', $text, $m)) {
                return 'imdb:'.strtolower($m[1]);
            }
            if (preg_match('~themoviedb\.org/(movie|tv)/(\d{1,10})~i', $text, $m)) {
                return strtolower($m[1]).':'.$m[2];
            }
        } // foreach

        return null;
    }

    /*
     * Without a link: search by the spot title, for movies (cat0 z0) and series (cat0 z1) only.
     * 'title:movie:1952:Monkey business', 'title:tv::Vier Linkerhanden', or null
     */
    public static function titleReference($title, $category, $subcatz)
    {
        if ((int) $category !== 0 || !in_array((string) $subcatz, ['z0|', 'z1|'], true)) {
            return null;
        }
        $isMovie = ($subcatz === 'z0|');

        $t = html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8');
        // Scene names: Resident.Evil.2026.2160p -> Resident Evil 2026 2160p ("vs. the" stays)
        $t = preg_replace('~(?<=[\pL\pN])[._](?=[\pL\pN])~u', ' ', $t);
        $t = preg_replace('~^\s*[\(\[][^\)\]]{1,20}[\)\]]\s*~', '', $t); // (BBC) Shetland

        $year = '';
        if (preg_match('~^(.*?)[\s\-_(\[]*\b((?:19|20)\d{2})\b~', $t, $m) && trim($m[1]) !== '') {
            $year = $m[2];
            $t = $m[1];
        }
        // Release details and (series) season/episode markers end the title
        $end = '~[\s\-_(\[]+(?:\d{3,4}p\b|nl\s?subs?\b|nlsub|web|bluray|remux|hdtv|dvd|x26[45]|h26[45]|hevc|dutch|flemish|retail'
            .($isMovie ? '' : '|s\d{1,4}\b|s\d{1,4}e\d|e\d{1,3}\b|seizoen|season|afl\b|afl\.|episode|tv series|complete')
            .')~i';
        $t = preg_split($end, ' '.$t.' ', 2)[0];
        if (!$isMovie) {
            $t = preg_replace('~[\s\-]+s\d{1,2}$~i', '', trim($t)); // Designated survivor-s1
        }
        $t = trim(preg_replace('~\s+~', ' ', $t), " \t-_:([");

        if (mb_strlen($t) < 2 || mb_strlen($t) > 100 || !preg_match('~\pL~u', $t)) {
            return null;
        }

        return 'title:'.($isMovie ? 'movie' : 'tv').':'.$year.':'.$t;
    }

    /*
     * Returns the card data, ['notfound' => true], or ['error' => 'token'|'unavailable'|'invalid']
     */
    public function getCard($ref, $token, $language)
    {
        if (!preg_match('~^(imdb:tt\d{5,10}|movie:\d{1,10}|tv:\d{1,10}|title:(movie|tv):(\d{4})?:[^\x00-\x1F]{2,100})$~u', (string) $ref)) {
            return ['error' => 'invalid'];
        }
        $language = preg_match('~^[a-z]{2}-[A-Z]{2}$~', (string) $language) ? $language : 'en-US';
        // v2: cast photos, ratings etc.; older cached cards lack those
        $cacheId = 'tmdb2-'.md5($ref.'|'.$language);

        $cached = $this->_cacheDao->getCachedHttp($cacheId);
        if ($cached !== false) {
            $card = json_decode((string) $cached['content'], true);
            $maxAge = empty($card['notfound']) ? self::CACHE_SECONDS : self::NOT_FOUND_SECONDS;
            if (is_array($card) && (time() - (int) $cached['stamp']) < $maxAge) {
                return $card;
            }
        } // if

        $card = $this->fetchCard($ref, trim((string) $token), $language);
        if (!isset($card['error'])) {
            $this->_cacheDao->saveHttpcache($cacheId, json_encode($card));
        }

        return $card;
    }

    private function fetchCard($ref, $token, $language)
    {
        list($kind, $id) = explode(':', $ref, 2);
        $byTitle = false;

        if ($kind === 'title') {
            list($kind, $year, $title) = explode(':', $id, 3);
            list($code, $found) = $this->request('search/'.$kind.'?query='.rawurlencode($title).'&language='.$language.'&include_adult=false', $token);
            if ($code !== 200) {
                return $this->failure($code);
            }
            $id = $this->pickSearchResult($found['results'] ?? [], $kind, $title, $year);
            if ($id === null) {
                return ['notfound' => true];
            }
            $byTitle = true;
        } elseif ($kind === 'imdb') {
            list($code, $found) = $this->request('find/'.$id.'?external_source=imdb_id', $token);
            if ($code !== 200) {
                return $this->failure($code);
            }
            if (!empty($found['movie_results'][0]['id'])) {
                list($kind, $id) = ['movie', $found['movie_results'][0]['id']];
            } elseif (!empty($found['tv_results'][0]['id'])) {
                list($kind, $id) = ['tv', $found['tv_results'][0]['id']];
            } else {
                return ['notfound' => true];
            }
        } // if

        $lang2 = substr($language, 0, 2);
        $country = substr($language, 3, 2);
        $isMovie = ($kind === 'movie');
        list($code, $d) = $this->request($kind.'/'.(int) $id.'?language='.$language
            .'&append_to_response=credits,videos,'.($isMovie ? 'release_dates' : 'content_ratings')
            .'&include_video_language='.$lang2.',en,null', $token);
        if ($code !== 200) {
            return $this->failure($code);
        }

        // No plot in the user's language: take the English one
        $overview = trim((string) ($d['overview'] ?? ''));
        if ($overview === '' && $language !== 'en-US') {
            list($code, $en) = $this->request($kind.'/'.(int) $id.'?language=en-US', $token);
            $overview = ($code === 200) ? trim((string) ($en['overview'] ?? '')) : '';
        }

        $date = (string) ($isMovie ? ($d['release_date'] ?? '') : ($d['first_air_date'] ?? ''));
        $runtime = $isMovie ? (int) ($d['runtime'] ?? 0) : (int) ($d['episode_run_time'][0] ?? 0);

        $makers = [];
        if ($isMovie) {
            foreach ($d['credits']['crew'] ?? [] as $crew) {
                if (($crew['job'] ?? '') === 'Director') {
                    $makers[] = $crew['name'];
                }
            }
        } else {
            foreach ($d['created_by'] ?? [] as $creator) {
                $makers[] = $creator['name'];
            }
        }

        return [
            'type'          => $kind,
            'id'            => (int) $id,
            'title'         => (string) ($isMovie ? ($d['title'] ?? '') : ($d['name'] ?? '')),
            'originalTitle' => (string) ($isMovie ? ($d['original_title'] ?? '') : ($d['original_name'] ?? '')),
            'year'          => (strlen($date) >= 4) ? substr($date, 0, 4) : '',
            'runtime'       => $runtime,
            'seasons'       => $isMovie ? 0 : (int) ($d['number_of_seasons'] ?? 0),
            'genres'        => array_values(array_filter(array_map(function ($g) { return (string) ($g['name'] ?? ''); }, $d['genres'] ?? []))),
            'overview'      => $overview,
            'rating'        => round((float) ($d['vote_average'] ?? 0), 1),
            'votes'         => (int) ($d['vote_count'] ?? 0),
            'poster'        => self::imagePath($d['poster_path'] ?? ''),
            'makers'        => array_slice(array_values(array_unique($makers)), 0, 3),
            'cast'          => $this->castList($d['credits']['cast'] ?? []),
            'trailer'       => $this->findTrailer($d['videos']['results'] ?? []),
            'imdb'          => preg_match('~^tt\d{5,10}$~', (string) ($d['imdb_id'] ?? '')) ? $d['imdb_id'] : ((strpos($ref, 'imdb:') === 0) ? substr($ref, 5) : ''),
            'byTitle'       => $byTitle,
            'tagline'       => trim((string) ($d['tagline'] ?? '')),
            'backdrop'      => self::imagePath($d['backdrop_path'] ?? ''),
            'certification' => $isMovie ? $this->movieCertification($d['release_dates']['results'] ?? [], $country)
                                        : $this->tvCertification($d['content_ratings']['results'] ?? [], $country),
            'countries'     => array_values(array_filter(array_map(function ($c) { return (string) ($c['name'] ?? ''); }, $d['production_countries'] ?? []))),
            // Movies
            'collection'    => $isMovie ? (string) ($d['belongs_to_collection']['name'] ?? '') : '',
            'budget'        => $isMovie ? (int) ($d['budget'] ?? 0) : 0,
            'revenue'       => $isMovie ? (int) ($d['revenue'] ?? 0) : 0,
            // Series
            'networks'      => $isMovie ? [] : array_slice(array_values(array_filter(array_map(function ($n) { return (string) ($n['name'] ?? ''); }, $d['networks'] ?? []))), 0, 3),
            'status'        => $isMovie ? '' : (string) ($d['status'] ?? ''),
            'nextEpisode'   => $isMovie ? null : $this->episode($d['next_episode_to_air'] ?? null),
            'lastEpisode'   => $isMovie ? null : $this->episode($d['last_episode_to_air'] ?? null),
        ];
    }

    // A TMDB image path, or '' when it looks odd
    private static function imagePath($path)
    {
        return preg_match('~^/[A-Za-z0-9_-]+\.(jpg|jpeg|png|svg|webp)$~i', (string) $path) ? (string) $path : '';
    }

    private function castList(array $cast)
    {
        $out = [];
        foreach (array_slice($cast, 0, 10) as $c) {
            if (trim((string) ($c['name'] ?? '')) !== '') {
                $out[] = ['name' => (string) $c['name'], 'character' => trim((string) ($c['character'] ?? '')), 'photo' => self::imagePath($c['profile_path'] ?? '')];
            }
        }

        return $out;
    }

    // Age rating for the user's country, else the US one: ['country' => 'NL', 'rating' => '12'] or null
    private function movieCertification(array $results, $country)
    {
        foreach (array_unique([$country, 'US']) as $cc) {
            foreach ($results as $r) {
                if (($r['iso_3166_1'] ?? '') !== $cc) {
                    continue;
                }
                // Theatrical (3) first, then any release with a rating
                $dates = $r['release_dates'] ?? [];
                usort($dates, function ($a, $b) { return (($a['type'] ?? 0) == 3 ? 0 : 1) - (($b['type'] ?? 0) == 3 ? 0 : 1); });
                foreach ($dates as $rd) {
                    if (trim((string) ($rd['certification'] ?? '')) !== '') {
                        return ['country' => $cc, 'rating' => trim($rd['certification'])];
                    }
                }
            } // foreach
        } // foreach

        return null;
    }

    private function tvCertification(array $results, $country)
    {
        foreach (array_unique([$country, 'US']) as $cc) {
            foreach ($results as $r) {
                if (($r['iso_3166_1'] ?? '') === $cc && trim((string) ($r['rating'] ?? '')) !== '') {
                    return ['country' => $cc, 'rating' => trim($r['rating'])];
                }
            }
        }

        return null;
    }

    private function episode($e)
    {
        if (!is_array($e) || !preg_match('~^\d{4}-\d{2}-\d{2}$~', (string) ($e['air_date'] ?? ''))) {
            return null;
        }

        return ['season' => (int) ($e['season_number'] ?? 0), 'episode' => (int) ($e['episode_number'] ?? 0), 'date' => $e['air_date']];
    }

    /*
     * Only an exact title match (title or original title) counts. Movies: the year may be one off
     * (festival vs release). Series: a season's year isn't the first air year, so it only breaks ties.
     */
    private function pickSearchResult(array $results, $kind, $title, $year)
    {
        $want = self::normalizeTitle($title);
        $matches = [];
        foreach (array_slice($results, 0, 20) as $r) {
            $names = ($kind === 'movie') ? [$r['title'] ?? '', $r['original_title'] ?? ''] : [$r['name'] ?? '', $r['original_name'] ?? ''];
            if (empty($r['id']) || !in_array($want, array_map([self::class, 'normalizeTitle'], $names), true)) {
                continue;
            }
            $date = (string) (($kind === 'movie') ? ($r['release_date'] ?? '') : ($r['first_air_date'] ?? ''));
            $matches[] = ['id' => (int) $r['id'], 'year' => (int) substr($date, 0, 4)];
        } // foreach

        foreach ($matches as $m) {
            if ($year === '' || $m['year'] === (int) $year) {
                return $m['id'];
            }
        }
        foreach ($matches as $m) {
            if (($kind === 'movie') ? ($m['year'] > 0 && abs($m['year'] - (int) $year) <= 1) : true) {
                return $m['id'];
            }
        }

        return null;
    }

    // Lower case, no accents or punctuation: "Jesse James vs. the Daltons" ~ "jesse james vs the daltons"
    public static function normalizeTitle($s)
    {
        $s = mb_strtolower(trim((string) $s), 'UTF-8');
        if (class_exists('Normalizer')) {
            $s = preg_replace('~\p{Mn}~u', '', Normalizer::normalize($s, Normalizer::FORM_D));
        }
        $s = str_replace('&', ' and ', $s);

        return trim(preg_replace('~[^\p{L}\p{N}]+~u', ' ', $s));
    }

    // A YouTube trailer key, official ones first
    private function findTrailer(array $videos)
    {
        $best = '';
        foreach ($videos as $v) {
            if (($v['site'] ?? '') !== 'YouTube' || ($v['type'] ?? '') !== 'Trailer' || !preg_match('~^[A-Za-z0-9_-]{6,20}$~', (string) ($v['key'] ?? ''))) {
                continue;
            }
            if (!empty($v['official'])) {
                return $v['key'];
            }
            $best = ($best === '') ? $v['key'] : $best;
        } // foreach

        return $best;
    }

    private function failure($code)
    {
        if ($code === 404) {
            return ['notfound' => true];
        }

        return ['error' => ($code === 401) ? 'token' : 'unavailable'];
    }

    /*
     * GET on the TMDB API: [http code (0 = no answer), decoded JSON]
     */
    protected function request($path, $token)
    {
        $ch = curl_init('https://api.themoviedb.org/3/'.$path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Authorization: Bearer '.$token],
            CURLOPT_USERAGENT      => 'Spotweb',
        ]);
        // PHP on Windows (e.g. IIS) has no CA bundle unless php.ini sets one: use the Windows certificate store
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        $body = curl_exec($ch);
        $code = ($body === false) ? 0 : (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return [$code, json_decode((string) $body, true) ?: []];
    }
} // class Services_MediaInformation_TmdbCard

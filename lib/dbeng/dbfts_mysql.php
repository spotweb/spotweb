<?php

class dbfts_mysql extends dbfts_abs
{
    /*
     * Everything between two words: one or more characters which are not a
     * letter (\p{L}), a digit (\p{N}) or an underscore. InnoDB splits a text
     * into words the same way. Used both in PHP and in SQL.
     *
     * Example: the words of "Spider-Man: No Way Home" are Spider, Man, No, Way
     * and Home.
     */
    private const WORD_SEPARATOR = '[^\p{L}\p{N}_]+';

    // LIST OF STOP WORDS: http://dev.mysql.com/doc/refman/5.0/en/fulltext-stopwords.html
    // Array copied from http://www.linein.org/blog/2008/11/10/mysql-full-text-stopwords-array/
    private $stop_words = ['a\'s', 'able', 'about', 'above', 'according', 'accordingly', 'across', 'actually',
        'after', 'afterwards', 'again', 'against', 'ain\'t', 'all', 'allow', 'allows', 'almost',
        'alone', 'along', 'already', 'also', 'although', 'always', 'am', 'among', 'amongst', 'an',
        'and', 'another', 'any', 'anybody', 'anyhow', 'anyone', 'anything', 'anyway', 'anyways',
        'anywhere', 'apart', 'appear', 'appreciate', 'appropriate', 'are', 'aren\'t', 'around', 'as',
        'aside', 'ask', 'asking', 'associated', 'at', 'available', 'away', 'awfully', 'be', 'became',
        'because', 'become', 'becomes', 'becoming', 'been', 'before', 'beforehand', 'behind', 'being',
        'believe', 'below', 'beside', 'besides', 'best', 'better', 'between', 'beyond', 'both', 'brief',
        'but', 'by', 'c\'mon', 'c\'s', 'came', 'can', 'can\'t', 'cannot', 'cant', 'cause', 'causes',
        'certain', 'certainly', 'changes', 'clearly', 'co', 'com', 'come', 'comes', 'concerning',
        'consequently', 'consider', 'considering', 'contain', 'containing', 'contains', 'corresponding',
        'could', 'couldn\'t', 'course', 'currently', 'definitely', 'described', 'despite', 'did', 'didn\'t',
        'different', 'do', 'does', 'doesn\'t', 'doing', 'don\'t', 'done', 'down', 'downwards', 'during',
        'each', 'edu', 'eg', 'eight', 'either', 'else', 'elsewhere', 'enough', 'entirely', 'especially',
        'et', 'etc', 'even', 'ever', 'every', 'everybody', 'everyone', 'everything', 'everywhere', 'ex',
        'exactly', 'example', 'except', 'far', 'few', 'fifth', 'first', 'five', 'followed', 'following',
        'follows', 'for', 'former', 'formerly', 'forth', 'four', 'from', 'further', 'furthermore', 'get',
        'gets', 'getting', 'given', 'gives', 'go', 'goes', 'going', 'gone', 'got', 'gotten', 'greetings',
        'had', 'hadn\'t', 'happens', 'hardly', 'has', 'hasn\'t', 'have', 'haven\'t', 'having', 'he',
        'he\'s', 'hello', 'help', 'hence', 'her', 'here', 'here\'s', 'hereafter', 'hereby', 'herein',
        'hereupon', 'hers', 'herself', 'hi', 'him', 'himself', 'his', 'hither', 'hopefully', 'how',
        'howbeit', 'however', 'i\'d', 'i\'ll', 'i\'m', 'i\'ve', 'ie', 'if', 'ignored', 'immediate',
        'in', 'inasmuch', 'inc', 'indeed', 'indicate', 'indicated', 'indicates', 'inner', 'insofar',
        'instead', 'into', 'inward', 'is', 'isn\'t', 'it', 'it\'d', 'it\'ll', 'it\'s', 'its', 'itself',
        'just', 'keep', 'keeps', 'kept', 'know', 'knows', 'known', 'last', 'lately', 'later', 'latter',
        'latterly', 'least', 'less', 'lest', 'let', 'let\'s', 'like', 'liked', 'likely', 'little',
        'look', 'looking', 'looks', 'ltd', 'mainly', 'many', 'may', 'maybe', 'me', 'mean', 'meanwhile',
        'merely', 'might', 'more', 'moreover', 'most', 'mostly', 'much', 'must', 'my', 'myself', 'name',
        'namely', 'nd', 'near', 'nearly', 'necessary', 'need', 'needs', 'neither', 'never', 'nevertheless',
        'new', 'next', 'nine', 'no', 'nobody', 'non', 'none', 'noone', 'nor', 'normally', 'not', 'nothing',
        'novel', 'now', 'nowhere', 'obviously', 'of', 'off', 'often', 'oh', 'ok', 'okay', 'old', 'on', 'once',
        'one', 'ones', 'only', 'onto', 'or', 'other', 'others', 'otherwise', 'ought', 'our', 'ours',
        'ourselves', 'out', 'outside', 'over', 'overall', 'own', 'particular', 'particularly', 'per',
        'perhaps', 'placed', 'please', 'plus', 'possible', 'presumably', 'probably', 'provides', 'que',
        'quite', 'qv', 'rather', 'rd', 're', 'really', 'reasonably', 'regarding', 'regardless', 'regards',
        'relatively', 'respectively', 'right', 'said', 'same', 'saw', 'say', 'saying', 'says', 'second',
        'secondly', 'see', 'seeing', 'seem', 'seemed', 'seeming', 'seems', 'seen', 'self', 'selves',
        'sensible', 'sent', 'serious', 'seriously', 'seven', 'several', 'shall', 'she', 'should', 'shouldn\'t',
        'since', 'six', 'so', 'some', 'somebody', 'somehow', 'someone', 'something', 'sometime', 'sometimes',
        'somewhat', 'somewhere', 'soon', 'sorry', 'specified', 'specify', 'specifying', 'still', 'sub', 'such',
        'sup', 'sure', 't\'s', 'take', 'taken', 'tell', 'tends', 'th', 'than', 'thank', 'thanks', 'thanx',
        'that', 'that\'s', 'thats', 'the', 'their', 'theirs', 'them', 'themselves', 'then', 'thence', 'there',
        'there\'s', 'thereafter', 'thereby', 'therefore', 'therein', 'theres', 'thereupon', 'these', 'they',
        'they\'d', 'they\'ll', 'they\'re', 'they\'ve', 'think', 'third', 'this', 'thorough', 'thoroughly',
        'those', 'though', 'three', 'through', 'throughout', 'thru', 'thus', 'to', 'together', 'too', 'took',
        'toward', 'towards', 'tried', 'tries', 'truly', 'try', 'trying', 'twice', 'two', 'un', 'under',
        'unfortunately', 'unless', 'unlikely', 'until', 'unto', 'up', 'upon', 'us', 'use', 'used',
        'useful', 'uses', 'using', 'usually', 'value', 'various', 'very', 'via', 'viz', 'vs', 'want',
        'wants', 'was', 'wasn\'t', 'way', 'we', 'we\'d', 'we\'ll', 'we\'re', 'we\'ve', 'welcome', 'well',
        'went', 'were', 'weren\'t', 'what', 'what\'s', 'whatever', 'when', 'whence', 'whenever', 'where',
        'where\'s', 'whereafter', 'whereas', 'whereby', 'wherein', 'whereupon', 'wherever', 'whether',
        'which', 'while', 'whither', 'who', 'who\'s', 'whoever', 'whole', 'whom', 'whose', 'why', 'will',
        'willing', 'wish', 'with', 'within', 'without', 'won\'t', 'wonder', 'would', 'would', 'wouldn\'t',
        'yes', 'yet', 'you', 'you\'d', 'you\'ll', 'you\'re', 'you\'ve', 'your', 'yours', 'yourself',
        'yourselves', 'zero', ];

    private function filterInvalidBooleanTerms($searchValue, $minWordLen, $stopWords = null)
    {
        if ($stopWords === null) {
            $stopWords = $this->stop_words;
        }
        $validTerms = [];
        $pendingOp = '';

        foreach ($this->splitWords($searchValue) as $term) {
            /*
             * splitWords() emits a leading boolean operator before a quoted
             * phrase (e.g. '+"Game of Thrones"') as a standalone '+' token.
             * Attach it to the next kept term so dropping an invalid term
             * never leaves a bare operator that fails MySQL syntax parsing.
             */
            if (in_array($term, ['+', '-', '~', '<', '>'], true)) {
                $pendingOp = $term;
                continue;
            } // if

            $unwrapped = trim($term, '()');
            $isPhrase = (strlen($unwrapped) > 1) && ($unwrapped[0] === '"');

            if ($isPhrase) {
                $phraseBody = trim($unwrapped, '"');
                $words = preg_split('/[^\p{L}\p{N}_\']+/u', $phraseBody, -1, PREG_SPLIT_NO_EMPTY);
                if ($words === false) {
                    $words = [];
                } // if
                $hasValidWord = false;
                foreach ($words as $word) {
                    if ((mb_strlen($word, 'UTF-8') >= $minWordLen) && !in_array(strtolower($word), $stopWords, true)) {
                        $hasValidWord = true;
                        break;
                    } // if
                } // foreach

                if ($hasValidWord) {
                    $validTerms[] = $pendingOp.$term;
                } // if
                $pendingOp = '';
                continue;
            } // if

            $termValue = trim($term, "()'\"");
            $termValue = ltrim($termValue, '+-~<>');
            $termValue = rtrim($termValue, '*');
            $words = preg_split('/[\s\']+/', $termValue);
            $hasInvalidWord = false;

            foreach ($words as $word) {
                if ($word !== '' &&
                    ((mb_strlen($word, 'UTF-8') < $minWordLen) || in_array(strtolower($word), $stopWords, true))) {
                    $hasInvalidWord = true;
                    break;
                } // if
            } // foreach

            if (!$hasInvalidWord) {
                $validTerms[] = $pendingOp.$term;
            } // if
            $pendingOp = '';
        } // foreach

        return implode(' ', $validTerms);
    }

    /**
     * The words InnoDB leaves out of its FULLTEXT indexes. Null when they are
     * not known: the query failed, or the server uses a stopword table of its own.
     *
     * @return string[]|null
     */
    private function getInnoDbStopWords(array $serverVars): ?array
    {
        if (!empty($serverVars['innodb_ft_server_stopword_table']) || !empty($serverVars['innodb_ft_user_stopword_table'])) {
            return null;
        } // if

        try {
            return array_column($this->_db->arrayQuery('SELECT value AS stopword FROM information_schema.INNODB_FT_DEFAULT_STOPWORD'), 'stopword');
        } catch (SqlErrorException) {
            return null;
        } // catch
    }

    // getInnoDbStopWords

    /*
     * Only when every term is required, like in '+"Monkey Business" +S02*',
     * searching for the words of a phrase finds the same spots.
     */
    private function isEveryTermRequired(string $searchValue): bool
    {
        // A phrase can contain spaces, so leave only its operator
        $withoutPhrases = preg_replace('/"[^"]*"/', '', $searchValue);
        if (str_contains($withoutPhrases, '@')) {
            return false;
        } // if

        foreach (explode(' ', $withoutPhrases) as $term) {
            if (!str_starts_with($term, '+')) {
                return false;
            } // if
        } // foreach

        return true;
    }

    // isEveryTermRequired

    /**
     * InnoDB is very slow in finding a phrase, but fast in finding all of its
     * words. So search for the words, and return the phrases to be checked on
     * the spots found: '+"Game of Thrones" +S02*' becomes '+Game +Thrones +S02*'
     * and the phrase 'Game of Thrones'.
     *
     * Optional and excluded phrases are kept, because searching for their words
     * would be a different search.
     *
     * @param string[] $stopWords
     *
     * @return array{0: string, 1: string[]} the search value and the phrases to check
     */
    private function splitRequiredPhrases(string $searchValue, int $minWordLen, array $stopWords): array
    {
        $searchValueWithSplitPhrases = $searchValue;
        $phrasesToCheck = [];

        foreach ($this->splitWords($searchValue) as $term) {
            $isPhrase = str_starts_with($term, '"');
            $isRequired = str_contains($searchValue, '+'.$term);
            if (!$isPhrase || !$isRequired) {
                continue;
            } // if

            $phraseWords = preg_split('/'.self::WORD_SEPARATOR.'/u', $term, -1, PREG_SPLIT_NO_EMPTY);

            // A required short word or stopword, like '+of', would find nothing
            $requiredWords = $this->filterInvalidBooleanTerms('+'.implode(' +', $phraseWords), $minWordLen, $stopWords);

            if ((count($phraseWords) > 1) && ($requiredWords !== '')) {
                $searchValueWithSplitPhrases = str_replace('+'.$term, $requiredWords, $searchValueWithSplitPhrases);
                $phrasesToCheck[] = implode(' ', $phraseWords);
            } // if
        } // foreach

        return [$searchValueWithSplitPhrases, $phrasesToCheck];
    }

    // splitRequiredPhrases

    /*
     * Check whether a field contains the words of a phrase next to each other.
     *
     * Example: the phrase 'Monkey Business' and the title 'Monkey.Business-S02'
     *
     *   1. replace the separators in the title by spaces: ' Monkey Business S02 '
     *   2. look for ' Monkey Business ' in it
     *
     * The spaces around both make sure only whole words are found, so this does
     * not find 'Monkey Businessman'.
     *
     * WEIGHT_STRING() makes the comparison follow the collation of the field,
     * like the FULLTEXT index does: 'strasse' finds 'Straße' as well.
     */
    private function createPhraseCheck(string $field, string $phrase): string
    {
        $separator = $this->_db->safe(self::WORD_SEPARATOR);
        $phrase = $this->_db->safe(' '.$phrase.' ');

        // Without COLLATE the phrase gets the collation of the connection, and never matches the field
        return ' LOCATE(
                    WEIGHT_STRING('.$phrase." COLLATE utf8mb4_unicode_ci),
                    WEIGHT_STRING(CONCAT(' ', REGEXP_REPLACE(".$field.', '.$separator.", ' '), ' '))
                 ) > 0";
    }

    // createPhraseCheck

    /*
     * Constructs a query part to match textfields. Abstracted so we can use
     * a database specific FTS engine if one is provided by the DBMS
     */
    public function createTextQuery($searchFields, $additionalFields)
    {
        SpotTiming::start(__CLASS__.'::'.__FUNCTION__);

        /*
         * Initialize some basic values which are used as return values to
         * make sure always return a valid set
         */
        $filterValueSql = [];
        $sortFields = [];
        $addFields = [];
        $booleanValues = [];
        $booleanFields = [];

        /*
         * MySQL/MariaDB fulltext indexes have configurable minimum token
         * lengths and stopwords. Query the server settings so invalid terms
         * can be checked with LIKE, and skip the stopword LIKE fallback when
         * stopwords are disabled on the index.
         */
        $minWordLen = 4;
        $fallbackMinWordLen = null;
        $serverVars = [];
        $serverSettings = $this->_db->arrayQuery("SHOW VARIABLES WHERE variable_name IN ('ft_min_word_len', 'ft_stopword_file', 'innodb_ft_min_token_size', 'innodb_ft_enable_stopword', 'innodb_ft_server_stopword_table', 'innodb_ft_user_stopword_table', 'version')");
        foreach ($serverSettings as $serverSetting) {
            if (isset($serverSetting['Variable_name'])) {
                $serverVars[$serverSetting['Variable_name']] = $serverSetting['Value'];
            } elseif (isset($serverSetting['Value'])) {
                $fallbackMinWordLen = (int) $serverSetting['Value'];
            } // elseif
        } // foreach

        /*
         * The ft_* settings only apply to MyISAM. Since schema 0.71 the spots
         * table is InnoDB, whose FULLTEXT index uses innodb_ft_min_token_size
         * (default 3) and its own, much shorter, stopword list. Reading the
         * MyISAM settings for an InnoDB table sends words the index does not
         * hold (such as 'up' or 'who') to MATCH, which then finds nothing.
         */
        $stopWords = $this->stop_words;
        $stopwordsEnabled = true;
        $spotsEngine = $this->_db->arrayQuery("SELECT engine AS engine FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'spots'");
        $isInnoDb = (!empty($spotsEngine)) && isset($spotsEngine[0]['engine']) && (strcasecmp($spotsEngine[0]['engine'], 'InnoDB') == 0);

        if ($isInnoDb) {
            if (isset($serverVars['innodb_ft_min_token_size'])) {
                $minWordLen = (int) $serverVars['innodb_ft_min_token_size'];
            } elseif ($fallbackMinWordLen !== null) {
                $minWordLen = $fallbackMinWordLen;
            } else {
                $minWordLen = 3;
            } // else

            /*
             * innodb_ft_enable_stopword is used when an index is built, so
             * this is only right when the FULLTEXT indexes were (re)built
             * with the current value.
             */
            $stopwordsEnabled = !isset($serverVars['innodb_ft_enable_stopword'])
                || !in_array(strtoupper($serverVars['innodb_ft_enable_stopword']), ['OFF', '0'], true);
            if ($stopwordsEnabled) {
                // InnoDB's built-in list (INFORMATION_SCHEMA.INNODB_FT_DEFAULT_STOPWORD)
                $stopWords = [
                    'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for',
                    'from', 'how', 'i', 'in', 'is', 'it', 'la', 'of', 'on', 'or', 'that', 'the',
                    'this', 'to', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www',
                ];
            } else {
                $stopWords = [];
            } // else
        } else {
            if (isset($serverVars['ft_min_word_len'])) {
                $minWordLen = (int) $serverVars['ft_min_word_len'];
            } elseif ($fallbackMinWordLen !== null) {
                $minWordLen = $fallbackMinWordLen;
            } // elseif

            /*
             * An empty ft_stopword_file turns MySQL's stopwords off, so
             * words like 'the' are in the index as well and don't need a
             * LIKE. Without that, a title made of stopwords only, such as
             * "Everything Everywhere All at Once", scans every spot.
             */
            if (isset($serverVars['ft_stopword_file']) && ($serverVars['ft_stopword_file'] === '')) {
                $stopWords = [];
            } // if
        } // else

        /*
         * The phrase check needs REGEXP_REPLACE(), which is available in every MariaDB 10
         * version that has InnoDB fulltext indexes. Before MySQL 8.0.17 it returns the
         * title in another character set, so the phrase is never found in it.
         */
        $checkPhrases = $isInnoDb && isset($serverVars['version']) && version_compare($serverVars['version'], '8.0.17', '>=');

        /*
         * Searching for the words of a phrase finds nothing when one of them is
         * a stopword we don't know about, so only do it with the server's own list.
         */
        if ($checkPhrases && $stopwordsEnabled) {
            $serverStopWords = $this->getInnoDbStopWords($serverVars);
            if ($serverStopWords === null) {
                $checkPhrases = false;
            } else {
                $stopWords = $serverStopWords;
            } // else
        } // if

        //var_dump($searchFields);

        foreach ($searchFields as $searchItem) {
            $hasTooShortWords = false;
            $hasLongEnoughWords = false;
            $hasStopWords = false;
            $hasNoStopWords = false;
            $hasSearchOpAsTerm = false;
            $hasPhraseWithOnlyInvalids = false;

            $searchMode = 'match-natural';
            $searchValue = trim($searchItem['value']);
            $field = $searchItem['fieldname'];

            /*
             * Look at each individual word. If it is shorter than $minWordLen, we have to perform
             * a LIKE search as well
             *
             * We do not use splitWords() here, because we need to have the lengths of the
             * individual words not of the phrase search.
             *
             * There is one exception, if a phrase search contains ONLY stop words, we cannot
             * use the FTS at all so we should be aware of that.
             */
            $tempSearchValue = str_replace(['+', '-', '"', '(', ')', 'AND', 'NOT', 'OR'], '', $searchValue);
            $termList = preg_split('/[\s\']+/', $tempSearchValue);
            foreach ($termList as $term) {
                if ((strlen($term) < $minWordLen) && (strlen($term) > 0)) {
                    $hasTooShortWords = true;
                } // if

                if (strlen($term) >= $minWordLen) {
                    $hasLongEnoughWords = true;
                } // if

                /*
                 * If the term is a stopword (things like: the, it, ...) we have to
                 * fallback to a like search as well.
                 */
                if (in_array(strtolower($term), $stopWords) !== false) {
                    $hasStopWords = true;
                } else {
                    $hasNoStopWords = true;
                }// if
            } // foreach

            /*
             * remove any double whitespace because else the MySQL matcher will never
             * find anything
             */
            $searchValue = str_replace('  ', ' ', $searchValue);

            /*
             * MySQL has several types of searches - both boolean and natural matching for
             * FTS is possible.
             *
             * We try some heuristics to select the most appropriate type of search.
             * If a word starts with either an '+' or an '-', we switch to boolean match
             */
            $termList = $this->splitWords($searchValue);
            foreach ($termList as $term) {
                /*
                 * We strip some characters because these are valid, but
                 * can cause the system to not recognize them as operators.
                 *
                 * The string: "(<test)" is such an example -- we only check
                 * the first character so we need to remove the parenthesis.
                 */
                $strippedTerm = trim($term, "()'\"");

                /*
                 * If after stripping the term of these characters, no string
                 * is left, make sure we just abort the matching
                 */
                if (strlen($strippedTerm) < 1) {
                    continue;
                } // if

                /*
                 * + and - are only allowed at the beginning of the search to
                 * enforce it as an search operator. If they are in the
                 * words themselves, we fall back to LIKE. Inside a quoted
                 * phrase MySQL reads them as word separators, so a phrase
                 * like "Spider-Man" can still use the index.
                 */
                if (($term[0] != '"') && ((strpos($strippedTerm, '-') > 0) || (strpos($strippedTerm, '+') > 0) || (strpos($strippedTerm, '/') > 0))) {
                    $hasSearchOpAsTerm = true;
                } // if

                /*
                 * When there are boolean operators in the string, it's an
                 * boolean search
                 */
                if (strlen($strippedTerm[0]) > 0) {
                    if (strpos('+-~<>', $strippedTerm[0]) !== false) {
                        $searchMode = 'match-boolean';
                        $strippedTerm = trim($strippedTerm, '+-');
                    } // if
                }

                if (strlen(substr($strippedTerm, -1)) > 0) {
                    if (strpos('*', substr($strippedTerm, -1)) !== false) {
                        $searchMode = 'match-boolean';
                        $strippedTerm = trim($strippedTerm, '*');
                    } // if
                }

                if (strlen(substr($term, -1)) > 0) {
                    if (strpos('"', substr($term, -1)) !== false) {
                        $searchMode = 'match-boolean';
                    } // if
                }

                /*
                 * We get the complete phrase here, we need to look into
                 * the phrase terms, because if it only contains invalid terms
                 * (eg: only stopwords, only shortwords, or a combination thereof),
                 * we must disable the FTS completely.
                 *
                 */
                if ($term[0] == '"') {
                    $tmpFoundValidTerms = false;

                    /*
                     * Split the phrase into words the way MySQL indexes it:
                     * "X-Men" is the words X and Men, both too short to be in
                     * the index, so it has to be found with LIKE. Punctuated
                     * phrases containing a short word or stopword (such as
                     * "A-Team") also keep the LIKE guard alongside MATCH.
                     */
                    $tmpTermList = preg_split('/[^\p{L}\p{N}_\']+/u', $strippedTerm, -1, PREG_SPLIT_NO_EMPTY);
                    if ($tmpTermList === false) {
                        $tmpTermList = [];
                    } // if
                    foreach ($tmpTermList as $tmpTerm) {
                        $isShort = (mb_strlen($tmpTerm, 'UTF-8') < $minWordLen);
                        $isStopword = in_array(strtolower($tmpTerm), $stopWords, true);
                        if ($isShort) {
                            $hasTooShortWords = true;
                        } // if
                        if ($isStopword) {
                            $hasStopWords = true;
                        } // if
                        if (!$isShort && !$isStopword) {
                            $tmpFoundValidTerms = true;
                        } // if
                    } // foreach

                    if (!$tmpFoundValidTerms) {
                        $hasPhraseWithOnlyInvalids = true;
                    } // if
                } // if
            } // foreach

            // Actually determine the searchmode
            /*
             * Test cases:
             *
             * 		9th Company
             *		Ubuntu 11
             *		Top 40
             *		"Top 40"
             *		South Park
             *		Sex and the city
             *		Rio
             *		"sex and the city 2"
             *		Just Go With It (fallback naar like, enkel stopwoorden of te kort)
             *		"Just Go With It" (fallback naar like, en quotes gestripped)
             *      +"taken 2" +(2012) (fallback naar like, en quotes gestripped - enkel stop woorden maar operators)
             *		+empire +sun
             *		x-art (like search because it contains an -)
             *		50/50 (like search because it contains an /)
             *      Arvo -Lamentate (natural without like)
             *      +"Phantom" +(2013)          <- Shouldn't use a LIKE per se
             *      "The Top"                   <- Should use a LIKE as its only keywords
             *      +"Warehouse 13" +S04        <- Shouldn't use a LIKE per se
             */

            if ($hasPhraseWithOnlyInvalids) {
                $searchMode = 'normal';
            } elseif (($hasTooShortWords || $hasStopWords) && ($hasLongEnoughWords || $hasNoStopWords) && (!$hasSearchOpAsTerm)) {
                if (($hasStopWords && !$hasNoStopWords) || ($hasTooShortWords && !$hasLongEnoughWords)) {
                    $searchMode = 'normal';
                } else {
                    $searchMode = 'both-'.$searchMode;
                } // else
            } elseif ((($hasTooShortWords || $hasStopWords) && (!$hasLongEnoughWords && !$hasNoStopWords)) || $hasSearchOpAsTerm) {
                $searchMode = 'normal';
            } // else

            /*
                        echo 'hasStopWords              : ' . (int) $hasStopWords . '<br>';
                        echo 'hasLongEnoughWords        : ' . (int) $hasLongEnoughWords . '<br>';
                        echo 'hasTooShortWords          : ' . (int) $hasTooShortWords . '<br>';
                        echo 'hasNoStopWords            : ' . (int) $hasNoStopWords . '<br>';
                        echo 'hasSearchOpAsTerm         : ' . (int) $hasSearchOpAsTerm . '<br>';
                        echo 'hasPhraseWithOnlyInvalids : ' . (int) $hasPhraseWithOnlyInvalids . '<br>';
                        echo 'searchmode                : ' . $searchMode . '<br>';
                        die();
            */

            /*
             * Start constructing the query. Sometimes we construct the query
             * both with a LIKE and with a MATCH statement
             */
            $queryPart = [];
            $matchPart = '';
            if (($searchMode == 'normal') || ($searchMode == 'both-match-natural') || ($searchMode == 'both-match-boolean')) {
                $splitted = $this->splitWords($searchValue);
                foreach ($splitted as $splittedTerm) {
                    /*
                     * If the term contains an boolean operator in the beginning,
                     * strip it
                     */
                    $filteredTerm = trim($splittedTerm, '"');
                    $filteredTerm = ltrim($filteredTerm, '+-~<>');
                    $filteredTerm = rtrim($filteredTerm, '*');

                    if (!empty($filteredTerm)) {
                        $filteredTerm = str_replace(' ', '_', $filteredTerm);
                        $filteredTerm = stripslashes($filteredTerm);
                        $filteredTerm = str_replace('"', '', $filteredTerm);
                        $filteredTerm = str_replace('+', '', $filteredTerm);
                        $filteredTerm = str_replace('/', '_', $filteredTerm);
                        $queryPart[] = ' '.$field.' LIKE '.$this->_db->safe('%'.$filteredTerm.'%');
                    } // if
                } // foreach
            } // if

            if (($searchMode == 'match-natural') || ($searchMode == 'both-match-natural')) {
                /* Natural language mode always defaults in MySQL 5.0 en 5.1, but cannot be explicitly defined in MySQL 5.0 */
                $matchPart = ' MATCH('.$field.') AGAINST ('.$this->_db->safe($searchValue).')';
                $queryPart[] = $matchPart;
            } // if

            /*
             * Stopwords and short terms are handled by the LIKE conditions above, not MATCH.
             */
            if (($searchMode == 'match-boolean') || ($searchMode == 'both-match-boolean')) {
                $matchSearchValue = $searchValue;
                if ($hasTooShortWords || $hasStopWords) {
                    $matchSearchValue = $this->filterInvalidBooleanTerms($searchValue, $minWordLen, $stopWords);
                }

                if ($matchSearchValue !== '') {
                    if ($checkPhrases && $this->isEveryTermRequired($matchSearchValue)) {
                        list($matchSearchValue, $phrasesToCheck) = $this->splitRequiredPhrases($matchSearchValue, $minWordLen, $stopWords);
                        foreach ($phrasesToCheck as $phrase) {
                            $queryPart[] = $this->createPhraseCheck($field, $phrase);
                        } // foreach
                    } // if

                    $matchPart = ' MATCH('.$field.') AGAINST ('.$this->_db->safe($matchSearchValue).' IN BOOLEAN MODE)';
                    $queryPart[] = $matchPart;
                    $booleanValues[] = $matchSearchValue;
                    $booleanFields[] = $field;
                } else {
                    $searchMode = 'normal';
                }
            } // if

            /*
             * Add the textqueries with an AND per search term
             */
            $filterValueSql[] = ' ('.implode(' AND ', $queryPart).') ';

            /*
             * We add these extended textqueries as a column to the filterlist
             * and use it as a relevance column. This allows us to sort on
             * relevance
             */
            if ($searchMode != 'normal') {
                /*
                 * if we get multiple textsearches, we sort them per order
                 * in the system
                 */
                $tmpSortCounter = count($additionalFields) + count($addFields);

                $addFields[] = $matchPart.' AS searchrelevancy'.$tmpSortCounter;

                $sortFields[] = ['field' => 'searchrelevancy'.$tmpSortCounter,
                    'direction'          => 'DESC',
                    'autoadded'          => true,
                    'friendlyname'       => null, ];
            }  // if
        } // foreach

        /*
         * The query parser joins the text searches on a field with the operator
         * of the first one, and the newznab API ORs them: a movie's title OR its
         * original title, "Seizoen 1" OR "Season 1" OR "S01*" for a season.
         * MySQL cannot use a FULLTEXT index for an OR of MATCH()es, so it
         * evaluates them for every spot, which takes seconds on a large database.
         *
         * When every branch is a boolean MATCH on the same field, also require
         * one MATCH which holds whenever any of them does: '(branch 1) (branch 2) ...'.
         * The result stays the same, but MySQL can answer it from the index and
         * only has to check the branches for the spots it finds.
         */
        if ((count($filterValueSql) > 1) &&
            isset($searchFields[0]['booloper']) &&
            ($searchFields[0]['booloper'] == 'OR') &&
            (count($booleanValues) == count($filterValueSql)) &&
            (count(array_unique($booleanFields)) === 1) &&
            $this->isBalanced($booleanValues)) {
            $anyBranch = '('.implode(') (', $booleanValues).')';
            $filterValueSql = [' (MATCH('.$booleanFields[0].') AGAINST ('.$this->_db->safe($anyBranch).' IN BOOLEAN MODE)'.
                              ' AND ('.implode(' OR ', $filterValueSql).')) ', ];
        } // if

        SpotTiming::stop(__CLASS__.'::'.__FUNCTION__, [$filterValueSql, $addFields, $sortFields]);

        //var_dump($filterValueSql);
        //var_dump($addFields);
        //var_dump($sortFields);
        //die();

        return ['filterValueSql' => $filterValueSql,
            'additionalTables'   => [],
            'additionalFields'   => $addFields,
            'sortFields'         => $sortFields, ];
    }

    // createTextQuery()

    /*
     * True when every boolean search value has matching double quotes and
     * parentheses, so wrapping each of them in parentheses cannot change how
     * MySQL groups the terms.
     */
    private function isBalanced($values)
    {
        foreach ($values as $value) {
            if ((substr_count($value, '"') % 2) != 0) {
                return false;
            } // if

            // parentheses inside a quoted phrase are just text
            $unquoted = preg_replace('/"[^"]*"/', '', $value);
            $depth = 0;
            $len = strlen($unquoted);
            for ($i = 0; $i < $len; $i++) {
                if ($unquoted[$i] == '(') {
                    $depth++;
                } elseif (($unquoted[$i] == ')') && (--$depth < 0)) {
                    return false;
                } // elseif
            } // for

            if ($depth != 0) {
                return false;
            } // if
        } // foreach

        return true;
    }

    // isBalanced()
} // dbfts_mysql

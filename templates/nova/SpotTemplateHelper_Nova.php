<?php

class SpotTemplateHelper_Nova extends SpotTemplateHelper
{
    public function getThemeName()
    {
        return 'nova';
    }

    // getThemeName

    public function getTemplatePreferences()
    {
        return ['nova' => []];
    }

    // getTemplatePreferences

    // The core icons plus nova's own, with the dated ones at the end
    public function getFilterIcons()
    {
        $core = parent::getFilterIcons();
        $old = ['divx', 'wmv', 'mpg', 'vista', 'ipod', 'pda', 'nintendo_ds', 'nintendo_wii'];

        $icons = [];
        foreach (array_diff_key($core, array_flip($old)) as $icon => $desc) {
            $icons[$icon] = $desc;
            if ($icon === 'female') {
                $icons['male'] = _('Erotica (men)');
                $icons['couple'] = _('Erotica (couple)');
            } // if
        } // foreach

        $icons += [
            'uhd'         => _('4K / UHD'),
            'documentary' => _('Documentary'),
            'kids'        => _('Kids'),
            'anime'       => _('Anime'),
            'sport'       => _('Sport'),
            'concert'     => _('Concert'),
            'audiobook'   => _('Audiobook'),
            'comics'      => _('Comics'),
            'podcast'     => _('Podcast'),
            'package'     => _('Software'),
            'android'     => _('Android'),
            'globe'       => _('Language'),
            'star'        => _('Favourite'),
        ];

        return $icons + array_intersect_key($core, array_flip($old));
    }

    // getFilterIcons

    /*
     * A theme built on Nova can fix the look to one style of its own: the page
     * then always gets that data-style and the style picker is left out.
     * Empty means the user picks one of the Nova styles.
     */
    public function getLockedStyle()
    {
        return '';
    }

    // getLockedStyle

    /*
     * Attributes for the <html> tag of a page
     */
    public function getHtmlStyleAttributes()
    {
        $style = $this->getLockedStyle();
        if ($style === '') {
            return '';
        } // if

        return ' data-style="'.htmlspecialchars($style, ENT_QUOTES, 'UTF-8').'" data-style-locked="1"';
    }

    // getHtmlStyleAttributes

    // Not bundled: older statics pages break the inline (data:) images in it
    public function getThemeHeaderCssFiles()
    {
        return [$this->getThemeAssetPath('css/nova.css').'?v='.(int) @filemtime(__DIR__.'/css/nova.css')];
    }

    // getThemeHeaderCssFiles

    public function getThemeHeaderJsFiles()
    {
        // Not bundled by the statics page, so add the file date: browsers fetch an update
        return array_map(function ($file) {
            return $this->getThemeAssetPath('js/'.$file).'?v='.(int) @filemtime(__DIR__.'/js/'.$file);
        }, ['theme-toggle.js', 'back-fix.js', 'open-spot-fix.js', 'infinite.js']);
    }

    // getThemeHeaderJsFiles

    // Markers after a spot title, the same in cards and table: moderated, spam reports, stars
    public function spotModeratedMarker(array $spot)
    {
        return $this->isModerated($spot) ? '<span class="markSpot" title="'._('This spot is moderated').'">!</span>' : '';
    }

    // spotModeratedMarker

    public function spotSpamMarker(array $spot, $show, $minimum)
    {
        $count = (int) $spot['reportcount'];
        if (!$show || $count <= 0 || $count < $minimum) {
            return '';
        } // if
        $class = $count >= 6 ? ' red' : ($count >= 4 ? ' darkorange' : ($count >= 2 ? ' orange' : ' grey'));

        return '<span class="reportedSpam'.$class.'" title="'.sprintf(ngettext('There is %d spamreport found for this spot', 'There are %d spamreports found for this spot', $count), $count).'"><span>'.$count.'</span></span>';
    }

    // spotSpamMarker

    public function spotRatingMarker(array $spot)
    {
        if ($spot['rating'] <= 0) {
            return '';
        } // if

        return '<span class="rating" title="'.sprintf(ngettext('This spot has %d star', 'This spot has %d stars', $spot['rating']), $spot['rating']).'"><span style="width:'.$spot['rating'] * 10 .'%;"></span></span>';
    }

    // spotRatingMarker

    // A value as a JavaScript string inside a double-quoted HTML attribute (onclick="...")
    public function jsString($value)
    {
        $json = json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);

        return htmlspecialchars($json, ENT_QUOTES, 'UTF-8');
    }

    // jsString

    // The id comes from Usenet and ends up in an onclick
    public function makeSabnzbdUrl($spot)
    {
        $spot['messageid'] = urlencode($spot['messageid']);

        return parent::makeSabnzbdUrl($spot);
    }

    // makeSabnzbdUrl

    // The avatar is a raw Usenet header: keep only base64
    public function makeCommenterImageUrl($fullComment)
    {
        if (!empty($fullComment['user-avatar'])) {
            $fullComment['user-avatar'] = preg_replace('~[^A-Za-z0-9+/=]~', '', $fullComment['user-avatar']);
        } // if

        return parent::makeCommenterImageUrl($fullComment);
    }

    // makeCommenterImageUrl

    // Nested BBCode can break out of the attributes the parser writes, so check its HTML
    public function formatContent($tmp)
    {
        return $this->sanitizeHtml(parent::formatContent($tmp));
    }

    // formatContent

    /*
     * Keeps only the tags and attributes the BBCode parser makes; the text of other tags stays
     */
    private function sanitizeHtml($html)
    {
        if (strpos(str_replace(['<br>', '<br />'], '', $html), '<') === false) {
            return $html;
        } // if

        $doc = new DOMDocument();
        // <pre> keeps the whitespace; entities, as libxml does not assume UTF-8
        $doc->loadHTML(
            '<html><body><pre>.'.mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8').'</pre></body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        $body = $doc->getElementsByTagName('body')->item(0);

        return ($body === null) ? htmlspecialchars($html, ENT_QUOTES, 'UTF-8') : substr($this->sanitizeNodes($body), 1);
    }

    // sanitizeHtml

    private function sanitizeNodes(DOMNode $parent)
    {
        $esc = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };

        $html = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $html .= htmlspecialchars($node->data, ENT_COMPAT, 'UTF-8');
            } // if
            if (!($node instanceof DOMElement)) {
                continue;
            } // if

            $inner = $this->sanitizeNodes($node);
            $tag = strtolower($node->nodeName);
            switch ($tag) {
                case 'br':
                    $html .= $node->hasAttribute('clear') ? '<br clear="all">' : '<br />';
                    break;
                case 'b': case 'i': case 'u': case 'strong': case 'blockquote':
                    $html .= '<'.$tag.'>'.$inner.'</'.$tag.'>';
                    break;
                case 'font':
                    $html .= '<font color="'.$esc($node->getAttribute('color')).'">'.$inner.'</font>';
                    break;
                case 'span':
                    $name = $esc($node->getAttribute('title'));
                    $html .= ($node->getAttribute('class') === 'smiley')
                        ? '<span class="smiley" role="img" aria-label="'.$name.'" title="'.$name.'">'.$inner.'</span>' : $inner;
                    break;
                case 'a':
                    $href = $node->getAttribute('href');
                    $title = $node->hasAttribute('title') ? ' title="'.$esc($node->getAttribute('title')).'"' : '';
                    $html .= $this->isSafeLink($href) ? '<a href="'.$esc($href).'"'.$title.'>'.$inner.'</a>' : $inner;
                    break;
                case 'img':
                    if (preg_match('~^https?://~i', $node->getAttribute('src'))) {
                        $html .= '<img class="img_box" src="'.$esc($node->getAttribute('src')).'" />';
                    } // if
                    break;
                case 'iframe':
                    if (preg_match('~^https://www\.youtube\.com/embed/([\w-]+)$~D', $node->getAttribute('src'), $match)) {
                        $html .= '<div style="max-width: 480px; clear: left"><div style="position: relative; height:0px; padding-bottom: 75%">'
                            .'<iframe style="position: absolute; top: 0px; left:0px; width: 100%; height: 100%" src="https://www.youtube.com/embed/'.$match[1].'" frameborder="0" allowfullscreen></iframe></div></div>';
                    } // if
                    break;
                default:
                    $html .= $inner;
            } // switch
        } // foreach

        return $html;
    }

    // sanitizeNodes

    // No javascript: and the like; browsers ignore whitespace and control characters in a scheme
    private function isSafeLink($href)
    {
        $href = preg_replace('/[\x00-\x20]+/', '', $href);

        return !preg_match('~^([^/?#]*?):~', $href, $match)
            || in_array(strtolower($match[1]), ['http', 'https', 'ftp', 'news', 'nntp', 'magnet', 'mailto', 'link'], true);
    }

    // isSafeLink

    // Decimal and thousands separator for the user's language
    public function getNumberSeparators()
    {
        $lang = isset($this->_currentSession['user']['prefs']['user_language']) ? $this->_currentSession['user']['prefs']['user_language'] : 'en_US';
        switch ($lang) {
            case 'nl_NL':
            case 'de_DE':
            case 'tr_TR': return [',', '.'];
            case 'fr_FR': return [',', "\u{202F}"];
            default: return ['.', ','];
        } // switch
    }

    // getNumberSeparators

    // What to look up on TMDB for a spot (its IMDb/TMDB link, else its title for movies and series),
    // when the user has a TMDB token and wants the card
    public function getTmdbReference(array $spot)
    {
        $prefs = $this->_currentSession['user']['prefs'];
        if (trim((string) ($prefs['tmdb_api_key'] ?? '')) === '' || !($prefs['show_tmdb_card'] ?? true)) {
            return null;
        }

        return Services_MediaInformation_TmdbCard::findReference($spot['website'] ?? '', $spot['description'] ?? '')
            ?? Services_MediaInformation_TmdbCard::titleReference($spot['title'] ?? '', $spot['category'] ?? -1, $spot['subcatz'] ?? '');
    }

    // getTmdbReference

    public function getTmdbCard($ref)
    {
        $prefs = $this->_currentSession['user']['prefs'];
        $svc = new Services_MediaInformation_TmdbCard($this->_daoFactory->getCacheDao());

        return $svc->getCard($ref, $prefs['tmdb_api_key'] ?? '', str_replace('_', '-', $prefs['user_language'] ?? 'en_US'));
    }

    // getTmdbCard

    // The user's language for <html lang>, e.g. nl_NL -> nl-NL
    public function getHtmlLang()
    {
        $lang = isset($this->_currentSession['user']['prefs']['user_language']) ? $this->_currentSession['user']['prefs']['user_language'] : 'en_US';

        return preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $lang) ? str_replace('_', '-', $lang) : 'en';
    }

    // getHtmlLang

    // Link to the current search without filter value $skip (an index in filterValueList)
    public function getSearchUrlWithoutValue($skip)
    {
        $url = '?page=index'.$this->convertUnfilteredToQueryParams().$this->convertTreeFilterToQueryParams();
        foreach ($this->_params['parsedsearch']['filterValueList'] as $i => $value) {
            if ($i !== $skip) {
                $url .= '&amp;search[value][]='.urlencode($value['fieldname']).':'.urlencode($value['operator']).':'
                    .htmlspecialchars(urlencode($value['value']), ENT_QUOTES, 'utf-8');
            } // if
        } // foreach

        return $url;
    }

    // getSearchUrlWithoutValue

    public function isWatchlistView()
    {
        foreach ($this->_params['parsedsearch']['filterValueList'] ?? [] as $value) {
            if (strtolower($value['fieldname']) == 'watch') {
                return true;
            } // if
        } // foreach

        return false;
    }

    // isWatchlistView

    // The Spotnet smiley codes, shown as text emoji in nova
    public function getSmileyEmoji()
    {
        $emoji = [
            'biggrin'      => '😁',
            'bloos'        => '😊',
            'buigen'       => '🙇',
            'censored'     => '🤐',
            'clown'        => '🤡',
            'confused'     => '😕',
            'cool'         => '😎',
            'exactly'      => '💯',
            'frown'        => '😠',
            'grijns'       => '😀',
            'heh'          => '😅',
            'huh'          => '🤨',
            'klappen'      => '🙌',
            'knipoog'      => '😉',
            'kwijl'        => '🤤',
            'lollig'       => '😆',
            'maf'          => '😝',
            'ogen'         => '😳',
            'oops'         => '😬',
            'pijl'         => '➡️',
            'redface'      => '😱',
            'respekt'      => '🙏',
            'schater'      => '🤣',
            'shiny'        => '😄',
            'sleephappy'   => '😴',
            'smile'        => '🙂',
            'uitroepteken' => '❗',
            'vlag'         => '🏳️',
            'vraagteken'   => '❓',
            'wink'         => '😜',
        ];

        // Only the codes core knows, in its order
        $list = [];
        foreach ($this->getThemeSmileyNames() as $name) {
            if (isset($emoji[$name])) {
                $list[$name] = $emoji[$name];
            } // if
        } // foreach

        return $list;
    }

    // getSmileyEmoji

    public function getSmileyRenderList()
    {
        $list = [];
        foreach ($this->getSmileyEmoji() as $name => $emoji) {
            $list[$name] = ['emoji' => $emoji];
        } // foreach

        return $list;
    }

    // getSmileyRenderList

    public function formatNumber($number, $decimals = 0)
    {
        list($dec, $thousands) = $this->getNumberSeparators();

        return number_format((float) $number, $decimals, $dec, $thousands);
    }

    // formatNumber

    // Same rounding as the base helper (whole bytes/KB, 2 decimals above), in the user's number style
    public function format_size($size)
    {
        $sizes = [' Bytes', ' KB', ' MB', ' GB', ' TB', ' PB', ' EB', ' ZB', ' YB'];
        if ($size == 0) {
            return 'n/a';
        } // if

        $i = (int) floor(log($size, 1024));
        $value = round($size / pow(1024, $i), $i > 1 ? 2 : 0);
        $fraction = strpos((string) $value, '.');
        $decimals = ($fraction === false) ? 0 : strlen((string) $value) - $fraction - 1;

        return $this->formatNumber($value, $decimals).$sizes[$i];
    }

    // format_size

    /*
     * Statistics as data (labels + values per graph) so the page can draw its own
     * charts in the theme colours instead of showing the server-rendered images
     */
    public function getStatisticsChartData($limit)
    {
        $svcPrv_Stats = $this->statisticsProvider();

        $charts = [];
        foreach (array_keys($svcPrv_Stats->getValidStatisticsGraphs()) as $graph) {
            $data = $svcPrv_Stats->getChartData($graph, $limit);
            if ($data !== null) {
                $charts[$graph] = $data;
            } // if
        } // foreach

        return $charts;
    }

    // getStatisticsChartData

    // Spots over time in the period, optionally for one head category
    public function getStatisticsTimeline($limit, $category = null)
    {
        return $this->statisticsProvider()->getTimelineData($limit, $category);
    }

    // Per subcategory type (type, format, genre, ...) the counts within a head category
    public function getStatisticsBreakdown($limit, $category)
    {
        $svcPrv_Stats = $this->statisticsProvider();

        $charts = [];
        foreach ($svcPrv_Stats->getSubcatTypes($category) as $subcatType) {
            $data = $svcPrv_Stats->getSubcatChartData($limit, $category, $subcatType);
            if (!empty($data['values'])) {
                $charts[$subcatType] = $data;
            } // if
        } // foreach

        return $charts;
    }

    // A preset period or a date range 'YYYYMMDD-YYYYMMDD'
    public function isValidStatisticsLimit($limit)
    {
        return $this->statisticsProvider()->isValidLimit($limit);
    }

    public function isStatisticsRange($limit)
    {
        return $this->statisticsProvider()->isRange($limit);
    }

    /*
     * Splits a filter's conditions ('field:operator:booloper:value', URL-decoded) for the
     * filter editor: text searches, the age limit, and the rest (kept as they are)
     */
    public function splitFilterValues(array $values)
    {
        $parts = ['text' => [], 'age' => '', 'other' => []];

        foreach ($values as $value) {
            if (($value === '') || ($value === 'NULL')) {
                continue;
            } // if

            $tmp = explode(':', $value);
            if (count($tmp) < 3) {
                $tmp = [$tmp[0], '=', isset($tmp[1]) ? $tmp[1] : ''];
            } // if
            if (count($tmp) < 4) {
                $tmp = [$tmp[0], $tmp[1], 'DEF', $tmp[2]];
            } // if
            $condition = ['fieldname' => $tmp[0], 'operator' => $tmp[1], 'booloper' => $tmp[2], 'value' => implode(':', array_slice($tmp, 3))];

            $field = strtolower($condition['fieldname']);
            if (in_array($field, ['title', 'titel', 'poster', 'tag', 'spotterid']) && ($condition['operator'] == '=')) {
                $condition['fieldname'] = ($field == 'titel') ? 'Title' : $condition['fieldname'];
                $parts['text'][] = $condition;
            } elseif (($field == 'date') && ($condition['operator'] == '>') && ($parts['age'] === '') && in_array($condition['value'], $this->getFilterAgeLimits(), true)) {
                $parts['age'] = $condition['value'];
            } else {
                $parts['other'][] = ['raw' => $value, 'label' => $this->describeFilterValue($condition)];
            } // else
        } // foreach

        return $parts;
    }

    // splitFilterValues

    public function getFilterAgeLimits()
    {
        return ['-1 day', '-3 days', '-1 week', '-2 weeks', '-1 month', '-3 months', '-6 months', '-1 year'];
    }

    // A readable line for a condition the editor can't change
    private function describeFilterValue(array $condition)
    {
        $field = strtolower($condition['fieldname']);
        $value = $condition['value'];
        $labels = [
            'filesize'            => _('Size'),
            'reportcount'         => _('Number of reports'),
            'date'                => _('Date'),
            'stamp'               => _('Date'),
            'commentcount'        => _('Comments'),
            'new'                 => _('New'),
            'downloaded'          => _('Downloaded'),
            'watch'               => _('Watchlist'),
            'seen'                => _('Seen'),
            'mypostedspots'       => _('My spots'),
            'whitelistedspotters' => _('Whitelisted spotters'),
            'moderated'           => _('Moderated'),
        ];

        if (($field == 'filesize') && is_numeric($value)) {
            $value = $this->format_size($value);
        } // if

        return trim((isset($labels[$field]) ? $labels[$field] : $condition['fieldname']).' '.$condition['operator'].' '.$value);
    }

    // describeFilterValue

    // Highest spot id: the retrieve status counts the spots added after it
    public function getNewestSpotId()
    {
        return (int) $this->_daoFactory->getConnection()->singleQuery('SELECT MAX(id) FROM spots');
    }

    // Oldest and newest spot, as timestamps
    public function getStatisticsSpan()
    {
        $spotDao = $this->_daoFactory->getSpotDao();

        return [(int) $spotDao->getOldestSpotTimestamp(), (int) $spotDao->getNewestSpotTimestamp()];
    }

    private function statisticsProvider()
    {
        if (!isset($this->_statsProvider)) {
            $this->_statsProvider = new Services_Providers_Statistics(
                $this->_daoFactory->getSpotDao(),
                $this->_daoFactory->getCacheDao($this->_settings->get('cache_path')),
                $this->getLastSpotUpdates()
            );
        } // if

        return $this->_statsProvider;
    }

    private $_statsProvider;

    /*
     * Nova brings its own complete stylesheet, so the base theme's style.css is
     * left out; only the third-party widget styles and the icon sprite remain.
     */
    public function getStaticFiles($type)
    {
        if ($type !== 'css') {
            return parent::getStaticFiles($type);
        } // if

        return [
            'js/dynatree/skin-vista/ui.dynatree.css',
            $this->getThemeAssetPath('css/jquery-ui-1.8.23.custom.css'),
            $this->getThemeAssetPath('css/spoticons.css'),
            $this->getThemeAssetPath('css/tipTip.css'),
        ];
    }

    // getStaticFiles

    protected function getThemePostingJsFile()
    {
        return $this->getThemeAssetPath('js/novapost.js');
    }

    // getThemePostingJsFile

    protected function getThemeExtraStaticFiles($type)
    {
        return ($type === 'js') ? [$this->getThemeAssetPath('js/filtereditor.js')] : [];
    }

    // getThemeExtraStaticFiles
}

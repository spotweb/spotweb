<?php

class Services_Providers_Statistics
{
    private $_oldestSpotAge = null;
    private $_nntpUpdate;
    private $_spotDao;
    private $_cacheDao;
    private $_svcImageChart;
    private $_svcImageError;

    /*
     * Constructor
     *
     * nntpUpdate is the last time an update of spots has occured
     */
    public function __construct(Dao_Spot $spotDao, Dao_Cache $cacheDao, $nntpUpdate)
    {
        $this->_spotDao = $spotDao;
        $this->_cacheDao = $cacheDao;
        $this->_nntpUpdate = $nntpUpdate;

        $this->_svcImageChart = new Services_Image_Chart();
        $this->_svcImageError = new Services_Image_Error();

        $this->getOldestSpotAge();
    }

    // ctor

    /*
     * Create all statistics available
     */
    public function createAllStatistics()
    {
        foreach ($this->getValidStatisticsLimits() as $limitValue => $limitName) {
            // Reset timelimit
            set_time_limit(120);

            foreach ($this->getValidStatisticsGraphs() as $graphValue => $graphName) {
                $this->renderStatImage($graphValue, $limitValue);
            } // foreach graph

            // Only the overview timeline; category drill-downs are computed on first view
            set_time_limit(120);
            $this->getTimelineData($limitValue);
        } // foreach limit
    }

    // createAllStatistics

    /*
     * Returns an chart depending on who asks
     */
    public function renderStatImage($statType, $dateLimit)
    {
        $graphs = $this->getValidStatisticsGraphs();
        $limits = $this->getValidStatisticsLimits();

        /*
         * Requested invalid graphic settings, create an error image
         */
        if ((!isset($graphs[$statType])) || (!isset($limits[$dateLimit]))) {
            return $this->_svcImageError->createErrorImage(400);
        } // if

        switch ($statType) {
            case 'spotsperhour': $data = $this->createStatsPerHour($dateLimit);
                break;
            case 'spotsperweekday': $data = $this->createStatsPerWeekday($dateLimit);
                break;
            case 'spotspermonth': $data = $this->createStatsPerMonth($dateLimit);
                break;
            case 'spotspercategory': $data = $this->createStatsPerCategory($dateLimit);
                break;
        } // switch

        $data['ttl'] = (24 * 60 * 60);

        return $data;
    }

    // renderStatImage

    /*
     * Create a graphic for Spots Per Hour statistics
     */
    private function createStatsPerHour($dateLimit)
    {
        $title = $this->makeTitle('spotsperhour', $dateLimit);
        $prepData = $this->getStatisticsData('spotsperhour', $dateLimit);
        $legend = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23'];

        return $this->_svcImageChart->renderChart('bar', $title, $prepData, $legend);
    }

    // createSpotsPerHour

    /*
     * Create a graphic for spots per weekday statistics
     */
    private function createStatsPerWeekday($dateLimit)
    {
        $title = $this->makeTitle('spotsperweekday', $dateLimit);
        $prepData = $this->getStatisticsData('spotsperweekday', $dateLimit);
        $legend = [_('Monday'), _('Tuesday'), _('Wednesday'), _('Thursday'), _('Friday'), _('Saturday'), _('Sunday')];

        return $this->_svcImageChart->renderChart('bar', $title, $prepData, $legend);
    }

    // createStatsPerWeekday

    /*
     * Create a graphic for spots per month statistics
     */
    private function createStatsPerMonth($dateLimit)
    {
        $title = $this->makeTitle('spotspermonth', $dateLimit);
        $prepData = $this->getStatisticsData('spotspermonth', $dateLimit);
        $legend = [_('January'), _('February'), _('March'), _('April'), _('May'), _('June'), _('July'), _('August'), _('September'), _('October'), _('November'), _('December')];

        return $this->_svcImageChart->renderChart('bar', $title, $prepData, $legend);
    }

    // createStatsPerMonth

    /*
     * Create a graphic for spots per category statistics
     */
    private function createStatsPerCategory($dateLimit)
    {
        $title = $this->makeTitle('spotspercategory', $dateLimit);
        $prepData = $this->getStatisticsData('spotspercategory', $dateLimit);
        $legend = [_(SpotCategories::HeadCat2Desc(0)), _(SpotCategories::HeadCat2Desc(1)), _(SpotCategories::HeadCat2Desc(2)), _(SpotCategories::HeadCat2Desc(3))];

        return $this->_svcImageChart->renderChart('3Dpie', $title, $prepData, $legend);
    }

    // createStatsPerCategory

    /*
     * Returns a title to be used in the graphs
     */
    private function makeTitle($statType, $dateLimit)
    {
        $graphs = $this->getValidStatisticsGraphs();
        $limits = $this->getValidStatisticsLimits();

        $title = $graphs[$statType];
        if (!empty($limit)) {
            $title .= ' ('.$limits[$dateLimit].')';
        } // if

        return $title;
    }

    // makeTitle

    /*
     * Returns a list of valid statistics
     */
    public function getValidStatisticsGraphs()
    {
        $graphs = [];
        $graphs['spotspercategory'] = _('Spots per category');
        $graphs['spotsperhour'] = _('Spots per hour');
        $graphs['spotsperweekday'] = _('Spots per weekday');

        if ($this->_oldestSpotAge > 31) {
            $graphs['spotspermonth'] = _('Spots per month');
        } // if

        return $graphs;
    }

    // getValidStatisticsGraphs

    /*
     * Returns a list of statistics
     */
    public function getValidStatisticsLimits()
    {
        $limits = [];
        if ($this->_oldestSpotAge > 365) {
            $limits[''] = _('Everything');
        } // if

        if ($this->_oldestSpotAge > 5 * 365 + 31) {
            $limits['5years'] = _('last 5 years');
        } // if

        if ($this->_oldestSpotAge > 31) {
            $limits['year'] = _('last year');
        } // if

        if ($this->_oldestSpotAge > 7) {
            $limits['month'] = _('last month');
        } // if

        if ($this->_oldestSpotAge > 1) {
            $limits['week'] = _('last week');
        } // if

        $limits['day'] = _('last 24 hours');

        return $limits;
    }

    // getValidStatisticsLimits

    /*
     * Graph data as labels and values, for templates that draw their own charts.
     * Weekdays start on Monday (the database returns 0 = Sunday).
     */
    public function getChartData($statType, $dateLimit)
    {
        $graphs = $this->getValidStatisticsGraphs();
        $limits = $this->getValidStatisticsLimits();
        if ((!isset($graphs[$statType])) || (!$this->isValidLimit($dateLimit))) {
            return null;
        } // if

        $data = $this->getStatisticsData($statType, $dateLimit);
        switch ($statType) {
            case 'spotsperhour':
                $keys = range(0, 23);
                $labels = array_map('strval', $keys);
                break;
            case 'spotsperweekday':
                $keys = [1, 2, 3, 4, 5, 6, 0];
                $labels = [_('Monday'), _('Tuesday'), _('Wednesday'), _('Thursday'), _('Friday'), _('Saturday'), _('Sunday')];
                break;
            case 'spotspermonth':
                $keys = range(1, 12);
                $labels = [_('January'), _('February'), _('March'), _('April'), _('May'), _('June'), _('July'), _('August'), _('September'), _('October'), _('November'), _('December')];
                break;
            case 'spotspercategory':
                $keys = range(0, 3);
                $labels = array_map(function ($cat) { return _(SpotCategories::HeadCat2Desc($cat)); }, $keys);
                break;
            default:
                return null;
        } // switch

        $values = [];
        foreach ($keys as $key) {
            $values[] = isset($data[$key]) ? (float) $data[$key] : 0;
        } // foreach

        return ['title' => $graphs[$statType], 'labels' => $labels, 'values' => $values];
    }

    // getChartData

    /*
     * Spot counts over the period, per hour, day, month or year depending on its length
     */
    public function getTimelineData($dateLimit, $category = null)
    {
        if ((!$this->isValidLimit($dateLimit)) || (($category !== null) && (!isset(SpotCategories::$_head_categories[$category])))) {
            return null;
        } // if

        list($start, $end) = $this->timelineBounds($dateLimit);
        $unit = $this->timelineUnit($dateLimit, $end - $start);
        $slotSeconds = ($unit === 'hour') ? 3600 : 86400;
        $timezone = new DateTimeZone(date_default_timezone_get());
        $segments = $this->timelineOffsetSegments($timezone, $start, $end);

        // Counts per hour or day, keyed by their local date; rolled up to months or years here
        $rows = $this->cachedStats(
            'timeline.v2.'.$slotSeconds.'.'.sha1($timezone->getName()).'.'.$category.'.'.$dateLimit,
            function () use ($dateLimit, $slotSeconds, $category, $segments) {
                $counts = [];
                foreach ($segments as $segment) {
                    list($from, $to, $offset) = $segment;
                    foreach ($this->_spotDao->getSpotCountOverTime($dateLimit, $slotSeconds, $offset, $category, $from, $to) as $row) {
                        $slot = (int) $row['data'];
                        $counts[$slot] = (isset($counts[$slot]) ? $counts[$slot] : 0) + $row['amount'];
                    } // foreach
                } // foreach

                $data = [];
                foreach ($counts as $slot => $amount) {
                    $data[] = ['data' => $slot, 'amount' => $amount];
                } // foreach

                return $data;
            },
            !$this->isRange($dateLimit)
        );

        $formats = ['hour' => 'YmdH', 'day' => 'Ymd', 'month' => 'Ym', 'year' => 'Y'];
        $counts = [];
        foreach ($rows as $slot => $amount) {
            $key = gmdate($formats[$unit], (int) $slot * $slotSeconds);
            $counts[$key] = (isset($counts[$key]) ? $counts[$key] : 0) + $amount;
        } // foreach

        // Walk every slot of the period in the configured timezone
        $cursor = new DateTime('@'.$start);
        $cursor->setTimezone($timezone);
        $timelineEnd = new DateTime('@'.$end);
        $timelineEnd->setTimezone($timezone);
        switch ($unit) {
            case 'hour': $cursor->setTime((int) $cursor->format('H'), 0);
                $step = 'PT1H';
                break;
            case 'day': $cursor->setTime(0, 0);
                $step = 'P1D';
                break;
            case 'month': $cursor->setDate((int) $cursor->format('Y'), (int) $cursor->format('m'), 1)->setTime(0, 0);
                $step = 'P1M';
                break;
            default: $cursor->setDate((int) $cursor->format('Y'), 1, 1)->setTime(0, 0);
                $step = 'P1Y';
        } // switch

        $months = [_('January'), _('February'), _('March'), _('April'), _('May'), _('June'), _('July'), _('August'), _('September'), _('October'), _('November'), _('December')];
        $labels = [];
        $short = [];
        $values = [];
        $seen = [];
        while ($cursor <= $timelineEnd) {
            $key = $cursor->format($formats[$unit]);
            if (($unit !== 'hour') || (!isset($seen[$key]))) {
                $month = mb_substr($months[(int) $cursor->format('n') - 1], 0, 3);
                switch ($unit) {
                    case 'hour': $labels[] = $cursor->format('j').' '.$month.' '.$cursor->format('H').':00';
                        $short[] = $cursor->format('H');
                        break;
                    case 'day': $labels[] = $cursor->format('j').' '.$month.' '.$cursor->format('Y');
                        $short[] = ($cursor->format('j') == 1) ? $month : $cursor->format('j');
                        break;
                    case 'month': $labels[] = $month.' '.$cursor->format('Y');
                        $short[] = ($cursor->format('n') == 1) ? $cursor->format('Y') : $month;
                        break;
                    default: $labels[] = $cursor->format('Y');
                        $short[] = $cursor->format('Y');
                } // switch
                $values[] = isset($counts[$key]) ? (float) $counts[$key] : 0;
                $seen[$key] = true;
            } // if
            $cursor->add(new DateInterval($step));
        } // while

        $titles = ['hour' => _('Spots per hour'), 'day' => _('Spots per day'), 'month' => _('Spots per month'), 'year' => _('Spots per year')];

        return ['title' => $titles[$unit], 'unit' => $unit, 'labels' => $labels, 'short' => $short, 'values' => $values];
    }

    // getTimelineData

    private function timelineOffsetSegments(DateTimeZone $timezone, $start, $end)
    {
        $end++;
        $transitions = $timezone->getTransitions($start, $end);
        if (($transitions === false) || empty($transitions)) {
            $date = new DateTime('@'.$start);

            return [[$start, $end, $timezone->getOffset($date)]];
        } // if

        $segments = [];
        $segmentStart = $start;
        $offset = $transitions[0]['offset'];
        foreach (array_slice($transitions, 1) as $transition) {
            if ($transition['ts'] > $segmentStart) {
                $segments[] = [$segmentStart, $transition['ts'], $offset];
            } // if
            $segmentStart = $transition['ts'];
            $offset = $transition['offset'];
        } // foreach
        if ($segmentStart < $end) {
            $segments[] = [$segmentStart, $end, $offset];
        } // if

        return $segments;
    }

    // timelineOffsetSegments

    private function timelineUnit($dateLimit, $span)
    {
        switch ($dateLimit) {
            case 'day': return 'hour';
            case 'week':
            case 'month': return 'day';
            case 'year':
            case '5years': return 'month';
        } // switch

        // Everything or a range: by its length
        $days = $span / 86400;
        if ($days <= 2) {
            return 'hour';
        } elseif ($days <= 92) {
            return 'day';
        } elseif ($days <= 3 * 365) {
            return 'month';
        } // if

        return 'year';
    }

    // First and last moment of the timeline: everything runs from the oldest to the newest spot
    private function timelineBounds($dateLimit)
    {
        $period = $this->_spotDao->statsPeriod($dateLimit);
        if ($period === null) {
            $start = (int) $this->_spotDao->getOldestSpotTimestamp() ?: time();

            return [$start, max((int) $this->_spotDao->getNewestSpotTimestamp(), $start)];
        } // if

        $end = ($period[1] === null) ? time() : min($period[1] - 1, time());

        return [$period[0] + 1, max($end, $period[0] + 1)];
    }

    // A preset period or a date range 'YYYYMMDD-YYYYMMDD'
    public function isValidLimit($dateLimit)
    {
        return isset($this->getValidStatisticsLimits()[$dateLimit]) || $this->isRange($dateLimit);
    }

    public function isRange($dateLimit)
    {
        return (strpos((string) $dateLimit, '-') !== false) && is_array($this->_spotDao->statsPeriod($dateLimit));
    }

    // timelineUnit

    // Subcategory types of a head category: type, format/platform and genre first
    public function getSubcatTypes($category)
    {
        if (!isset(SpotCategories::$_subcat_descriptions[$category])) {
            return [];
        } // if

        $first = ['z', 'a', SpotCategories::SubcatNumberFromHeadcat($category)];
        $types = array_keys(SpotCategories::$_subcat_descriptions[$category]);

        return array_values(array_unique(array_merge(array_intersect($first, $types), $types)));
    }

    // getSubcatTypes

    /*
     * Spot counts per subcategory value (eg. genre), largest first;
     * a spot with several genres counts for each
     */
    public function getSubcatChartData($dateLimit, $category, $subcatType, $top = 12)
    {
        if ((!$this->isValidLimit($dateLimit)) || (!in_array($subcatType, $this->getSubcatTypes($category), true))) {
            return null;
        } // if

        $rows = $this->cachedStats(
            'subcat.'.$category.'.'.$subcatType.'.'.$dateLimit,
            function () use ($dateLimit, $category, $subcatType) {
                return $this->_spotDao->getSpotCountPerSubcat($dateLimit, $category, $subcatType);
            },
            !$this->isRange($dateLimit)
        );

        $counts = [];
        foreach ($rows as $list => $amount) {
            foreach (array_filter(explode('|', (string) $list)) as $code) {
                $counts[$code] = (isset($counts[$code]) ? $counts[$code] : 0) + $amount;
            } // foreach
        } // foreach
        arsort($counts);

        $labels = [];
        foreach (array_keys(array_slice($counts, 0, $top, true)) as $code) {
            $label = SpotCategories::Cat2Desc($category, $code);
            $labels[] = ($label === '-' || $label === '') ? $code : _($label);
        } // foreach

        return [
            'title'  => _(SpotCategories::SubcatDescription($category, $subcatType)),
            'type'   => $subcatType,
            'labels' => $labels,
            'values' => array_values(array_slice($counts, 0, $top)),
            'more'   => max(count($counts) - $top, 0),
        ];
    }

    // getSubcatChartData

    // Raw [data => amount] rows from the cache, or from the database after a new retrieve
    private function cachedStats($resourceId, callable $fetch, $cache = true)
    {
        $rs = $cache ? $this->_cacheDao->getCachedStats($resourceId) : false;
        if (($rs !== false) && ((int) $rs['stamp'] >= $this->_nntpUpdate)) {
            return unserialize($rs['content']);
        } // if

        $data = [];
        foreach ($fetch() as $row) {
            $data[$row['data']] = (float) $row['amount'];
        } // foreach
        if ($cache) {
            $this->_cacheDao->saveStatsCache($resourceId, $data);
        } // if

        return $data;
    }

    // cachedStats

    /*
     * Returns the current oldest spot in the database in number of days
     */
    private function getOldestSpotAge()
    {
        if ($this->_oldestSpotAge === null) {
            $this->_oldestSpotAge = round((time() - $this->_spotDao->getOldestSpotTimestamp()) / 60 / 60 / 24);
        } // if

        return $this->_oldestSpotAge;
    }

    // getOldestSpotAge

    /*
     * A function returning the statistics data we need
     */
    private function getStatisticsData($statType, $dateLimit)
    {
        /*
         * Check whether we can find the resource in the cache
         */
        $resourceid = $statType.'.'.$dateLimit;
        $cache = !$this->isRange($dateLimit);
        $rs = $cache ? $this->_cacheDao->getCachedStats($resourceid) : false;

        /*
         * Check to see if the resource is avilable in the cache
         * and whether its not expired
         */
        if (($rs === false) || ((int) $rs['stamp'] < $this->_nntpUpdate)) {
            switch ($statType) {
                case 'spotsperhour': $data = $this->_spotDao->getSpotCountPerHour($dateLimit);
                    break;
                case 'spotsperweekday': $data = $this->_spotDao->getSpotCountPerWeekday($dateLimit);
                    break;
                case 'spotspermonth': $data = $this->_spotDao->getSpotCountPerMonth($dateLimit);
                    break;
                case 'spotspercategory': $data = $this->_spotDao->getSpotCountPerCategory($dateLimit);
                    break;
            } // switch

            /*
             * Make sure we have all valid data
             */
            $preparedData = [];
            foreach ($data as $tmp) {
                $preparedData[(int) $tmp['data']] = (float) $tmp['amount'];
            } // foreach

            /*
             * and store the retrieved raw data into the cache.
             */
            if ($cache) {
                $this->_cacheDao->saveStatsCache($resourceid, $preparedData);
            } // if
        } else {
            $preparedData = unserialize($rs['content']);
        } // else

        return $preparedData;
    }

    // getStatisticsData
} // Services_Providers_Statistics

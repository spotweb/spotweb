<?php
    require_once __DIR__.'/includes/header.inc.php';
    require_once __DIR__.'/includes/filters.inc.php';

    $validLimits = $tplHelper->getValidStatisticsLimits();

    if (!$tplHelper->hasFullStatistics()) {
        require __DIR__.'/includes/statistics-basic.inc.php';

        return;
    }

    // The date picker sends from/to (Y-m-d); links carry the range as limit=YYYYMMDD-YYYYMMDD
    $isDate = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
    if (isset($_GET['from'], $_GET['to']) && $isDate($_GET['from']) && $isDate($_GET['to'])) {
        $range = [$_GET['from'], $_GET['to']];
        sort($range);
        $limit = str_replace('-', '', $range[0]).'-'.str_replace('-', '', $range[1]);
    }

    if (!$tplHelper->isValidStatisticsLimit($limit)) {
        $limitKeys = array_keys($validLimits);
        $limit = array_shift($limitKeys);
    }
    $isRange = $tplHelper->isStatisticsRange($limit);

    // Picker values: the chosen range, else all the data there is
    list($oldestSpot, $newestSpot) = $tplHelper->getStatisticsSpan();
    $minDate = date('Y-m-d', $oldestSpot ?: time());
    $maxDate = date('Y-m-d', max($newestSpot, time()));
    if ($isRange) {
        list($fromDate, $toDate) = array_map(function ($d) { return substr($d, 0, 4).'-'.substr($d, 4, 2).'-'.substr($d, 6, 2); }, explode('-', $limit));
    } else {
        $fromDate = $minDate;
        $toDate = date('Y-m-d', $newestSpot ?: time());
    }

    // One head category (drill-down) or all of them
    $headCats = SpotCategories::$_head_categories;
    $statCat = (isset($statcategory) && $statcategory !== '' && isset($headCats[(int) $statcategory])) ? (int) $statcategory : null;

    $charts = $tplHelper->getStatisticsChartData($limit);
    $timeline = $tplHelper->getStatisticsTimeline($limit, $statCat);
    $breakdown = ($statCat === null) ? [] : $tplHelper->getStatisticsBreakdown($limit, $statCat);
    $fmt = function ($n) use ($tplHelper) { return $tplHelper->formatNumber($n); };
    $statsUrl = function ($l, $c) use ($tplHelper) {
        return $tplHelper->makeBaseUrl('path').'?page=statistics&amp;limit='.urlencode($l).(($c === null) ? '' : '&amp;cat='.$c);
    };

    // Summary: the category graph covers every spot in the period
    $total = isset($charts['spotspercategory']) ? array_sum($charts['spotspercategory']['values']) : 0;
    $catTotal = ($statCat === null) ? $total : (isset($charts['spotspercategory']) ? $charts['spotspercategory']['values'][$statCat] : 0);
    $peak = function ($graph) use ($charts) {
        if (empty($charts[$graph]) || max($charts[$graph]['values']) <= 0) {
            return '-';
        }
        $values = $charts[$graph]['values'];

        return $charts[$graph]['labels'][array_search(max($values), $values)];
    };
    $pct = function ($part, $whole) { return ($whole > 0) ? round($part / $whole * 100) : 0; };

    /*
     * Vertical bar chart, the value as tooltip. $labels are the axis labels; only
     * those with a key in $show are printed when given (long timelines).
     */
    $barChart = function ($chart, $labels, $show = null, $class = '') use ($fmt) {
        if (empty($chart)) {
            return;
        }
        $max = max(max($chart['values']), 1);
        $count = count($chart['values']);
        echo '<section class="statCard '.$class.'"><header><h2>'.htmlspecialchars($chart['title']).'</h2>';
        echo '<span class="statMax">'._('max').' '.$fmt($max).'</span></header>';
        echo '<div class="barChart'.(($count > 40) ? ' dense' : '').'" style="--bars:'.$count.'">';
        foreach ($chart['values'] as $i => $value) {
            $tip = htmlspecialchars($chart['labels'][$i].': '.$fmt($value));
            $lbl = (($show === null) || isset($show[$i])) ? htmlspecialchars($labels[$i]) : '';
            echo '<div class="bar" title="'.$tip.'"><span class="fill" style="height:'.round($value / $max * 100, 1).'%"></span>';
            echo '<span class="lbl">'.$lbl.'</span></div>';
        }
        echo '</div></section>';
    };

    // Timeline axis: every year; Januaries for long month ranges; else every n-th slot
    $timelineAxis = function ($chart) {
        $count = count($chart['values']);
        if (($chart['unit'] === 'month') && ($count > 24)) {
            return array_filter($chart['short'], function ($s) { return ctype_digit($s); });
        }
        $every = max(1, (int) ceil($count / 24));
        // Month names on the 1st; the day numbers keep clear of them
        $starts = array_keys(array_filter($chart['short'], function ($s) { return !ctype_digit($s); }));
        $nearStart = function ($i) use ($starts, $every) {
            foreach ($starts as $s) {
                if (abs($i - $s) < $every) {
                    return true;
                }
            }

            return false;
        };

        return array_filter($chart['short'], function ($i) use ($every, $starts, $nearStart) {
            return in_array($i, $starts, true) || (($i % $every === 0) && !$nearStart($i));
        }, ARRAY_FILTER_USE_KEY);
    };

    // Ranked horizontal bars (categories, types, genres...), share of $whole
    $rankRows = function ($labels, $values, $whole, $catClass, $links = null) use ($fmt, $pct) {
        echo '<div class="catBars">';
        foreach ($values as $i => $value) {
            $tag = ($links === null) ? 'div' : 'a';
            $href = ($links === null) ? '' : ' href="'.$links[$i].'"';
            echo '<'.$tag.$href.' class="catRow '.(is_array($catClass) ? $catClass[$i] : $catClass).'">';
            echo '<span class="badge">'.htmlspecialchars($labels[$i]).'</span>';
            echo '<span class="catBar"><span class="fill" style="width:'.(($whole > 0) ? round($value / $whole * 100, 1) : 0).'%"></span></span>';
            echo '<span class="catNum">'.$fmt($value).' <small>'.$pct($value, $whole).'%</small></span>';
            echo '</'.$tag.'>';
        }
        echo '</div>';
    };
?>
			<div id="statistics" class="statsPage">
				<div class="statsHead">
					<h1><?php if ($statCat === null) {
        echo _('Statistics');
    } else { ?><a href="<?php echo $statsUrl($limit, null); ?>"><?php echo _('Statistics'); ?></a> <span class="crumbSep">/</span> <?php echo htmlspecialchars(_($headCats[$statCat]));
    } ?></h1>
					<div class="statsControls">
						<nav class="segmented statsPeriod" aria-label="<?php echo _('Period'); ?>">
<?php foreach ($validLimits as $optionValue => $optionName) { ?>
							<a href="<?php echo $statsUrl($optionValue, $statCat); ?>" aria-pressed="<?php echo ((string) $optionValue === (string) $limit) ? 'true' : 'false'; ?>"><?php echo htmlspecialchars(ucfirst($optionName)); ?></a>
<?php } ?>
						</nav>
						<form class="statsRange<?php echo $isRange ? ' active' : ''; ?>" method="get" action="<?php echo $tplHelper->makeBaseUrl('path'); ?>">
							<input type="hidden" name="page" value="statistics">
<?php if ($statCat !== null) { ?>
							<input type="hidden" name="cat" value="<?php echo $statCat; ?>">
<?php } ?>
							<input type="date" name="from" value="<?php echo $fromDate; ?>" min="<?php echo $minDate; ?>" max="<?php echo $maxDate; ?>" required aria-label="<?php echo _('From'); ?>">
							<span class="rangeSep">–</span>
							<input type="date" name="to" value="<?php echo $toDate; ?>" min="<?php echo $minDate; ?>" max="<?php echo $maxDate; ?>" required aria-label="<?php echo _('To'); ?>">
							<button type="submit" class="greyButton"><?php echo _('Show'); ?></button>
						</form>
					</div>
				</div>

				<nav class="statsCats" aria-label="<?php echo _('Category'); ?>">
					<a href="<?php echo $statsUrl($limit, null); ?>" aria-pressed="<?php echo ($statCat === null) ? 'true' : 'false'; ?>"><?php echo _('All categories'); ?></a>
<?php foreach ($headCats as $catNr => $catName) { ?>
					<a href="<?php echo $statsUrl($limit, $catNr); ?>" class="spotcat<?php echo $catNr; ?>" aria-pressed="<?php echo ($statCat === $catNr) ? 'true' : 'false'; ?>"><?php echo htmlspecialchars(_($catName)); ?></a>
<?php } ?>
				</nav>

<?php if ($statCat === null) {
        $topCategory = $peak('spotspercategory');
        $busiestHour = $peak('spotsperhour'); ?>
				<div class="statTiles">
					<div class="statTile"><span class="label"><?php echo _('Spots'); ?></span><span class="value"><?php echo $fmt($total); ?></span></div>
					<div class="statTile"><span class="label"><?php echo _('Top category'); ?></span><span class="value"><?php echo htmlspecialchars($topCategory); ?><?php if ($total > 0) { ?> <small><?php echo $pct(max($charts['spotspercategory']['values']), $total); ?>%</small><?php } ?></span></div>
					<div class="statTile"><span class="label"><?php echo _('Busiest hour'); ?></span><span class="value"><?php echo ($busiestHour === '-') ? '-' : sprintf('%02d:00', $busiestHour); ?></span></div>
					<div class="statTile"><span class="label"><?php echo _('Busiest day'); ?></span><span class="value"><?php echo htmlspecialchars($peak('spotsperweekday')); ?></span></div>
				</div>
<?php } else { ?>
				<div class="statTiles">
					<div class="statTile"><span class="label"><?php echo _('Spots'); ?></span><span class="value"><?php echo $fmt($catTotal); ?> <small><?php echo $pct($catTotal, $total); ?>%</small></span></div>
<?php foreach (array_slice($breakdown, 0, 3) as $part) { ?>
					<div class="statTile"><span class="label"><?php echo htmlspecialchars($part['title']); ?></span><span class="value" title="<?php echo htmlspecialchars($part['labels'][0]); ?>"><?php echo htmlspecialchars($part['labels'][0]); ?> <small><?php echo $pct($part['values'][0], $catTotal); ?>%</small></span></div>
<?php } ?>
				</div>
<?php } ?>

				<div class="statGrid">
<?php if (!empty($timeline) && max($timeline['values']) > 0) {
        $barChart($timeline, $timeline['short'], $timelineAxis($timeline), 'wide');
    } ?>
<?php if ($statCat === null) { ?>
<?php if (!empty($charts['spotspercategory'])) {
        $chart = $charts['spotspercategory'];
        $links = array_map(function ($i) use ($statsUrl, $limit) { return $statsUrl($limit, $i); }, array_keys($chart['values'])); ?>
					<section class="statCard">
						<header><h2><?php echo htmlspecialchars($chart['title']); ?></h2><span class="statMax"><?php echo _('click for details'); ?></span></header>
<?php $rankRows($chart['labels'], $chart['values'], $total, array_map(function ($i) { return 'spotcat'.$i; }, array_keys($chart['values'])), $links); ?>
					</section>
<?php } ?>
<?php if (!empty($charts['spotsperhour'])) {
        $barChart($charts['spotsperhour'], $charts['spotsperhour']['labels']);
    }
    if (!empty($charts['spotsperweekday'])) {
        $barChart($charts['spotsperweekday'], array_map(function ($l) { return mb_substr($l, 0, 2); }, $charts['spotsperweekday']['labels']));
    }
    if (!empty($charts['spotspermonth'])) {
        $chart = $charts['spotspermonth'];
        $chart['title'] = _('Spots per month of the year');
        $barChart($chart, array_map(function ($l) { return mb_substr($l, 0, 3); }, $chart['labels']));
    } ?>
<?php } else { ?>
<?php foreach ($breakdown as $part) { ?>
					<section class="statCard">
						<header><h2><?php echo htmlspecialchars($part['title']); ?></h2><?php if ($part['more'] > 0) { ?><span class="statMax"><?php echo sprintf(_('top %d, %d more'), count($part['values']), $part['more']); ?></span><?php } ?></header>
<?php $rankRows($part['labels'], $part['values'], $catTotal, 'spotcat'.$statCat.' rank'); ?>
					</section>
<?php } ?>
<?php if (empty($breakdown)) { ?>
					<section class="statCard"><p class="statEmpty"><?php echo _('No spots in this period.'); ?></p></section>
<?php } ?>
<?php } ?>
				</div>
			</div>
<?php
    require_once __DIR__.'/includes/footer.inc.php';

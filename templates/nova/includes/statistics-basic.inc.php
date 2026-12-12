<?php
    // Statistics on a Spotweb without nova's backend changes: the server-rendered charts
    $validGraphs = $tplHelper->getValidStatisticsGraphs();
    if (!array_key_exists($limit, $validLimits)) {
        $limitKeys = array_keys($validLimits);
        $limit = array_shift($limitKeys);
    }
?>
			<div id="statistics" class="statsPage">
				<div class="statsHead">
					<h1><?php echo _('Statistics'); ?></h1>
					<div class="statsControls">
						<nav class="segmented statsPeriod" aria-label="<?php echo _('Period'); ?>">
<?php foreach ($validLimits as $optionValue => $optionName) { ?>
							<a href="?page=statistics&amp;limit=<?php echo urlencode($optionValue); ?>" aria-pressed="<?php echo ((string) $optionValue === (string) $limit) ? 'true' : 'false'; ?>"><?php echo htmlspecialchars(ucfirst($optionName)); ?></a>
<?php } ?>
						</nav>
					</div>
				</div>
				<div class="statGrid">
<?php foreach ($validGraphs as $graphValue => $graphName) {
        $src = '?page=getimage&amp;image[type]=statistics&amp;image[graph]='.urlencode($graphValue).'&amp;image[limit]='.urlencode($limit); ?>
					<section class="statCard statImage">
						<header><h2><?php echo htmlspecialchars($graphName); ?></h2></header>
						<a href="<?php echo $src; ?>" target="_blank"><img src="<?php echo $src; ?>" alt="<?php echo htmlspecialchars($graphName); ?>" loading="lazy"></a>
					</section>
<?php } ?>
				</div>
			</div>
<?php
    require_once __DIR__.'/footer.inc.php';

<?php
/*
 * Shown by the cards and table view when the list has no spots.
 * Only a database that never retrieved spots is really empty; otherwise this
 * list (a filter, watchlist, downloads...) just has nothing in it.
 */
$databaseEmpty = empty($tplHelper->getLastSpotUpdates());
?>
			<div class="spots">
				<?php require __DIR__.'/watchlist-info.inc.php'; ?>
				<div class="cardsEmptyState">
<?php if (!$databaseEmpty && $tplHelper->isWatchlistView()) { ?>
					<h2><?php echo _('Your watchlist is empty'); ?></h2>
					<p><?php echo _('Click the star on a spot to save it here.'); ?></p>
<?php } elseif (!$databaseEmpty) { ?>
					<h2><?php echo _('Nothing here'); ?></h2>
					<p><?php echo _('There are no spots in this list.'); ?></p>
<?php if (isset($_GET['search'])) { ?>
					<div class="emptyActions">
						<a href="<?php echo $tplHelper->makeBaseUrl('path'); ?>" class="greyButton"><?php echo _('Back to overview'); ?></a>
					</div>
<?php } ?>
<?php } else {
    // The next step: enter a newsserver first, then retrieve
    $hdrServer = $settings->get('nntp_hdr');
    $nzbServer = $settings->get('nntp_nzb');
    $hasServer = !empty($hdrServer['host']) || !empty($nzbServer['host']);
    $canEditSettings = $tplHelper->allowed(SpotSecurity::spotsec_edit_settings, '');
    // The built-in admin has no API key in the retrieve link, so it can only retrieve from the command line
    $retrieveUrl = ($currentSession['user']['userid'] > SPOTWEB_ADMIN_USERID) ? $tplHelper->makeRetrieveUrl() : '';

    if (!$hasServer && $canEditSettings) {
        $text = _('Enter your newsserver in Settings, then retrieve the spots.');
    } elseif ($hasServer && $retrieveUrl !== '') {
        $text = _('Retrieve spots to fill the database.');
    } else {
        $text = _('No spots have been retrieved yet.');
    } // else ?>
					<h2><?php echo _('No spots yet'); ?></h2>
					<p><?php echo $text; ?></p>
<?php if (!$hasServer && $canEditSettings) { ?>
					<div class="emptyActions">
						<a href="?page=editsettings" class="greyButton primary"><?php echo _('Settings'); ?></a>
					</div>
<?php } elseif ($hasServer && $retrieveUrl !== '') { ?>
					<div class="emptyActions">
						<a href="<?php echo $retrieveUrl; ?>" onclick="return retrieveSpots(this)" class="greyButton primary retrievespots"><?php echo _('Retrieve'); ?></a>
					</div>
<?php } ?>
<?php } ?>
				</div>
			</div>

<?php
    $blSpotter = $tplHelper->getBlacklistForSpotterId($data['spotterid']);
    require __DIR__.'/includes/form-messages.inc.php';
?>

	<fieldset>
		<form class="blacklistspotterform" name="blacklistspotterform" action="<?php echo $tplHelper->makeEditBlacklistAction(); ?>" method="post">
			<input type="hidden" name="blacklistspotterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('blacklistspotterform'); ?>">
			<input type="hidden" name="blacklistspotterform[spotterid]" value="<?php echo htmlspecialchars($blSpotter['spotterid'], ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="blacklistspotterform[idtype]" value="1">

			<p class="confirmText"><?php echo sprintf(_('Remove spotter %s from the list?'), htmlspecialchars($blSpotter['spotterid'])); ?></p>
			<dd class="dialogActions">
				<input class="smallGreyButton" type="submit" name="blacklistspotterform[submitremovespotterid]" value="<?php echo _('Delete'); ?>">
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
			</dd>
		</form>
	</fieldset>

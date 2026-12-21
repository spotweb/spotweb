<?php
    $securitygroup = $tplHelper->getSecGroup($data['groupid']);
    require __DIR__.'/includes/form-messages.inc.php';
?>

	<fieldset>
		<form class="editsecgroupform" name="editsecgroupform" action="<?php echo $tplHelper->makeEditSecGroupAction(); ?>" method="post">
			<input type="hidden" name="editsecgroupform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editsecgroupform'); ?>">
<?php            if (isset($http_referer)) { ?>
    			<input type="hidden" name="editsecgroupform[http_referer]" value="<?php echo htmlspecialchars((string) $http_referer, ENT_QUOTES, 'UTF-8'); ?>">
<?php             } ?>
			<input type="hidden" name="groupid" value="<?php echo $securitygroup['id']; ?>">

			<p class="confirmText"><?php echo sprintf(_('Delete the group "%s"? Its members lose the permissions it gives.'), htmlspecialchars($securitygroup['name'])); ?></p>
			<dd class="dialogActions">
				<input class="smallGreyButton" type="submit" name="editsecgroupform[submitremovegroup]" value="<?php echo _('Delete'); ?>">
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
			</dd>
		</form>
	</fieldset>

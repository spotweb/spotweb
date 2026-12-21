<?php
    require __DIR__.'/includes/form-messages.inc.php';
    renderResultMessagesHtml(new Dto_FormResult());

    $isNew = (isset($data['isnew']));

    if (!$isNew) {
        $securitygroup = $tplHelper->getSecGroup($data['groupid']);
    } else {
        $securitygroup = ['name' => ''];
    }// if

?>

	<form class="editsecgroupform" name="editsecgroupform" action="<?php echo $tplHelper->makeEditSecGroupAction(); ?>" method="post">
		<input type="hidden" name="editsecgroupform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editsecgroupform'); ?>">
<?php if (!$isNew) { ?>
		<input type="hidden" name="groupid" value="<?php echo $securitygroup['id']; ?>">
<?php } else {  ?>
		<input type="hidden" name="groupid" value="9999">
<?php } ?>
		<fieldset>
		<dl>
			<dt><label for="editsecgroupform[name]"><?php echo _('Name'); ?></label></dt>
			<dd><input id="editsecgroupform[name]" type="text" name="editsecgroupform[name]" value="<?php echo htmlspecialchars($securitygroup['name']); ?>"></dd>

			<dd class="formActions dialogActions">
<?php if ($isNew) { ?>
				<input class="greyButton" type="submit" name="editsecgroupform[submitaddgroup]" value="<?php echo _('Add'); ?>">
<?php } else { ?>
				<input class="greyButton" type="submit" name="editsecgroupform[submitchangename]" value="<?php echo _('Save'); ?>">
<?php } ?>
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
			</dd>
		</dl>
		</fieldset>
	</form>

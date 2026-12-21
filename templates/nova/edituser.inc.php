<?php
require __DIR__.'/includes/form-messages.inc.php';

if (!showResults($result)) {
    ?>
<form class="edituserform" name="edituserform" action="<?php echo $tplHelper->makeEditUserAction(); ?>" method="post">
	<input type="hidden" name="edituserform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('edituserform'); ?>">
	<input type="hidden" name="userid" value="<?php echo htmlspecialchars($edituserform['userid']); ?>">
	<fieldset>
		<dl>
			<dt><label for="edituserform[username]"><?php echo _('Username'); ?></label></dt>
			<dd><input type="text" disabled="disabled" value="<?php echo htmlspecialchars($edituserform['username']); ?>"></dd>

<?php if ($edituserform['userid'] > SPOTWEB_ANONYMOUS_USERID) { ?>
			<dt><label for="edituserform[newpassword1]"><?php echo _('New password'); ?></label></dt>
			<dd><input id="edituserform[newpassword1]" type="password" name="edituserform[newpassword1]" value=""></dd>

			<dt><label for="edituserform[newpassword2]"><?php echo _('Confirm new password'); ?></label></dt>
			<dd><input id="edituserform[newpassword2]" type="password" name="edituserform[newpassword2]" value=""></dd>
<?php } else { ?>
			<input type="hidden" name="edituserform[newpassword1]" value="dummyvalue">
			<input type="hidden" name="edituserform[newpassword2]" value="dummyvalue">
<?php } ?>

			<dt><label for="edituserform[firstname]"><?php echo _('Firstname'); ?></label></dt>
			<dd><input id="edituserform[firstname]" type="text" name="edituserform[firstname]" value="<?php echo htmlspecialchars($edituserform['firstname']); ?>"></dd>

			<dt><label for="edituserform[lastname]"><?php echo _('Lastname'); ?></label></dt>
			<dd><input id="edituserform[lastname]" type="text" name="edituserform[lastname]"  value="<?php echo htmlspecialchars($edituserform['lastname']); ?>"></dd>

			<dt><label for="edituserform[mail]"><?php echo _('E-mail Address'); ?></label></dt>
			<dd><input id="edituserform[mail]" type="text" name="edituserform[mail]"  value="<?php echo htmlspecialchars($edituserform['mail']); ?>"></dd>

<?php if ($edituserform['userid'] > SPOTWEB_ADMIN_USERID) { ?>
			<dt><label for="edituserform[apikey]"><?php echo _('API key'); ?></label></dt>
			<dd class="apiKeyRow"><input class="apikeyinputfield" type="text" readonly="readonly" value="<?php echo $edituserform['apikey']; ?>" onclick="this.select()">
			<button type="button" class="greyButton resetApiSubmit" onclick="ajaxSubmitFormWithCb('?page=edituser', this, requestNewUserApiKeyCbHandler); return false; " name="edituserform[submitresetuserapi]" value="<?php echo _('Create new API key'); ?>"><?php echo _('New key'); ?></button></dd>
<?php } ?>

<?php if (($tplHelper->allowed(SpotSecurity::spotsec_edit_groupmembership, '')) || ($tplHelper->allowed(SpotSecurity::spotsec_display_groupmembership, ''))) { ?>
			<!-- Makes sure grouplist is always posted -->
			<input type="hidden" name="edituserform[grouplist][dummy]" value="dummy">
			<dt><label><?php echo _('Groups'); ?></label></dt>
			<dd class="groupChips">
<?php
    $canEditGroups = $tplHelper->allowed(SpotSecurity::spotsec_edit_groupmembership, '');
    foreach ($groupMembership as $secGroup) {
        ?>
				<label class="groupChip"><input <?php if (!$canEditGroups) {
            echo "disabled='disabled'";
        } ?> type="checkbox" name="edituserform[grouplist][<?php echo $secGroup['id']; ?>]" value="<?php echo $secGroup['id']; ?>" <?php if ($secGroup['ismember']) {
            echo 'checked="checked"';
        } ?> /><span><?php echo htmlspecialchars($secGroup['name']); ?></span></label>
<?php
    } ?>
			</dd>
<?php } ?>

			<dd class="formActions dialogActions">
				<input class="greyButton" type="submit" name="edituserform[submitedit]" value="<?php echo _('Save'); ?>">
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
				<span class="dangerZone">
					<input class="greyButton" type="submit" name="edituserform[submitremoveallsessions]" value="<?php echo _('Clear all sessions'); ?>">
<?php if ($edituserform['userid'] > SPOTWEB_ADMIN_USERID && $tplHelper->allowed(SpotSecurity::spotsec_delete_user, '')) { ?>
					<input class="greyButton" type="submit" name="edituserform[submitdelete]" value="<?php echo _('Delete user'); ?>">
<?php } ?>
				</span>
			</dd>
		</dl>
	</fieldset>
</form>
<?php
}

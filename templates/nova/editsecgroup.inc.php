<?php
    require __DIR__.'/includes/form-messages.inc.php';

    if (!showResults($result)) {
        $permList = $tplHelper->getSecGroupPerms($securitygroup['id']);
        $editable = ($securitygroup['id'] > 5);

        // Hidden fields every permission form needs
        $formFields = function ($perm) use ($tplHelper, $securitygroup, $http_referer) {
            return '<input type="hidden" name="editsecgroupform[permissionid]" value="'.$perm['permissionid'].'">'
                .'<input type="hidden" name="editsecgroupform[objectid]" value="'.htmlspecialchars($perm['objectid'], ENT_QUOTES).'">'
                .'<input type="hidden" name="editsecgroupform[xsrfid]" value="'.$tplHelper->generateXsrfCookie('editsecgroupform').'">'
                .'<input type="hidden" name="editsecgroupform[http_referer]" value="'.htmlspecialchars((string) $http_referer, ENT_QUOTES, 'UTF-8').'">'
                .'<input type="hidden" name="groupid" value="'.$securitygroup['id'].'">';
        }; ?>
	<div class="permDialog">
<?php if (!$editable) { ?>
		<p class="permNote"><?php echo _('Built-in groups can\'t be changed. Create your own group to give users extra permissions.'); ?></p>
<?php } ?>
		<p class="permCount"><?php echo sprintf(ngettext('%d permission', '%d permissions', count($permList)), count($permList)); ?></p>
		<ul class="permList<?php echo $editable ? ' editable' : ''; ?>" id="secgroupermlist">
<?php foreach ($permList as $perm) { ?>
			<li class="<?php echo (!empty($perm['deny'])) ? 'denied' : ''; ?>">
				<span class="permName"><?php echo $perm['permissionname']; ?></span>
<?php if ($perm['objectid'] !== '') { ?>
				<span class="permObject"><?php echo htmlspecialchars($perm['objectid'], ENT_QUOTES); ?></span>
<?php } ?>
<?php if ($editable) { ?>
				<form class="permToggle" action="<?php echo $tplHelper->makeEditSecGroupAction(); ?>" method="post">
					<?php echo $formFields($perm); ?>
<?php if ($perm['deny']) { ?>
					<input class="permState deny" type="submit" name="editsecgroupform[submitsetallow]" value="<?php echo _('Denied'); ?>" title="<?php echo _('Set to allow'); ?>">
<?php } else { ?>
					<input class="permState allow" type="submit" name="editsecgroupform[submitsetdeny]" value="<?php echo _('Allowed'); ?>" title="<?php echo _('Set to deny'); ?>">
<?php } ?>
				</form>
				<form class="permRemove" action="<?php echo $tplHelper->makeEditSecGroupAction(); ?>" method="post">
					<?php echo $formFields($perm); ?>
					<input class="permDelete" type="submit" name="editsecgroupform[submitremoveperm]" value="<?php echo _('Delete'); ?>" title="<?php echo _('Delete'); ?>" aria-label="<?php echo _('Delete'); ?>">
				</form>
<?php } ?>
			</li>
<?php } ?>
		</ul>

<?php if ($editable) { ?>
		<form class="editsecgroupform permAdd" name="editsecgroupform" action="<?php echo $tplHelper->makeEditSecGroupAction(); ?>" method="post">
			<input type="hidden" name="editsecgroupform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editsecgroupform'); ?>">
			<input type="hidden" name="editsecgroupform[http_referer]" value="<?php echo htmlspecialchars((string) $http_referer, ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="groupid" value="<?php echo $securitygroup['id']; ?>">
			<p class="permAddTitle"><?php echo _('Add the following rights'); ?></p>
			<div class="permAddRow">
				<select name="editsecgroupform[permissionid]" aria-label="<?php echo _('Permission'); ?>">
<?php foreach ($tplHelper->getAllAvailablePerms() as $key => $val) { ?>
					<option value="<?php echo $key; ?>"><?php echo $val; ?></option>
<?php } ?>
				</select>
				<input type="text" name="editsecgroupform[objectid]" placeholder="<?php echo _('ObjectID (normally empty)'); ?>" aria-label="<?php echo _('ObjectID (normally empty)'); ?>">
				<input class="greyButton primary" type="submit" name="editsecgroupform[submitaddperm]" value="<?php echo _('Add'); ?>">
			</div>
		</form>
<?php } ?>
	</div>
<?php
    }

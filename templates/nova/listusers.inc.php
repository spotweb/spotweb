<?php
    // At the top, for clean error handling
    $userlist = $tplHelper->getUserList();

    $allow_edit_groupMembership = $tplHelper->allowed(SpotSecurity::spotsec_edit_groupmembership, '');
    $allow_display_groupMembership = $tplHelper->allowed(SpotSecurity::spotsec_display_groupmembership, '');
    $allow_create_user = $tplHelper->allowed(SpotSecurity::spotsec_create_new_user, '');
    $h = function ($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); };
?>
	<div class="umHead">
		<div>
			<h2><?php echo _('Users'); ?></h2>
			<p class="umCount"><?php echo sprintf(ngettext('%d user', '%d users', count($userlist)), count($userlist)); ?></p>
		</div>
		<div class="umTools">
			<input type="search" class="umFilter" placeholder="<?php echo _('Filter users'); ?>" aria-label="<?php echo _('Filter users'); ?>" oninput="filterUserCards(this)">
<?php if ($allow_create_user) { ?>
			<a class="greyButton primary" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Add user'); ?>', '?page=createuser', null, 'showresultsonly', function() { refreshTab('usermanagementtabs')}, null);"><?php echo _('Add user'); ?></a>
<?php } ?>
		</div>
	</div>

	<ul class="umList" id="userlist">
<?php
    foreach ($userlist as $user) {
        $fullName = trim($user['firstname'].' '.$user['lastname']);
        $initials = mb_strtoupper(mb_substr($user['firstname'] !== '' ? $user['firstname'] : $user['username'], 0, 1).mb_substr($user['lastname'], 0, 1));
        $hue = crc32($user['username']) % 360;
        $editUser = 'return openDialog(\'editdialogdiv\', \''._('Change user').'\', \'?page=edituser&userid='.$user['userid'].'\', null, \'autoclose\', function() { refreshTab(\'usermanagementtabs\')}, null);';
        $editPrefs = 'return openDialog(\'editdialogdiv\', \''.$h(addslashes(sprintf(_("Editting user preferences for '%s'"), $user['username']))).'\', \'?page=edituserprefs&userid='.$user['userid'].'&dialogembedded=1\', null, \'autoclose\', function() { refreshTab(\'usermanagementtabs\')}, function() { initializeUserPreferencesScreen(); });';

        // Groups as chips; linking to the group's permissions when allowed
        $groups = [];
        if ($allow_display_groupMembership || $allow_edit_groupMembership) {
            foreach ($tplHelper->getGroupListForUser($user['userid']) as $group) {
                if (!$group['ismember']) {
                    continue;
                } // if
                if ($allow_edit_groupMembership) {
                    $groups[] = '<a class="umChip" href="" onclick="return openDialog(\'editdialogdiv\', \''._('Change group').'\', \'?page=editsecgroup&amp;groupid='.$group['id'].'\', null, \'reload\', function() { refreshTab(\'usermanagementtabs\')}, null);">'.$h($group['name']).'</a>';
                } else {
                    $groups[] = '<span class="umChip">'.$h($group['name']).'</span>';
                } // else
            } // foreach
        } // if
?>
		<li class="umCard" data-search="<?php echo $h(mb_strtolower($user['username'].' '.$fullName.' '.$user['mail'])); ?>">
			<span class="umAvatar" style="--hue:<?php echo $hue; ?>" aria-hidden="true"><?php echo $h($initials); ?></span>
			<div class="umMain">
				<div class="umTitle">
					<a class="umName" href="<?php echo $tplHelper->makeEditUserUrl($user['userid'], 'edit'); ?>" onclick="<?php echo $editUser; ?>"><?php echo $h($user['username']); ?></a>
<?php if ($fullName !== '') { ?>
					<span class="umFull"><?php echo $h($fullName); ?></span>
<?php } ?>
				</div>
				<span class="umMail"><?php echo $h($user['mail']); ?></span>
<?php if (!empty($groups)) { ?>
				<div class="umChips"><?php echo implode('', $groups); ?></div>
<?php } ?>
			</div>
			<div class="umMeta">
				<span><span class="umLabel"><?php echo _('Last visit'); ?></span> <?php
        // Includes the current session, so for yourself it is usually this very page load
        if (!empty($user['lastvisit']) && (time() - $user['lastvisit'] < 60)) {
            echo _('just now');
        } else {
            echo $tplHelper->formatDate($user['lastvisit'], 'userlist');
        } ?></span>
<?php if (!empty($user['lastipaddr'])) { ?>
				<span><span class="umLabel"><?php echo _('IP'); ?></span> <?php echo $h($user['lastipaddr']); ?></span>
<?php } ?>
			</div>
			<div class="umActions">
				<a class="greyButton" href="<?php echo $tplHelper->makeEditUserUrl($user['userid'], 'edit'); ?>" onclick="<?php echo $editUser; ?>"><?php echo _('Edit'); ?></a>
				<a class="greyButton" href="?page=edituserprefs&amp;userid=<?php echo (int) $user['userid']; ?>" onclick="<?php echo $editPrefs; ?>"><?php echo _('Preferences'); ?></a>
			</div>
		</li>
<?php
    }
?>
	</ul>
	<p class="umEmpty" hidden><?php echo _('No users match this filter.'); ?></p>

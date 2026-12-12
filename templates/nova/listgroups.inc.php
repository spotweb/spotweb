<?php
    // At the top, for clean error handling
    $grouplist = $tplHelper->getGroupList();
    $h = function ($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); };

    // Members per group, when we may see the users
    $members = [];
    if ($tplHelper->allowed(SpotSecurity::spotsec_list_all_users, '')) {
        foreach ($tplHelper->getUserList() as $user) {
            foreach ($tplHelper->getGroupListForUser($user['userid']) as $group) {
                if ($group['ismember']) {
                    $members[$group['id']] = (isset($members[$group['id']]) ? $members[$group['id']] : 0) + 1;
                } // if
            } // foreach
        } // foreach
    } // if
?>
	<div class="umHead">
		<div>
			<h2><?php echo _('Groups'); ?></h2>
			<p class="umCount"><?php echo _('A user gets the permissions of every group they are in.'); ?></p>
		</div>
		<div class="umTools">
			<a class="greyButton primary" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Add new group'); ?>', '?page=render&tplname=editsecgroupname&data[isnew]=true', null, 'autoclose', function() { refreshTab('usermanagementtabs')}, null);"><?php echo _('New group'); ?></a>
		</div>
	</div>

	<ul class="umList" id="grouplist">
<?php
    foreach ($grouplist as $group) {
        $builtIn = ($group['id'] < 6);
        $count = isset($members[$group['id']]) ? $members[$group['id']] : 0; ?>
		<li class="umCard umGroup">
			<span class="umAvatar umGroupIcon" aria-hidden="true"></span>
			<div class="umMain">
				<div class="umTitle">
					<span class="umName"><?php echo $h($group['name']); ?></span>
<?php if ($builtIn) { ?>
					<span class="umTag"><?php echo _('Built-in'); ?></span>
<?php } ?>
				</div>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_list_all_users, '')) { ?>
				<span class="umMail"><?php echo sprintf(ngettext('%d member', '%d members', $count), $count); ?></span>
<?php } ?>
			</div>
			<div class="umActions">
<?php if ($builtIn) { ?>
				<a class="greyButton" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Show rights in group'); ?>', '?page=editsecgroup&groupid=<?php echo $group['id']; ?>', null, 'reload', null, null);"><?php echo _('View permissions'); ?></a>
<?php } else { ?>
				<a class="greyButton" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Change group'); ?>', '?page=editsecgroup&groupid=<?php echo $group['id']; ?>', null, 'reload', function() { refreshTab('usermanagementtabs')}, null);"><?php echo _('Permissions'); ?></a>
				<a class="greyButton" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Change groupname'); ?>', '?page=render&tplname=editsecgroupname&data[groupid]=<?php echo $group['id']; ?>', null, 'autoclose', function() { refreshTab('usermanagementtabs')}, null);"><?php echo _('Rename'); ?></a>
				<a class="greyButton danger" href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Delete group'); ?>', '?page=render&tplname=editsecgroupdelete&data[groupid]=<?php echo $group['id']; ?>', null, 'autoclose', function() { refreshTab('usermanagementtabs')}, null);"><?php echo _('Delete'); ?></a>
<?php } ?>
			</div>
		</li>
<?php
    }
?>
	</ul>

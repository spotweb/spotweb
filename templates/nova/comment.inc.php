<?php
    isset($messageId) ? false : $messageId = $tplHelper->getParam('messageid');
    isset($pageNr) ? false : $pageNr = $tplHelper->getParam('pagenr');
    isset($perPage) ? false : $perPage = $tplHelper->getParam('perpage');

    // For comparing spotterids; the full spot is cached, so this is cheap
    isset($spot) ? false : $spot = $tplHelper->getFullSpot($messageId, true);

    $perm_allow_blackList = ($tplHelper->allowed(SpotSecurity::spotsec_blacklist_spotter, ''));

    $comments = $tplHelper->getSpotComments($messageId, $spot['prevMsgids'], ($pageNr * $perPage), $perPage);
    $comments = $tplHelper->formatComments($comments);

    $show_avatars = $currentSession['user']['prefs']['show_avatars'];

    foreach ($comments as $comment) {
        if ($comment['verified']) {
            $commenterIsPoster = ($comment['spotterid'] == $spot['spotterid']);
            $commentIsModerated = ($comment['moderated']);
            $allow_blackList = (($perm_allow_blackList) && (!empty($comment['spotterid'])) && ($comment['idtype'] != 1));

            $fromAttr = str_replace(['"', "'"], ['&quot;', '&#039;'], $comment['fromhdr']);
            $rating = '';
            if ($comment['spotrating'] > 0) {
                $rating = '<span class="rating" title="'.sprintf(ngettext('%s gave this spot %d star', '%s gave this spot %d stars', $comment['spotrating']), $fromAttr, $comment['spotrating']).'"><span style="width:'.$comment['spotrating'] * 10 .'%;"></span></span>';
            } ?>

					<li<?php if ($commenterIsPoster) {
                echo ' class="poster"';
            } ?>><?php if ($show_avatars) { ?><img class="commentavatar" alt="" src='<?php echo $tplHelper->makeCommenterImageUrl($comment); ?>'><?php } ?><strong> <?php echo $rating; ?><?php echo sprintf(_('Posted by %s'), '<span class="user">'.$comment['fromhdr'].'</span>'); ?>
					(<a class="spotterid" target = "_parent" href="<?php echo $tplHelper->makeSpotterIdUrl($comment); ?>" title='<?php echo sprintf(_('Find spots from %s'), $fromAttr); ?>'><?php echo $comment['spotterid']; ?></a>
					<?php if ($allow_blackList) { ?> <a role="button" tabindex="0" class="delete blacklistuserlink_<?php echo htmlspecialchars($comment['spotterid']); ?>" title="<?php echo _('Blacklist this sender'); ?>" onclick="blacklistSpotterId('<?php echo htmlspecialchars($comment['spotterid']); ?>');">&nbsp;&nbsp;&nbsp;</a><?php } ?>
					) @ <?php echo $tplHelper->formatDate($comment['stamp'], 'comment'); ?> </strong> 
					<br />
					<?php if ($commentIsModerated) {
                echo _('This comment is moderated').'<br /><br />';
            } ?>
					<?php if (isset($comment['body_translated'])) {
                echo nl2br($tplHelper->formatContent($comment['body_translated']));
            } else {
                echo nl2br($comment['body']);
            } ?>
					</li>
<?php
        } // if
    } // for

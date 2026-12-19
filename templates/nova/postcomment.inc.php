<?php
require __DIR__.'/includes/form-messages.inc.php';

if (isset($result)) {
    if ($result->isSubmitted()) {
        showResults($result);

        return;
    } // if
} // if

// Only render the form when included from the spot page
if (!isset($spot)) {
    return;
} // if

?>
<form class="postcommentform" name="postcommentform" action="<?php echo $tplHelper->makePostCommentAction(); ?>" method="post">
	<input type="hidden" name="postcommentform[submitpost]" value="Post">
	<input type="hidden" name="postcommentform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('postcommentform'); ?>">
	<input type="hidden" name="postcommentform[inreplyto]" value="<?php echo htmlspecialchars($spot['messageid']); ?>">
	<input type="hidden" name="postcommentform[newmessageid]" value="">
	<input type="hidden" name="postcommentform[randomstr]" value="<?php echo $tplHelper->getCleanRandomString(12); ?>">
	<fieldset>
		<dl>
			<dt class="ratingLabel"><?php echo _('Your rating (optional)'); ?></dt>
			<dd class="rating"><input type="hidden" name="postcommentform[rating]" value="0"></dd>
			<dd class="commentBody"><textarea name="postcommentform[body]" id="postcommentform[body]" aria-label="<?php echo _('Comment'); ?>"></textarea>
<?php
    $smileyTarget = 'postcommentform[body]';
    require __DIR__.'/includes/smiley-picker.inc.php';
?>
			</dd>
			<dd class="dialogActions"><input class="greyButton default" type="submit" name="dummysubmit" title="<?php echo _('Add comment'); ?>" value="<?php echo _('Post'); ?>"></dd>
		</dl>
	</fieldset>
</form>
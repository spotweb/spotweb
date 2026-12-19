<?php
require __DIR__.'/includes/form-messages.inc.php';

if (!showResults($result)) {
    $catParams =
            "'".$editspotform['category']."', ".
            "'".$editspotform['subcata']."', ".
            "'".$editspotform['subcatb']."', ".
            "'".$editspotform['subcatc']."', ".
            "'".$editspotform['subcatd']."', ".
            "'".$editspotform['subcatz']."'";
    $show_delete_button = $tplHelper->allowed(SpotSecurity::spotsec_delete_spot, ''); ?>
<div class="editspotdiv">
	<div></div> <!-- Empty div we can set loading to  -->
	<form class="editspotform postForm" name="editspotform" id="editspotform" action="<?php echo $tplHelper->makeEditSpotAction(); ?>" method="post"  enctype="multipart/form-data">
		<input type="hidden" name="editspotform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editspotform'); ?>">
		<input type="hidden" name="editspotform[messageid]" value="<?php echo htmlspecialchars($editspotform['messageid']); ?>">
		<input type="hidden" name="messageid" value="<?php echo htmlspecialchars($editspotform['messageid']); ?>">
		<input type="hidden" name="editspotform[submitpost]" value="Post">
		<input type="hidden" name="editspotform[randomstr]" value="<?php echo $tplHelper->getCleanRandomString(12); ?>">

		<input type="hidden" name="editspotform[category]" value="<?php echo $editspotform['category']; ?>">
		<input type="hidden" name="editspotform[subcata]" value="<?php echo $editspotform['subcata']; ?>">
		<input type="hidden" name="editspotform[subcatb]" value="<?php echo $editspotform['subcatb']; ?>">
		<input type="hidden" name="editspotform[subcatc]" value="<?php echo $editspotform['subcatc']; ?>">
		<input type="hidden" name="editspotform[subcatd]" value="<?php echo $editspotform['subcatd']; ?>">
		<input type="hidden" name="editspotform[subcatz]" value="<?php echo $editspotform['subcatz']; ?>">
		<fieldset>

		<p class="formNote"><?php
            echo _('The edited spot will not be posted to usenet. The changes will only be visible for users of this Spotweb site.');
    if ($show_delete_button) {
        echo ' '._('Deleting a spot will remove the spot from this Spotweb site only. It will not be removed from other websites and/or other Spotnet clients.');
    } // if
            ?></p>

		<div class="postRow cols3">
			<div class="postField">
				<label id='txtcategory' for='spotcategoryselectbox'><?php echo _('Category'); ?></label>
				<select id='spotcategoryselectbox' name='editspotform[category]' onchange="spotEditCategorySelectChanged(<?php echo $catParams; ?>)">
		<?php foreach (SpotCategories::$_head_categories as $catnr => $catvalue) {
                $selected = ($catnr == $editspotform['category']) ? ' selected="selected"' : ''; ?>
					<option<?php echo $selected; ?> value="<?php echo $catnr; ?>"><?php echo $catvalue; ?></option>
		<?php
            } ?>
				</select>
			</div>
			<div class="postField">
				<label id='txtsubcatz' for='subcatzselectbox'><?php echo _('Type'); ?></label>
				<select id='subcatzselectbox' name='editspotform[subcatz]' onchange="spotEditCategorySelectChanged(<?php echo $catParams; ?>)"></select>
			</div>
			<div class="postField">
				<label id='txtsubcata' for='subcataselectbox'><?php echo _('Format'); ?></label>
				<select id='subcataselectbox' name='editspotform[subcata]'></select>
			</div>
		</div>

		<div class="postField">
			<label for="editspotTitle"><?php echo _('Title'); ?></label>
			<input type="text" id="editspotTitle" name="editspotform[title]" maxlength="60" value="<?php echo htmlspecialchars($editspotform['title'], ENT_QUOTES, 'UTF-8'); ?>">
		</div>

		<div class="postField">
			<label for="editspotform[body]"><?php echo _('Description'); ?></label>
			<textarea name="editspotform[body]" id="editspotform[body]" rows="8"><?php echo htmlspecialchars($editspotform['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
			<?php $smileyTarget = 'editspotform[body]';
    require __DIR__.'/includes/smiley-picker.inc.php'; ?>
		</div>

		<div class="postRow cols2">
			<div class="postField">
				<label for="editspotTag"><?php echo _('Tag'); ?></label>
				<input type="text" id="editspotTag" name="editspotform[tag]" maxlength="99" value="<?php echo htmlspecialchars($editspotform['tag'], ENT_QUOTES, 'UTF-8'); ?>">
			</div>
			<div class="postField">
				<label for="editspotWebsite"><?php echo _('Website'); ?></label>
				<input type="text" id="editspotWebsite" name="editspotform[website]" maxlength="255" value="<?php echo htmlspecialchars($editspotform['website'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://">
			</div>
		</div>

		<div class="postRow cols3">
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatb'><?php echo _('Source'); ?></span>
				<select id='subcatbselectbox' name='editspotform[subcatb][]' multiple='multiple' aria-labelledby='txtsubcatb'></select>
			</div>
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatc'><?php echo _('Language'); ?></span>
				<select id='subcatcselectbox' name='editspotform[subcatc][]' multiple='multiple' aria-labelledby='txtsubcatc'></select>
			</div>
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatd'><?php echo _('Genre'); ?></span>
				<select id='subcatdselectbox' name='editspotform[subcatd][]' multiple='multiple' aria-labelledby='txtsubcatd'></select>
			</div>
		</div>

		<div class="dialogActions postActions">
			<input class="greyButton" type="submit" name="editspotform[submitedit]" value="<?php echo _('Save'); ?>">
			<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
			<?php if ($show_delete_button) { ?>
				<span class="dangerZone"><input class="greyButton" type="submit" name="editspotform[submitdelete]" value="<?php echo _('Delete'); ?>"></span>
			<?php } // if?>
		</div>

		</fieldset>
	</form>
</div>

<script type='text/javascript'>
	spotEditCategorySelectChanged(<?php echo $catParams; ?>);
	enhancePostForm(document.getElementById('editspotform'));
</script>

<?php
}

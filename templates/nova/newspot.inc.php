<?php
require __DIR__.'/includes/form-messages.inc.php';

if (showResults($result)) {
    return;
} // if

?>

<div class="newspotdiv">
	<div></div> <!-- Empty div we can set loading to  -->
	<form class="newspotform postForm" name="newspotform" id="newspotform" action="<?php echo $tplHelper->makePostSpotAction(); ?>" method="post"  enctype="multipart/form-data">
		<input type="hidden" name="newspotform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('newspotform'); ?>">
		<input type="hidden" name="newspotform[newmessageid]" value="">
		<input type="hidden" name="newspotform[submitpost]" value="Post">
		<input type="hidden" name="newspotform[randomstr]" value="<?php echo $tplHelper->getCleanRandomString(12); ?>">
		<fieldset>

		<div class="postRow cols3">
			<div class="postField">
				<label id='txtcategory' for='spotcategoryselectbox'><?php echo _('Category'); ?></label>
				<select id='spotcategoryselectbox' name='newspotform[category]' onchange="categorySelectChanged()">
		<?php foreach (SpotCategories::$_head_categories as $catnr => $catvalue) { ?>
					<option value="<?php echo $catnr; ?>"><?php echo $catvalue; ?></option>
		<?php } ?>
				</select>
			</div>
			<div class="postField">
				<label id='txtsubcatz' for='subcatzselectbox'><?php echo _('Type'); ?></label>
				<select id='subcatzselectbox' name='newspotform[subcatz]' onchange="categorySelectChanged()"></select>
			</div>
			<div class="postField">
				<label id='txtsubcata' for='subcataselectbox'><?php echo _('Format'); ?></label>
				<select id='subcataselectbox' name='newspotform[subcata]'></select>
			</div>
		</div>

		<div class="postField">
			<label for="newspotTitle"><?php echo _('Title'); ?> <span class="charCount" data-for="newspotTitle"></span></label>
			<input type="text" id="newspotTitle" name="newspotform[title]" maxlength="60" value="">
		</div>

		<div class="postField">
			<label for="newspotform[body]"><?php echo _('Description'); ?></label>
			<textarea name="newspotform[body]" id="newspotform[body]" rows="8"><?php echo htmlspecialchars($currentSession['user']['prefs']['newspotdefault_body']); ?></textarea>
			<?php $smileyTarget = 'newspotform[body]';
            require __DIR__.'/includes/smiley-picker.inc.php'; ?>
		</div>

		<div class="postRow cols2">
			<div class="postField">
				<label for="newspotTag"><?php echo _('Tag'); ?></label>
				<input type="text" id="newspotTag" name="newspotform[tag]" maxlength="99" value="<?php echo htmlspecialchars($currentSession['user']['prefs']['newspotdefault_tag']); ?>">
			</div>
			<div class="postField">
				<label for="newspotWebsite"><?php echo _('Website'); ?></label>
				<input type="text" id="newspotWebsite" name="newspotform[website]" maxlength="255" value="" placeholder="https://">
			</div>
		</div>

		<div class="postRow cols2">
			<div class="postField">
				<span class="fieldLabel"><?php echo _('NZB file'); ?></span>
				<label class="filePick">
					<input name="newspotform[nzbfile]" type="file" accept=".nzb">
					<span class="filePickButton"><?php echo _('Choose file'); ?></span>
					<span class="filePickName" data-empty="<?php echo _('No file chosen'); ?>"><?php echo _('No file chosen'); ?></span>
				</label>
			</div>
			<div class="postField">
				<span class="fieldLabel"><?php echo _('Picture'); ?></span>
				<label class="filePick">
					<input name="newspotform[imagefile]" type="file" accept="image/*">
					<span class="filePickButton"><?php echo _('Choose file'); ?></span>
					<span class="filePickName" data-empty="<?php echo _('No file chosen'); ?>"><?php echo _('No file chosen'); ?></span>
				</label>
			</div>
		</div>

		<div class="postRow cols3">
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatb'><?php echo _('Source'); ?></span>
				<select id='subcatbselectbox' name='newspotform[subcatb][]' multiple='multiple' aria-labelledby='txtsubcatb'></select>
			</div>
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatc'><?php echo _('Language'); ?></span>
				<select id='subcatcselectbox' name='newspotform[subcatc][]' multiple='multiple' aria-labelledby='txtsubcatc'></select>
			</div>
			<div class="postField">
				<span class="fieldLabel" id='txtsubcatd'><?php echo _('Genre'); ?></span>
				<select id='subcatdselectbox' name='newspotform[subcatd][]' multiple='multiple' aria-labelledby='txtsubcatd'></select>
			</div>
		</div>

		<div class="dialogActions postActions"><input class="greyButton" type="submit" name="dummySubmit" value="<?php echo _('Add'); ?>"><button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button></div>

		</fieldset>
	</form>
</div>

<script type='text/javascript'>
	categorySelectChanged();
	enhancePostForm(document.getElementById('newspotform'));
</script>

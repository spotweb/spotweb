<?php
require __DIR__.'/includes/form-messages.inc.php';

// Rendered without a result, e.g. as the new-filter dialog
if (!isset($result)) {
    $result = new Dto_FormResult('notsubmitted');
} // if

if ((isset($lastformaction) && ($lastformaction == 'exportfilters'))) {
    $this->sendContentTypeHeader('xml');
    header('Content-Disposition: attachment; filename="spotwebfilters.xml"');

    echo $result->getData('filters');

    return;
} // if

if ((isset($lastformaction) && ($lastformaction == 'importfilters'))) {
    if ($result->isSuccess()) {
        $tplHelper->redirect($http_referer);
    } // if
} // if

if (showResults($result)) {
    return;
} // if

$filterIcons = $tplHelper->getFilterIcons();

if (!$result->isSubmitted()) {
    $isNew = (isset($data['isnew']));

    if ((!$isNew) && (isset($data['filterid']))) {
        $filter = $tplHelper->getUserFilter($data['filterid']);
    } else {
        $filter = ['id' => 9999, 'title' => '', 'icon' => ''];
    } // if?>

	<form class="editfilterform" name="editfilterform" action="<?php echo $tplHelper->makeEditFilterAction(); ?>" method="post">
			<input type="hidden" name="editfilterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>">
<?php if (!$isNew) { ?>			
			<input type="hidden" name="filterid" value="<?php echo (int) $filter['id']; ?>">
<?php } else {  ?>
			<input type="hidden" name="filterid" value="9999">
			<input type="hidden" name="editfilterform[tree]" value="<?php echo isset($search['tree']) ? htmlspecialchars($search['tree'], ENT_QUOTES, 'UTF-8') : ''; ?>" />
			<input type="hidden" name="editfilterform[valuelist]" value="<?php echo htmlspecialchars(implode('&', array_map('urlencode', (isset($search['value']) ? $search['value'] : []))), ENT_QUOTES, 'UTF-8'); ?>" />
			<input type="hidden" name="editfilterform[sorton]" value="<?php echo htmlspecialchars($sortby, ENT_QUOTES, 'UTF-8'); ?>" />
			<input type="hidden" name="editfilterform[sortorder]" value="<?php echo htmlspecialchars($sortdir, ENT_QUOTES, 'UTF-8'); ?>" />
<?php } ?>
		<fieldset>
		<dl>
			<dt><label for="editfilterform[title]"><?php echo _('Name'); ?></label></dt>
			<dd>
				<input type="text" name="editfilterform[title]" value="<?php echo htmlspecialchars($filter['title']); ?>" />
			</dd>

			<dt><label for="editfilterform[icon]"><?php echo _('Icon'); ?></label></dt>
			<dd>
				<select name="editfilterform[icon]">
<?php
                foreach ($filterIcons as $icon => $desc) {
                    echo '<option '.($filter['icon'] == $icon ? 'selected="selected"' : '')."value='".$icon."'>".$desc.'</option>';
                } // foreach?>
				</select>
			</dd>

			<dt><label for="editfilterform[enablenotify]"><?php echo _('Notify me when this filter has new spots?'); ?></label></dt>
			<dd>
				<input type="checkbox" name="editfilterform[enablenotify]" value="1" <?php if ((isset($filter['enablenotify'])) && ($filter['enablenotify'])) {
                    echo ' checked="checked" ';
                } ?> />
			</dd>
			
			<dd class="formActions dialogActions">
<?php if ($isNew) { ?>
				<input class="greyButton" type="submit" name="editfilterform[submitaddfilter]" value="<?php echo _('Add'); ?>">
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
<?php } else { ?>
				<input class="greyButton" type="submit" name="editfilterform[submitchangefilter]" value="<?php echo _('Save'); ?>">
				<button type="button" class="greyButton" onclick="return cancelForm(this)"><?php echo _('Cancel'); ?></button>
				<span class="dangerZone"><input class="greyButton" type="submit" name="editfilterform[submitremovefilter]" value="<?php echo _('Delete'); ?>"></span>
<?php } ?>
			</dd>
		</dl>
		</fieldset>
	</form>
<?php
} // if not only  xml

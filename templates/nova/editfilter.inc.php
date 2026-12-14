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

if ((isset($lastformaction) && ($lastformaction == 'importfilters') && empty($jsonresult))) {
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
    $parentId = isset($data['parentid']) ? (int) $data['parentid'] : 0;

    if ((!$isNew) && (isset($data['filterid']))) {
        $filter = $tplHelper->getUserFilter($data['filterid']);
        if ($filter === false) {
            echo '<p>'._('This filter does not exist').'</p>';

            return;
        } // if
        $filterValues = array_map('urldecode', explode('&', (string) $filter['valuelist']));
    } elseif (isset($data['blank'])) {
        // From the filter list: start empty
        $filter = ['id' => 9999, 'title' => '', 'icon' => 'custom', 'tree' => '', 'sorton' => '', 'sortorder' => '', 'enablenotify' => false];
        $filterValues = [];
    } else {
        // "Save search as filter": start from the current search
        $filter = ['id' => 9999, 'title' => '', 'icon' => 'custom', 'tree' => isset($search['tree']) ? $search['tree'] : '',
            'sorton' => $sortby, 'sortorder' => $sortdir, 'enablenotify' => false, ];
        $filterValues = isset($search['value']) ? (array) $search['value'] : [];
    } // else

    $values = $tplHelper->splitFilterValues($filterValues);
    if (!isset($filterIcons[$filter['icon']]) && ($filter['icon'] !== '')) {
        $filterIcons = [$filter['icon'] => $filter['icon']] + $filterIcons;
    } // if

    $parentTitle = '';
    if ($isNew && $parentId > 0) {
        $parent = $tplHelper->getUserFilter($parentId);
        $parentTitle = ($parent !== false) ? $parent['title'] : '';
    } // if

    $textFields = ['Title' => _('Title'), 'Poster' => _('Poster'), 'Tag' => _('Tag'), 'SpotterID' => _('SpotterID')];
    $ageLabels = array_combine($tplHelper->getFilterAgeLimits(), [_('1 day'), _('3 days'), _('1 week'), _('2 weeks'), _('1 month'), _('3 months'), _('6 months'), _('1 year')]);
    $sortFields = ['' => _('Default'), 'stamp' => _('Date'), 'title' => _('Title'), 'poster' => _('Poster'), 'commentcount' => _('Comments'), 'spotrating' => _('Rating'), 'filesize' => _('Size'), 'category' => _('Category'), 'subcata' => _('Format')];

    $esc = function ($s) {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }; ?>

	<form class="editfilterform filterEditor" name="editfilterform" action="<?php echo $tplHelper->makeEditFilterAction(); ?>" method="post">
		<input type="hidden" name="editfilterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>">
		<input type="hidden" name="filterid" value="<?php echo $isNew ? 9999 : (int) $filter['id']; ?>">
		<input type="hidden" name="editfilterform[editcontents]" value="1">
		<input type="hidden" name="editfilterform[tree]" value="<?php echo $esc($filter['tree']); ?>">
		<input type="hidden" name="editfilterform[valuelist]" value="">
<?php if ($isNew) { ?>
		<input type="hidden" name="editfilterform[tparent]" value="<?php echo $parentId; ?>">
<?php } ?>
		<fieldset>
		<dl>
<?php if ($parentTitle !== '') { ?>
			<dd class="filterParent"><?php echo sprintf(_('Added under "%s"'), $esc($parentTitle)); ?></dd>
<?php } ?>
			<dt><label for="filterTitle"><?php echo _('Name'); ?></label></dt>
			<dd>
				<input type="text" id="filterTitle" name="editfilterform[title]" maxlength="128" required value="<?php echo $esc($filter['title']); ?>" />
			</dd>

			<dt id="filterIconLabel"><?php echo _('Icon'); ?></dt>
			<dd>
				<div class="iconGrid" role="radiogroup" aria-labelledby="filterIconLabel">
<?php foreach ($filterIcons as $icon => $desc) {
        $iconClass = str_replace('.png', '', $icon); ?>
					<label class="iconChoice" title="<?php echo $esc($desc); ?>"><input type="radio" name="editfilterform[icon]" value="<?php echo $esc($icon); ?>"<?php echo ($filter['icon'] == $icon) ? ' checked' : ''; ?>><span class="spoticon spoticon-<?php echo $esc($iconClass); ?>" aria-hidden="true"></span><span class="visuallyHidden"><?php echo $esc($desc); ?></span></label>
<?php
    } // foreach?>
				</div>
			</dd>

			<dt><?php echo _('Categories'); ?></dt>
			<dd>
				<p class="fieldHint"><?php echo _('Tick to include a category, untick it again to exclude it. Nothing ticked: all categories.'); ?></p>
				<div class="filterTree" data-tree="<?php echo $esc($filter['tree']); ?>"><p class="filterTreeLoading"><?php echo _('Loading...'); ?></p></div>
			</dd>

			<dt><?php echo _('Search terms'); ?></dt>
			<dd>
				<ul class="filterConditions">
<?php foreach ($values['text'] as $condition) { ?>
					<li class="filterCondition" data-booloper="<?php echo $esc($condition['booloper']); ?>">
						<select class="conditionField" aria-label="<?php echo _('Search on:'); ?>">
<?php foreach ($textFields as $field => $label) { ?>
							<option value="<?php echo $field; ?>"<?php echo (strcasecmp($condition['fieldname'], $field) == 0) ? ' selected' : ''; ?>><?php echo $label; ?></option>
<?php } ?>
						</select>
						<input type="text" class="conditionValue" value="<?php echo $esc($condition['value']); ?>" aria-label="<?php echo _('Search term'); ?>">
						<button type="button" class="iconButton removeCondition" title="<?php echo _('Remove'); ?>" aria-label="<?php echo _('Remove'); ?>"></button>
					</li>
<?php } ?>
				</ul>
				<template class="conditionTemplate">
					<li class="filterCondition" data-booloper="DEF">
						<select class="conditionField" aria-label="<?php echo _('Search on:'); ?>">
<?php foreach ($textFields as $field => $label) { ?>
							<option value="<?php echo $field; ?>"><?php echo $label; ?></option>
<?php } ?>
						</select>
						<input type="text" class="conditionValue" value="" aria-label="<?php echo _('Search term'); ?>">
						<button type="button" class="iconButton removeCondition" title="<?php echo _('Remove'); ?>" aria-label="<?php echo _('Remove'); ?>"></button>
					</li>
				</template>
				<button type="button" class="greyButton addCondition"><?php echo _('Add search term'); ?></button>

<?php if (!empty($values['other'])) { ?>
				<ul class="otherConditions">
<?php foreach ($values['other'] as $other) { ?>
					<li class="otherCondition" data-value="<?php echo $esc($other['raw']); ?>"><span><?php echo $esc($other['label']); ?></span><button type="button" class="iconButton removeCondition" title="<?php echo _('Remove'); ?>" aria-label="<?php echo _('Remove'); ?>"></button></li>
<?php } ?>
				</ul>
<?php } ?>
			</dd>

			<dt><label for="filterAge"><?php echo _('Limit age'); ?></label></dt>
			<dd>
				<select id="filterAge" class="filterAge">
					<option value=""><?php echo _('Show all'); ?></option>
<?php foreach ($ageLabels as $age => $label) { ?>
					<option value="<?php echo $esc($age); ?>"<?php echo ($values['age'] === $age) ? ' selected' : ''; ?>><?php echo $label; ?></option>
<?php } ?>
				</select>
			</dd>

			<dt><label for="filterSortOn"><?php echo _('Sort by'); ?></label></dt>
			<dd class="filterSort">
				<select id="filterSortOn" name="editfilterform[sorton]">
<?php foreach ($sortFields as $field => $label) { ?>
					<option value="<?php echo $field; ?>"<?php echo (strtolower((string) $filter['sorton']) === $field) ? ' selected' : ''; ?>><?php echo $label; ?></option>
<?php } ?>
				</select>
				<select name="editfilterform[sortorder]" aria-label="<?php echo _('Direction'); ?>">
					<option value="DESC"<?php echo (strtoupper((string) $filter['sortorder']) !== 'ASC') ? ' selected' : ''; ?>><?php echo _('Descending'); ?></option>
					<option value="ASC"<?php echo (strtoupper((string) $filter['sortorder']) === 'ASC') ? ' selected' : ''; ?>><?php echo _('Ascending'); ?></option>
				</select>
			</dd>

			<dt><label for="filterNotify"><?php echo _('Notify me when this filter has new spots?'); ?></label></dt>
			<dd>
				<input type="checkbox" id="filterNotify" name="editfilterform[enablenotify]" value="1" <?php echo !empty($filter['enablenotify']) ? 'checked' : ''; ?> />
			</dd>

			<dd class="filterCount" aria-live="polite"></dd>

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
	<script>initFilterEditor($('form.filterEditor').last());</script>
<?php
} // if not only  xml

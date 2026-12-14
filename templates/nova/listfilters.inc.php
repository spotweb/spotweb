			<div class='filter filterManager'>
				<div class="filterManagerHead">
					<p class="filterListHint"><?php echo _('Click a filter to change it. Drag filters to change their order or nesting.'); ?></p>
					<button type="button" class="greyButton primary" onclick="return openFilterEditor()"><?php echo _('New filter'); ?></button>
				</div>
				<ul id='sortablefilterlist' class='filterlist'>
<?php
    function processFilters($tplHelper, $filterList)
    {
        $addTitle = htmlspecialchars(_('Add a filter under this one'), ENT_QUOTES, 'UTF-8');
        $copyTitle = htmlspecialchars(_('Duplicate'), ENT_QUOTES, 'UTF-8');
        $deleteTitle = htmlspecialchars(_('Delete'), ENT_QUOTES, 'UTF-8');

        foreach ($filterList as $filter) {
            $id = (int) $filter['id'];
            $title = htmlspecialchars($filter['title'], ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars(str_replace('.png', '', $filter['icon']), ENT_QUOTES, 'UTF-8');

            echo '<li class="sortable-element-class '.$tplHelper->filter2cat($filter['tree']).'" id="orderfilterslist_'.$id.'">';
            echo '<div class="filterRow"><a href="" onclick="return openFilterEditor('.$id.')">';
            echo '<span class="spoticon spoticon-'.$icon.'">&nbsp;</span><span class="filterName">'.$title.'</span></a>';
            echo '<span class="rowActions">';
            echo '<button type="button" class="iconButton addSubFilter" onclick="return openFilterEditor(null, '.$id.')" title="'.$addTitle.'" aria-label="'.$addTitle.' ('.$title.')"></button>';
            echo '<button type="button" class="iconButton copyFilter" onclick="return duplicateFilter('.$id.')" title="'.$copyTitle.'" aria-label="'.$copyTitle.' ('.$title.')"></button>';
            echo '<button type="button" class="iconButton deleteFilter" onclick="return deleteFilter(this, '.$id.')" title="'.$deleteTitle.'" aria-label="'.$deleteTitle.' ('.$title.')"></button>';
            echo '</span></div>';

            if (!empty($filter['children'])) {
                echo '<ul>';
                processFilters($tplHelper, $filter['children']);
                echo '</ul>';
            } // if

            echo '</li>'.PHP_EOL;
        } // foreach
    } // processFilters

    processFilters($tplHelper, $tplHelper->getUserFilterList());
?>
				</ul>

				<!-- We need our own editdialogdiv because this form can be embedded into another dialog as a whole -->
				<div id='editfilterdialogdiv'></div>

				<form class="editfilterform" name="editfilterform" action="<?php echo $tplHelper->makeEditFilterAction(); ?>" method="post">
					<input type="hidden" name="editfilterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>">
					<input type="hidden" name="filterid" value="9999">
					<fieldset class="manageFilters">
						<input class="greyButton" type="submit" name="editfilterform[submitexportfilters]" value="<?php echo _('Download your filters'); ?>">
						<input class="greyButton" onclick="ajaxSubmitFormWithCb('?page=editfilter', this, function(xml) { refreshTab('edituserpreferencetabs')}); return false;" type="submit" name="editfilterform[submitdiscardfilters]" value="<?php echo _('Restore filter to default'); ?>">
	<?php if ($tplHelper->allowed(SpotSecurity::spotsec_set_filters_as_default, '')) { ?>
						<input class="greyButton" onclick="ajaxSubmitFormWithCb('?page=editfilter', this, function(xml) { refreshTab('edituserpreferencetabs')}); return false;" type="submit" name="editfilterform[submitsetfiltersasdefault]" value="<?php echo _('Use these filters as standard'); ?>">
	<?php } ?>
					</fieldset>
				</form>

				<form class="editfilterform importFilters" name="importfilterform" action="<?php echo $tplHelper->makeEditFilterAction(); ?>" method="post" enctype="multipart/form-data" onsubmit="return false">
					<input type="hidden" name="editfilterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>">
					<input type="hidden" name="MAX_FILE_SIZE" value="3072000" />
					<fieldset class="uploadFilters">
						<h4><?php echo _('Upload filters'); ?></h4>
						<p class="fieldHint"><?php echo _('A file made with "Download your filters", here or in another Spotweb, or with Spotweb Filter Creator.'); ?></p>
						<input name="editfilterform[filterimport]" type="file" accept=".xml,text/xml,application/xml" aria-label="<?php echo _('Filter file'); ?>" />
						<div class="importMode" role="radiogroup" aria-label="<?php echo _('Upload filters'); ?>">
							<label><input type="radio" name="editfilterform[importmode]" value="append" checked> <?php echo _('Add to my filters'); ?></label>
							<label><input type="radio" name="editfilterform[importmode]" value="replace"> <?php echo _('Replace my filters'); ?></label>
						</div>
						<button type="button" class="greyButton" onclick="return importFilters(this)"><?php echo _('Upload filters'); ?></button>
						<ul class="formerrors"></ul>
					</fieldset>
				</form>
			</div>

<script type='text/javascript'>
var editfilterformcsrfcookie = '<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>';
</script>

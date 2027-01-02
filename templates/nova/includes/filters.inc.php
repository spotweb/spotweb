<?php
    SpotTiming::start('tpl:filters');
    $count_newspots = ($currentSession['user']['prefs']['count_newspots']);
    $show_multinzb_checkbox = ($currentSession['user']['prefs']['show_multinzb']);
?>
		
			<div id="toolbar">
				<a class="brand" href="<?php echo $tplHelper->makeBaseUrl('path'); ?>"><?php require __DIR__.'/logo.inc.php'; ?>Spotweb</a>
				<div class="notifications">
					<?php if ($show_multinzb_checkbox) { ?>
					<p class="multinzb" role="group" aria-label="<?php echo _('MultiNZB'); ?>">
						<button type="button" class="multiDownload" onclick="downloadMultiNZB(spotweb_nzbhandler_type)" title="<?php echo _('MultiNZB'); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg><span class="count" aria-live="polite"></span></button><button type="button" class="multiClear" onclick="uncheckMultiNZB()" title="<?php echo _('Reset selection'); ?>" aria-label="<?php echo _('Reset selection'); ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
					</p>
					<?php } ?>
				</div>

				<div class="toolbarButton logininfo dropdown right"><ul>
					<li><p><a tabindex="0"
<?php if ($currentSession['user']['userid'] != SPOTWEB_ANONYMOUS_USERID) { ?>
					title="<?php echo sprintf(_('Last seen: %s ago'), $tplHelper->formatDate($currentSession['user']['lastvisit'], 'lastvisit')); ?>"
					><?php echo $currentSession['user']['username']; ?></a></p>
<?php } else { ?>
					><?php echo _('Log in'); ?></a></p>
<?php } ?>
					<ul>
<?php if (($tplHelper->allowed(SpotSecurity::spotsec_perform_login, '')) && ($currentSession['user']['userid'] == $settings->get('nonauthenticated_userid'))) { ?>
					<li><a href="<?php echo $tplHelper->makeLoginAction(); ?>" onclick="return openDialog('editdialogdiv', '<?php echo _('Login'); ?>', '?page=login&data[htmlheaderssent]=true', null, 'autoclose', function() { window.location.reload(); }, null); "><?php echo _('Login'); ?></a></li>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_create_new_user, '')) { ?>
						<li><a href="" onclick="return openDialog('editdialogdiv', '<?php echo _('Add user'); ?>', '?page=createuser', null, 'showresultsonly', null, null); "><?php echo _('Add user'); ?></a></li>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_edit_own_user, '')) { ?>
						<li><a href="<?php echo $tplHelper->makeEditUserUrl($currentSession['user']['userid'], 'edit'); ?>" onclick="return openDialog('editdialogdiv', <?php echo $tplHelper->jsString(_('Change user')); ?>, '?page=edituser&userid=<?php echo $currentSession['user']['userid'] ?>', null, 'autoclose',  function() { window.location.reload(); }, null);"><?php echo _('Change user'); ?></a></li>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_perform_logout, '')) { ?>
						<li><a href="#" onclick="userLogout(); return false;"><?php echo _('Log out'); ?></a></li>
<?php } ?>
					</ul></li>
				</ul></div>

<?php if (
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_own_userprefs, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_view_spotweb_updates, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_settings, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_other_users, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_securitygroups, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_list_all_users, ''))
         ) { ?>
				<div class="toolbarButton config dropdown right"><ul>
					<li><p><a tabindex="0"><?php echo _('Config'); ?></a></p>
					<ul>
	<?php if ($tplHelper->allowed(SpotSecurity::spotsec_edit_own_userprefs, '')) { ?>
						<li><a href="<?php echo $tplHelper->makeEditUserPrefsUrl($currentSession['user']['userid']); ?>"><?php echo _('Change preferences'); ?></a></li>
	<?php } ?>
	<?php if (
            ($tplHelper->allowed(SpotSecurity::spotsec_view_spotweb_updates, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_settings, ''))
    ) { ?>
						<li><a href="?page=editsettings"><?php echo _('Settings'); ?></a></li>
	<?php } ?>
	<?php if (
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_other_users, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_edit_securitygroups, ''))
                ||
            ($tplHelper->allowed(SpotSecurity::spotsec_list_all_users, ''))
         ) { ?>
					<li><a href="?page=render&amp;tplname=usermanagement"><?php echo _('User &amp; group management'); ?></a></li>
	<?php } ?>
					</ul></li>
				</ul></div>
<?php
    }
?>

<?php
    // Opens the download-client panel; only clients with an API (SABnzbd, NZBGet) have one
    $nzbAction = $currentSession['user']['prefs']['nzbhandling']['action'];
    $showSabBar = $tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '')
        && $nzbAction != 'disable'
        && $tplHelper->allowed(SpotSecurity::spotsec_download_integration, $nzbAction)
        && $tplHelper->allowed(SpotSecurity::spotsec_use_sabapi, '')
        && $tplHelper->getNzbHandlerApiSupport() !== false;
    if ($showSabBar) {
        $sabTitle = htmlspecialchars(sprintf(_('Open "%s" panel'), $tplHelper->getNzbHandlerName()), ENT_QUOTES); ?>
				<button type="button" class="iconButton sabToggle" onclick="toggleSabBar()" aria-pressed="false" title="<?php echo $sabTitle; ?>" aria-label="<?php echo $sabTitle; ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h10M4 12h10M4 18h7M18 9v9M15 15l3 3 3-3"/></svg></button>
<?php
    } ?>

<?php if ($tplHelper->allowed(SpotSecurity::spotsec_post_spot, '') && $currentSession['user']['userid'] > SPOTWEB_ADMIN_USERID) { ?>
				<div class="toolbarButton addspot"><p><a role="button" tabindex="0" onclick="return openDialog('editdialogdiv', '<?php echo _('Add spot'); ?>', '<?php echo $tplHelper->getPageUrl('postspot'); ?>', function() { new SpotPosting().postNewSpot(this.form, postSpotUiStart, postSpotUiDone); return false; }, 'autoclose', null, null);" title='<?php echo _('Add spot'); ?>'><?php echo _('Add spot'); ?></a></p></div>
<?php } ?>


<?php if ($tplHelper->allowed(SpotSecurity::spotsec_perform_search, '')) { ?>
				<form id="filterform" action="<?php echo $tplHelper->makeSelfUrl('')?>" onsubmit="return submitFilterBtn(this)">
				<input type="hidden" id="searchfilter-includeprevfilter-toggle" name="search[includeinfilter]" value="false" />
<?php
    // The form shows one text search; with several they are listed under "Active filters"
    $searchType = 'Title';
    $searchText = '';

    // Also picks up the size, report count and age for their controls
    $textSearchCount = 0;
    foreach ($parsedsearch['filterValueList'] as $filterType) {
        if (in_array($filterType['fieldname'], ['Titel', 'Title', 'Poster', 'Tag', 'SpotterID'])) {
            $searchType = ($filterType['fieldname'] == 'Titel') ? 'Title' : $filterType['fieldname'];
            $searchText = $filterType['value'];
            $textSearchCount++;
        } elseif ($filterType['fieldname'] == 'filesize' && $filterType['operator'] == '>') {
            $minFilesize = $filterType['value'];
        } elseif ($filterType['fieldname'] == 'filesize' && $filterType['operator'] == '<') {
            $maxFilesize = $filterType['value'];
        } elseif ($filterType['fieldname'] == 'reportcount' && $filterType['operator'] == '<=') {
            $maxReportCount = $filterType['value'];
        } elseif ($filterType['fieldname'] == 'date') {
            $ageFilter = $filterType['operator'].$filterType['value'];
        } // if
    } // foreach

    $tmpSort = $tplHelper->getActiveSorting();
    $sortType = strtolower($tmpSort['friendlyname']);
    $sortOrder = strtolower($tmpSort['direction']);

    // Without an explicit sort, preselect the user's default sort field
    if (empty($sortType)) {
        $sortType = $currentSession['user']['prefs']['defaultsortfield'];
        $sortOrder = in_array($sortType, ['stamp', 'spotrating', 'commentcount']) ? 'desc' : 'asc';
    } // if

    if ($textSearchCount > 1) {
        $searchText = '';
        $searchType = 'Title';
    } // if

    // The current filters (text, New, Watchlist...), for searching within them;
    // size, report count and age are sent by their own controls
    foreach ($parsedsearch['filterValueList'] as $filterType) {
        $condition = $filterType['fieldname'].$filterType['operator'];
        $hasControl = in_array($condition, ['filesize>', 'filesize<'])
            || ($condition == 'reportcount<=' && $settings->get('retrieve_reports'))
            || ($condition == 'date>' && in_array($filterType['value'], $tplHelper->getFilterAgeLimits(), true));
        if (!$hasControl) {
            $currentValue = implode(':', [$filterType['fieldname'], $filterType['operator'], $filterType['booloper'], $filterType['value']]);
            echo '<input data-currentfilter="true" type="hidden" name="search[value][]" value="'.htmlspecialchars($currentValue, ENT_QUOTES, 'utf-8').'">';
        } // if
    } // foreach
?>


<script type='text/javascript'>
    var sliderMinFileSize = <?php echo (isset($minFilesize) && is_numeric($minFilesize)) ? $minFilesize : '0'; ?>;
    var sliderMaxFileSize = <?php echo (isset($maxFilesize) && is_numeric($maxFilesize)) ? $maxFilesize : (1024 * 1024 * 1024) * 512; ?>;
    var sliderMaxReportCount = <?php echo (isset($maxReportCount) && is_numeric($maxReportCount)) ? $maxReportCount : '21'; ?>;
</script>

				<div><input type="hidden" id="search-tree" name="search[tree]" value="<?php echo htmlspecialchars($tplHelper->categoryListToDynatree(), ENT_QUOTES, 'UTF-8'); ?>"></div>

					<div class="search"><input class='searchbox' type="text" name="search[text]" autocomplete="off" data-history-remove="<?php echo htmlspecialchars(_('Remove from search history'), ENT_QUOTES); ?>" value="<?php echo htmlspecialchars($searchText); ?>" placeholder="<?php echo _('Search spots'); ?>" aria-label="<?php echo _('Search spots'); ?>"><input type='submit' class="filtersubmit" value='<?php echo _('Within filter'); ?>' onclick='$("#searchfilter-includeprevfilter-toggle").val("true");' title='<?php echo _('Search within current filters'); ?>'><input type='submit' class="filtersubmit default" onclick='$("#searchfilter-includeprevfilter-toggle").val(""); return true;' value='<?php echo _('Search'); ?>' title='<?php echo _('Search'); ?>'></div>

					<div class="sidebarPanel advancedSearch">
					<h4><a role="button" tabindex="0" class="toggle" onclick="toggleSidebarPanel('.advancedSearch')" title="<?php echo _("Close 'Advanced Search'"); ?>">[x]</a><?php echo _('Search on:'); ?></h4>
						<ul class="search <?php echo ' fourcol'; ?>">
							<li> <input type="radio" name="search[type]" value="Title" id="searchtype-Title" <?php echo $searchType == 'Title' ? 'checked="checked"' : '' ?> ><label for="searchtype-Title"><?php echo _('Title'); ?></label></li>
							<li> <input type="radio" name="search[type]" value="Poster" id="searchtype-Poster" <?php echo $searchType == 'Poster' ? 'checked="checked"' : '' ?> ><label for="searchtype-Poster"><?php echo _('Poster'); ?></label></li>
							<li> <input type="radio" name="search[type]" value="Tag" id="searchtype-Tag" <?php echo $searchType == 'Tag' ? 'checked="checked"' : '' ?> ><label for="searchtype-Tag"><?php echo _('Tag'); ?></label></li>
							<li> <input type="radio" name="search[type]" value="SpotterID" id="searchtype-SpotterID" <?php echo $searchType == 'SpotterID' ? 'checked="checked"' : '' ?> ><label for="searchtype-SpotterID"><?php echo _('SpotterID'); ?></label></li>
						</ul>

<?php
    if ($textSearchCount > 0) {
        ?>
						<h4><?php echo _('Active filters:'); ?></h4>
						<table class='search currentfilterlist'>
<?php
    foreach ($parsedsearch['filterValueList'] as $filterIndex => $filterType) {
        if (in_array($filterType['fieldname'], ['Titel', 'Title', 'Poster', 'Tag', 'SpotterID'])) {
            $removeLabel = htmlspecialchars(_('Remove filter'), ENT_QUOTES, 'UTF-8'); ?>
							<tr> <th> <?php echo ($filterType['fieldname'] == 'Title') ? _('Title') : _($filterType['fieldname']); ?> </th> <td> <?php echo htmlspecialchars($filterType['booloper'], ENT_QUOTES, 'UTF-8'); ?> </td> <td> <?php echo htmlentities($filterType['value'], ENT_QUOTES, 'UTF-8'); ?> </td> <td> <a class="removeFilter" href="<?php echo $tplHelper->getSearchUrlWithoutValue($filterIndex); ?>" title="<?php echo $removeLabel; ?>" aria-label="<?php echo $removeLabel; ?>">x</a> </td> </tr>
<?php
        } // if
    } // foreach
?>
						</table>
<?php
    }
?>
						 <h4><?php echo _('Sort by'); ?>:</h4>
						<input type="hidden" name="sortdir" value="<?php echo ($sortOrder == 'desc') ? 'DESC' : 'ASC'; ?>">
<?php // A sort without a button here (size, category) is kept until one is picked
    if (!in_array($sortType, ['', 'title', 'poster', 'stamp', 'commentcount', 'spotrating'])) { ?>
						<input type="hidden" name="sortby" value="<?php echo htmlspecialchars($sortType, ENT_QUOTES, 'UTF-8'); ?>">
<?php } ?>
						<ul class="search sorting threecol">
							<li> <input type="radio" name="sortby" value="" id="sortby-relevance" <?php echo $sortType == '' ? 'checked="checked"' : '' ?>><label for="sortby-relevance"><?php echo _('Relevance'); ?></label> </li>
							<li> <input type="radio" name="sortby" value="title" id="sortby-title" <?php echo $sortType == 'title' ? 'checked="checked"' : '' ?>><label for="sortby-title"><?php echo _('Title'); ?></label> </li>
							<li> <input type="radio" name="sortby" value="poster" id="sortby-poster" <?php echo $sortType == 'poster' ? 'checked="checked"' : '' ?>><label for="sortby-poster"><?php echo _('Poster'); ?></label> </li>
							<li> <input type="radio" name="sortby" value="stamp" id="sortby-stamp" <?php echo $sortType == 'stamp' ? 'checked="checked"' : '' ?>><label for="sortby-stamp"><?php echo _('Date'); ?></label> </li>
							<li> <input type="radio" name="sortby" value="commentcount" id="sortby-commentcount" <?php echo $sortType == 'commentcount' ? 'checked="checked"' : '' ?>><label for="sortby-commentcount"><?php echo _('Comments'); ?></label> </li>
							<li> <input type="radio" name="sortby" value="spotrating" id="sortby-spotrating" <?php echo $sortType == 'spotrating' ? 'checked="checked"' : '' ?>><label for="sortby-spotrating"><?php echo _('Rating'); ?></label> </li>
						</ul>

						<h4><?php echo _('Limit age'); ?></h4>
						<ul class="search age onecol">
<?php if (!isset($ageFilter)) {
    $ageFilter = '';
} ?>
							<li><select name="search[value][]">
								<option value=""><?php echo _('Show all'); ?></option>
								<option value="date:>:DEF:-1 day" <?php echo $ageFilter == '>-1 day' ? 'selected="selected"' : '' ?>><?php echo _('1 day'); ?></option>
								<option value="date:>:DEF:-3 days" <?php echo $ageFilter == '>-3 days' ? 'selected="selected"' : '' ?>><?php echo _('3 days'); ?></option>
								<option value="date:>:DEF:-1 week" <?php echo $ageFilter == '>-1 week' ? 'selected="selected"' : '' ?>><?php echo _('1 week'); ?></option>
								<option value="date:>:DEF:-2 weeks" <?php echo $ageFilter == '>-2 weeks' ? 'selected="selected"' : '' ?>><?php echo _('2 weeks'); ?></option>
								<option value="date:>:DEF:-1 month" <?php echo $ageFilter == '>-1 month' ? 'selected="selected"' : '' ?>><?php echo _('1 month'); ?></option>
								<option value="date:>:DEF:-3 months" <?php echo $ageFilter == '>-3 months' ? 'selected="selected"' : '' ?>><?php echo _('3 months'); ?></option>
								<option value="date:>:DEF:-6 months" <?php echo $ageFilter == '>-6 months' ? 'selected="selected"' : '' ?>><?php echo _('6 months'); ?></option>
								<option value="date:>:DEF:-1 year" <?php echo $ageFilter == '>-1 year' ? 'selected="selected"' : '' ?>><?php echo _('1 year'); ?></option>
							</select></li>
						</ul>
					
						<h4><?php echo _('Size'); ?></h4>
						<input type="hidden" name="search[value][]" id="min-filesize" />
						<input type="hidden" name="search[value][]" id="max-filesize" />
						<div id="human-filesize"></div>
						<div id="slider-filesize"></div>

						<h4><?php echo _('Categories'); ?></h4>
						<div id="tree"></div>
						<ul class="search clearCategories onecol">
							<li> <input type="checkbox" name="search[unfiltered]" value="true" id="search-unfiltered" <?php echo $parsedsearch['unfiltered'] == 'true' ? 'checked="checked"' : '' ?>>
							
							<label for="search-unfiltered"><?php echo _("Don't use categories"); ?></label> </li>
						</ul>

<?php if ($settings->get('retrieve_reports')) { ?>
						<h4><?php echo _('Number of reports'); ?></h4>
						<input type="hidden" name="search[value][]" id="max-reportcount" />
						<div id="human-reportcount"></div>
						<div id="slider-reportcount"></div>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_keep_own_filters, '')) { ?>
						<h4><?php echo _('Filters'); ?></h4>
						<a role="button" tabindex="0" onclick="return openDialog('editdialogdiv', '<?php echo _('Add a filter'); ?>', '?page=render&amp;tplname=editfilter&amp;data[isnew]=true<?php echo addcslashes($tplHelper->convertTreeFilterToQueryParams().$tplHelper->convertTextFilterToQueryParams().$tplHelper->convertSortToQueryParams(), "\\\'\"&\n\r<>"); ?>', null, 'autoclose', null, null); " class="greyButton addFilter"><?php echo _('Save search as filter'); ?></a>
<?php } ?>
				</div>
			</form>
<?php } // if perform search?>

<?php // Download-client status bar: a second toolbar row, opened from the toolbar button
if ($showSabBar) {
    $sabCloseTitle = htmlspecialchars(sprintf(_('Close the %s panel'), $tplHelper->getNzbHandlerName()), ENT_QUOTES); ?>
				<div class="sabStatusBar sabnzbdPanel" role="region" aria-label="<?php echo htmlspecialchars($tplHelper->getNzbHandlerName(), ENT_QUOTES); ?>" hidden>
					<input class="apikey" type="hidden" value="<?php echo $tplHelper->apiToHash($currentSession['user']['apikey']); ?>">
					<span class="sabState" data-state="loading"><?php echo _('Loading...'); ?></span>
					<canvas id="graph" class="sabSpark" aria-hidden="true"></canvas>
					<span class="sabStat"><span class="label"><?php echo _('Speed'); ?></span><span class="value speed">-</span></span>
					<span class="sabStat sabTime"><span class="label"><?php echo _('Remaining'); ?></span><span class="value timeleft">-</span></span>
					<span class="sabStat sabTime"><span class="label"><?php echo _('ETA'); ?></span><span class="value eta">-</span></span>
					<span class="sabCurrent none"><span class="sabCurrentTop"><span class="name"></span><span class="pct"></span></span><span class="sabBar"><span class="fill"></span></span></span>
					<span class="sabStat sabDisk"><span class="label"><?php echo _('Free storage'); ?></span><span class="value diskspace">-</span></span>
<?php // SABnzbd category for the next sends; "Automatic" keeps Spotweb's own category mapping
    if (in_array($nzbAction, ['push-sabnzbd', 'client-sabnzbd'])) { ?>
					<label class="sabCat"><span class="lbl"><?php echo _('Category'); ?></span><select name="sabCategory" data-default-label="<?php echo htmlspecialchars(_('Default'), ENT_QUOTES); ?>" title="<?php echo htmlspecialchars(_('SABnzbd category for NZBs you send'), ENT_QUOTES); ?>"><option value=""><?php echo _('Automatic'); ?></option></select></label>
<?php } ?>
<?php // SABnzbd takes a percentage or MB/s, NZBGet KB/s, NZBVortex can't set a limit
    if ($nzbAction == 'nzbget') { ?>
					<label class="sabLimit"><?php echo _('Speed limit'); ?> <input type="number" min="0" name="speedLimit" placeholder="-" title="<?php echo htmlspecialchars(_('Speed limit'), ENT_QUOTES); ?>"> KB/s</label>
<?php } elseif ($nzbAction != 'nzbvortex') { ?>
					<label class="sabLimit"><?php echo _('Speed limit'); ?> <input type="number" min="0" max="100" step="any" name="speedLimit" placeholder="-" title="<?php echo htmlspecialchars(_('Speed limit'), ENT_QUOTES); ?>"> <select name="speedLimitUnit" aria-label="<?php echo htmlspecialchars(_('Speed limit unit'), ENT_QUOTES); ?>"><option value="%">%</option><option value="M">MB/s</option></select></label>
<?php } ?>
					<button type="button" class="sabPause" data-ready="false"><?php echo _('Pause'); ?></button>
					<button type="button" class="sabQueueToggle" aria-expanded="false"><?php echo _('Queue'); ?> <span class="mb"></span></button>
					<button type="button" class="sabClose" onclick="toggleSabBar(false)" title="<?php echo $sabCloseTitle; ?>" aria-label="<?php echo $sabCloseTitle; ?>"></button>
					<div class="sabQueuePop" hidden>
						<ul class="sabQueue"></ul>
						<div class="sabNav"></div>
					</div>
				</div>
<?php
} ?>
			</div>
			<script>window.SpotwebTheme && SpotwebTheme.early();</script>

			<div id="filter" class="filter">
				<a role="button" tabindex="0" class="viewState" onclick="toggleSidebarItem(this)"><h4><?php echo _('Quick Links'); ?><span></span></h4></a>
				<ul class="filterlist quicklinks">
<?php
    // A quick link is active when the current page shows the same search; the
    // view (cards/table) and paging don't matter
    $normalizeQuery = function ($url) {
        $query = parse_url(html_entity_decode((string) $url, ENT_QUOTES), PHP_URL_QUERY);
        $params = [];
        parse_str((string) $query, $params);
        unset($params['view'], $params['pagenr'], $params['direction']);
        if (isset($params['page']) && $params['page'] === 'index') {
            unset($params['page']);
        } // if
        ksort($params);

        return $params;
    };
    $currentQuery = $normalizeQuery($tplHelper->makeSelfUrl('full'));

    foreach ($quicklinks as $quicklink) {
          if ($tplHelper->allowed($quicklink[4][0], $quicklink[4][1])) {
              if (empty($quicklink[5]) || $currentSession['user']['prefs'][$quicklink[5]]) {
                  $newCount = ($count_newspots && stripos($quicklink[2], 'New:0')) ? $tplHelper->getNewCountForFilter($quicklink[2]) : '';
                  // Only links into Spotweb itself ('?...') can be the current page
                  $linkQuery = (strpos($quicklink[2], '?') === 0) ? $normalizeQuery($quicklink[2]) : null;
                  $isSelected = !empty($linkQuery) && ($linkQuery == $currentQuery);
?>
					<li>
						<a class="filter<?php echo ' '.$quicklink[3]; if ($isSelected) {
                      echo ' selected';
                  } ?>" href="<?php echo $quicklink[2]; ?>">
							<span class='spoticon spoticon-<?php echo str_replace('images/icons/', '', str_replace('.png', '', $quicklink[1])); ?>'>&nbsp;</span><?php echo gettext($quicklink[0]);
                  if ($newCount > 0) {
                      echo "<span class='newspots'>".$newCount.'</span>';
                  } ?>
						</a>
					</li>
<?php
              }
          }
      } ?>
					</ul>

					<a role="button" tabindex="0" class="viewState" onclick="toggleSidebarItem(this)"><h4><?php echo _('Filters'); ?><span></span></h4></a>
					<ul class="filterlist filters">

<?php
    function processFilters($tplHelper, $count_newspots, $filterList)
    {
        $selfUrl = $tplHelper->makeSelfUrl('path');

        foreach ($filterList as $filter) {
            $strFilter = $tplHelper->getPageUrl('index').'&amp;search[tree]='.$filter['tree'];
            if (!empty($filter['valuelist'])) {
                foreach ($filter['valuelist'] as $value) {
                    $strFilter .= '&amp;search[value][]='.$value;
                } // foreach
            } // if
            if (!empty($filter['sorton'])) {
                $strFilter .= '&amp;sortby='.$filter['sorton'].'&amp;sortdir='.$filter['sortorder'];
            } // if
            $newCount = ($count_newspots) ? $tplHelper->getNewCountForFilter($strFilter) : '';
            // Imported filters can contain anything
            $strFilter = htmlspecialchars($strFilter, ENT_QUOTES, 'UTF-8', false);

            $strFilterInclusive = $strFilter.$tplHelper->convertSortToQueryParams().$tplHelper->convertTextFilterToQueryParams();

            $filter['title'] = htmlentities($filter['title'], ENT_QUOTES, 'UTF-8');
            $filter['icon'] = htmlentities($filter['icon'], ENT_QUOTES, 'UTF-8');

            echo '<li class="'.$tplHelper->filter2cat($filter['tree']).'">';
            echo '<a class="filter '.$filter['title'];

            if ($selfUrl == $strFilter) {
                echo ' selected';
            } // if

            echo '" href="'.$strFilter.'">';
            echo '<span class="spoticon spoticon-'.str_replace('.png', '', $filter['icon']).'">&nbsp;</span>'.$filter['title'];
            if ($newCount > 0) {
                echo "<span onclick=\"return gotoNew(".$tplHelper->jsString(html_entity_decode($strFilter, ENT_QUOTES, 'UTF-8')).", event)\" class='newspots' title='".sprintf(_('Show new spots in filter &quot;%s&quot;'), $filter['title'])."'>$newCount</span>";
            } // if

            if (!empty($filter['children'])) {
                echo '<span class="toggle" title="'._('Collapse filter').'" onclick="toggleFilter(this)">&nbsp;</span>';
            } // if

            echo '<span onclick="return gotoFilteredCategory('.$tplHelper->jsString(html_entity_decode($strFilterInclusive, ENT_QUOTES, 'UTF-8')).', event)" class="inclusive" title="'._('Include current search terms').'">+</span>';

            echo '</a>';

            if (!empty($filter['children'])) {
                echo '<ul class="filterlist subfilterlist">';
                processFilters($tplHelper, $count_newspots, $filter['children']);
                echo '</ul>';
            } // if

            echo '</li>'.PHP_EOL;
        } // foreach
    } // processFilters

    processFilters($tplHelper, $count_newspots, $filters);
?>
					</ul>

					<a role="button" tabindex="0" class="viewState" onclick="toggleSidebarItem(this)"><h4><?php echo _('Maintenance'); ?><span></span></h4></a>
					<ul class="filterlist maintenancebox">
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_view_spotcount_total, '')) { ?>
						<li class="info"> <?php echo _('Last update:'); ?> <?php echo $tplHelper->formatDate($tplHelper->getLastSpotUpdates(), 'lastupdate'); ?> </li>
<?php } ?>
<?php
        if ($currentSession['user']['userid'] > SPOTWEB_ADMIN_USERID) {
            if (($tplHelper->allowed(SpotSecurity::spotsec_retrieve_spots, '')) && ($tplHelper->allowed(SpotSecurity::spotsec_consume_api, ''))) { ?>
						<li><a href="<?php echo $tplHelper->makeRetrieveUrl(); ?>" onclick="retrieveSpots(this)" class="greyButton retrievespots"><?php echo _('Retrieve'); ?></a></li>
<?php 		}
        } ?>
<?php if (($tplHelper->allowed(SpotSecurity::spotsec_keep_own_downloadlist, '')) && ($tplHelper->allowed(SpotSecurity::spotsec_keep_own_downloadlist, 'erasedls'))) { ?>
						<li><a href="<?php echo $tplHelper->getPageUrl('erasedls'); ?>" onclick="eraseDownloads()" class="greyButton erasedownloads"><?php echo _('Erase downloadhistory'); ?></a></li>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_keep_own_seenlist, '')) { ?>
						<li><a href="<?php echo $tplHelper->getPageUrl('markallasread'); ?>" onclick="markAsRead()" class="greyButton markasread"><?php echo _('Mark everything as read'); ?></a></li>
<?php } ?>
					</ul>
				</div>

<?php
    SpotTiming::stop('tpl:filters');

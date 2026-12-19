<?php

    $isSpotsOnly = !empty($data['spotsonly']);

    if (!$isSpotsOnly) {
        require_once __DIR__.'/includes/header.inc.php';
        require_once __DIR__.'/includes/filters.inc.php';
    }

    SpotTiming::start('tpl:spotsinc-nova-cards');

    // Phones (narrow cookie set by theme-toggle.js) always get cards
    $isNarrow = isset($_COOKIE['spotweb_narrow']) && $_COOKIE['spotweb_narrow'] === '1';
    $viewMode = $isNarrow ? 'cards' : (isset($_GET['view']) ? $_GET['view'] : (isset($_COOKIE['spotweb_view']) ? $_COOKIE['spotweb_view'] : 'cards'));
    if ($viewMode === 'table') {
        $data['spotsonly'] = true;
        require __DIR__.'/spots.table.inc.php';
        if (!$isSpotsOnly) {
            require_once __DIR__.'/includes/footer.inc.php';
        }
        SpotTiming::stop('tpl:spotsinc-nova-cards');

        return;
    }

    $can_use_watchlist = $tplHelper->allowed(SpotSecurity::spotsec_keep_own_watchlist, '');
    $pref_keep_watchlist = !empty($currentSession['user']['prefs']['keep_watchlist']);
    $show_watchlist_button = ($pref_keep_watchlist && $can_use_watchlist);
    $show_comments = ($settings->get('retrieve_comments') && $tplHelper->allowed(SpotSecurity::spotsec_view_comments, ''));
    $show_filesize = $currentSession['user']['prefs']['show_filesize'];
    $show_nzb_button = ($tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '') && $currentSession['user']['prefs']['show_nzbbutton']);
    $show_nzbhandler_button = $tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '');
    $prefsUrl = $tplHelper->makeEditUserPrefsUrl($currentSession['user']['userid']);
    $show_multinzb_checkbox = ($tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '') && $currentSession['user']['prefs']['show_multinzb']);
    $show_spamreports = $currentSession['user']['prefs']['show_reportcount'];
    $minimum_spamreports = $currentSession['user']['prefs']['minimum_reportcount'];
    $noResults = (count($spots) == 0);

    if (!$noResults) {
        echo "\t\t\t<div class=\"spots\">".PHP_EOL;
        require __DIR__.'/includes/watchlist-info.inc.php';

        if (!$pref_keep_watchlist && $can_use_watchlist) {
            echo '<div class="cardsNotice watchlistNotice">';
            echo '<strong>'._('Tip').':</strong> '._('Enable "Keep watchlist" in your user preferences to use favorites.');
            echo '</div>';
        }

        echo '<div class="cardsGrid">';

        foreach ($spots as $spot) {
            $spot = $tplHelper->formatSpotHeader($spot);
            $spot['formatname'] = SpotCategories::Cat2ShortDesc($spot['category'], $spot['subcata']);
            if (!isset($spot['image'])) {
                $spot['image'] = '';
            }
            if (!isset($spot['poster'])) {
                $spot['poster'] = '';
            }
            $categoryCss = $tplHelper->cat2CssClass($spot);
            $dateTitleText = $tplHelper->formatDate($spot['stamp'], 'force_spotlist');
            $spotUrl = $tplHelper->makeSpotUrl($spot);
            $nzbUrl = $tplHelper->makeNzbUrl($spot);
            $thumbUrl = $tplHelper->makeImageUrl($spot, 175, 130);
            $newSpotClass = $tplHelper->isSpotNew($spot) ? ' new' : '';
            $seenChip = '';
            if (!empty($spot['hasbeenseen'])) {
                $newSpotClass .= ' seenspot';
                $seenChip = '<span class="seenchip" title="'._('opened on').' '.$tplHelper->formatDate($spot['seenstamp'], 'force_spotlist').'">'._('Opened').'</span>';
            } // if

            if ($settings->get('highlight') && $spot['commentcount'] >= $settings->get('highcount')) {
                $newSpotClass .= ' highlighted';
            }

            // Same markers as the table: moderated, spam reports
            $markers = '';
            if ($tplHelper->isModerated($spot)) {
                $markers .= '<span class="markSpot" title="'._('This spot is moderated').'">!</span>';
            }
            if ($show_spamreports && $spot['reportcount'] > 0 && $spot['reportcount'] >= $minimum_spamreports) {
                $reportClass = $spot['reportcount'] >= 6 ? ' red' : ($spot['reportcount'] >= 4 ? ' darkorange' : ($spot['reportcount'] >= 2 ? ' orange' : ' grey'));
                $markers .= '<span class="reportedSpam'.$reportClass.'" title="'.sprintf(ngettext('There is %d spamreport found for this spot', 'There are %d spamreports found for this spot', $spot['reportcount']), $spot['reportcount']).'"><span>'.(int) $spot['reportcount'].'</span></span>';
            }

            $rating = '';
            if ($spot['rating'] > 0) {
                $rating = '<span class="rating" title="'.sprintf(ngettext('This spot has %d star', 'This spot has %d stars', $spot['rating']), $spot['rating']).'"><span style="width:'.$spot['rating'] * 10 .'%;"></span></span>';
            }

            echo '<div class="spotCard '.$categoryCss.$newSpotClass.'">';
            if (!empty($thumbUrl)) {
                echo '  <div class="thumb"><a onclick="openSpot(this,\''.$spotUrl.'\')" class="spotlink" href="'.$spotUrl.'">'
                    .'<img loading="lazy" src="'.$thumbUrl.'" alt="" /></a></div>';
            }
            $badge = isset($spot['formatname']) ? $spot['formatname'] : SpotCategories::Cat2ShortDesc($spot['category'], $spot['subcata']);
            echo '  <div class="body">'
                .'    <div class="chips"><span class="badge">'.htmlspecialchars((string) $badge).'</span><span class="newdot" title="'._('New').'"></span>'.$markers.$seenChip.$rating.'</div>'
                .'    <h3 class="title"><a onclick="openSpot(this,\''.$spotUrl.'\')" class="spotlink" href="'.$spotUrl.'">'.$spot['title'].'</a></h3>'; // title and poster come escaped from formatSpotHeader()
            echo '    <p class="meta"><span class="genre"><a href="'.$spot['subcaturl'].'">'.htmlspecialchars($spot['catdesc']).'</a></span>'
                .'<span class="poster"><a href="'.$spot['posterurl'].'">'.$spot['poster'].'</a></span></p>';
            echo '    <p class="meta"><span class="date" title="'.$dateTitleText.'">'.$tplHelper->formatDate($spot['stamp'], 'spotlist').'</span>';
            if ($show_filesize) {
                echo '<span class="size">'.$tplHelper->format_size($spot['filesize']).'</span>';
            }
            echo '</p>';
            echo '  </div>';

            echo '  <div class="actions">';
            // No NZBs for spots before 24 Nov 2010, so nothing to download or send either
            $hasNzb = ($spot['stamp'] > 1290578400);
            if ($show_nzb_button && $hasNzb) {
                echo '    <a class="nzb'.($spot['hasbeendownloaded'] ? ' downloaded' : '').'" href="'.$nzbUrl.'">NZB</a>';
            }
            if ($show_comments) {
                $commentCount = (int) $spot['commentcount'];
                $commentLabel = $commentCount.' '.($commentCount == 1 ? _('comment') : _('comments'));
                echo '    <a class="comments spotlink" onclick="return openSpot(this,\''.$spotUrl.'#comments\')" href="'.$spotUrl.'#comments" title="'.$commentLabel.'" aria-label="'.$commentLabel.'">'.$commentCount.'</a>';
            }
            echo '    <span class="spacer"></span>';
            $show_send = ($show_nzbhandler_button && $hasNzb);
            if ($show_send && !empty($spot['sabnzbdurl'])) {
                $sabTitle = $spot['hasbeendownloaded'] ? _('Add NZB to SABnzbd queue (you already downloaded this spot) (s)') : _('Add NZB to SABnzbd queue (s)');
                $sabClass = 'sab_'.$spot['id'].' sabnzbd-button'.($spot['hasbeendownloaded'] ? ' succes' : '');
                echo '    <a onclick="downloadSabnzbd(\''.$spot['id'].'\',\''.$spot['sabnzbdurl'].'\',\''.$spot['nzbhandlertype'].'\')" class="'.$sabClass.'" title="'.$sabTitle.'"> </a>';
            } elseif ($show_send && $prefsUrl !== '') {
                $configureTitle = _('Configure NZB handling before sending this spot to a download client');
                $configureTitle = htmlspecialchars($configureTitle, ENT_QUOTES);
                echo '    <a href="'.$prefsUrl.'" onclick="return promptNzbHandlerSetup(event, this.href)" class="sabnzbd-button unconfigured" title="'.$configureTitle.'" aria-label="'.$configureTitle.'"> </a>';
            }
            if ($show_watchlist_button) {
                $addOnclick = "toggleWatchSpot('".$spot['messageid']."','add',".$spot['id'].')';
                $removeOnclick = "toggleWatchSpot('".$spot['messageid']."','remove',".$spot['id'].')';
                $displayAdd = ($spot['isbeingwatched']) ? ' style=\'display:none;\'' : '';
                $displayRemove = ($spot['isbeingwatched']) ? '' : ' style=\'display:none;\'';
                echo '    <span class="watch">';
                echo '      <a class="add watchadd_'.$spot['id'].'"'.$displayAdd.' onclick="'.$addOnclick.'" title="'._('Add to watchlist (w)').'">&#9734;</a>';
                echo '      <a class="remove watchremove_'.$spot['id'].'"'.$displayRemove.' onclick="'.$removeOnclick.'" title="'._('Delete from watchlist (w)').'">&#9733;</a>';
                echo '    </span>';
            }
            if ($show_multinzb_checkbox && $hasNzb) {
                $multispotid = htmlspecialchars($spot['messageid']);
                echo '    <span class="multi"><input onclick="multinzb()" type="checkbox" value="'.$multispotid.'"></span>';
            }
            echo '  </div>';

            echo '</div>';
        }

        echo '</div>'; // cardsGrid

        if ($prevPage >= 0 || $nextPage > 0) {
            echo '<div class="cardsPager">';
            if ($prevPage >= 0) {
                echo '<a class="prev" href="?direction=prev&amp;pagenr='.$prevPage.$tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams().'">'._('Previous').'</a>';
            }
            if ($nextPage > 0) {
                echo '<a class="next" href="?direction=next&amp;pagenr='.$nextPage.$tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams().'">'._('Next').'</a>';
            }
            echo '</div>';
        }

        // Hidden inputs used by existing JS
        echo '<input type="hidden" id="perPage" value="'.(int) $currentSession['user']['prefs']['perpage'].'">';
        echo '<input type="hidden" id="nextPage" value="'.(int) $nextPage.'">';
        echo '<input type="hidden" id="getURL" value="'.$tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams().'">';

        echo "</div>\n<div class=\"clear\"></div>";
    } else {
        require __DIR__.'/includes/empty-state.inc.php';
    }

    if (!$isSpotsOnly) {
        require_once __DIR__.'/includes/footer.inc.php';
    }

    SpotTiming::stop('tpl:spotsinc-nova-cards');

<?php
    if (!isset($data['spotsonly'])) {
        require_once __DIR__.'/includes/header.inc.php';
        require_once __DIR__.'/includes/filters.inc.php';
    } // if

    SpotTiming::start('tpl:spotsinc-afterinclude');

    $show_watchlist_button = ($currentSession['user']['prefs']['keep_watchlist'] && $tplHelper->allowed(SpotSecurity::spotsec_keep_own_watchlist, ''));
    $show_comments = ($settings->get('retrieve_comments') && $tplHelper->allowed(SpotSecurity::spotsec_view_comments, ''));
    $show_filesize = $currentSession['user']['prefs']['show_filesize'];
    $show_spamreports = $currentSession['user']['prefs']['show_reportcount'];
    $minimum_spamreports = $currentSession['user']['prefs']['minimum_reportcount'];
    $show_nzb_button = ($tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '') && ($currentSession['user']['prefs']['show_nzbbutton']));
    $show_multinzb_checkbox = ($tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '') && ($currentSession['user']['prefs']['show_multinzb']));
    $show_nzbhandler_button = $tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, '');
    $show_mouseover_subcats = ($currentSession['user']['prefs']['mouseover_subcats']);
    $nzbHandlerPrefsUrl = $tplHelper->makeEditUserPrefsUrl($currentSession['user']['userid']);
    $configureNzbHandlerTitle = htmlspecialchars(_('Configure NZB handling before sending this spot to a download client'), ENT_QUOTES);
    $newCommentCount = [];
    $noResults = (count($spots) == 0);
    $show_editspot_button = ($tplHelper->allowed(SpotSecurity::spotsec_view_spotdetail, '') && $tplHelper->allowed(SpotSecurity::spotsec_edit_spotdetail, ''));

    // Sortable column header: click sorts, clicking the active column reverses it.
    // Without an explicit sort the list is newest first (stamp DESC).
    $activeSort = $tplHelper->getActiveSorting();
    if (empty($activeSort['friendlyname'])) {
        $activeSort = ['friendlyname' => 'stamp', 'direction' => 'DESC'];
    } // if
    $sortHeader = function ($field, $label, $firstDir, $title) use ($tplHelper, $activeSort) {
        $isActive = ($activeSort['friendlyname'] == $field);
        $curDir = strtoupper($activeSort['direction']);
        $dir = $isActive ? ($curDir == 'ASC' ? 'DESC' : 'ASC') : $firstDir;
        $state = $isActive ? ($curDir == 'ASC' ? 'asc' : 'desc') : 'none';

        return '<a class="sortlink" data-sort="'.$state.'" href="'.$tplHelper->makeSortUrl('index', $field, $dir).'" title="'.htmlspecialchars($title, ENT_QUOTES).'">'.$label.'<span class="sorticon" aria-hidden="true"></span></a>';
    };

    // Seen, watched and my-posted lists flag spots with unseen comments
    if (!$noResults) {
        if ((isset($spots[0]['mypostedspot'])) || (isset($spots[0]['myseenspot'])) || (isset($spots[0]['mywatchedspot']))) {
            $newCommentCount = $tplHelper->getNewCommentCountFor($spots);
        } // if
    } // if
?>
<?php if ($noResults) {
    require __DIR__."/includes/empty-state.inc.php";
} else { ?>
			<div class="spots">
				<?php require __DIR__.'/includes/watchlist-info.inc.php'; ?>
				<table class="spots" summary="Spots">
					<thead>
						<tr class="head">
							<th class='category'><?php echo $sortHeader('category', _('Cat.'), 'ASC', _('Sort on category')); ?></th>
							<th class='title'><?php echo $sortHeader('title', _('Title'), 'ASC', _('Sort on title')); ?></th>
							<?php if ($show_editspot_button) { ?>
							<th class='editspot'> </th>
							<?php }
                            if ($show_watchlist_button) { ?>
							<th class='watch'> </th>
							<?php }
                            if ($show_comments) {
                                echo "<th class='comments'>".$sortHeader('commentcount', '#', 'DESC', _('Sort on number of comments'))."</th>";
                            } // if?>
							<th class='genre'> <?php echo _('Genre'); ?> </th> 
							<th class='poster'><?php echo $sortHeader('poster', _('Sender'), 'ASC', _('Sort on sender')); ?></th>
							<th class='date<?php echo ($currentSession['user']['prefs']['date_formatting'] == 'long') ? ' long' : ''; ?>'><?php echo $sortHeader('stamp', ($currentSession['user']['prefs']['date_formatting'] == 'human') ? _('Age') : _('Date'), 'DESC', _('Sort on date')); ?></th>
<?php if ($show_filesize) { ?>
							<th class='filesize'><?php echo $sortHeader('filesize', _('Size'), 'DESC', _('Sort on size')); ?></th>
<?php } ?>
<?php if ($show_nzb_button) { ?>
							<th class='nzb'> <?php echo _('NZB'); ?> </th>
<?php } ?>
<?php if ($show_multinzb_checkbox && !count($spots) == 0) { ?>
							<th class='multinzb'> 
								<input type='checkbox' name='checkall' onclick='toggleAllMultiNzb();'>
							</th>
<?php } ?>						
<?php $nzbHandlingTmp = $currentSession['user']['prefs']['nzbhandling'];
if ($show_nzbhandler_button) { ?>
							<th class='sabnzbd'>
<?php // The download-client panel opens from the toolbar
if ($nzbHandlerPrefsUrl !== '' && (!$tplHelper->allowed(SpotSecurity::spotsec_download_integration, $nzbHandlingTmp['action']) || ($nzbHandlingTmp['action'] == 'disable'))) { ?>
								<a class="unconfigured" href="<?php echo $nzbHandlerPrefsUrl; ?>" onclick="return promptNzbHandlerSetup(event, this.href)" title="<?php echo $configureNzbHandlerTitle; ?>"></a>
<?php } ?>
							</th>
<?php } ?>						
						</tr>
					</thead>
					<tbody id="spots">
<?php
    foreach ($spots as $spot) {
        $spot = $tplHelper->formatSpotHeader($spot);
        $newSpotClass = ($tplHelper->isSpotNew($spot)) ? 'new' : '';
        $tipTipClass = $show_mouseover_subcats ? 'showTipTip' : '';
        $dateTitleText = $tplHelper->formatDate($spot['stamp'], 'force_spotlist');
        $commentCountValue = $spot['commentcount'];
        if (isset($newCommentCount[$spot['messageid']])) {
            $commentCountValue .= '*';
        } // if

        $catMap = [];
        foreach (['a', 'b', 'c', 'd', 'z'] as $subcatType) {
            $subList = explode('|', $spot['subcat'.$subcatType]);
            foreach ($subList as $sub) {
                if (!empty($sub)) {
                    $subCatDesc = SpotCategories::SubcatDescription($spot['category'], $subcatType);
                    $catDesc = SpotCategories::Cat2Desc($spot['category'], $sub);

                    if (isset($catMap[$subCatDesc])) {
                        $catMap[$subCatDesc] .= ', '.$catDesc;
                    } else {
                        $catMap[$subCatDesc] = $catDesc;
                    } // else
                } // if
            } // foreach
        } // foreach

        if ($settings->get('imageover_subcats') > 0) {
            $catMap['image'] = '<center><br><img src="?page=getimage&messageid='.$spot['messageid'].'&image[height]=260&image[width]=130" height="175px" width="auto"></center>';
        }
        $catData = json_encode($catMap);

        if ($spot['rating'] == 0) {
            $rating = '';
        } elseif ($spot['rating'] > 0) {
            $rating = '<span class="rating" title="'.sprintf(ngettext('This spot has %d star', 'This spot has %d stars', $spot['rating']), $spot['rating']).'"><span style="width:'.$spot['rating'] * 10 .'%;"></span></span>';
        }

        if ($tplHelper->isModerated($spot)) {
            $markSpot = '<span class="markSpot" title="'._('This spot is moderated').'">!</span>';
        } else {
            $markSpot = '';
        }

        $reportSpam = '';
        if ($show_spamreports && $spot['reportcount'] > 0 && $spot['reportcount'] >= $minimum_spamreports) {
            if ($spot['reportcount'] == 1) {
                $reportSpamClass = ' grey';
            } elseif ($spot['reportcount'] >= 2 && $spot['reportcount'] < 4) {
                $reportSpamClass = ' orange';
            } elseif ($spot['reportcount'] >= 4 && $spot['reportcount'] < 6) {
                $reportSpamClass = ' darkorange';
            } elseif ($spot['reportcount'] >= 6) {
                $reportSpamClass = ' red';
            }

            $reportSpam = '<span class="reportedSpam'.$reportSpamClass.'" title="'.sprintf(ngettext('There is %d spamreport found for this spot', 'There are %d spamreports found for this spot', $spot['reportcount']), $spot['reportcount']).'"><span>'.$spot['reportcount'].'</span></span>';
        }

        echo "\t\t\t\t\t\t\t";
        echo "<tr class='".$tplHelper->cat2CssClass($spot);
        if ($spot['hasbeendownloaded']) {
            echo ' downloadedspot';

            $dateTitleText .= "\r\n "._('downloaded on').' '.$tplHelper->formatDate($spot['downloadstamp'], 'force_spotlist');
        } // if
        if ($spot['hasbeenseen']) {
            echo ' seenspot';

            $dateTitleText .= "\r\n "._('opened on').' '.$tplHelper->formatDate($spot['seenstamp'], 'force_spotlist');
        } // if
        if ($spot['moderated'] != 0) {
            echo ' moderatedspot';
        } // if
        echo "'>";

        if ($settings->get('highlight') > 0 and $spot['commentcount'] >= $settings->get('highcount')) {
            echo "<td class='category'><a href='".$spot['caturl']."' title=\"".sprintf(_("Go to category '%s'"), $spot['catshortdesc']).'">'.$spot['catshortdesc'].'</a></td>'.
        "<td class='title ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'><a data-cats='".$catData."' onclick='openSpot(this,\"".$spot['spoturl']."\")' href='".$spot['spoturl']."' title=\"".$spot['title']."\" class='spotlink'>".'<span class="t">'.$spot['title'].'</span>'.$reportSpam.$markSpot.$rating.'</a></td>';

            if ($show_editspot_button) {
                echo "<td class='editspot ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'>";
                echo "<a href='".$tplHelper->makeEditSpotUrl($spot, 'edit')."' onclick=\"return openDialog('editdialogdiv', '"._('Edit spot')."', '?page=editspot&amp;messageid=".urlencode($spot['messageid'])."', null, 'autoclose', function() { window.location.reload(); }, null);\" title='"._('Edit spot')."'><span class='ui-icon ui-icon-pencil'></span></a>";
                echo '</td>';
            } // if

            if ($show_watchlist_button) {
                echo "<td class='watch ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'>";
                echo "<a class='remove watchremove_".$spot['id']."' onclick=\"toggleWatchSpot('".$spot['messageid']."','remove',".$spot['id'].')"';
                if (!$spot['isbeingwatched']) {
                    echo " style='display: none;'";
                }
                echo " title='"._('Delete from watchlist (w)')."'> </a>";
                echo "<a class='add watchadd_".$spot['id']."' onclick=\"toggleWatchSpot('".$spot['messageid']."','add',".$spot['id'].')"';
                if ($spot['isbeingwatched']) {
                    echo " style='display: none;'";
                }
                echo " title='"._('Add to watchlist (w)')."'> </a>";
                echo '</td>';
            }

            if ($show_comments) {
                echo "<td class='comments ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'><a onclick='openSpot(this,\"".$spot['spoturl']."#comments\")' class='spotlink' href='".$spot['spoturl']."#comments' title=\"".sprintf(_("%d comments on '%s'"), $spot['commentcount'], $spot['title']).'">'.$commentCountValue.'</a></td>';
            } // if

            if ($spot['idtype'] == 2) {
                $markSpot = '<span class="markGreen" title="'._('Whitelisted spotter').'">W</span>';
            }

            if ($spot['idtype'] == 1) {
                $markSpot = '<span class="markSpot" title="'._('Blacklisted spotter').'">B</span>';
            }
            echo "<td class='genre ".'hg1'."'><a href='".$spot['subcaturl']."' title='".sprintf(_('Search spot in category %s'), $spot['catdesc'])."'>".$spot['catdesc'].'</a></td>'.
             "<td class='poster ".'hg1'."'><a href='".$spot['posterurl']."' title='".sprintf(_('Search spot from %s'), $spot['poster'])."'>".$markSpot.$spot['poster'].'</a></td>'.
             "<td class='date ".'hg1'."' title='".$dateTitleText."'>".$tplHelper->formatDate($spot['stamp'], 'spotlist').'</td>';

            if ($show_filesize) {
                echo "<td class='filesize ".'hg1'."'>".$tplHelper->format_size($spot['filesize']).'</td>';
            }

            // only display the NZB button from 24 nov or later
            if ($spot['stamp'] > 1290578400) {
                if ($show_nzb_button) {
                    $nzbTitle = _('Download NZB').($spot['hasbeendownloaded'] ? ' '._('(this spot has already been downloaded)') : '').' (n)';
                    echo "<td class='nzb ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'><a href='".$tplHelper->makeNzbUrl($spot)."' title='".htmlspecialchars($nzbTitle, ENT_QUOTES)."' class='nzb".($spot['hasbeendownloaded'] ? ' downloaded' : '')."'>NZB</a></td>";
                } // if

                if ($show_multinzb_checkbox) {
                    $multispotid = htmlspecialchars($spot['messageid']);
                    echo "<td class='multinzb ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'>";
                    echo "<input onclick='multinzb()' type='checkbox' value='".$multispotid."'>";
                    echo '</td>';
                } // if

                if ($show_nzbhandler_button) {
                    if ($spot['hasbeendownloaded']) {
                        $downloadedClass = ' succes';
                    } else {
                        $downloadedClass = '';
                    }
                    echo "<td class='sabnzbd ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'>";
                    if (!empty($spot['sabnzbdurl'])) {
                        $sabTitle = $spot['hasbeendownloaded'] ? _('Add NZB to SABnzbd queue (you already downloaded this spot) (s)') : _('Add NZB to SABnzbd queue (s)');
                        echo "<a onclick=\"downloadSabnzbd('".$spot['id']."','".$spot['sabnzbdurl']."','".$spot['nzbhandlertype']."')\" class='sab_".$spot['id']." sabnzbd-button".$downloadedClass."' title='".$sabTitle."'> </a>";
                    } elseif ($nzbHandlerPrefsUrl !== '') {
                        echo "<a href='".$nzbHandlerPrefsUrl."' onclick=\"return promptNzbHandlerSetup(event, this.href)\" class='sabnzbd-button unconfigured' title='".$configureNzbHandlerTitle."' aria-label='".$configureNzbHandlerTitle."'> </a>";
                    }
                    echo '</td>';
                } // if
            } else {
                if ($show_nzb_button) {
                    echo "<td class='nzb ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'> &nbsp; </td>";
                } // if

                if ($show_multinzb_checkbox) {
                    echo "<td class='multinzb ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'> &nbsp; </td>";
                }

                // keep the NZB handler column aligned for spots without an NZB
                if ($show_nzbhandler_button) {
                    echo "<td class='sabnzbd ".'hg1'.' '.$newSpotClass.' '.$tipTipClass."'> &nbsp; </td>";
                } // if
            } // else
        } else {
            echo "<td class='category'><a href='".$spot['caturl']."' title=\"".sprintf(_("Go to category '%s'"), $spot['catshortdesc']).'">'.$spot['catshortdesc'].'</a></td>'.
        "<td class='title ".$newSpotClass.' '.$tipTipClass."'><a data-cats='".$catData."' onclick='openSpot(this,\"".$spot['spoturl']."\")' href='".$spot['spoturl']."' title=\"".$spot['title']."\" class='spotlink'>".'<span class="t">'.$spot['title'].'</span>'.$reportSpam.$markSpot.$rating.'</a></td>';

            if ($show_editspot_button) {
                echo "<td class='editspot'>";
                echo "<a href='".$tplHelper->makeEditSpotUrl($spot, 'edit')."' onclick=\"return openDialog('editdialogdiv', '"._('Edit spot')."', '?page=editspot&amp;messageid=".urlencode($spot['messageid'])."', null, 'autoclose', function() { window.location.reload(); }, null);\" title='"._('Edit spot')."'><span class='ui-icon ui-icon-pencil'></span></a>";
                echo '</td>';
            } // if

            if ($show_watchlist_button) {
                echo "<td class='watch'>";
                echo "<a class='remove watchremove_".$spot['id']."' onclick=\"toggleWatchSpot('".$spot['messageid']."','remove',".$spot['id'].')"';
                if (!$spot['isbeingwatched']) {
                    echo " style='display: none;'";
                }
                echo " title='"._('Delete from watchlist (w)')."'> </a>";
                echo "<a class='add watchadd_".$spot['id']."' onclick=\"toggleWatchSpot('".$spot['messageid']."','add',".$spot['id'].')"';
                if ($spot['isbeingwatched']) {
                    echo " style='display: none;'";
                }
                echo " title='"._('Add to watchlist (w)')."'> </a>";
                echo '</td>';
            }

            if ($show_comments) {
                echo "<td class='comments'><a onclick='openSpot(this,\"".$spot['spoturl']."#comments\")' class='spotlink' href='".$spot['spoturl']."#comments' title=\"".sprintf(_("%d comments on '%s'"), $spot['commentcount'], $spot['title']).'">'.$commentCountValue.'</a></td>';
            } // if

            if ($spot['idtype'] == 2) {
                $markSpot = '<span class="markGreen" title="'._('Whitelisted spotter').'">W</span>';
            }

            if ($spot['idtype'] == 1) {
                $markSpot = '<span class="markSpot" title="'._('Blacklisted spotter').'">B</span>';
            }
            echo "<td class='genre'><a href='".$spot['subcaturl']."' title='".sprintf(_('Search spot in category %s'), $spot['catdesc'])."'>".$spot['catdesc'].'</a></td>'.
             "<td class='poster'><a href='".$spot['posterurl']."' title='".sprintf(_('Search spot from %s'), $spot['poster'])."'>".$markSpot.$spot['poster'].'</a></td>'.
             "<td class='date' title='".$dateTitleText."'>".$tplHelper->formatDate($spot['stamp'], 'spotlist').'</td>';

            if ($show_filesize) {
                echo "<td class='filesize'>".$tplHelper->format_size($spot['filesize']).'</td>';
            }

            // only display the NZB button from 24 nov or later
            if ($spot['stamp'] > 1290578400) {
                if ($show_nzb_button) {
                    $nzbTitle = _('Download NZB').($spot['hasbeendownloaded'] ? ' '._('(this spot has already been downloaded)') : '').' (n)';
                    echo "<td class='nzb'><a href='".$tplHelper->makeNzbUrl($spot)."' title='".htmlspecialchars($nzbTitle, ENT_QUOTES)."' class='nzb".($spot['hasbeendownloaded'] ? ' downloaded' : '')."'>NZB</a></td>";
                } // if

                if ($show_multinzb_checkbox) {
                    $multispotid = htmlspecialchars($spot['messageid']);
                    echo "<td class='multinzb'>";
                    echo "<input onclick='multinzb()' type='checkbox' value='".$multispotid."'>";
                    echo '</td>';
                } // if

                if ($show_nzbhandler_button) {
                    if ($spot['hasbeendownloaded']) {
                        $downloadedClass = ' succes';
                    } else {
                        $downloadedClass = '';
                    }
                    echo "<td class='sabnzbd'>";
                    if (!empty($spot['sabnzbdurl'])) {
                        $sabTitle = $spot['hasbeendownloaded'] ? _('Add NZB to SABnzbd queue (you already downloaded this spot) (s)') : _('Add NZB to SABnzbd queue (s)');
                        echo "<a onclick=\"downloadSabnzbd('".$spot['id']."','".$spot['sabnzbdurl']."','".$spot['nzbhandlertype']."')\" class='sab_".$spot['id']." sabnzbd-button".$downloadedClass."' title='".$sabTitle."'> </a>";
                    } elseif ($nzbHandlerPrefsUrl !== '') {
                        echo "<a href='".$nzbHandlerPrefsUrl."' onclick=\"return promptNzbHandlerSetup(event, this.href)\" class='sabnzbd-button unconfigured' title='".$configureNzbHandlerTitle."' aria-label='".$configureNzbHandlerTitle."'> </a>";
                    }
                    echo '</td>';
                } // if
            } else {
                if ($show_nzb_button) {
                    echo "<td class='nzb'> &nbsp; </td>";
                } // if

                if ($show_multinzb_checkbox) {
                    echo "<td class='multinzb'> &nbsp; </td>";
                }

                // keep the NZB handler column aligned for spots without an NZB
                if ($show_nzbhandler_button) {
                    echo "<td class='sabnzbd'> &nbsp; </td>";
                } // if
            } // else
        }

        echo "</tr>\r\n";
    }

?>
					</tbody>
				</table>
<?php if ($prevPage >= 0 || $nextPage > 0) { ?>
				<table class="footer" summary="Footer">
					<tbody>
						<tr>
<?php if ($prevPage >= 0) { ?> 
							<td class="prev"><a href="?direction=prev&amp;pagenr=<?php echo $prevPage.$tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams(); ?>">&lt;&lt;</a></td>
<?php }?> 
							<td class="button<?php if ($nextPage <= 0) {
    echo ' last';
} ?>"></td>
<?php if ($nextPage > 0) { ?> 
							<td class="next"><a href="?direction=next&amp;pagenr=<?php echo $nextPage.$tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams(); ?>">&gt;&gt;</a></td>
<?php } ?>
						</tr>
					</tbody>
				</table>
				<input type="hidden" id="perPage" value="<?php echo $currentSession['user']['prefs']['perpage'] ?>">
				<input type="hidden" id="nextPage" value="<?php echo $nextPage; ?>">
				<input type="hidden" id="getURL" value="<?php echo $tplHelper->convertSortToQueryParams().$tplHelper->convertFilterToQueryParams(); ?>">
<?php } ?>
			
			</div>
<?php } // if noResults ?>
			<div class="clear"></div>

<?php
    if (!isset($data['spotsonly'])) {
        require_once __DIR__.'/includes/footer.inc.php';
    } // if

    SpotTiming::stop('tpl:spotsinc-afterinclude');

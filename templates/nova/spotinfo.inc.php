<?php
    require_once __DIR__.'/includes/header.inc.php';
?>
        <script>
        (function() {
            try {
                var body = document.body;
                if (!body) { return; }
                body.classList.add('spotinfo', 'spotinfo-page');
                body.classList.remove('fixed');
            } catch (e) {}
        })();
        </script>
<?php
    // formatSpot() puts the NZB search URL in an empty website
    $hasWebsite = !empty(trim((string) $spot['website']));
    $tmdbRef = $tplHelper->getTmdbReference($spot);
    $spot = $tplHelper->formatSpot($spot);

    $show_nzb_button = (
        (!empty($spot['nzb'])) &&
                         ($spot['stamp'] > 1290578400) &&
                         ($tplHelper->allowed(SpotSecurity::spotsec_retrieve_nzb, ''))
    );
    $show_watchlist_button = ($currentSession['user']['prefs']['keep_watchlist'] && $tplHelper->allowed(SpotSecurity::spotsec_keep_own_watchlist, ''));
    $allowedToPost = $tplHelper->allowedToPost();
    $isBlacklisted = ($spot['listidtype'] == 1);
    $isWhitelisted = ($spot['listidtype'] == 2);
    $allow_blackList = (($tplHelper->allowed(SpotSecurity::spotsec_blacklist_spotter, '')) && ($allowedToPost) && (!$isBlacklisted) && (!empty($spot['spotterid'])));
    $allow_whiteList = (($tplHelper->allowed(SpotSecurity::spotsec_blacklist_spotter, '')) && ($allowedToPost) && (!$isBlacklisted) && (!$isWhitelisted) && (!empty($spot['spotterid'])));
    $show_spot_edit = $tplHelper->allowed(SpotSecurity::spotsec_show_spot_was_edited, '');
    $show_editor = $tplHelper->allowed(SpotSecurity::spotsec_view_spot_editor, '');
    $hasTag = !empty(trim((string) $spot['tag']));
    $nzbHandlerPrefsUrl = $tplHelper->makeEditUserPrefsUrl($currentSession['user']['userid']);
    $configureNzbHandlerTitle = htmlspecialchars(_('Configure NZB handling before sending this spot to a download client'), ENT_QUOTES);
?>

		<div id="details" class="details <?php echo $tplHelper->cat2CssClass($spot) ?>">
			<form class="blacklistspotterform" name="blacklistspotterform" action="<?php echo $tplHelper->makeListAction(); ?>" method="post">
				<input type="hidden" name="blacklistspotterform[submitaddspotterid]" value="Blacklist">
				<input type="hidden" name="blacklistspotterform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('blacklistspotterform'); ?>">
				<input type="hidden" name="blacklistspotterform[spotterid]" value="<?php echo htmlspecialchars($spot['spotterid']); ?>">
				<input type="hidden" name="blacklistspotterform[origin]" value="Reported via Spotweb for spot <?php echo htmlspecialchars($spot['messageid']); ?>">
				<input type="hidden" name="blacklistspotterform[idtype]" value="1">
			</form>

			<div class="spotheader">
				<a role="button" tabindex="0" class="closeDetails" title="<?php echo _('Back to mainview (ESC / U)'); ?>"><span class="lblBack"><?php echo _('Back'); ?></span><span class="lblClose"><?php echo _('Close'); ?></span></a>
				<span class="badge"><?php echo $spot['formatname']; ?></span>
				<h1 class="title"><?php echo $spot['title']; ?></h1>
<?php if ($spot['rating'] > 0) { ?>
				<span class="rating" title="<?php echo sprintf(ngettext('This spot has %d star', 'This spot has %d stars', $spot['rating']), $spot['rating']); ?>"><span style="width:<?php echo $spot['rating'] * 10; ?>%;"></span></span>
<?php } ?>
				<div class="spotactions">
<?php if ($show_nzb_button) { ?>
					<a class="nzb<?php echo $spot['hasbeendownloaded'] ? ' downloaded' : ''; ?>" href="<?php echo $tplHelper->makeNzbUrl($spot); ?>" title="<?php echo _('Download NZB'); echo $spot['hasbeendownloaded'] ? ' '._('(this spot has already been downloaded)') : ''; echo ' (n)'; ?>"><?php echo _('Download NZB'); ?></a>
<?php if (!empty($spot['sabnzbdurl'])) { ?>
					<a role="button" tabindex="0" onclick="downloadSabnzbd(<?php echo "'".$spot['id']."','".$spot['sabnzbdurl']."','".$spot['nzbhandlertype']."'"; ?>)" class="sab_<?php echo $spot['id']; ?> sabnzbd-button labeled<?php echo $spot['hasbeendownloaded'] ? ' succes' : ''; ?>" title="<?php echo $spot['hasbeendownloaded'] ? _('Add NZB to SABnzbd queue (you already downloaded this spot) (s)') : _('Add NZB to SABnzbd queue (s)'); ?>"><?php echo _('Send to download client'); ?></a>
<?php if (in_array($spot['nzbhandlertype'], ['push-sabnzbd', 'client-sabnzbd'])) {
    // SABnzbd can unpack with a password; it is often in the post text, so it's filled in when found
    $nzbPasswordHint = $tplHelper->getNzbPasswordHint($spot);
    $nzbPasswordTitle = htmlspecialchars(_('Password SABnzbd needs to unpack this download (optional)'), ENT_QUOTES); ?>
					<label class="nzbPasswordField<?php echo $nzbPasswordHint !== '' ? ' found' : ''; ?>" title="<?php echo $nzbPasswordTitle; ?>">
						<span class="lbl"><?php echo _('Password'); ?></span>
						<input type="text" class="nzbPassword" data-spotid="<?php echo (int) $spot['id']; ?>" value="<?php echo htmlspecialchars($nzbPasswordHint, ENT_QUOTES); ?>" placeholder="<?php echo htmlspecialchars(_('none'), ENT_QUOTES); ?>" aria-label="<?php echo $nzbPasswordTitle; ?>" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="200">
					</label>
<?php } ?>
<?php } elseif ($nzbHandlerPrefsUrl !== '') { ?>
					<a href="<?php echo $nzbHandlerPrefsUrl; ?>" onclick="return promptNzbHandlerSetup(event, this.href)" class="sabnzbd-button labeled unconfigured" title="<?php echo $configureNzbHandlerTitle; ?>"><?php echo _('Set up download client'); ?></a>
<?php } ?>
<?php } ?>
					<a class="searchnzb" href="<?php echo $spot['searchurl']; ?>" title="<?php echo _('Find NZB'); ?>" rel="nofollow"><?php echo _('Find NZB'); ?></a>
<?php if ($show_watchlist_button) { ?>
					<span class="watch">
						<a role="button" tabindex="0" class="remove watchremove_<?php echo $spot['id']; ?>" onclick="toggleWatchSpot(<?php echo $tplHelper->jsString($spot['messageid']); ?>,'remove',<?php echo $spot['id']; ?>)"<?php echo $spot['isbeingwatched'] ? '' : " style='display: none;'"; ?> title="<?php echo _('Delete from watchlist (w)'); ?>"> </a>
						<a role="button" tabindex="0" class="add watchadd_<?php echo $spot['id']; ?>" onclick="toggleWatchSpot(<?php echo $tplHelper->jsString($spot['messageid']); ?>,'add',<?php echo $spot['id']; ?>)"<?php echo $spot['isbeingwatched'] ? " style='display: none;'" : ''; ?> title="<?php echo _('Place in watchlist (w)'); ?>"> </a>
					</span>
<?php } ?>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_report_spam, '') && ($currentSession['user']['userid'] > 2)) { ?>
<?php if (!$tplHelper->isReportPlaced($spot['messageid'])) { ?>
					<a role="button" tabindex="0" onclick="openDialog('editdialogdiv', '<?php echo _('Report spam'); ?>', '?page=render&tplname=reportspot&data[messageid]=<?php echo urlencode($spot['messageid']); ?>', postReportForm, 'autoclose', null, null);" class="spamreport-button" title="<?php echo _('Report this spot as spam'); ?>"><?php echo _('Report spam'); ?></a>
<?php } else { ?>
					<a onclick="return false;" class="spamreport-button success" title="<?php echo _('You already reported this spot as spam'); ?>"><?php echo _('Reported'); ?></a>
<?php } ?>
<?php } ?>
				</div>
			</div>

			<div class="spotbody">
				<figure class="img">
					<a role="button" tabindex="0" onclick="toggleImageSize()" class="postimage">
						<img class="spotinfoimage" src="<?php echo $tplHelper->makeImageUrl($spot, 260, 260); ?>" alt="<?php echo $spot['title']; ?>">
					</a>
				</figure>
				<section class="info">
<?php if (!$spot['verified'] || $tplHelper->isModerated($spot) || $isBlacklisted) { ?>
					<div class="warning">
<?php if (!$spot['verified']) { ?>						<p><?php echo _('This spot is not verified, the name of the sender has not been confirmed'); ?></p>
<?php } ?>
<?php if ($tplHelper->isModerated($spot)) { ?>						<p><?php echo _('This spot is marked as potentional spam'); ?></p>
<?php } ?>
<?php if ($isBlacklisted) { ?>						<p><?php echo _('This spotter is already blacklisted'); ?></p>
<?php } ?>
					</div>
<?php } ?>
<?php if ($isWhitelisted) { ?>
					<div class="announce"><p><?php echo _('This spotter is already whitelisted'); ?></p></div>
<?php } ?>
					<dl class="spotinfo">
						<dt><?php echo _('Category'); ?></dt>
						<dd><a href="<?php echo $tplHelper->makeCatUrl($spot); ?>" title='<?php echo _('Find spots in this category'); ?> "<?php echo $spot['catname']; ?>"'><?php echo $spot['catname']; ?></a></dd>
<?php
    // One row per kind of subcategory (e.g. all languages together)
    $subcatRows = [];
    foreach (['a', 'b', 'c', 'd', 'z'] as $subcatType) {
        foreach (explode('|', $spot['subcat'.$subcatType]) as $sub) {
            if (!empty($sub)) {
                $label = SpotCategories::SubcatDescription($spot['category'], $subcatType);
                $desc = SpotCategories::Cat2Desc($spot['category'], $sub);
                $subcatRows[$label][] = "<a href='".$tplHelper->makeSubCatUrl($spot, $sub)."' title='"._('Find spots in this category').' '.$desc."'>".$desc.'</a>';
            } // if
        } // foreach
    } // foreach
    foreach ($subcatRows as $label => $links) {
        echo "\t\t\t\t\t\t<dt>".$label.'</dt><dd>'.implode(', ', $links)."</dd>\r\n";
    } // foreach
?>
						<dt><?php echo _('Date'); ?></dt>
						<dd title='<?php echo $tplHelper->formatDate($spot['stamp'], 'force_spotlist'); ?>'><?php echo $tplHelper->formatDate($spot['stamp'], 'spotdetail'); ?></dd>
						<dt><?php echo _('Size'); ?></dt>
						<dd><?php echo $tplHelper->format_size($spot['filesize']); ?></dd>
<?php if (!empty($spot['newsreader'])) { ?>
						<dt><?php echo _('Spotted with'); ?></dt>
						<dd><?php echo htmlspecialchars($spot['newsreader']); ?></dd>
<?php } ?>
<?php if ($hasWebsite) { ?>
						<dt><?php echo _('Website'); ?></dt>
<?php
    // The website comes from the spot poster: only link http(s), and escape for a double-quoted attribute
    $websiteRaw = html_entity_decode($spot['website'], ENT_QUOTES, 'UTF-8');
    $websiteSafe = htmlspecialchars($websiteRaw, ENT_QUOTES, 'UTF-8');
    $websiteIsHttp = preg_match('~^https?://~i', $websiteRaw) === 1; ?>
						<dd><?php if ($websiteIsHttp) { ?><a href="<?php echo $websiteSafe; ?>" rel="nofollow noopener noreferrer"><?php echo $websiteSafe; ?></a><?php } else {
        echo $websiteSafe;
    } ?></dd>
<?php } ?>
						<dt><?php echo _('Sender'); ?></dt>
						<dd class="sender">
							<a class="poster" href="<?php echo $tplHelper->makePosterUrl($spot); ?>" title='<?php echo sprintf(_('Find spots from %s'), $spot['poster']); ?>'><?php echo $spot['poster']; ?></a>
<?php if (!empty($spot['spotterid'])) { ?>
							<a class="spotterid" href="<?php echo $tplHelper->makeSpotterIdUrl($spot); ?>" title='<?php echo sprintf(_('Find spots from %s'), $spot['spotterid']); ?>'><?php echo $spot['spotterid']; ?></a>
<?php } ?>
<?php if ($allow_whiteList) { ?>
							<a role="button" tabindex="0" class="whitelist blacklistuserlink_<?php echo htmlspecialchars($spot['spotterid']); ?>" title="<?php echo _('Whitelist this sender'); ?>" onclick="whitelistSpotterId('<?php echo htmlspecialchars($spot['spotterid']); ?>');"><?php echo _('Trust'); ?></a>
<?php } ?>
<?php if ($allow_blackList) { ?>
							<a role="button" tabindex="0" class="delete blacklistuserlink_<?php echo htmlspecialchars($spot['spotterid']); ?>" title="<?php echo _('Blacklist this sender'); ?>" onclick="blacklistSpotterId('<?php echo htmlspecialchars($spot['spotterid']); ?>');"><?php echo _('Blacklist'); ?></a>
<?php } ?>
<?php if ((!empty($spot['spotterid'])) && ($tplHelper->allowed(SpotSecurity::spotsec_keep_own_filters, ''))) { ?>
							<a href="" class="addspotterasfilter" title="<?php echo _('Add filter for this spotter'); ?>" onclick="addSpotFilter('<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>', 'SpotterID', '<?php echo urlencode($spot['spotterid']); ?>', <?php echo htmlspecialchars(json_encode(sprintf(_('Spots from "%s"'), html_entity_decode($spot['poster'], ENT_QUOTES, 'UTF-8')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>, 'addspotterasfilter'); return false; "><?php echo _('Add as filter'); ?></a>
<?php } ?>
						</dd>
<?php if ($hasTag) { ?>
						<dt><?php echo _('Tag'); ?></dt>
						<dd class="tag">
							<a href="<?php echo $tplHelper->makeTagUrl($spot); ?>" title='<?php echo sprintf(_('Search spots with the tag: %s'), $spot['tag']); ?>'><?php echo $spot['tag']; ?></a>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_keep_own_filters, '')) { ?>
							<a href="#" class="addtagasfilter" title="<?php echo _('Add filter for this tag'); ?>" onclick="addSpotFilter('<?php echo $tplHelper->generateXsrfCookie('editfilterform'); ?>', 'Tag', '<?php echo urlencode($spot['tag']); ?>', <?php echo htmlspecialchars(json_encode(sprintf(_('Tag "%s"'), html_entity_decode($spot['tag'], ENT_QUOTES, 'UTF-8')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>, 'addtagasfilter'); return false; "><?php echo _('Add as filter'); ?></a>
<?php } ?>
						</dd>
<?php } ?>
						<dt><?php echo _('Spam reports'); ?></dt>
						<dd><?php echo $spot['reportcount'] > 0 ? $spot['reportcount'] : _('None'); ?></dd>
<?php if ($show_spot_edit && $spot['editstamp']) { ?>
						<dt><?php echo _('Spot edited'); ?></dt>
						<dd title='<?php echo $tplHelper->formatDate($spot['editstamp'], 'force_spotlist'); ?>'><?php echo $tplHelper->formatDate($spot['editstamp'], 'spotdetail'); ?><?php echo $show_editor ? ' ('.$spot['editor'].')' : ''; ?></dd>
<?php } ?>
					</dl>
				</section>
			</div>

<?php if ($tmdbRef !== null) { ?>
			<section class="tmdbCard" data-ref="<?php echo htmlspecialchars($tmdbRef, ENT_QUOTES, 'UTF-8'); ?>" aria-live="polite" hidden></section>
<?php } ?>
			<section class="description">
				<h2><?php echo _('Description'); ?></h2>
				<pre><?php echo $spot['description']; ?></pre>
			</section>

<?php if ($tplHelper->allowed(SpotSecurity::spotsec_view_comments, '')) { ?>
			<section class="comments" id="comments">
				<h2><?php echo _('Comments'); ?> <span class="commentcount"># 0</span></h2>
				<ul id="commentslist">
<?php
if ($tplHelper->allowed(SpotSecurity::spotsec_post_comment, '')) {
    if ($currentSession['user']['userid'] > 2) {
        echo "<li class='addComment'>";
        echo "<a role='button' tabindex='0' class='togglePostComment' title='"._('Add comment (open/close windows)')."'>"._('Add comment').'<span></span></a><div><div></div>';
        require __DIR__.'/postcomment.inc.php';
        echo '</div></li>';
    }
} ?>
				</ul>
			</section>
<?php } ?>
		</div>
		
		<input type="hidden" id="messageid" value="<?php echo htmlspecialchars($spot['messageid'], ENT_QUOTES, 'UTF-8'); ?>" />
<?php
require_once __DIR__.'/includes/footer.inc.php';
?>

<script type="text/javascript">
    $(document).ready(function(){
        loadSpotImage();
        loadTmdbCard();

        $("#details").addClass("external");

        $("a[href^='http']").attr('target','_blank');

        $("a.closeDetails").click(function(){
            // Only works for a window a script opened; otherwise go to the overview
            window.close();
            setTimeout(function () { location.href = document.baseURI; }, 100);
        });

        var messageid = encodeURIComponent($('#messageid').val());
        postCommentsForm();
        postBlacklistForm();
        if (spotweb_retrieve_commentsperpage > 0) {
            loadComments(messageid,spotweb_retrieve_commentsperpage,'0');
        } // if
    });

</script>

<?php
    require_once __DIR__.'/includes/basic-html-header.inc.php';

    $isAnonymous = ($currentSession['user']['userid'] == $settings->get('nonauthenticated_userid'));
    $canLogin = $tplHelper->allowed(SpotSecurity::spotsec_perform_login, '');
    $deniedText = sprintf(_('Access denied for [%s (%d::%s)]'), $tplHelper->permToString($exception->getPermId()), $exception->getPermId(), $exception->getObject());

    if ($isAnonymous && $canLogin) {
        // Not logged in but allowed to: show the login form, faking what SpotPage_login
        // provides; after logging in, redirect back to the page that was asked for
        $data['htmlheaderssent'] = true;
        $data['performredirect'] = true;
        $data['renderhtml'] = true;

        $result = new Dto_FormResult('notsubmitted');
        $loginform = ['username' => '', 'password' => ''];
        $http_referer = $tplHelper->makeSelfUrl('');

        require __DIR__.'/login.inc.php';
    } else {
?>
			<h1 class="authTitle"><?php echo _('No access'); ?></h1>
			<p><?php echo _("You don't have permission to open this page."); ?></p>
<?php
        // Only offer what works: the overview when it may be shown, otherwise a way out
        $canSeeOverview = ($exception->getPermId() != SpotSecurity::spotsec_view_spots_index)
            && $tplHelper->allowed(SpotSecurity::spotsec_view_spots_index, '');
        $canLogout = !$isAnonymous && $tplHelper->allowed(SpotSecurity::spotsec_perform_logout, '');
        if (!$canSeeOverview) { ?>
			<p><?php echo _('Ask the administrator of this Spotweb for access.'); ?></p>
<?php } ?>
			<p class="authNote"><?php echo htmlspecialchars($deniedText); ?></p>
			<div class="authActions">
<?php if ($canSeeOverview) { ?>
				<a class="greyButton primary" href="<?php echo $tplHelper->makeBaseUrl('path'); ?>"><?php echo _('Back to overview'); ?></a>
<?php } ?>
<?php if ($canLogout) { ?>
				<a class="greyButton<?php echo $canSeeOverview ? '' : ' primary'; ?>" href="?page=logout" onclick="fetch(this.href, { credentials: 'same-origin' }).then(function () { location.href = document.baseURI; }); return false;"><?php echo _('Log out'); ?></a>
<?php } ?>
			</div>
<?php
    } // else

    authPageEnd();

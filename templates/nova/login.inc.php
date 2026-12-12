<?php
    require __DIR__.'/includes/form-messages.inc.php';

    if (isset($data['performredirect']) && ($result->isSuccess())) {
        $tplHelper->redirect($loginform['http_referer']);

        return;
    } // if

    // Error messages go inside the card, so collect them first
    ob_start();
    $didSubmitForm = showResults($result, $data);
    $formMessages = ob_get_clean();

    // A submit from the dialog only needs the JSON result
    if (($didSubmitForm) && (!isset($data['renderhtml']))) {
        echo $formMessages;

        return;
    } // if

    $standalone = !isset($data['htmlheaderssent']);
    if ($standalone) {
        require_once __DIR__.'/includes/basic-html-header.inc.php';

        $data['renderhtml'] = true;
    } // if
?>
<div class="login">
	<form class="loginform" name="loginform" action="<?php echo $tplHelper->getPageUrl('login'); ?>" method="post">
		<input type="hidden" name="loginform[xsrfid]" value="<?php echo $tplHelper->generateXsrfCookie('loginform'); ?>">
		<input type="hidden" name="loginform[http_referer]" value="<?php echo htmlspecialchars((string) $http_referer, ENT_QUOTES, 'UTF-8'); ?>">
<?php if (isset($data['performredirect'])) { ?>
		<input type="hidden" name="data[performredirect]" value="<?php echo htmlspecialchars((string) $data['performredirect'], ENT_QUOTES, 'UTF-8'); ?>">
<?php } ?>
<?php if (isset($data['renderhtml'])) { ?>
		<input type="hidden" name="data[renderhtml]" value="<?php echo htmlspecialchars((string) $data['renderhtml'], ENT_QUOTES, 'UTF-8'); ?>">
<?php } ?>

		<h1 class="authTitle"><?php echo _('Log in'); ?></h1>
		<?php echo $formMessages; ?>
		<label for="loginUsername"><?php echo _('Username'); ?></label>
		<input type="text" id="loginUsername" name="loginform[username]" value="<?php echo htmlspecialchars($loginform['username']); ?>" autocomplete="username" autocapitalize="none" autofocus>
		<label for="loginPassword"><?php echo _('Password'); ?></label>
		<input type="password" id="loginPassword" name="loginform[password]" value="" autocomplete="current-password">
		<input id="dologin" class="greyButton primary" type="submit" name="loginform[submitlogin]" value="<?php echo _('Login'); ?>">
	</form>
</div>
<?php
    if ($standalone) {
        authPageEnd();
    } // if

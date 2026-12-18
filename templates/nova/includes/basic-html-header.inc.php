<?php
/*
 * Head for the standalone pages (login, permission denied). Visitors on a closed
 * system may not load the statics bundle, so nova.css is linked as a plain file.
 * Opens a centred card; the including template closes it with authPageEnd().
 */
if (!function_exists('authPageEnd')) {
    function authPageEnd()
    {
        echo "\t\t</div>\n\t</main>\n</body>\n</html>\n";
    }
}
?><!DOCTYPE html>
<html lang="<?php echo $tplHelper->getHtmlLang(); ?>"<?php echo $tplHelper->getHtmlStyleAttributes(); ?>>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Spotweb</title>
<?php if ($settings->get('deny_robots')) { ?>
	<meta name="robots" content="noindex, nofollow">
<?php } ?>
	<base href="<?php echo $tplHelper->makeBaseUrl('full'); ?>">
	<script>
	try {
	  var pref = localStorage.getItem('spotweb_theme') || 'auto';
	  document.documentElement.setAttribute('data-theme', pref === 'auto' ? (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : pref);
	  if (!document.documentElement.hasAttribute('data-style-locked')) {
	    document.documentElement.setAttribute('data-style', localStorage.getItem('spotweb_style') || 'soft');
	  }
	} catch (e) {}
	</script>
<?php foreach ($tplHelper->getThemeHeaderCssFiles() as $cssFile) { ?>
	<link rel="stylesheet" href="<?php echo htmlspecialchars($cssFile, ENT_QUOTES, 'UTF-8'); ?>">
<?php } ?>
	<style><?php echo $settings->get('customcss'); ?></style>
</head>
<body class="nova-theme authBody">
	<main class="authPage">
		<div class="authCard">
			<div class="authBrand"><svg width="32" height="32" viewBox="0 0 28 28" aria-hidden="true"><defs><linearGradient id="novaBrandGradAuth" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8B5CF6"></stop><stop offset=".55" stop-color="#D946EF"></stop><stop offset="1" stop-color="#F472B6"></stop></linearGradient></defs><rect width="28" height="28" rx="9" fill="url(#novaBrandGradAuth)"></rect><circle cx="13" cy="15" r="5.2" fill="none" stroke="#fff" stroke-width="2.4"></circle><circle cx="20.5" cy="7.5" r="2.2" fill="#fff"></circle></svg><span>Spotweb</span></div>

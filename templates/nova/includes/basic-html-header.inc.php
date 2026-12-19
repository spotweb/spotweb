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
	<link rel="icon" type="image/svg+xml" href="templates/nova/img/logo.svg?v=<?php echo (int) @filemtime(__DIR__.'/../img/logo.svg'); ?>">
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
			<div class="authBrand"><?php require __DIR__.'/logo.inc.php'; ?><span>Spotweb</span></div>

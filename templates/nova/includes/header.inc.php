<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">
<html lang="<?php echo $tplHelper->getHtmlLang(); ?>"<?php echo $tplHelper->getHtmlStyleAttributes(); ?>>
	<head>
		<meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title>SpotWeb - <?php echo htmlspecialchars((string) $pagetitle, ENT_QUOTES, 'UTF-8', false); ?></title>
		<meta name="generator" content="SpotWeb v<?php echo SPOTWEB_VERSION; ?>">
<?php if ($settings->get('deny_robots')) {
    echo "\t\t<meta name=\"robots\" content=\"noindex, nofollow\">\r\n";
} ?>
		<base href='<?php echo $tplHelper->makeBaseUrl('full'); ?>'>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_view_rssfeed, '')) { ?>
		<link rel='alternate' type='application/rss+xml' href='<?php echo $tplHelper->makeRssUrl(); ?>'>
<?php } ?>

		<script type="text/javascript">
		// Texts for theme-toggle.js, which is loaded directly and not through the translating bundler
		window.spotwebText = <?php echo json_encode([
            'Cards' => _('Cards'), 'Table' => _('Table'), 'View' => _('View'), 'Appearance' => _('Appearance'),
            'Style' => _('Style'), 'Mode' => _('Mode'), 'Light' => _('Light'), 'Dark' => _('Dark'), 'Auto' => _('Auto'),
            'Menu' => _('Menu'), 'Search' => _('Search'), 'Saving…' => _('Saving…'),
            'Load more' => _('Load more'), 'Loading…' => _('Loading…'), 'Searching…' => _('Searching…'), 'Counting spots…' => _('Counting spots…'),
            'Lavender, violet-pink gradient' => _('Lavender, violet-pink gradient'),
            'Neutral grey, one blue accent' => _('Neutral grey, one blue accent'),
            'Monospace, phosphor green' => _('Monospace, phosphor green'),
            'Poster cards, sunset gradient' => _('Poster cards, sunset gradient'),
            'Black and white, few accents' => _('Black and white, few accents'),
        ], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE); ?>;
		// Guards for legacy globals some plugins expect
		try { if (typeof window.templates === 'undefined') { window.templates = {}; } } catch (e) { }
		try { if (typeof window.nova === 'undefined') { window.nova = {}; } } catch (e) { }
		(function(){
		  try {
		    var pref = localStorage.getItem('spotweb_theme') || 'auto';
		    var mode = pref === 'auto' ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : pref;
		    document.documentElement.setAttribute('data-theme', mode);
		    if (!document.documentElement.hasAttribute('data-style-locked')) {
		      document.documentElement.setAttribute('data-style', localStorage.getItem('spotweb_style') || 'soft');
		    }
		  } catch(e) {}
		  // Animations that run across pages (Liquid Glass' drifting background) continue
		  // where the previous page left off instead of jumping back to the start
		  try { document.documentElement.style.setProperty('--page-clock', (-(Date.now() % 80000) / 1000) + 's'); } catch(e) {}
		  // Fetch the style's font right away, so text doesn't change width after the first paint
		  try {
		    var fonts = { soft: 'nunito', graphite: 'inter', retro: 'jetbrains-mono', cinema: 'outfit', bold: 'space-grotesk', glass: 'inter' };
		    var font = fonts[document.documentElement.getAttribute('data-style')];
		    if (font) {
		      var l = document.createElement('link');
		      l.rel = 'preload'; l.as = 'font'; l.type = 'font/woff2'; l.crossOrigin = 'anonymous';
		      l.href = '<?php echo $tplHelper->getThemeAssetPath('fonts/'); ?>' + font + '.woff2';
		      document.head.appendChild(l);
		    }
		  } catch(e) {}
		  // A refresh on an opened spot (#/?page=getspot...) renders the list first and
		  // opens the spot by script afterwards; hide the list until then (max 10s)
		  if (/^#\/?\?page=getspot/.test(location.hash)) {
		    document.documentElement.classList.add('spot-pending');
		    setTimeout(function () { document.documentElement.classList.remove('spot-pending'); }, 10000);
		  }
		})();
		</script>

<?php if ($tplHelper->allowed(SpotSecurity::spotsec_view_statics, '')) { ?>
		<link rel='stylesheet' type='text/css' href='?page=statics&amp;type=css&amp;mod=<?php echo $tplHelper->getStaticModTime('css'); ?>'>
		<link rel='shortcut icon' href='?page=statics&amp;type=ico&amp;mod=<?php echo $tplHelper->getStaticModTime('ico'); ?>'>
<?php } ?>
		<!-- Spotweb logo as favicon; the .ico above is the fallback -->
		<link rel="icon" type="image/svg+xml" href="templates/nova/img/logo.svg?v=<?php echo (int) @filemtime(__DIR__.'/../img/logo.svg'); ?>">
<?php foreach ($tplHelper->getThemeHeaderCssFiles() as $cssFile) { ?>
		<link rel='stylesheet' type='text/css' href='<?php echo htmlspecialchars($cssFile, ENT_QUOTES, 'UTF-8'); ?>'>
<?php } ?>
		<style type="text/css" media="screen,handheld,projection">
			<?php echo $settings->get('customcss'); ?>
		</style>
<?php if ($tplHelper->allowed(SpotSecurity::spotsec_allow_custom_stylesheet, '')) { ?>
		<style type="text/css" media="screen,handheld,projection">
			<?php echo $tplHelper->getUserCustomCss(); ?>
		</style>
<?php } ?>
		<!-- Nova JS (loaded separately to avoid statics concatenation issues) -->
<?php foreach ($tplHelper->getThemeHeaderJsFiles() as $jsFile) {
    // theme-toggle.js runs before the list is drawn (SpotwebTheme.early() right after the toolbar)
    $defer = (strpos($jsFile, 'theme-toggle.js') === false) ? ' defer' : ''; ?>
		<script src="<?php echo htmlspecialchars($jsFile, ENT_QUOTES, 'UTF-8'); ?>" type="text/javascript"<?php echo $defer; ?>></script>
<?php } ?>
<?php
    $pageName = strtolower((string) ($_GET['page'] ?? 'index'));
    $tplName = strtolower((string) ($_GET['tplname'] ?? ''));
    $bodyClasses = [
        'nova-theme',
        'nova-page-'.preg_replace('/[^a-z0-9_-]+/', '-', $pageName),
    ];
    $configPages = ['editsettings', 'edituserprefs', 'usermanagement'];
    $configTemplates = ['usermanagement', 'listusers', 'listgroups', 'listfilters', 'editfilter'];
    if (in_array($pageName, $configPages, true) || in_array($tplName, $configTemplates, true)) {
        $bodyClasses[] = 'nova-config';
    }
?>
	</head>
	<body class="<?php echo htmlspecialchars(implode(' ', $bodyClasses), ENT_QUOTES, 'UTF-8'); ?>">
		<div id='editdialogdiv'></div>
		<div id="overlay"></div>
		<div class="container" id="container">

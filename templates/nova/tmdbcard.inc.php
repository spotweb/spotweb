<?php
/*
 * Movie/series card for the spot page, loaded in the background (?page=render&tplname=tmdbcard&data[ref]=...).
 * Renders nothing when there is nothing to show; the page then keeps the card hidden.
 */
if (!$tplHelper->allowed(SpotSecurity::spotsec_view_spotdetail, '') || empty($data['ref'])) {
    return;
}

$card = $tplHelper->getTmdbCard((string) $data['ref']);
$esc = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$img = function ($size, $path) use ($esc) { return $esc('https://image.tmdb.org/t/p/'.$size.$path); };

if (($card['error'] ?? '') === 'token') { ?>
	<p class="tmdbNotice"><?php echo _('TMDB did not accept your API token. Check it in your preferences.'); ?></p>
<?php
    return;
}
if (isset($card['error']) || !empty($card['notfound']) || empty($card['title'])) {
    return;
}

$isMovie = ($card['type'] === 'movie');
$tmdbUrl = 'https://www.themoviedb.org/'.($isMovie ? 'movie' : 'tv').'/'.(int) $card['id'];

$meta = [];
$cert = '';
if (!empty($card['certification'])) {
    $cert = '<span class="tmdbCert" title="'.$esc(sprintf(_('Age rating (%s)'), $card['certification']['country'])).'">'
        .$esc($card['certification']['rating']).'</span>';
}
if ($card['votes'] > 0) {
    $meta[] = '<span class="tmdbRating">'.$esc($tplHelper->formatNumber($card['rating'], 1)).'</span> <span class="tmdbVotes">('
        .$esc(sprintf(ngettext('%s vote', '%s votes', $card['votes']), $tplHelper->formatNumber($card['votes']))).')</span>';
}
if ($card['runtime'] > 0) {
    $hours = intdiv($card['runtime'], 60);
    $meta[] = $esc(($hours > 0 ? sprintf(_('%d h'), $hours).' ' : '').sprintf(_('%d min'), $card['runtime'] % 60));
}
if (!$isMovie && $card['seasons'] > 0) {
    $meta[] = $esc(sprintf(ngettext('%d season', '%d seasons', $card['seasons']), $card['seasons']));
}
if (!empty($card['genres'])) {
    $meta[] = $esc(implode(', ', $card['genres']));
}

// Dates in the user's language, e.g. "20 december 2026"
$lang = str_replace('_', '-', $currentSession['user']['prefs']['user_language'] ?? 'en_US');
$day = function ($ymd) use ($lang) {
    if (class_exists('IntlDateFormatter')) {
        $f = new IntlDateFormatter($lang, IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'UTC');
        $s = $f->format(new DateTime($ymd, new DateTimeZone('UTC')));
        if ($s !== false) {
            return $s;
        }
    }

    return $ymd;
};
$episode = function ($e) use ($day) {
    return sprintf('S%02dE%02d', $e['season'], $e['episode']).' · '.$day($e['date']);
};
$money = function ($n) use ($tplHelper) {
    return ($n >= 1000000) ? sprintf(_('$%s million'), $tplHelper->formatNumber($n / 1000000, $n < 10000000 ? 1 : 0)) : '$'.$tplHelper->formatNumber($n);
};
$statuses = [
    'Returning Series' => _('Still running'),
    'Ended'            => _('Ended'),
    'Canceled'         => _('Cancelled'),
    'In Production'    => _('In production'),
    'Planned'          => _('Planned'),
    'Pilot'            => _('Pilot'),
];

// Facts below the plot: [label, text]
$facts = [];
if (!empty($card['makers'])) {
    $facts[] = [$isMovie ? _('Director') : _('Created by'), implode(', ', $card['makers'])];
}
if (!empty($card['networks'])) {
    $facts[] = [_('Network'), implode(', ', $card['networks'])];
}
if (($card['status'] ?? '') !== '') {
    $facts[] = [_('Status'), $statuses[$card['status']] ?? $card['status']];
}
if (!empty($card['nextEpisode'])) {
    $facts[] = [_('Next episode'), $episode($card['nextEpisode'])];
} elseif (!empty($card['lastEpisode'])) {
    $facts[] = [_('Last episode'), $episode($card['lastEpisode'])];
}
if (($card['collection'] ?? '') !== '') {
    $facts[] = [_('Part of'), $card['collection']];
}
if (!empty($card['countries'])) {
    $facts[] = [ngettext('Country', 'Countries', count($card['countries'])), implode(', ', $card['countries'])];
}
if (($card['budget'] ?? 0) > 0) {
    $facts[] = [_('Budget'), $money($card['budget'])];
}
if (($card['revenue'] ?? 0) > 0) {
    $facts[] = [_('Box office'), $money($card['revenue'])];
}

$backdrop = ($card['backdrop'] ?? '') !== '' ? ' style="--tmdb-backdrop: url(\''.$img('w780', $card['backdrop']).'\')"' : '';
?>
	<div class="tmdbInner<?php echo $backdrop !== '' ? ' hasBackdrop' : ''; ?>"<?php echo $backdrop; ?>>
<?php if ($card['poster'] !== '') { ?>
		<a class="tmdbPoster" href="<?php echo $esc($tmdbUrl); ?>" rel="noopener noreferrer" target="_blank"><img src="<?php echo $img('w185', $card['poster']); ?>" alt="<?php echo $esc(sprintf(_('Poster of %s'), $card['title'])); ?>" loading="lazy" referrerpolicy="no-referrer"></a>
<?php } ?>
		<div class="tmdbBody">
			<h2><a href="<?php echo $esc($tmdbUrl); ?>" rel="noopener noreferrer" target="_blank"><?php echo $esc($card['title']); ?></a><?php if ($card['year'] !== '') { ?> <span class="tmdbYear">(<?php echo $esc($card['year']); ?>)</span><?php } ?></h2>
<?php if ($card['originalTitle'] !== '' && $card['originalTitle'] !== $card['title']) { ?>
			<p class="tmdbOriginal"><?php echo $esc($card['originalTitle']); ?></p>
<?php } ?>
<?php if (($card['tagline'] ?? '') !== '') { ?>
			<p class="tmdbTagline"><?php echo $esc($card['tagline']); ?></p>
<?php } ?>
<?php if (!empty($meta) || $cert !== '') { ?>
			<p class="tmdbMeta"><?php echo $cert.implode('<span class="tmdbSep">·</span>', $meta); ?></p>
<?php } ?>
<?php if ($card['overview'] !== '') { ?>
			<p class="tmdbOverview"><?php echo $esc($card['overview']); ?></p>
<?php } ?>
<?php if (!empty($facts)) { ?>
			<dl class="tmdbFacts">
<?php foreach ($facts as $f) { ?>
				<dt><?php echo $esc($f[0]); ?></dt><dd><?php echo $esc($f[1]); ?></dd>
<?php } ?>
			</dl>
<?php } ?>
		</div>
	</div>
<?php if (!empty($card['cast'])) { ?>
	<div class="tmdbSection">
		<h3><?php echo _('Cast'); ?></h3>
		<ul class="tmdbCast">
<?php foreach ($card['cast'] as $c) {
    // Old cached cards have names only
    $c = is_array($c) ? $c : ['name' => $c, 'character' => '', 'photo' => ''];
    $initials = implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(preg_split('~\s+~u', trim($c['name'])), 0, 2))); ?>
			<li>
<?php if ($c['photo'] !== '') { ?>
				<img src="<?php echo $img('w185', $c['photo']); ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
<?php } else { ?>
				<span class="tmdbNoPhoto" aria-hidden="true"><?php echo $esc($initials); ?></span>
<?php } ?>
				<span class="tmdbActor"><?php echo $esc($c['name']); ?></span>
<?php if ($c['character'] !== '') { ?>
				<span class="tmdbCharacter"><?php echo $esc($c['character']); ?></span>
<?php } ?>
			</li>
<?php } ?>
		</ul>
	</div>
<?php } ?>
	<div class="tmdbFooter">
		<p class="tmdbLinks">
<?php if ($card['trailer'] !== '') { ?>
			<a class="tmdbTrailer" href="https://www.youtube.com/watch?v=<?php echo $esc($card['trailer']); ?>" rel="noopener noreferrer" target="_blank"><?php echo _('Watch trailer'); ?></a>
<?php } ?>
			<a href="<?php echo $esc($tmdbUrl); ?>" rel="noopener noreferrer" target="_blank">TMDB</a>
<?php if ($card['imdb'] !== '') { ?>
			<a href="https://www.imdb.com/title/<?php echo $esc($card['imdb']); ?>/" rel="noopener noreferrer" target="_blank">IMDb</a>
<?php } ?>
		</p>
<?php if (!empty($card['byTitle'])) { ?>
		<p class="tmdbByTitle"><?php echo _('Found by title: this spot does not link to IMDb or TMDB, so this may be a different movie or series.'); ?></p>
<?php } ?>
		<p class="tmdbCredit"><?php echo _('This product uses the TMDB API but is not endorsed or certified by TMDB.'); ?></p>
	</div>

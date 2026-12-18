# Liquid Glass theme

Liquid Glass is an optional theme with frosted, translucent panels floating over
a soft colour field: blur behind the toolbar, sidebar, cards, the spot panel and
dialogs, a light sheen with a bright top edge, and rounded glass controls. It
has a light and a dark mode (toolbar → appearance button → Light / Dark / Auto).
The look is based on the Dashticz Liquid Glass themes.

To use it, open user preferences and select **Liquid Glass** for the desired
device layout, then save. Select another theme to switch back.

## How it is built

Liquid Glass builds on Nova (`theme.json` names Nova as its parent):

* every page template and script comes from `templates/nova`;
* `css/liquidglass.css` is loaded after `nova.css` and sets Nova's design
  tokens for `html[data-style="glass"]`, then adds the glass material;
* the helper fixes the style to `glass` (`getLockedStyle()`), so Nova's style
  picker is left out while the light/dark switch stays.

Browsers without backdrop blur, and users who ask their system for reduced
transparency, get nearly opaque frosted panels instead. The drifting background
stops for users who prefer reduced motion.

## Installing

After installing this code into a Spotweb instance, run
`php bin/upgrade-db.php` from that instance's root. The security upgrade adds
the permission for authenticated users to select Liquid Glass.

The theme helper is included in Composer's generated classmap. After installing
or updating this directory manually, regenerate the autoloader from the
Spotweb root:

```sh
composer dump-autoload
```

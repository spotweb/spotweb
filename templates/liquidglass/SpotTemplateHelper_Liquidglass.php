<?php

/*
 * Liquid Glass: Nova's pages and scripts with frosted, translucent panels over
 * a soft colour field. Only the stylesheet is its own; every template that is
 * not in this directory comes from Nova.
 */
class SpotTemplateHelper_Liquidglass extends SpotTemplateHelper_Nova
{
    // Assets (scripts, fonts, images) are Nova's
    public function getThemeName()
    {
        return 'nova';
    }

    // getThemeName

    public function getParentTemplates()
    {
        $tmpList = parent::getParentTemplates();
        $tmpList[] = 'nova';

        return $tmpList;
    }

    // getParentTemplates

    public function getTemplatePreferences()
    {
        return ['liquidglass' => []];
    }

    // getTemplatePreferences

    // One look of its own, so Nova's style picker is left out; light/dark stays
    public function getLockedStyle()
    {
        return 'glass';
    }

    // getLockedStyle

    public function getThemeHeaderCssFiles()
    {
        $cssFiles = parent::getThemeHeaderCssFiles();
        $cssFiles[] = SpotThemes::getThemeAssetPath('liquidglass', 'css/liquidglass.css').'?v='.(int) @filemtime(__DIR__.'/css/liquidglass.css');

        return $cssFiles;
    }

    // getThemeHeaderCssFiles
}

	</div>

    <?php if ($tplHelper->allowed(SpotSecurity::spotsec_view_statics, '')) { ?>
        <script type='text/javascript'>
            var spotweb_security_allow_spotdetail = <?php echo (int) $tplHelper->allowed(SpotSecurity::spotsec_view_spotdetail, ''); ?>;
            var spotweb_security_allow_view_spotimage = <?php echo (int) $tplHelper->allowed(SpotSecurity::spotsec_view_spotimage, ''); ?>;
            var spotweb_security_allow_view_comments = <?php echo (int) $tplHelper->allowed(SpotSecurity::spotsec_view_comments, ''); ?>;
            var spotweb_currentfilter_params = "<?php echo str_replace('&amp;', '&', $tplHelper->convertFilterToQueryParams()); ?>";
            var spotweb_retrieve_commentsperpage = <?php if ($settings->get('retrieve_full_comments')) {
    echo 250;
} else {
    echo 10;
} ?>;
            var spotweb_nzbhandler_type = '<?php echo $tplHelper->getNzbHandlerType(); ?>';
            var spotweb_multinzb_max_items = <?php echo $tplHelper->getMultiNzbMaximumSelectionSize(); ?>;
            var spotweb_keep_downloadlist = <?php echo (int) (!empty($currentSession['user']['prefs']['keep_downloadlist']) && $tplHelper->allowed(SpotSecurity::spotsec_keep_own_downloadlist, '')); ?>;
            var spotweb_keep_seenlist = <?php echo (int) (!empty($currentSession['user']['prefs']['keep_seenlist']) && $tplHelper->allowed(SpotSecurity::spotsec_keep_own_seenlist, '')); ?>;
            var spotweb_theme_asset_base = '<?php echo $tplHelper->getThemeAssetPath(); ?>';
            var spotweb_number_format = <?php list($numDec, $numThousands) = $tplHelper->getNumberSeparators(); echo json_encode(['decimal' => $numDec, 'thousands' => $numThousands], JSON_UNESCAPED_UNICODE); ?>;
            <?php if ($tplHelper->makeRetrieveUrl() !== '') { ?>var spotweb_retrieve_status = { url: '?page=retrievestatus', running: <?php echo $tplHelper->isRetrieverRunning() ? 'true' : 'false'; ?>, since: <?php echo $tplHelper->getNewestSpotId(); ?> };<?php } ?>
        </script>
        <script src='?page=statics&amp;type=js&amp;lang=<?php echo urlencode($currentSession['user']['prefs']['user_language']); ?>&amp;mod=<?php echo $tplHelper->getStaticModTime('js'); ?>' type='text/javascript'></script>

        <script type='text/javascript'>
            <?php echo "initSpotwebJs('"; echo _('Between '); echo "','"; echo _(' and '); echo "')" ?>;
            <?php if (!empty($toRunJsCode)) {
    echo $toRunJsCode;
} // if
            ?>
        </script>
    <?php } ?>

	</body>
</html>

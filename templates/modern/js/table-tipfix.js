(function () {
    // Modern theme fix: re-bind the hover image preview (TipTip) for table rows
    // appended by the infinite scroll. table-enhance.js `appendTable()` appends
    // <tr> nodes but no longer re-applies applyTipTip() the way the legacy
    // scripts.js `attachInfiniteScroll()` used to, so hovering an appended spot
    // showed no image preview.
    //
    // Revert: delete this file and remove its entry from
    // SpotTemplateHelper_Modern::getThemeHeaderJsFiles().

    function rebind(scope) {
        if (typeof applyTipTip !== 'function') {
            return;
        }
        $('a.spotlink', scope).click(function (e) { e.preventDefault(); });
        $('.showTipTip a.spotlink', scope).each(applyTipTip);
    }

    var tbody = document.querySelector('table.spots tbody#spots');
    if (!tbody || !window.MutationObserver) {
        return;
    }

    new MutationObserver(function (records) {
        records.forEach(function (record) {
            Array.prototype.slice.call(record.addedNodes).forEach(function (node) {
                if (node && node.nodeType === 1) {
                    rebind(node);
                }
            });
        });
    }).observe(tbody, { childList: true });
})();

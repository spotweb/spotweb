    function initializeCategoryTree() {
        // Loaded in the background (a synchronous request froze typing in the search box);
        // without autoFocus the loaded tree doesn't take the focus from the search box
        $("div#tree").hide();
        $("div#tree").dynatree({
            initAjax: { url: "?page=catsjson" + spotweb_currentfilter_params },
            autoFocus: false,
            checkbox: true,
            persist: false,
            selectMode: 3, //  1:single, 2:multi, 3:multi-hier
            clickFolderMode: 2, // 1:activate, 2:expand, 3:activate and expand
            ajaxDefaults: {
                cache: false
            },
            onPostInit: function(isReloading, isError) {
                // A failed load stays "not loaded", so a search keeps the page's categories
                if (isError) {
                    return;
                }
                $("div#tree").data('loaded', true);
                if (!$("input[name='search[unfiltered]']").prop('checked')) {
                    $("div#tree").show();
                }
            },
            onQuerySelect: function(flag, node) {
                if (!flag) {
                    if (!node.data.strongnot) {
                        node.visit(function (node) {
                            node.data.strongnot = true;
                            node.data.addClass = 'strongnotnode';
                        }, true);
                    } else {
                        node.visit(function (node) {
                            node.data.strongnot = false;
                            node.data.addClass = node.data.addClass.replace('strongnotnode', '');
                        }, true);
                    } // else

                    node.render(true);
                    return (!node.data.strongnot);
                } else {
                    return true;
                } // else
            }
        });

        $("#filterform").submit(function() {
            var formField = $("#search-tree");

            // Not loaded yet: keep the current categories the page came with
            if (!$("div#tree").data('loaded') || !formField.length) {
                return true;
            }

            var selectedNodes = $("#tree").dynatree("getTree").getSelectedNodes();
            var tmp = $.map(selectedNodes, function(node){
                if (node.data.strongnot) {
                    /* If our parent node is selected, don't bother selecting this one */
                    if (node.parent) {
                        if ((node.parent.data.strongnot) && (node.parent.isSelected())) {
                            return ;
                        } // if
                    } // if

                    return '~' + node.data.key;
                } else {
                    /* If our parent node is selected, don't bother selecting this one */
                    if (node.parent) {
                        if ((!node.parent.data.strongnot) && (node.parent.isSelected())) {
                            return ;
                        } // if
                    } // if

                    return node.data.key;
                } // else
            }); // map

            formField[0].value = tmp.join(',');

            // Left out, not removed: Back from the next page must still find it
            if (formField[0].value.length == 0) {
                omitField(formField);
            } // if

            return true;
        });
    } // initializeCategoryTree


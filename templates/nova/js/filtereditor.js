// Filter editor (Preferences > Filters, "Save search as filter"): categories, search terms, age
// and sort, kept in the form's hidden tree/valuelist fields so the dialog can post the form as is

// Like PHP's urlencode, which stored the existing filters
function phpUrlencode(s) {
    return encodeURIComponent(s).replace(/[!'()*~]/g, function(c) {
        return '%' + c.charCodeAt(0).toString(16).toUpperCase();
    }).replace(/%20/g, '+');
}

function initFilterEditor($form) {
    var $tree = $form.find('.filterTree');
    var $treeField = $form.find("input[name='editfilterform[tree]']");
    var $valueField = $form.find("input[name='editfilterform[valuelist]']");
    var $count = $form.find('.filterCount');
    var treeLoaded = false;
    var countTimer = null;
    var countRequest = null;
    var lastCounted = null;

    function valueList() {
        var values = [];

        $form.find('.filterConditions .filterCondition').each(function() {
            var text = $.trim($(this).find('.conditionValue').val());
            if (text !== '') {
                values.push($(this).find('.conditionField').val() + ':=:' + ($(this).data('booloper') || 'DEF') + ':' + text);
            }
        });

        var age = $form.find('.filterAge').val();
        if (age) {
            values.push('date:>:DEF:' + age);
        }

        $form.find('.otherConditions .otherCondition').each(function() {
            values.push($(this).attr('data-value'));
        });

        return $.map(values, phpUrlencode).join('&');
    }

    function sync() {
        // Until the tree has loaded the field keeps the filter's own categories
        if (treeLoaded) {
            $treeField.val(dynatreeSelection($tree.dynatree('getTree')));
        }
        $valueField.val(valueList());
        scheduleCount();
    }

    function scheduleCount() {
        clearTimeout(countTimer);
        countTimer = setTimeout(count, 500);
    }

    function count() {
        var key = $treeField.val() + '|' + $valueField.val();
        if (key === lastCounted) {
            return;
        }
        lastCounted = key;

        if (countRequest) {
            countRequest.abort();
        }
        $count.addClass('busy').text("<t>Counting spots…</t>");

        countRequest = $.ajax({
            type: 'POST',
            url: '?page=editfilter',
            dataType: 'json',
            data: {
                'editfilterform[xsrfid]': $form.find("input[name='editfilterform[xsrfid]']").val(),
                'editfilterform[tree]': $treeField.val(),
                'editfilterform[valuelist]': $valueField.val(),
                'editfilterform[submitcountfilter]': 1
            },
            success: function(data) {
                $count.removeClass('busy');
                if (data && data.result === 'success') {
                    var n = data.data.count;
                    $count.text((n === 1 ? "<t>Matches 1 spot</t>" : "<t>Matches %d spots</t>").replace('%d', novaFormatNumber(n)));
                } else {
                    $count.text('');
                }
            },
            error: function(xhr, status) {
                if (status !== 'abort') {
                    $count.removeClass('busy').text('');
                    lastCounted = null;
                }
            }
        });
    }

    $tree.dynatree({
        initAjax: { url: '?page=catsjson&search[tree]=' + encodeURIComponent($tree.attr('data-tree') || '') },
        autoFocus: false,
        debugLevel: 0,
        checkbox: true,
        persist: false,
        selectMode: 3,
        clickFolderMode: 2,
        ajaxDefaults: { cache: false },
        onPostInit: function(isReloading, isError) {
            $tree.find('.filterTreeLoading').remove();
            // A failed load keeps the filter's categories as they are
            if (!isError) {
                treeLoaded = true;
                // Open the branches down to the ticked categories
                $.each($tree.dynatree('getTree').getSelectedNodes(), function(i, node) {
                    if (node.parent && !node.parent.isSelected()) {
                        node.makeVisible();
                    }
                });
            }
            sync();
        },
        onQuerySelect: dynatreeQuerySelect,
        onSelect: sync
    });

    $form.on('click', '.addCondition', function() {
        var $row = $($form.find('template.conditionTemplate').html());
        $form.find('.filterConditions').append($row);
        $row.find('.conditionValue').focus();
    });

    $form.on('click', '.removeCondition', function() {
        $(this).closest('li').remove();
        sync();
    });

    $form.on('input change', '.conditionValue, .conditionField, .filterAge', sync);

    // Date, rating, comments and size sort newest/highest first, title and poster A-Z
    $form.on('change', "select[name='editfilterform[sorton]']", function() {
        var asc = (this.value === 'title' || this.value === 'poster');
        $form.find("select[name='editfilterform[sortorder]']").val(asc ? 'ASC' : 'DESC');
    });

    sync();
}

// Opens the editor for a filter, a new filter, or a new filter under parentId
function openFilterEditor(filterId, parentId) {
    var url = '?page=render&tplname=editfilter';
    var title;
    if (filterId) {
        url += '&data[filterid]=' + encodeURIComponent(filterId);
        title = "<t>Edit filter</t>";
    } else {
        url += '&data[isnew]=true&data[blank]=1' + (parentId ? '&data[parentid]=' + encodeURIComponent(parentId) : '');
        title = "<t>New filter</t>";
    }

    openDialog('editfilterdialogdiv', title, url, null, 'autoclose', function() { refreshTab('edituserpreferencetabs'); }, null);
    return false;
}

function novaFormatNumber(n) {
    var sep = (window.spotwebText && spotwebText.thousandsSeparator) || ',';
    return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, sep);
}

// Preferences > Filters: copy a filter (with its sub-filters) to right after itself
function duplicateFilter(filterId) {
    $.ajax({
        type: 'POST',
        url: '?page=editfilter',
        dataType: 'json',
        data: {
            'editfilterform[xsrfid]': editfilterformcsrfcookie,
            'filterid': filterId,
            'editfilterform[submitduplicatefilter]': 1
        },
        success: function(data) {
            if (data && data.result === 'success') {
                novaToast("<t>Filter copied</t>");
            }
            refreshTab('edituserpreferencetabs');
        }
    });
    return false;
}

// Preferences > Filters: first click arms the button, a second click deletes (with sub-filters)
function deleteFilter(button, filterId) {
    var $button = $(button);
    if (!$button.hasClass('armed')) {
        var label = $button.attr('aria-label');
        var reset = function() {
            clearTimeout(timer);
            $button.removeClass('armed').attr('aria-label', label).attr('title', "<t>Delete</t>");
        };
        var timer = setTimeout(reset, 4000);
        $button.addClass('armed').attr('title', "<t>Click again to delete</t>").attr('aria-label', "<t>Click again to delete</t>")
            .one('blur', reset).closest('.filterRow').one('mouseleave', reset);
        return false;
    }

    $button.prop('disabled', true);
    $.ajax({
        type: 'POST',
        url: '?page=editfilter',
        dataType: 'json',
        data: {
            'editfilterform[xsrfid]': editfilterformcsrfcookie,
            'filterid': filterId,
            'editfilterform[submitremovefilter]': 1
        },
        success: function(data) {
            if (data && data.result === 'success') {
                novaToast("<t>Deleted</t>");
            }
            refreshTab('edituserpreferencetabs');
        },
        error: function() {
            $button.prop('disabled', false);
        }
    });
    return false;
}

// Preferences > Filters: upload an exported filter file, added to or replacing the filters
function importFilters(button) {
    var form = button.form;
    var $form = $(form);
    var $errors = $form.find('.formerrors').empty();
    var file = $form.find("input[type='file']")[0];

    if (!file.files.length) {
        $errors.append($('<li>').text("<t>Choose a filter file first</t>"));
        return false;
    }

    var data = new FormData(form);
    data.append('editfilterform[json]', '1');
    data.append('editfilterform[submitimportfilters]', '1');

    $(button).prop('disabled', true).addClass('busy');
    $.ajax({
        type: 'POST',
        url: '?page=editfilter',
        data: data,
        dataType: 'json',
        processData: false,
        contentType: false,
        complete: function() {
            $(button).prop('disabled', false).removeClass('busy');
        },
        success: function(data) {
            if (data && data.result === 'success') {
                novaToast("<t>The filters have been imported</t>");
                refreshTab('edituserpreferencetabs');
            } else {
                $.each((data && data.errors) || [], function(i, err) {
                    $errors.append($('<li>').text(err));
                });
            }
        },
        error: function() {
            $errors.append($('<li>').text("<t>Something went wrong. Check the result before you try again.</t>"));
        }
    });
    return false;
}

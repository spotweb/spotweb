/**
 * @param buttonClick submit handler; null posts the form and expects JSON
 * @param successAction 'autoclose', 'showresultsonly' or 'reload'
 */
function openDialog(divid, title, url, buttonClick, successAction, closeCb, openCb) {
    // A refreshed tab can bring a second div with this id; keep one, or the dialog opens under its overlay
    var $same = $("[id='" + divid + "']");
    if ($same.length > 1) {
        var $keep = $same.filter(".ui-dialog-content").first();
        if (!$keep.length) {
            $keep = $same.first();
        } // if
        $same.not($keep).each(function() {
            if ($(this).is(".ui-dialog-content")) {
                $(this).dialog("destroy");
            } // if
            $(this).remove();
        });
    } // if
    var $dialdiv = $("#" + divid);

    function positionDialogAboveToolbar() {
        var $dialog = $dialdiv.closest(".ui-dialog");
        var toolbarHeight = $("#toolbar").outerHeight() || 0;
        var scrollTop = $(window).scrollTop() || 0;
        var minTop = scrollTop + toolbarHeight + 12;
        var currentTop = parseInt($dialog.css("top"), 10);

        if ($dialog.length) {
            $dialog.css("z-index", 9000);

            if (isNaN(currentTop) || currentTop < minTop) {
                $dialog.css("top", minTop + "px");
            }
        }

        $(".ui-widget-overlay").css("z-index", 8900);
    }

    if (!$dialdiv.is(".ui-dialog-content")) {
        $dialdiv.dialog( {
            title: title,
            autoOpen: false,
            resizable: false,
            position: 'center',
            stack: true,
            closeOnEscape: true,
            height: 'auto',
            width: 'auto',
            modal: true
        } );
    } // if

    // The option alone doesn't always update the title
    $dialdiv.dialog("option", 'title', title);
    $("span.ui-dialog-title").text(title);

    if (!buttonClick) {
        var buttonClick = function() {
            // this is the clicked button; serialize() leaves it out
            var formdata = encodeURIComponent($(this).attr("name")) + "=" + encodeURIComponent($(this).val());
            formdata = $(this.form).serialize() + "&" + formdata;

            // Busy until the answer is in, so a slow request isn't sent twice
            var $button = $(this);
            if ($button.prop("disabled")) {
                return false;
            } // if
            $button.prop("disabled", true).addClass("busy");

            $.ajax({
                complete: function() {
                    $button.prop("disabled", false).removeClass("busy");
                },
                type: "POST",
                url: this.form.action,
                dataType: "json",
                data: formdata,
                success: function(data) {
                    var $dialdiv = $("#"+divid);

                    if ((data.result == 'success') && (successAction == 'autoclose')) {
                        $dialdiv.dialog('close');
                        $dialdiv.empty();
                        dialogDoneToast($button.attr("name"));

                        if (closeCb) {
                            closeCb();
                        } // if
                    } else {
                        if (successAction == 'reload') {
                            loadDialogContent(false);
                        } // if

                        if ((successAction == 'showresultsonly') && (data.result == 'success')) {
                            // Refresh what the dialog changed (e.g. the user list) once it closes
                            if (closeCb) {
                                $dialdiv.one('dialogclose', function() { closeCb(); });
                            } // if

                            if (data.data && data.data.username && data.data.password) {
                                showCreatedUser($dialdiv, data.data.username, data.data.password);
                                return;
                            } // if

                            $dialdiv.empty();
                            $dialdiv.html("<ul class='formerrors'></ul><ul class='forminformation'></ul>");
                        } // if

                        var $formerrors = $dialdiv.find("ul.formerrors");
                        $formerrors.empty();
                        $.each(data.errors, function(key, val) {
                            $formerrors.append($("<li></li>").append(messageNodes(val)));
                        }); // each

                        var $forminfo = $dialdiv.find("ul.forminformation");
                        $forminfo.empty();
                        $.each(data.info, function(key, val) {
                            $forminfo.append($("<li></li>").append(messageNodes(val)));
                        }); // each
                    } // if post was not successful
                }, // success()
                // E.g. a PHP warning before the JSON: the action may still have been done
                error: function() {
                    var $dialdiv = $("#"+divid);
                    var $formerrors = $dialdiv.find("ul.formerrors");
                    if (!$formerrors.length) {
                        $formerrors = $("<ul class='formerrors'></ul>").prependTo($dialdiv);
                    } // if
                    $formerrors.html("<li><t>Something went wrong. Check the result before you try again.</t></li>");
                } // error()
            }); // ajax call to submit the form

            return false;
        }; // buttonClick
    } // if not defined

    function loadDialogContent(async) {
        $.ajax({
            type: "GET",
            dataType: "html",
            async: async,
            url: url,
            data: {},
            success: function(response) {
                var $dialdiv = $("#" + divid);
                $dialdiv.empty().html(response);

                $dialdiv.data('dialogurl', url);

                // Per button, so we know which submit button was pressed
                var $buttons = $("#" + divid + " input[type='submit']");
                $buttons.click(buttonClick);

                if (openCb) {
                    openCb();
                } // if

                $dialdiv.dialog('open');
                positionDialogAboveToolbar();

                return false;
            }, // success function
            error: function(xhr) {
                novaError(responseErrorText(xhr));
            }
        }); // ajax call
    } // loadDialogContent

    loadDialogContent(true);
    return false;
} // openDialog

// Confirms what a dialog button did, the same way the settings pages confirm a save
function dialogDoneToast(buttonName) {
    var action = (/\[(\w+)\]$/.exec(buttonName || '') || [])[1];
    var texts = {
        submitedit: "<t>Saved</t>", submitchangename: "<t>Saved</t>", submitchangefilter: "<t>Saved</t>",
        submitaddgroup: "<t>Added</t>", submitaddfilter: "<t>Added</t>", submitaddspotterid: "<t>Added</t>",
        submitdelete: "<t>Deleted</t>", submitremovegroup: "<t>Deleted</t>", submitremovefilter: "<t>Deleted</t>", submitremovespotterid: "<t>Deleted</t>"
    };
    if (texts[action]) {
        novaToast(texts[action]);
    } // if
}

// options.error: a red toast that stays longer; options.action {label, href}: a link that stays until closed
function novaToast(text, options) {
    options = options || {};
    $('.novaToast').remove();
    var $toast = $("<div class='novaToast' role='status'></div>").append($('<span></span>').text(text));
    if (options.error) {
        $toast.addClass('error').attr('role', 'alert');
    } // if
    if (options.action) {
        $toast.addClass('withAction')
            .append($("<a class='toastAction'></a>").attr('href', options.action.href).text(options.action.label))
            .append($("<button type='button' class='toastClose'></button>").attr('aria-label', "<t>Close</t>").on('click', function () { $toast.remove(); }));
    } // if
    $toast.appendTo(document.body);
}

// A server message as text; only its <strong> is kept (some messages bold a user name)
function messageNodes(html) {
    var body = new DOMParser().parseFromString('<body>' + html, 'text/html').body;
    return $.map(body.childNodes, function (node) {
        return (node.nodeName === 'STRONG') ? $('<strong></strong>').text(node.textContent)[0] : document.createTextNode(node.textContent);
    });
}

// Errors as a toast instead of an alert()
function novaError(text) {
    novaToast(text, { error: true });
}

// The text of an error page Spotweb sent (such as the crash page), shortened for a toast
function responseErrorText(xhr) {
    var text = '';
    if (xhr && xhr.responseText) {
        // DOMParser runs no scripts from the response
        var doc = new DOMParser().parseFromString(xhr.responseText, 'text/html');
        // Spotweb's crash page: just its message
        var source = doc.querySelector('#spotwebCrash > div') || doc.body;
        text = $.trim((source ? source.textContent : '').replace(/\s+/g, ' '));
    } // if
    if (text === '') {
        text = (xhr && xhr.status) ? 'HTTP ' + xhr.status + ' ' + (xhr.statusText || '') : 'Failed to load data';
    } // if

    return (text.length > 300) ? text.substr(0, 300) + '…' : text;
}

// Result of "Add user": the details to pass on, with a copy button for the password
function showCreatedUser($dialdiv, username, password) {
    var $view = $(
        "<div class='createdUser'>" +
            "<div class='createdIcon' aria-hidden='true'></div>" +
            "<h3><t>User added</t></h3>" +
            "<p class='createdHint'><t>Pass these details on to the new user. The password can be changed after logging in.</t></p>" +
            "<dl class='createdDetails'>" +
                "<dt><t>Username</t></dt><dd><code class='createdName'></code></dd>" +
                "<dt><t>Password</t></dt><dd><code class='createdPassword'></code>" +
                    "<button type='button' class='greyButton copyPassword'><t>Copy</t></button></dd>" +
            "</dl>" +
            "<div class='dialogActions'><button type='button' class='greyButton primary closeCreated'><t>Close</t></button></div>" +
        "</div>");
    $view.find('.createdName').text(username);
    $view.find('.createdPassword').text(password);

    $view.find('.copyPassword').on('click', function() {
        var $btn = $(this);
        copyText(password, $view.find('.createdPassword')[0], function(ok) {
            $btn.text(ok ? "<t>Copied</t>" : "<t>Select and copy it yourself</t>").toggleClass('copied', ok);
            setTimeout(function() { $btn.text("<t>Copy</t>").removeClass('copied'); }, 2000);
        });
    });
    $view.find('.closeCreated').on('click', function() { $dialdiv.dialog('close'); });

    $dialdiv.empty().append($view);
    $view.find('.copyPassword').focus();
}

// The clipboard API needs https (or localhost); fall back to selecting the text and execCommand
function copyText(text, element, done) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() { done(true); }, function() { done(copyBySelection(element)); });
    } else {
        done(copyBySelection(element));
    }
}

function copyBySelection(element) {
    try {
        var range = document.createRange();
        range.selectNodeContents(element);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        return document.execCommand('copy');
    } catch (e) {
        return false;
    }
}

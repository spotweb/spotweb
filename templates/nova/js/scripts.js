$.address.init(function() {
	$('.spotlink').address();
}).externalChange(
		function(event) {
			basePATH = location.href.replace('#' + $.address.value(), '');
			if ($.address.value() == '/' && basePATH.indexOf('/?page=getspot') < 0 && basePATH.indexOf('/details/') < 0) {
				if ($("body").hasClass("spotinfo")) { restoreListPosition(); }
			} else if ($.address.value() != '/') openSpot(activeSpot().find('a.spotlink').first(), $.address.value());
		});

var BaseURL = createBaseURL();
var themeAssetBase = window.spotweb_theme_asset_base || 'templates/nova';
themeAssetBase = themeAssetBase.replace(/\/+$/, '');
var themeAssetBaseAbsolute = BaseURL + themeAssetBase + '/';
var loading = '<img src="' + themeAssetBaseAbsolute + 'img/loading.gif" height="16" width="16" />';

function initSpotwebJs(BetweenText, AndText) {
	$("a.spotlink").click(function(e) { e.preventDefault(); });
	if(navigator.userAgent.toLowerCase().indexOf('chrome')>-1)$('a.spotlink').mouseup(function(e){if(e.which==2||(e.metaKey||e.ctrlKey)&&e.which==1){$(this).attr('rel','address:');}});
	$("a[href^='http']").attr('target','_blank');

    $('.showTipTip a.spotlink').each(applyTipTip);

    attachKeyBindings();
    attachSidebarBehaviour();
    attachSidebarVisibility();
    attachAdvancedSearchBehaviour(BetweenText, AndText);
    attachFilterVisibility();
    attachMaintenanceButtonsBehaviour();

    attachEnablerBehaviour();
}

function createBaseURL() {
	var baseURL = window.location.protocol + '//' + window.location.hostname + window.location.pathname;
	if (window.location.port != '') {
		var baseURL = window.location.protocol + '//' + window.location.hostname+':'+window.location.port+window.location.pathname;
	}
	return baseURL;
}

function detectScrollbar() {
	var $divDetails = $("div#details"); 
		
	if (($divDetails) && ($divDetails.offset() != null)) {
		if(($divDetails.outerHeight() + $divDetails.offset().top <= $(window).height())) {
			$divDetails.addClass("noscroll");
		} else {
			$divDetails.removeClass("noscroll");
		}
	}
}

// A spot opens in a panel that slides over the blurred list
var spotPanelTimer = null;
// Bumped on every open and close, so late responses for an older spot are dropped
var spotLoadSeq = 0;
function spotPanelOpen() {
	clearTimeout(spotPanelTimer);
	if (!document.getElementById('spotBackdrop')) {
		$('<div id="spotBackdrop"></div>').appendTo('body').on('click', function () {
			$.address.value('');
			restoreListPosition();
		});
	}
	$('html').removeClass('spot-panel-closing').addClass('spot-panel-open');
}

// Timing (admin setting): the open spot's timing takes the corner; closing it brings the page's back
function showSpotTiming($timing) {
	$('#spotwebTiming[data-spot]').remove();
	var $page = $('#spotwebTiming');
	if ($timing.length) {
		$page.hide();
		$timing.attr('data-spot', '1').children('summary').text(function (i, text) { return text.replace('Timing:', 'Spot timing:'); });
		$('body').append($timing);
	} else {
		$page.show();
	}
}

function openSpot(id,url) {
	if (!spotweb_security_allow_spotdetail) {
		document.documentElement.classList.remove('spot-pending');
		return false;
	}

	if($("#overlay").is(":visible")) {
		$("#overlay").addClass('notrans');
	}

	$("table.spots tr.active").removeClass("active");
	$(id).parent().parent().addClass('active');
	$("table.spots tr.active td.title").removeClass("new");
	$(".spotCard.active").removeClass("active");
	$(id).closest(".spotCard").addClass("active");
	markSpotOpened(id);

	// End the title tooltip, also one still waiting to appear, or it comes back when the panel closes
	$(id).trigger('mouseleave');
	$('#tiptip_holder').stop(true, true).hide();

	// Chrome ctrl/middle click (rel set on mouseup): open in a new window
	if ($(id).attr('rel') ) {
		openNewWindow(id);
		setTimeout("$('a.spotlink').removeAttr('rel');",1);   
		return false;
	}
	
	var messageid = url.split("=")[2];

	// Remember where the list was (before the loading overlay shifts the page),
	// unless we're moving from one spot to the next
	if (!$("body").hasClass("spotinfo")) { window.novaListScroll = $(document).scrollTop(); }

	spotPanelOpen();

	$("#overlay").addClass('loading');
	$("#overlay").empty().show();
	document.getElementById('overlay').style.removeProperty('--spot-backdrop');

	var seq = ++spotLoadSeq;
	$.ajax({ url: url, dataType: 'html' }).always(function (html, status) {
		if (seq !== spotLoadSeq) { return; }
		if (status === 'success') {
			var $response = $('<div>').append($.parseHTML(html));
			$("#overlay").append($response.find('#details'));
			showSpotTiming($response.find('#spotwebTiming'));
		}
		document.documentElement.classList.remove('spot-pending');
		$("#overlay").removeClass('loading notrans');
		$("body").addClass("spotinfo");
		$("#overlay").scrollTop(0);
		keepActiveSpotInView();

		if($("#overlay").children().size() == 0) {
			novaError("<t>Error while loading this page, you will be returned automaticly to the mainview</t>");
			// Back to the list like the close button; history.back() could reopen the previous spot
			$.address.value("");
			restoreListPosition();
			return false;
		}

		$("a.closeDetails").click(function(){ 
			$.address.value("");
			restoreListPosition();
		});

		$("a[href^='http']").attr('target','_blank');

		postCommentsForm();
		postBlacklistForm();
		
		if (spotweb_retrieve_commentsperpage > 0) {
			loadComments(messageid,spotweb_retrieve_commentsperpage,'0',seq);
		}
		loadSpotImage();
		loadTmdbCard(seq);
	});

    return false;
}

// Reloads the selected tab, e.g. when a dialog closes
function refreshTab(tabName) {    
	var tab = $('#' + tabName);
	
	var selected = tab.tabs('option', 'selected');
	tab.tabs('load', selected);
}

function openNewWindow(link) {
	var href = $(link || activeSpot().find('a.spotlink')).first().attr('href');
	if (href) { window.open(href); }
}

function activeSpot() {
	return $('.spotCard.active, table.spots tbody tr.active').first();
}

function closeOverlay() {
	$('#imageLightbox').remove();
	$('html').removeClass('lightbox-open');
	$("div.container").removeClass("hidden").addClass("visible");
	$("#overlay").hide();
	$("#details").remove();
}

// Show a spot as opened in the list right away (the server marks it on the next load)
function markSpotOpened(link) {
	var $row = $(link).closest('tr, .spotCard');
	if (!$row.length || $row.hasClass('seenspot')) { return; }
	$row.addClass('seenspot').removeClass('new');
	if ($row.hasClass('spotCard')) {
		$row.find('.chips').append($('<span class="seenchip"></span>').text('<t>Opened</t>'));
	}
}

// Back to the list where it was (keepActiveSpotInView keeps it up to date during j/k)
function restoreListPosition() {
	closeDetails(window.novaListScroll || 0);
}

// With j/k the opened spot can move out of view behind the panel
function keepActiveSpotInView() {
	var el = $("table.spots tr.active, .spotCard.active")[0];
	if (!el) { return; }
	var r = el.getBoundingClientRect(), top = $("#toolbar").outerHeight() || 0;
	if (r.top < top || r.bottom > window.innerHeight) { el.scrollIntoView({ block: 'center' }); }
	window.novaListScroll = $(document).scrollTop();
}

function closeDetails(scrollLocation) {
	var $html = $('html');
	clearTimeout(spotPanelTimer);
	spotLoadSeq++;
	showSpotTiming($());

	// Side panel: slide out first; clearing the address scrolls the page to the top, so put it back
	if ($html.hasClass('spot-panel-open')) {
		$html.addClass('spot-panel-closing');
		$(document).scrollTop(scrollLocation);
		spotPanelTimer = setTimeout(function () {
			$html.removeClass('spot-panel-open spot-panel-closing');
			closeOverlay();
			$("body").removeClass("spotinfo");
			$(document).scrollTop(scrollLocation);
			if (window.novaRecheckPager) { window.novaRecheckPager(); }
		}, 200);
		return;
	}

	$html.removeClass('spot-panel-open spot-panel-closing');
	closeOverlay();
	$("body").removeClass("spotinfo");
	$(document).scrollTop(scrollLocation);
	if (window.novaRecheckPager) { window.novaRecheckPager(); }
}

function loadComments(messageid,perpage,pagenr,seq) {
	if (!spotweb_security_allow_view_comments) {
		return false;
	}
	
	$.get('?page=render&tplname=comment&messageid='+messageid+'&pagenr='+pagenr+'&perpage='+perpage, function(html) {
		// The spot page itself passes no seq; only the side panel can go stale
		if (seq !== undefined && seq !== spotLoadSeq) { return; }
		count = $(html+' > li').length / 2;
        if (count == 0 && pagenr == 0) {
			$("#commentslist").append("<li class='nocomments'><t>No (verified) comments found.</t></li>");
		}

		html = $(html);
		$("a[href^='http']", html).attr('target','_blank');

		$("#commentslist").append(html);
		// Counted after appending, so the number is right as soon as the comments show
		if (count > 0) {
			$("span.commentcount").html('# '+$("#commentslist").children().not(".addComment").size());
		}
		$("#commentslist > li:nth-child(even)").addClass('even');
		$("#commentslist > li.addComment").next().addClass('firstComment');

        pagenr++;
		if (count >= 1) { 
			loadComments(messageid,perpage,pagenr,seq);
		} else {
			detectScrollbar();
		}
	});

    return false;
}

function postReportForm() {
    new SpotPosting().postReport($('form.postreportform')[0], postReportUiStart, postReportUiDone);
    return false;
}

function blacklistSpotterId(spotterId) {
	// whitelistSpotterId changes the shared form; put it back
	var $origin = $("input[name='blacklistspotterform[origin]']");
	if ($origin.data('orig') !== undefined) { $origin.val($origin.data('orig')); }
	$("input[name='blacklistspotterform[idtype]']").val('1');
	$("input[name='blacklistspotterform[spotterid]']").val(spotterId); 
	$('form.blacklistspotterform').submit();
}

function whitelistSpotterId(spotterId) {
	$("input[name='blacklistspotterform[spotterid]']").val(spotterId);
	$("input[name='blacklistspotterform[idtype]']").val('2');
	var $origin = $("input[name='blacklistspotterform[origin]']");
	if ($origin.data('orig') === undefined) { $origin.data('orig', $origin.val()); }
	$origin.val('Whitelisted by user');
	$('form.blacklistspotterform').submit();
}

function postBlacklistForm() {
	$("form.blacklistspotterform").submit(function(){ 
		formdata = $(this).serialize();
		
		$.ajax({
			type: "POST",
			url: this.action, 
			dataType: "json",
			data: formdata,
			success: function(data) {
				$(".blacklistuserlink_" + $("input[name='blacklistspotterform[spotterid]']").val()).remove();
			}
		});
		return false;
	});
}

function postCommentsForm() {
	$("li.addComment a.togglePostComment").click(function(){
		if($("li.addComment div").is(":hidden")) {
			$("li.addComment div").slideDown(function(){
				detectScrollbar();
			});
			$("li.addComment a.togglePostComment span").addClass("up").parent().attr("title", "<t>Add comment (hide)</t>");
		} else {
			$("li.addComment div").slideUp(function(){
				detectScrollbar();
			});
			$("li.addComment a.togglePostComment span").removeClass("up").parent().attr("title", "<t>Add comment (show)</t>");
		}
	});

	for (i=1; i<=10; i++) {
		$("li.addComment dd.rating").append("<span id='ster"+i+"'></span>");
		sterStatus(i, 0);
	}

	var rating = 0;
	$("li.addComment dd.rating span").click(function() {
		if($(this).index() == rating) {
			rating = 0;
		} else {
			rating = $(this).index();
		}

		$("li.addComment dd.rating span").each(function(){
			sterStatus($(this).index(), rating);
		});
		$("li.addComment input[name='postcommentform[rating]']").val(rating);
	});

	function sterStatus(id, rating) {
		if (id == 1) { ster = '<t>star</t>'; } else { ster = '<t>stars</t>'; }

		if (id < rating) {
			$("span#ster"+id).addClass("active").attr('title', '<t>Rate spot</t> '+id+' '+ster);
		} else if (id == rating) {
			if (id == 1) {
				$("span#ster"+id).addClass("active").attr('title', "<t>Don't give any star</t>");
			} else {
				$("span#ster"+id).addClass("active").attr('title', "<t>Don't give any stars</t>");
			}
		} else {
			$("span#ster"+id).removeClass("active").attr('title', '<t>Rate spot</t> '+id+' '+ster);
		}
	}

	$("form.postcommentform").submit(function(){ 
		new SpotPosting().postComment(this,postCommentUiStart,postCommentUiDone);
		return false;
	});	
}

// Movie/series card from TMDB; stays hidden when there is nothing to show.
// seq (from openSpot) drops an answer for a spot that is no longer open.
function loadTmdbCard(seq) {
	var $card = $("#details section.tmdbCard[data-ref]");
	if (!$card.length) { return; }
	$card.addClass('loading');
	$.get('?page=render&tplname=tmdbcard', { 'data[ref]': $card.attr('data-ref') }, null, 'html').done(function (html) {
		if (seq !== undefined && seq !== spotLoadSeq) { return; }
		if ($.trim(html) !== '') {
			$card.html(html).prop('hidden', false);
		}
	}).always(function () {
		$card.removeClass('loading');
	});
}

function loadSpotImage() {
	if (!spotweb_security_allow_view_spotimage) {
		return false;
	}
	
	$('img.spotinfoimage').hide();
	$('a.postimage').addClass('loading');

	$('img.spotinfoimage').load(function() {
		$('a.postimage').removeClass('loading');
		$(this).show();
		$('a.postimage').attr('title', '<t>Click on this image to show real size (i)</t>');
		// Cinema style blurs the artwork behind the spot ("url" + "(" so the statics bundler leaves it alone)
		var overlay = document.getElementById('overlay');
		if (overlay && this.src) { overlay.style.setProperty('--spot-backdrop', 'url' + '("' + this.src.replace(/"/g, '%22') + '")'); }
		detectScrollbar();
	})
	.each(function() {
		// Cached images may not fire load
		if (this.complete || (jQuery.browser.msie && parseInt(jQuery.browser.version) == 6)) {
			$(this).trigger("load");
		}
	});

    return false;
}

// Show the spot image full size in a lightbox
function closeImageLightbox() {
	var $lb = $('#imageLightbox');
	if (!$lb.length) { return; }
	$('html').removeClass('lightbox-open');
	$lb.removeClass('open');
	setTimeout(function () { $lb.remove(); }, 200);
}

function toggleImageSize() {
	if ($('#imageLightbox').length) { closeImageLightbox(); return; }

	var $img = $('img.spotinfoimage').first();
	var src = $img.attr('src');
	if (!src) { return; }
	var title = $.trim($('#details .spotheader .title').first().text()) || $img.attr('alt') || '';

	var $lb = $('<div id="imageLightbox" class="loading" role="dialog" aria-modal="true"></div>');
	var $bar = $('<div class="lbBar"></div>');
	$('<span class="lbTitle"></span>').text(title).appendTo($bar);
	$('<button type="button" class="lbClose" aria-label="<t>Close</t>" title="<t>Close (Esc)</t>"></button>').appendTo($bar);

	var $stage = $('<div class="lbStage"></div>');
	var $full = $('<img alt="">').attr('alt', title);
	$full.on('load error', function () { $lb.removeClass('loading'); });
	$stage.append($full);

	// Any click (image, background or the close button) closes
	$lb.append($bar, $stage).on('click', closeImageLightbox).appendTo('body');

	$full.attr('src', src);
	$('html').addClass('lightbox-open');
	// next frame so the open transition runs
	setTimeout(function () { $lb.addClass('open'); }, 10);
}

$(document).on('keydown', function (e) {
	if (e.key === 'Escape' && $('#imageLightbox').length) { e.stopImmediatePropagation(); closeImageLightbox(); }
});

// No spot is selected until j/k or a click, so an Enter meant for the search can't open the first one
function attachKeyBindings() {
	// jquery.hotkeys only skips text and password fields, not e.g. type=search
	var $document = {
		bind: function (type, key, fn) {
			$(document).bind(type, key, function (e) {
				if ($(e.target).is('input, textarea, select, [contenteditable]')) { return; }
				// While a search loads, keys belong to the next page (Enter must not open a spot)
				if (document.documentElement.classList.contains('searching')) { return false; }
				return fn.apply(this, arguments);
			});
		}
	};
	$document.bind('keydown', 'k', function(){if(!($("div#overlay").hasClass("loading"))) {spotNav('prev')}});
	$document.bind('keydown', 'j', function(){if(!($("div#overlay").hasClass("loading"))) {spotNav('next')}});
	$document.bind('keydown', 'o', function(){if($("#overlay").is(':hidden')){activeSpot().find('a.spotlink').first().click()}});
	$document.bind('keydown', 'return', function(){if($("#overlay").is(':hidden')){activeSpot().find('a.spotlink').first().click()}});
	$document.bind('keydown', 'u', function(){$("a.closeDetails").click()});
	$document.bind('keydown', 'esc', function(){$("a.closeDetails").click()});
	$document.bind('keydown', 'i', toggleImageSize);
	$document.bind('keydown', 's', function(){if($("#overlay").is(':visible') || $('#details').hasClass("external")) {$("#details a.sabnzbd-button").click()} else {activeSpot().find("a.sabnzbd-button").click()}});
	$document.bind('keydown', 'n', function(){
		var $nzb = ($("#overlay").is(':visible') || $('#details').hasClass("external")) ? $("#details a.nzb") : activeSpot().find("a.nzb");
		if ($nzb.length) {
			markDownloaded([nzbMessageId($nzb[0])]);
			location.href = $nzb.attr('href');
		}
	});
	$document.bind('keydown', 'w', function(){if($("#overlay").is(':visible') || $('#details').hasClass("external")) {$("#details .watch a:visible").click()} else if($("div.spots").hasClass("watchlist")) {var href = $("tr.active td.watch a").attr('href'); if (href) {location.href = href}} else {activeSpot().find(".watch a:visible").click()}});
	$document.bind('keydown', 't', function(){openNewWindow()});
	$document.bind('keydown', 'h', function(){location.href = '?search[tree]=&search[unfiltered]=true'});
	$document.bind('keydown', 'm', function(){downloadMultiNZB(spotweb_nzbhandler_type)});
	$document.bind('keydown', 'c', checkMultiNZB);
}

function spotNav(direction) {
	var $items = $('.spotCard').length ? $('.spotCard') : $('table.spots tbody tr').not('.header, .noresults');
	var i = $items.index(activeSpot());
	var $target = $items.eq(i < 0 ? 0 : (direction == 'prev' ? i - 1 : i + 1));
	if ((direction == 'prev' && i <= 0) || !$target.length) { return; }

	$items.removeClass('active');
	$target.addClass('active');
	if ($("#overlay").is(':visible')) {
		$target.find('a.spotlink').first().click();
	} else {
		$target[0].scrollIntoView({ block: 'nearest' });
	}
}

function initializeUserManagementPage() {
    $("#usermanagementtabs").tabs();
}

var NOVA_RESTORE_KEY = 'nova-tab-restore';
function novaTabKey() { return 'nova-tab:' + (new URLSearchParams(location.search).get('page') || ''); }

// Section to open when the tabs are set up: the one that was open, right after a save (back-fix.js)
function novaInitialTab() {
	try {
		if (sessionStorage.getItem(NOVA_RESTORE_KEY) !== novaTabKey()) { return 0; }
		sessionStorage.removeItem(NOVA_RESTORE_KEY);
		return parseInt(sessionStorage.getItem(novaTabKey()), 10) || 0;
	} catch (e) {
		return 0;
	}
}

function initializeSettingsPage() {
    initDatePicker();
    $("#editsettingstab").tabs({ selected: novaInitialTab() });
}

// Settings > Newsservers: log in with the values in the form, before they are saved
function testNntpServer(button, key) {
	var form = button.form;
	var field = function(name) { return form.elements['editsettingsform[' + key + ']' + name]; };
	var checked = function(name) { var el = field(name); return !!(el && el.checked); };
	var $button = $(button);
	var $result = $button.siblings('.serverTestResult');
	if ($button.prop('disabled')) {
		return false;
	}

	$button.prop('disabled', true).addClass('busy');
	$result.removeClass('ok failed').text("<t>Connecting...</t>");
	$.ajax({
		type: "POST",
		url: "?page=render&tplname=validatenntp",
		dataType: "json",
		data: {
			'editsettingsform[xsrfid]': form.elements['editsettingsform[xsrfid]'].value,
			'data[host]': field('[host]').value,
			'data[port]': field('[port]').value,
			'data[user]': field('[user]').value,
			'data[pass]': field('[pass]').value,
			'data[enc]': checked('[enc][switch]') ? field('[enc][select]').value : '',
			'data[verifyname]': checked('[verifyname][switch]') ? 1 : 0
		},
		success: function(data) {
			if (data && data.result == 'success') {
				$result.addClass('ok').text("<t>Connection OK</t>");
			} else {
				$result.addClass('failed').text((data && data.message) || "<t>Connection failed</t>");
			}
		},
		error: function() {
			$result.addClass('failed').text("<t>Connection failed</t>");
		},
		complete: function() {
			$button.prop('disabled', false).removeClass('busy');
		}
	});
	return false;
}

function initializeUserPreferencesScreen() {
	$("#edituserpreferencetabs").tabs({ selected: novaInitialTab() });

	$('#edituserpreferencetabs').bind('tabsload', function(event, ui) {
		bindSelectedSortableFilter();
	});	

	$('#nzbhandlingselect').change(function() {
	   $('#nzbhandling-fieldset-localdir, #nzbhandling-fieldset-runcommand, #nzbhandling-fieldset-sabnzbd, #nzbhandling-fieldset-nzbget, #nzbhandling-fieldset-nzbvortex').hide();
	   
	   var selOpt = $(this).find('option:selected').data('fields').split(' ');
	   $.each(selOpt, function(index) {
			$('#nzbhandling-fieldset-' + selOpt[index]).show();
		});
	});

	$('#nzbhandlingselect').change();

	attachEnablerBehaviour();

	$('#twitter_request_auth').click(function(){
		$('#twitter_result').html(loading);
		$.get(BaseURL+"?page=twitteroauth", function (data){window.open(data)}).complete(function() {
			$('#twitter_result').html('<t><b>Step 2</b?:<br />Please fill below your PIN-number that twitter has given you and validate this.</t><br /><input type="text" name="twitter_pin" id="twitter_pin" />');
		});
		$(this).replaceWith('<input type="button" id="twitter_verify_pin" value="<t>Validate PIN</t>">');
	});
	$('#twitter_verify_pin').live('click', function(){
		var pin = $("#twitter_pin").val();
		$('#twitter_result').html(loading);
		$.get(BaseURL+"?page=twitteroauth", {'action':'verify', 'pin':pin}, function(data){ $('#twitter_result').html(data); });
	});
	$('#twitter_remove').click(function(){
		$('#twitter_result').html(loading);
		$.get(BaseURL+"?page=twitteroauth", {'action': 'remove'}, function(data){ $('#twitter_result').html(data); });
	});
}

function attachEnablerBehaviour() {
    $(".enabler").each(function(){
        if (!$(this).prop('checked'))
            $('#content_'+$(this).attr('id')).hide();
    });

	$(".enabler").click(function() {
		if ($(this).prop('checked'))
			$('#content_'+$(this).attr('id')).show();
		else
			$('#content_'+$(this).attr('id')).hide();
	});	
}

function attachSidebarBehaviour() {
	$('#filterscroll').bind('change', function() {
		var scrolling = $(this).is(':checked');
		$.cookie('scrolling', scrolling, { path: '', expires: $COOKIE_EXPIRES, domain: '$COOKIE_HOST' });

		toggleScrolling(scrolling);
	});

	var scrolling = $.cookie("scrolling");
	toggleScrolling(scrolling);
}

function toggleScrolling(state) {
	if (state == true || state == 'true') {
		$('#filterscroll').attr({checked:'checked', title:'<t>Do not always make the sidebar visible</t>'});
		$('body').addClass('fixed');
	} else {
		$('#filterscroll').attr({title:'<t>Make sidebar always visible</t>'});
		$('body').removeClass('fixed');
	}
}

function getSidebarState() {
	var data = new Array();
	$("div#filter > a.viewState").each(function(index) {
		var state = $(this).next().css("display");
		data.push({"count": index, "state": state});
	});	
	$.cookie("sidebarVisibility", JSON.stringify(data), { path: '', expires: $COOKIE_EXPIRES, domain: '$COOKIE_HOST' });
}

function attachSidebarVisibility() {
	var data = jQuery.parseJSON($.cookie("sidebarVisibility"));
	if(data == null) {
		getSidebarState();
		var data = jQuery.parseJSON($.cookie("sidebarVisibility"));
	}
	$.each(data, function(i, value) {
		// Only restore open/closed; the layout mode belongs to the stylesheet
		$("div#filter > a.viewState").eq(value.count).next().css("display", value.state == "none" ? "none" : "");
		if(value.state != "none") {
			$("div#filter > a.viewState").eq(value.count).children("h4").children("span").removeClass("down").addClass("up");
		} else {
			$("div#filter > a.viewState").eq(value.count).children("h4").children("span").removeClass("up").addClass("down");
		}
	});
}

function toggleSidebarItem(id) {
	var hide = $(id).next();
	
	$(hide).toggle();
	$(id).children("h4").children("span").toggleClass("up down");

	getSidebarState()
}

function attachAdvancedSearchBehaviour(BetweenText, AndText) {
	$("input.searchbox").focus(function(){
		if($("form#filterform .advancedSearch").is(":hidden")) {

            toggleSidebarPanel('.advancedSearch');

            if (!$('div#tree').data('dynatree')) {
                attachDateSortBehaviour();
                initSliders(BetweenText, AndText);
                initializeCategoryTree();

                $("input[name='search[unfiltered]']").prop('checked') ? $("div#tree").hide() : $("div#tree").show();
            }
		}

        // Enter uses the default Search button, not the first one ("Within filter")
        $("#filterform").off("keypress.enter").on("keypress.enter", "input", function (e) {
            if ((e.which && e.which == 13) || (e.keyCode && e.keyCode == 13)) {
                $('form#filterform').find('input[type=submit].default').click();
                return false;
            } else {
                return true;
            }
        });
	});

	$("input[name='search[unfiltered]']").click(function() {
		if($("input[name='search[unfiltered]']").prop('checked')) {
			$("div#tree").hide();
		} else {
			$("div#tree").show();
		}

        return true;
	});
}

function attachDateSortBehaviour() {
	$("ul.sorting input").click(function() {
		if($(this).val() == 'stamp' || $(this).val() == 'commentcount' || $(this).val() == 'spotrating') {
			$("div.advancedSearch input[name=sortdir]").attr("value", "DESC");
		} else {
			$("div.advancedSearch input[name=sortdir]").attr("value", "ASC");
		}
	});
}

// Panels are modal: a backdrop blocks the listing and the page doesn't scroll
function setPanelBackdrop(open) {
	var $bd = $('#panelBackdrop');
	if (!$bd.length) {
		$bd = $('<div id="panelBackdrop" aria-hidden="true"></div>').appendTo('body').on('click', closeSidebarPanels);
	}
	$('html').toggleClass('panel-open', open);
	$bd.toggleClass('visible', open);
}

function closeSidebarPanels() {
	$(".sidebarPanel:visible").fadeOut(150);
	$("input.searchbox").blur();
	setPanelBackdrop(false);
}

function toggleSidebarPanel(id) {
	if($(id).is(":visible")) {
		$(id).fadeOut(150);
		setPanelBackdrop(false);
	} else {
		$(".sidebarPanel:visible").not(id).hide();
		$(id).fadeIn(150);
		setPanelBackdrop(true);
	}
}

$(document).on('keydown', function (e) {
	if (e.key === 'Escape' && $(".sidebarPanel:visible").length) { closeSidebarPanels(); }
});

// The toolbar (and the download bar in it) sits above the backdrop, so catch clicks there too
$(document).on('click', function (e) {
	// A target no longer in the page was redrawn by its own click (e.g. the category tree)
	if ($(".sidebarPanel:visible").length && document.contains(e.target)
			&& !$(e.target).closest('.sidebarPanel, #filterform div.search, #panelBackdrop').length) {
		closeSidebarPanels();
	}
});

// Labels in the search panel have no "for"; let them toggle their input
$(document).on('click', '.sidebarPanel ul.search li > label', function () {
	var $input = $(this).siblings('input[type=radio], input[type=checkbox]').first();
	// Native click: jQuery 1.8's trigger runs the handlers before a checkbox changes
	if ($input.length) { $input[0].click(); }
});

$(document).on('keydown', 'input.nzbPassword', function (e) {
	if (e.key === 'Enter') {
		e.preventDefault();
		$(this).closest('.spotactions').find('a.sabnzbd-button').first().click();
	}
});

function downloadSabnzbd(id,url, dltype) {
	$(".sab_"+id).removeClass("succes failure").addClass("loading");

	// Unpack password from the spot's detail view. Sent even when empty, so Spotweb
	// doesn't fill in the found password the user cleared; from a list Spotweb finds it itself
	var $password = $('input.nzbPassword[data-spotid="' + id + '"]').first();
	var password = $.trim($password.val() || '');
	if (password !== '' || $password.length) {
		url += '&password=' + encodeURIComponent(password);
	}

	// Category picked in the download-client bar
	var category = (typeof sabSelectedCategory == 'function') ? sabSelectedCategory() : '';
	if (category !== '') {
		if (dltype == 'client-sabnzbd') {
			url = url.replace(/([?&])cat=[^&]*/, '$1cat=' + encodeURIComponent(category));
		} else {
			url += '&category=' + encodeURIComponent(category);
		}
	}
	
    $.ajax({
        type: "GET",
        url: url,
        dataType: "json",
        success: function(data) {
            if (data.result == "success") {
                $(".sab_"+id).removeClass("loading").addClass("succes");
                markDownloaded(nzbMessageIdsIn($(".sab_"+id).closest('tr, .spotCard, .spotactions')));
            } else {
                $(".sab_"+id).removeClass("loading").addClass("failure");
            }
            if (data.result == 'failure') {
                novaError(data.errors[0]);
            }
        },
        error: function (data) {
            // client-sabnzbd: the browser cannot read the answer of another site, so this is no failure
            if (dltype == 'client-sabnzbd') {
                return;
            }
            novaError(responseErrorText(data));
            $(".sab_" + id).removeClass("loading").addClass("failure");
        }

    });

    // client-sabnzbd is a cross-domain request whose result never arrives: assume success
	if (dltype == 'client-sabnzbd') {
    	setTimeout( function() { $(".sab_"+id).removeClass("loading").addClass("succes"); }, 1000);
    }
}

/*
 * The server remembers a download (NZB, download client or multi-NZB) when the user keeps
 * a download list; show it right away on every button of those spots instead of after a reload
 */
function markDownloaded(messageIds) {
	if (typeof spotweb_keep_downloadlist == 'undefined' || !spotweb_keep_downloadlist || !messageIds.length) {
		return;
	}
	var wanted = {};
	$.each(messageIds, function(i, id) { if (id) { wanted[id] = true; } });
	$('a.nzb').each(function() {
		if (wanted[nzbMessageId(this)]) {
			$(this).addClass('downloaded');
			$(this).closest('tr, .spotCard, .spotactions').find('.sabnzbd-button:not(.unconfigured):not(.loading):not(.failure)').addClass('succes');
		}
	});
}

// (Not via the URL constructor: the statics bundler rewrites that call as if it were a CSS url)
function nzbMessageId(link) {
	return new URLSearchParams(link.search).get('messageid');
}

function nzbMessageIdsIn($scope) {
	return $scope.find('a.nzb').map(function() { return nzbMessageId(this); }).get();
}

// A click on an NZB button downloads it (the page stays)
$(document).on('click', 'a.nzb', function(e) {
	if (e.button === 0) {
		markDownloaded([nzbMessageId(this)]);
	}
});

function gotoNew(url) {
	$("a").click(function(){ return false; });
	window.location = url+'&search[value][]=New:0';
}

function gotoFilteredCategory(url) {
	$("a").click(function(){ return false; });
	window.location = url;
}

function toggleWatchSpot(spot,action,spot_id) {
	$.get("?search[tree]=&search[unfiltered]=true&search[value][]=Watch:0&action="+action+"&messageid="+spot);

	$('.watchremove_'+spot_id).toggle();
	$('.watchadd_'+spot_id).toggle();
}

function multinzb() {
	var count = $(spotwebMultiNzb.selectedCheckboxSelector).length;
	if(count == 0) {
		$('div.notifications').fadeOut();
	} else {
		$('div.notifications').fadeIn();
		if(count == 1) {
			$('span.count').html('<t>Download 1 spot</t>');
		} else {
			$('span.count').html('<t>Download %1 spots</t>'.replace('%1', count));
		}
	}
}

function uncheckMultiNZB() {
    spotwebMultiNzb.clearSelection($);
    multinzb();
}

function checkMultiNZB() {
	if($("tr.active td.multinzb input[type=checkbox]").is(":checked")) {
		$("tr.active td.multinzb input[type=checkbox]").attr('checked', false);
		multinzb()
	} else {
		$("tr.active td.multinzb input[type=checkbox]").attr('checked', true);
		multinzb()
	}
}

function toggleAllMultiNzb() {
    var val = $('th.multinzb input[type=checkbox]').attr('checked');
    if (typeof val == "undefined") {
        val = false;
    }

    $('td.multinzb input[type=checkbox]').each(function() {
        $(this).attr('checked', val);
    });
    multinzb();
}

function downloadMultiNZB(dltype) {
	var messageIds = spotwebMultiNzb.collectMessageIds($);
	var count = messageIds.length;
	if(count > 0) {
        if (!spotwebMultiNzb.isSelectionAllowed(messageIds)) {
            novaError(spotwebMultiNzb.selectionLimitMessage());
            return;
        }

        // client-sabnzbd can't take multiple NZBs, so it falls back to display
        dltype = spotwebMultiNzb.normalizeAction(dltype);

        var $buttons = $(spotwebMultiNzb.selectedCheckboxSelector).closest('tr, .spotCard').find('.sabnzbd-button');
        $buttons.removeClass("succes").addClass("loading");

        if (dltype != 'display') {
            $.ajax({
                type: "POST",
                url: spotwebMultiNzb.endpoint,
                data: spotwebMultiNzb.buildRequestBody(dltype, messageIds)
                    + ((dltype == 'push-sabnzbd' && typeof sabSelectedCategory == 'function' && sabSelectedCategory() !== '') ? '&category=' + encodeURIComponent(sabSelectedCategory()) : ''),
                dataType: "json",
                success: function(data) {
                    if (data.result == "success") {
                        $buttons.removeClass("loading").addClass("succes");
                        markDownloaded(messageIds);
                    } else {
                        $buttons.removeClass("loading").addClass("failure");
                    }

                    uncheckMultiNZB();
                    if (data.result == 'failure') {
                        novaError(data.errors[0]);
                    }
                },
                error: function (data, textStatus, errorThrown) {
                    novaError(responseErrorText(data));
                    $buttons.removeClass("loading").addClass("failure");
                    uncheckMultiNZB();
                }
        });
        } else {
            spotwebMultiNzb.submitDisplay(dltype, messageIds);

            $buttons.removeClass("loading").addClass("succes");
            markDownloaded(messageIds);
            uncheckMultiNZB();
        }

	}
}

function promptNzbHandlerSetup(event, preferencesUrl) {
    if (event) {
        event.preventDefault();
    }

    var message = "<t>No download client is configured. Configure NZB handling in your preferences first.</t>";

    novaToast(message, { action: { label: "<t>Preferences</t>", href: preferencesUrl } });

    return false;
}

function attachFilterVisibility() {
	var data = jQuery.parseJSON($.cookie("filterVisiblity"));
	if(data != null) {
		$.each(data, function(i, value) {
			$("ul.subfilterlist").parent().eq(value.count).children("ul").css("display", value.state);
			if(value.state == "block") {
				$("ul.subfilterlist").parent().eq(value.count).children("a").children("span.toggle").css("background-position", "-77px -98px");
				$("ul.subfilterlist").parent().eq(value.count).children("a").children("span.toggle").attr("title", "<t>Collapse filter</t>");
			} else {
				$("ul.subfilterlist").parent().eq(value.count).children("a").children("span.toggle").css("background-position", "-90px -98px");
				$("ul.subfilterlist").parent().eq(value.count).children("a").children("span.toggle").attr("title", "<t>Expand filter</t>");

			}
		});
	}
}

function toggleFilter(id) {
	$(id).parent().one('click', function(){ return false; });

	var ul = $(id).parent().next();
	if($(ul).is(":visible")) {
		ul.hide();
		ul.prev().children("span.toggle").css("background-position", "-90px -98px");
		ul.prev().children("span.toggle").attr("title", "<t>Expand filter</t>");
	} else {
		ul.show();
		ul.prev().children("span.toggle").css("background-position", "-77px -98px");
		ul.prev().children("span.toggle").attr("title", "<t>Collapse filter</t>");
	}

	var data = new Array();
	$("ul.subfilterlist").each(function(index) {
		var state = $(this).css("display");
		data.push({"count": index, "state": state});
	});

	$.cookie("filterVisiblity", JSON.stringify(data), { path: '', expires: $COOKIE_EXPIRES, domain: '$COOKIE_HOST' });
}

function attachMaintenanceButtonsBehaviour() {
	$("ul.maintenancebox a.retrievespots").click(function(){return false});
	$("ul.maintenancebox a.erasedownloads").click(function(){return false});
	$("ul.maintenancebox a.markasread").click(function(){return false});
}

function retrieveSpots() {
	var url = '';
	if (arguments.length > 0 && arguments[0]) {
		url = $(arguments[0]).attr("href") || '';
	}
	if (!url) {
		url = $("ul.maintenancebox a.retrievespots").attr("href");
	}
	if (!url) {
		return false;
	}

	if (retrieveState.busy) {
		return false;
	}

	retrieveState.own = true;
	setRetrieveBusy(true);
	$.ajax({
		type: "GET",
		url: url,
		dataType: "text",
		timeout: 0,
		success: function(data) {
			var response = (data || "").toString();
			retrieveState.own = false;

			// Started elsewhere (another tab or cron): follow that one
			if (/already running/i.test(response)) {
				pollRetrieveStatus(0);
				return;
			}

			setRetrieveBusy(false);
			if (/fatal error|crashed|exception|unable to connect/i.test(response)) {
				$("li.info").html("<t>Retrieve failed</t>");
				pollRetrieveStatus(RETRIEVE_IDLE_POLL);
				return;
			}

			// Reload only when there is something new to see
			fetchRetrieveStatus(function(data) {
				var count = data ? data.newspots : 0;
				if (count > 0) {
					$("li.info").html(newSpotsText(count));
					setTimeout(function() { location.reload() }, 1000);
				} else {
					$("li.info").html("<t>No new spots</t>");
					pollRetrieveStatus(RETRIEVE_IDLE_POLL);
				}
			});
		},
		error: function(xhr, status) {
			// The request can be cut off (proxy timeout) while the retrieve carries on
			retrieveState.own = false;
			retrieveState.failMessage = "<t>Retrieve failed</t>";
			pollRetrieveStatus(0);
		}
	});
	return false;
}

// Spinner on the Retrieve button while a retrieve runs, wherever it was started (cron included)
var retrieveState = { busy: false, own: false, timer: null, failMessage: '', idleInfo: null };
var RETRIEVE_BUSY_POLL = 5000;
// Also notices a retrieve that starts after the page was loaded
var RETRIEVE_IDLE_POLL = 60000;

function newSpotsText(count) {
	return (count == 1 ? "<t>1 new spot</t>" : "<t>%d new spots</t>".replace('%d', formatNumber(count)))
		+ " · <a href='#' onclick='location.reload(); return false'><t>Refresh</t></a>";
}

// newspots: spots added since this page was loaded
function fetchRetrieveStatus(done, fail) {
	$.ajax({
		type: "GET",
		url: spotweb_retrieve_status.url,
		data: { since: spotweb_retrieve_status.since },
		dataType: "json",
		cache: false,
		success: done,
		error: fail || function() { done(null); }
	});
}

function setRetrieveBusy(busy) {
	retrieveState.busy = busy;
	document.documentElement.classList.toggle('retrieving', busy);
	$("a.retrievespots").attr("aria-busy", busy ? "true" : "false");
	if (busy) {
		$("li.info").html("<t>Retrieving spots...</t>");
	}
}

function pollRetrieveStatus(delay) {
	if (typeof spotweb_retrieve_status == 'undefined') {
		setRetrieveBusy(false);
		return;
	}
	clearTimeout(retrieveState.timer);
	retrieveState.timer = setTimeout(function() {
		// A hidden tab waits; it checks again when it is shown
		if (document.hidden && !retrieveState.busy) {
			return;
		}
		fetchRetrieveStatus(function(data) {
			if (retrieveState.own) {
				return;
			}
			if (data.running) {
				retrieveState.failMessage = '';
				setRetrieveBusy(true);
				pollRetrieveStatus(RETRIEVE_BUSY_POLL);
				return;
			}
			var wasBusy = retrieveState.busy;
			setRetrieveBusy(false);
			if (retrieveState.failMessage) {
				$("li.info").text(retrieveState.failMessage);
				retrieveState.failMessage = '';
			} else if (data.newspots > 0) {
				// Don't reload under the user's feet; offer it
				$("li.info").html(newSpotsText(data.newspots));
			} else if (wasBusy) {
				$("li.info").html(retrieveState.idleInfo);
			}
			pollRetrieveStatus(RETRIEVE_IDLE_POLL);
		}, function() {
			pollRetrieveStatus(retrieveState.busy ? 15000 : RETRIEVE_IDLE_POLL);
		});
	}, delay);
}

$(function() {
	// Only pages with the Retrieve button or the update line show the status
	if (typeof spotweb_retrieve_status == 'undefined' || !$("li.info, a.retrievespots").length) {
		return;
	}
	retrieveState.idleInfo = $("li.info").html();
	if (spotweb_retrieve_status.running) {
		setRetrieveBusy(true);
		pollRetrieveStatus(RETRIEVE_BUSY_POLL);
	} else {
		pollRetrieveStatus(RETRIEVE_IDLE_POLL);
	}
	document.addEventListener('visibilitychange', function() {
		if (!document.hidden && !retrieveState.own) {
			pollRetrieveStatus(0);
		}
	});
});

function eraseDownloads() {
	var $btn = $("ul.maintenancebox a.erasedownloads");
	if ($btn.hasClass("busy")) {
		return;
	}

	$btn.addClass("busy").attr("aria-busy", "true");
	$.get($btn.attr("href"), function(data) {
		$("li.info").html("<t>Erased downloadhistory</t>");
		setTimeout( function() { location.reload() }, 1000);
	}).fail(function() {
		$btn.removeClass("busy").attr("aria-busy", "false");
	});
}

function markAsRead() {
	var $btn = $("ul.maintenancebox a.markasread");
	if ($btn.hasClass("busy")) {
		return;
	}

	$btn.addClass("busy").attr("aria-busy", "true");
	$.get($btn.attr("href"), function(data) {
		$("li.info").html("<t>Marked everything as read</t>");
		setTimeout( function() { location.reload() }, 1000);
	}).fail(function() {
		$btn.removeClass("busy").attr("aria-busy", "false");
	});
}

function ajaxSubmitFormWithCb(url, tbutton, cb) {
	var formdata = $(tbutton).attr("name") + "=" + $(tbutton).val();  
	formdata = $(tbutton.form).serialize() + "&" + formdata;
	
	$.ajax({
		type: "POST",
		url: url, 
		dataType: "json",
		data: formdata,
		success: function(data) {
			cb(data);
		}
	});
}

function requestNewUserApiKeyCbHandler(data) {
	$(".apikeyinputfield").val(data.data.apikey);
}

function userLogout() {
	var url = createBaseURL() + '?page=logout';

    $.ajax({
        type: "GET",
        url: url,
		async: false,
        dataType: "json",
        success: function(msg) {
			window.location.reload();
		}
	});
}

function addText(text,element_id) {
    document.getElementById(element_id).value += text;
    document.getElementById(element_id).focus();
}

function submitFilterBtn(searchform) {
	// A second Enter right after the first is ignored; later on (e.g. the load was stopped) search again
	if (document.documentElement.classList.contains('searching') && Date.now() - searchStartedAt < 3000) {
		return false;
	}
	resetSearching();

	for (var i=0; i < searchform.elements['search[type]'].length; i++) {
		if (searchform.elements['search[type]'][i].checked) {
			var rad_val = searchform.elements['search[type]'][i].value;
		}
	}
	
	// Send the text search as a search[value][] like the other filters, if not empty
	if (searchform.elements['search[text]'].value.trim().length > 0)  {
		$('<input>').attr({
			type: 'hidden',
			name: 'search[value][]',
			value: rad_val + ':=:DEF:' + searchform.elements['search[text]'].value
		}).addClass('searchAdded').appendTo('form#filterform');
	}

	omitField($('form#filterform').find('input[name=search\\[text\\]], input[name=search\\[type\\]]'));

	// Without "Within filter" the current filter values are dropped
	if ($('#searchfilter-includeprevfilter-toggle').val() != 'true') {
		omitField($('form#filterform [data-currentfilter="true"]'));
	}

	// Drop the age dropdown's empty value
	omitField($('form#filterform').find('select[name=search\\[value\\]\\[\\]]').filter(function() { return this.value === ''; }));

	omitField($('#searchfilter-includeprevfilter-toggle'));

	// Leave out sliders still at their defaults
	if ($('#min-filesize').val() == 'filesize:>:DEF:0') {
		omitField($('#min-filesize'));
	}
	if ($('#max-filesize').val() == 'filesize:<:DEF:274877906944') {
		omitField($('#max-filesize'));
	}

	// we use 21 reports as a magic value to say 'disable reporting'
	if ($('#max-reportcount').val() == 'reportcount:<=:21') {
		omitField($('#max-reportcount'));
	}

	// Close the panel but keep the focus in the search box, so Enter can't reach the spot list
	$(".sidebarPanel:visible").hide();
	setPanelBackdrop(false);
	setSearching(true);
	return true;
}

// Leave a field out of the request without removing it: removing it moves the buttons
// and takes the focus out of the search box
function omitField($fields) {
	$fields.each(function() {
		if (this.name) {
			$(this).attr('data-omitted-name', this.name).removeAttr('name');
		}
	});
}

// A search on a large database can take seconds: show it is busy until the next page
var searchStartedAt = 0;
// label: 'Searching…' (default) or 'Loading…', a key of spotwebText
function setSearching(busy, label) {
	if (busy) {
		searchStartedAt = Date.now();
	}
	document.documentElement.classList.toggle('searching', busy);
	var notice = document.getElementById('searchingNotice');
	if (busy && !notice) {
		notice = document.createElement('div');
		notice.id = 'searchingNotice';
		notice.setAttribute('role', 'status');
		document.body.appendChild(notice);
	}
	if (busy) {
		label = label || 'Searching…';
		notice.textContent = (window.spotwebText && spotwebText[label]) || label;
	}
}

function isPlainClick(e) {
	return !(e.ctrlKey || e.metaKey || e.shiftKey || e.button);
}

$(document).on('click', '#filter a.filter[href^="?"], #filter a.removeFilter', function(e) {
	if (isPlainClick(e)) {
		// Only links that load the spot list are searches; others (e.g. statistics) are loading
		var page = /[?&]page=([^&]*)/.exec(this.getAttribute('href'));
		setSearching(true, page && page[1] !== 'index' ? 'Loading…' : 'Searching…');
	}
});

// Statistics: every period, category or date range is a new (possibly slow) page
$(document).on('click', '#statistics a[href*="page=statistics"]', function(e) {
	if (isPlainClick(e)) {
		setSearching(true, 'Loading…');
	}
});
$(document).on('submit', '#statistics form.statsRange', function() {
	setSearching(true, 'Loading…');
});

// Undo what a search changed: back from the browser cache, or the load was stopped
function resetSearching() {
	setSearching(false);
	$('#filterform [data-omitted-name]').each(function() {
		$(this).attr('name', $(this).attr('data-omitted-name')).removeAttr('data-omitted-name');
	});
	$('#filterform input.searchAdded').remove();
}
window.addEventListener('pageshow', resetSearching);

// Esc stops the page load in the browser; the page must not stay locked then
document.addEventListener('keydown', function(e) {
	if (e.key === 'Escape' && document.documentElement.classList.contains('searching')) {
		resetSearching();
	}
}, true);

// A number in the user's style (separators come from the page footer)
function formatNumber(n, decimals) {
	var sep = (typeof spotweb_number_format != 'undefined') ? spotweb_number_format : { decimal: '.', thousands: ',' };
	var parts = (+n).toFixed(decimals || 0).split('.');
	parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, sep.thousands);
	return parts.join(sep.decimal);
}

function format_size(size) {
	var sizes = ['<t>B</t>', '<t>KB</t>', '<t>MB</t>', '<t>GB</t>', '<t>TB</t>', '<t>PB</t>', '<t>EB</t>', '<t>ZB</t>', '<t>YB</t>'];
	var i = 0;
	while(size >= 1024) {
		size /= 1024;
		++i;
	}
	return formatNumber(size, 1) + ' ' + sizes[i];
}

function pad_zeros(num, size) {
    var s = num+"";
    while (s.length < size) s = "0" + s;
    return s;
}

function bindSelectedSortableFilter() {
	var $sortablefilterlist = $('#sortablefilterlist');
	if ($sortablefilterlist) {
		$sortablefilterlist.nestedSortable({
			opacity: .6,
			tabSize: 15,
			forcePlaceholderSize: true,
			forceHelperSize: true,
			maxLevels: 4,
			helper:	'clone',
			items: 'li',
			tabSize: 25,
			listType: 'ul',
			handle: 'div',
			placeholder: 'placeholder',
			revert: 250,
			tolerance: 'pointer',
			// Measure the row, not the li with its sub-filters, or the drop lands outside the group
			toleranceElement: '> div',
			update: function() {
				var serialized = $sortablefilterlist.nestedSortable('serialize');
				var formdata = 'editfilterform[xsrfid]=' + editfilterformcsrfcookie + '&editfilterform[submitreorder]=true&' + serialized;
				
				$.ajax({
					type: "POST",
					url: '?page=editfilter',
					dataType: "html",
					data: formdata,
					success: function(data) {
					}
				});
			}
		});
	}
}

function loadCategoryIntoSelectbox(selectId, titleElm, data, async, doClear) {
	var $selectbox = $("#" + selectId);
	if (titleElm) {
		var $titleElm = $("#" + titleElm);
	} else {
		var $titleElm = null;
	}
	if ($selectbox.data('fromurl') == $.toJSON(data)) {
		return ;
	}
	
    $.ajax({
        type: "GET",
        url: "?page=catsjson",
        data: data,
		async: async,
        dataType: "json",
        success: function(msg) {
			$selectbox.data('fromurl', $.toJSON(data));
			var htmlData = '';
			
			if ($titleElm) {
				$titleElm.text(msg.title);
			} else {
				htmlData += '<optgroup label="' + msg.title + '">';
			}

			if (doClear) {
				$selectbox.empty();
			}
            $.each(msg.items, function(index, item) {
				htmlData += '<option value="' + index + '">' + item + '</option>';
            });
			if (!$titleElm) {
				htmlData += '</optgroup>';
			}

			$selectbox.append(htmlData);
            $selectbox[0].selected = 0;
			
			if ($selectbox[0].options.length < 2) {
				if ($titleElm) { $titleElm.hide(); }
				$selectbox.hide();
			} else {
				if ($titleElm) { $titleElm.show(); }
				$selectbox.show();
			}
        },
        error: function(xhr) {
            novaError(responseErrorText(xhr));
        }
    });
}

function categorySelectChanged() {
	var itm = $("#spotcategoryselectbox")[0];

	loadCategoryIntoSelectbox('subcatzselectbox', 'txtsubcatz', {category: itm.value, subcatz: 0, rendertype: 'subcatz'}, false, true);
	var subcatzValue = $("#subcatzselectbox")[0].value;
	
	loadCategoryIntoSelectbox('subcataselectbox', 'txtsubcata', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcata'}, true, true);
	loadCategoryIntoSelectbox('subcatbselectbox', 'txtsubcatb', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatb'}, true, true);
	loadCategoryIntoSelectbox('subcatcselectbox', 'txtsubcatc', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatc'}, true, true);
	loadCategoryIntoSelectbox('subcatdselectbox', 'txtsubcatd', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatd'}, true, true);
}

// Add spot form: checkbox lists for the multi-selects (they stay as the hidden form fields), title counter, file names
function enhancePostForm(form) {
	if (!form) { return; }

	$(form).find('select[multiple]').each(function() {
		var select = this;
		var $field = $(select).closest('.postField');
		var $list = $('<div class="checkList" role="group"></div>').attr('aria-labelledby', $(select).attr('aria-labelledby')).insertAfter(select);
		$(select).wrap('<div hidden></div>');

		function render() {
			// The loader hides lists with fewer than two options
			$field.toggle(select.style.display !== 'none');
			$list.empty();
			$.each(select.options, function(i, option) {
				var $box = $('<input type="checkbox">').prop('checked', option.selected).on('change', function() {
					option.selected = this.checked;
				});
				$('<label></label>').append($box, document.createTextNode(option.text)).appendTo($list);
			});
		}
		render();
		// The options are reloaded whenever the category or type changes
		new MutationObserver(render).observe(select, {childList: true, attributes: true, attributeFilter: ['style']});
	});

	$(form).find('.charCount').each(function() {
		var $count = $(this);
		var input = document.getElementById($count.data('for'));
		var update = function() { $count.text(input.value.length + ' / ' + input.maxLength); };
		$(input).on('input', update);
		update();
	});

	$(form).find('.filePick input[type="file"]').on('change', function() {
		var $name = $(this).siblings('.filePickName');
		var file = this.files && this.files[0];
		$name.text(file ? file.name : $name.data('empty')).toggleClass('chosen', !!file);
	});
}

function spotEditLoadCategoryIntoSelectbox(selectId, titleElm, data, async, doClear, subcategory) {
	if (typeof subcategory == "undefined") { subcategory = new Array(); }

	var $selectbox = $("#" + selectId);
	if (titleElm) {
		var $titleElm = $("#" + titleElm);
	} else {
		var $titleElm = null;
	}
	if ($selectbox.data('fromurl') == $.toJSON(data)) {
		return ;
	}

	$.ajax(
		{type: "GET",
		url: "?page=catsjson",
		data: data,
		async: async,
		dataType: "json",
		success: function(msg) {
			$selectbox.data('fromurl', $.toJSON(data));
			var htmlData = '';

			if ($titleElm) {
				$titleElm.text(msg.title);
			} else {
				htmlData += '<optgroup label="' + msg.title + '">';
			}

			if (doClear) {
				$selectbox.empty();
			}

			$.each(msg.items, function(index, item) {
				var selected = "";
				for (var i=0; i < subcategory.length; i++) {
					if (subcategory[i] == index) {
						selected = " selected=\"selected\"";
						break;
					}
				}

				htmlData += '<option' + selected + ' value="' + index + '">' + item + '</option>';
			});

			if (!$titleElm) {
				htmlData += '</optgroup>';
			}

			$selectbox.append(htmlData);
			$selectbox[0].selected = 0;

			if ($selectbox[0].options.length < 2) {
				if ($titleElm) { $titleElm.hide(); }
				$selectbox.hide();
			} else {
				if ($titleElm) { $titleElm.show(); }
				$selectbox.show();
			}
		},error: function(xhr) {
			novaError(responseErrorText(xhr));
		}
	});
}

function spotEditCategorySelectChanged(category, subcata, subcatb, subcatc, subcatd, subcatz) {
	var itm = $("#spotcategoryselectbox")[0];

	if (typeof subcatz != "undefined") {
		// remove leading z and trailing |
		subcatz = subcatz.slice(1,-1);
	}

	spotEditLoadCategoryIntoSelectbox('subcatzselectbox', 'txtsubcatz', {category: itm.value, subcatz: subcatz, rendertype: 'subcatz'}, false, true, new Array(subcatz));
	var subcatzValue = $("#subcatzselectbox")[0].value;

	var subcataValue = $("#subcataselectbox")[0].value;
	subcataArray = makeSubcategoryArray(category, subcatzValue, subcata);
	// don't select items in category b and c when switching to or from type Book.
	if ((category == 0) && (subcatz == "2" || subcatzValue == 2)) { 
		subcatbArray = makeSubcategoryArray(category, subcatz, subcatb);
		subcatcArray = makeSubcategoryArray(category, subcatz, subcatc);
	}
	else
	{
		subcatbArray = makeSubcategoryArray(category, subcatzValue, subcatb);
		subcatcArray = makeSubcategoryArray(category, subcatzValue, subcatc);
	}
	subcatdArray = makeSubcategoryArray(category, subcatzValue, subcatd);

	spotEditLoadCategoryIntoSelectbox('subcataselectbox', 'txtsubcata', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcata_old'}, true, true, subcataArray);
	spotEditLoadCategoryIntoSelectbox('subcatbselectbox', 'txtsubcatb', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatb_old'}, true, true, subcatbArray);
	spotEditLoadCategoryIntoSelectbox('subcatcselectbox', 'txtsubcatc', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatc_old'}, true, true, subcatcArray);
	spotEditLoadCategoryIntoSelectbox('subcatdselectbox', 'txtsubcatd', {category: itm.value, subcatz: subcatzValue, rendertype: 'subcatd_old'}, true, true, subcatdArray);
}

function makeSubcategoryArray(category, subcatz, subcat)
{
	if (typeof subcat == "undefined") { return new Array(); }

	var subcatarray = subcat.split("|");
	for (var i=0; i < subcatarray.length-1; i++) {
		subcatarray[i] = 'cat' + category + "_z" + subcatz + "_" + subcatarray[i];
	}
	return subcatarray;
}

function addSpotFilter(xsrf, filterType, filterValue, filterName, addElementClass) {
	var formData = 'editfilterform[xsrfid]=' + escape(xsrf);
	formData += '&editfilterform[filterid]=9999';
	formData += '&editfilterform[tree]=';
	formData += '&editfilterform[valuelist]=' + escape(filterType) + ":=:DEF:" + escape(filterValue);
	formData += '&editfilterform[sorton]=date';
	formData += '&editfilterform[sortorder]=desc';
	formData += '&editfilterform[title]=' + escape(filterName);
	formData += '&editfilterform[icon]=application';
	formData += '&editfilterform[submitaddfilter]=add';
			
	$.ajax({
		type: "POST",
		url: '?page=editfilter',
		dataType: "json",
		data: formData,
		success: function(data) {
			if (data.result == 'success') {
				$("." + addElementClass).remove();
			}
		}
	});
			
}

function applyTipTip(){
	// Touch screens treat a tap as hover, which would pop the tooltip over the opened spot
	if (window.matchMedia && window.matchMedia('(hover: none)').matches) return;
var categories = $(this).data('cats');
        if(!categories) return;
        var dl = "<ul>";
        var list = $.map(categories, function(value, key){
                if(value) {
                        if(key=='image'){// image: no label
                                return '<li>' + value + '</li>';
                        }
                        else{
                                return '<li><strong/>' + key + ': ' + value;
                        }
               } else {
            return '';
        }
       	});

	dl = dl + list.join('') + '</ul>';
        $(this).attr("title", "");
        $(this).tipTip({defaultPosition: 'bottom', delay: 800, maxWidth: 'auto', content: dl});
}

function findNearest(possibleValues, realValues, includeLeft, includeRight, value) {
    var nearest = null;
    var realValue = null;
    var diff = null;
    for (var i = 0; i < possibleValues.length; i++) {
        if ((includeLeft && possibleValues[i] <= value) || (includeRight && possibleValues[i] >= value)) {
            var newDiff = Math.abs(value - possibleValues[i]);
            if (diff == null || newDiff < diff) {
                nearest = possibleValues[i];
                realValue = realValues[i];
                diff = newDiff;
            }
        }
    }
    return [nearest, realValue];
}

function initSliders(BetweenText, AndText) {
    var _1MB = 1024 * 1024;
    var _1GB = 1024 * 1024 * 1024;

    var realValues     = [0, _1MB, _1MB * 10, _1MB * 50, _1MB * 512, _1GB, _1GB * 4, _1GB * 6, _1GB * 8, _1GB * 12, _1GB * 16, _1GB * 24, _1GB * 32, _1GB * 48, _1GB * 64, _1GB * 96, _1GB * 128, _1GB * 256];
    var possibleValues = [0,    1,         2,         3,          6,   10,       11,       12,       13,        14,        15,        16,        17,        18,        19,        20,         25,         30];
    if (realValues.length != possibleValues.length) {
        novaError('error in code: possibleValues and realValues array length do not match up');
    }

    var max = possibleValues[possibleValues.length - 1];

    // Map the current sizes to slider positions
    var convertedSliderMinFileSize = findNearest(realValues, possibleValues, true, false, sliderMinFileSize)[1];
    var convertedSliderMaxFileSize = findNearest(realValues, possibleValues, true, false, sliderMaxFileSize)[1];

    var slider = $( "#slider-filesize" ).slider({
        range: true,
        step: 1,
        min: 0,
        max: max,
        values: [ convertedSliderMinFileSize, convertedSliderMaxFileSize ],
        slide: function( event, ui ) {
            // From http://stackoverflow.com/questions/967372/jquery-slider-how-to-make-step-size-change
            var includeLeft = event.keyCode != $.ui.keyCode.RIGHT;
            var includeRight = event.keyCode != $.ui.keyCode.LEFT;
            var fixedValues = findNearest(possibleValues, realValues, includeLeft, includeRight, ui.value);

            if (ui.value == ui.values[0]) {
                slider.slider('values', 0, fixedValues[0]);
                $( "#min-filesize" ).val( "filesize:>:DEF:" + fixedValues[1]);
                sliderMinFileSize = fixedValues[1];
            } else {
                slider.slider('values', 1, fixedValues[0]);
                $( "#max-filesize" ).val( "filesize:<:DEF:" + fixedValues[1]);
                sliderMaxFileSize = fixedValues[1];
            }

            $( "#human-filesize" ).text( BetweenText + format_size( parseInt($( "#min-filesize").val().substring("filesize:>:DEF:".length)) ) + AndText + format_size( parseInt($( "#max-filesize").val().substring("filesize:>:DEF:".length) )) );

            return false;
            }
        });

    $( "#slider-reportcount" ).slider({
        range: 'max',
        min: 0,
        max: 21,
        step: 1,
        values: [ sliderMaxReportCount ],
        slide: function( event, ui ) {
            $( "#max-reportcount" ).val( "reportcount:<=:" + ui.values[0]);

            if (ui.values[0] == 21) {
            // 21 means no filter; submitFilterBtn leaves it out
            $( "#human-reportcount" ).text( "<t>Do not filter on # reports</t>" );
            } else {
            $( "#human-reportcount" ).text( "<t>Maximum %1 reports</t>".replace("%1", ui.values[0]) );
            }
        }
        });

    var nearestMin = findNearest(possibleValues, realValues, true, false, convertedSliderMinFileSize);
    var nearestMax = findNearest(possibleValues, realValues, false, true, convertedSliderMaxFileSize);
    $( "#min-filesize" ).val( "filesize:>:DEF:" + nearestMin[1]);
    $( "#max-filesize" ).val( "filesize:<:DEF:" + nearestMax[1]);
    $( "#human-filesize" ).text(BetweenText + format_size( parseInt($( "#min-filesize").val().substring("filesize:>:DEF:".length)) ) + AndText + format_size( parseInt($( "#max-filesize").val().substring("filesize:>:DEF:".length) )) );

    var reportSlideValue = $( "#slider-reportcount" ).slider("values", 0);
    $( "#max-reportcount" ).val( "reportcount:<=:" + reportSlideValue);
            if (reportSlideValue == 21) {
                $( "#human-reportcount" ).text("<t>Do not filter on # reports</t>");
                } else {
                $( "#human-reportcount" ).text( "<t>Maximum %1 reports</t>".replace("%1", reportSlideValue));
                }
}

// Date picker texts and date order in the Spotweb language (from <html lang>), not the browser's
function novaDatepickerLocale() {
    var lang = document.documentElement.lang || 'en';
    var formats = { nl: 'dd-mm-yy', de: 'dd.mm.yy', tr: 'dd.mm.yy', fr: 'dd/mm/yy' };
    return {
        dateFormat: formats[lang.substr(0, 2)] || (lang === 'en-US' ? 'mm/dd/yy' : 'dd/mm/yy'),
        firstDay: (lang === 'en-US') ? 0 : 1,
        dayNamesMin: ['<t>Su</t>', '<t>Mo</t>', '<t>Tu</t>', '<t>We</t>', '<t>Th</t>', '<t>Fr</t>', '<t>Sa</t>' ],
        monthNamesShort: ['<t>Jan</t>', '<t>Feb</t>', '<t>Mar</t>', '<t>Apr</t>', '<t>May</t>', '<t>Jun</t>', '<t>Jul</t>', '<t>Aug</t>', '<t>Sep</t>', '<t>Oct</t>', '<t>Nov</t>', '<t>Dec</t>'],
        prevText: '<t>Previous</t>',
        nextText: '<t>Next</t>',
        // One month with month/year menus, so a year back is two clicks away
        numberOfMonths: 1,
        stepMonths: 1,
        changeMonth: true,
        changeYear: true,
        showOtherMonths: true
    };
}

// Statistics: the browser's own date field speaks the browser's language; swap it for ours.
// A hidden field keeps sending yyyy-mm-dd, so the server side stays the same.
function initStatsDatePickers() {
    var $inputs = $('form.statsRange input[type="date"]');
    if (!$inputs.length || !$.datepicker) { return; }

    var parse = function(s) { return s ? $.datepicker.parseDate('yy-mm-dd', s) : null; };
    $inputs.each(function() {
        var $hidden = $('<input type="hidden">').attr('name', this.name).val(this.value).insertAfter(this);
        var min = parse(this.min), max = parse(this.max), value = parse(this.value);
        this.removeAttribute('name');
        this.type = 'text';
        $(this).addClass('statsDate').attr('autocomplete', 'off').datepicker($.extend(novaDatepickerLocale(), {
            altField: $hidden,
            altFormat: 'yy-mm-dd',
            minDate: min,
            maxDate: max,
            yearRange: (min ? min.getFullYear() : 'c-10') + ':' + (max ? max.getFullYear() : 'c'),
            // From can't be after To, and the other way round
            onSelect: function(text, inst) {
                var date = $(this).datepicker('getDate');
                $inputs.not(this).datepicker('option', this === $inputs[0] ? 'minDate' : 'maxDate', date);
            }
        })).datepicker('setDate', value);
    });
    $inputs.eq(1).datepicker('option', 'minDate', $inputs.eq(0).datepicker('getDate'));
    $inputs.eq(0).datepicker('option', 'maxDate', $inputs.eq(1).datepicker('getDate'));
}
$(initStatsDatePickers);

function initDatePicker() {
    if (typeof retrieveNewerThanDate != 'undefined') {
        // The format stays dd-mm-yy: the settings page reads the date back in that form
        $( "#datepicker" ).datepicker($.extend(novaDatepickerLocale(), { altField: "#retrieve_newer_than",
            dateFormat: "dd-mm-yy",
			defaultDate: retrieveNewerThanDate,
			shortYearCutoff: 99,
            yearRange: '2009:' + new Date().getFullYear(),
            minDate: new Date(2009, 10, 1),
            maxDate: "today",
            // Picking a month or year sets the date too (same day), not only the view;
            // otherwise Save keeps the old date unless a day is clicked as well
            onChangeMonthYear: function(year, month) {
                var cur = $(this).datepicker('getDate') || new Date();
                var day = Math.min(cur.getDate(), new Date(year, month, 0).getDate());
                $(this).datepicker('setDate', new Date(year, month - 1, day));
            } }));
    }
}

// User management: filter the user cards as you type
function filterUserCards(input) {
	var q = $.trim(input.value).toLowerCase();
	var $scope = $(input).closest('.ui-tabs-panel, #usermanagementtabs');
	var shown = 0;
	$scope.find('li.umCard').each(function() {
		var hit = !q || (this.getAttribute('data-search') || '').indexOf(q) !== -1;
		this.hidden = !hit;
		if (hit) { shown++; }
	});
	$scope.find('.umEmpty').prop('hidden', shown > 0);
}

// Cancel: closes the dialog it is in, or goes back on a full page
function cancelForm(el) {
	var $dialog = $(el).closest('.ui-dialog-content');
	if ($dialog.length) {
		$dialog.dialog('close');
	} else {
		history.back();
	}
	return false;
}


/*
 * Search history in the theme's own style. The browser's own autocomplete
 * list can't be styled, so it is switched off and Spotweb keeps the last
 * searches itself (per browser).
 */
(function () {
	var KEY = 'spotweb_searchhistory', MAX = 10;

	function load() {
		try { var list = JSON.parse(localStorage.getItem(KEY) || '[]'); return $.isArray(list) ? list : []; } catch (e) { return []; }
	}
	function save(list) {
		try { localStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX))); } catch (e) {}
	}
	function remember(text) {
		text = $.trim(text || '');
		if (text === '') { return; }
		var list = $.grep(load(), function (t) { return t.toLowerCase() !== text.toLowerCase(); });
		list.unshift(text);
		save(list);
	}

	$(function () {
		var $box = $('#filterform input.searchbox');
		if (!$box.length) { return; }
		var $wrap = $box.closest('div.search');
		var removeLabel = $box.data('history-remove') || 'Remove';
		var $list = $('<ul class="searchHistory" role="listbox" hidden></ul>').appendTo($wrap);
		var active = -1;

		function close() { $list.prop('hidden', true).empty(); active = -1; }
		function highlight(i) {
			var $items = $list.children('li');
			active = $items.length ? (i + $items.length) % $items.length : -1;
			$items.removeClass('active').attr('aria-selected', 'false');
			if (active >= 0) { $items.eq(active).addClass('active').attr('aria-selected', 'true'); }
		}
		function open() {
			var typed = $.trim($box.val()).toLowerCase();
			var items = $.grep(load(), function (t) { return t.toLowerCase() !== typed && (typed === '' || t.toLowerCase().indexOf(typed) !== -1); });
			$list.empty(); active = -1;
			if (!items.length) { $list.prop('hidden', true); return; }
			$.each(items, function (i, text) {
				var $li = $('<li role="option" aria-selected="false"></li>').attr('data-text', text);
				$('<span class="text"></span>').text(text).appendTo($li);
				$('<button type="button" class="remove" tabindex="-1"></button>').attr({ title: removeLabel, 'aria-label': removeLabel }).appendTo($li);
				$list.append($li);
			});
			$list.prop('hidden', false);
		}
		function pick(text) {
			$box.val(text);
			close();
			$box.closest('form').find('input.filtersubmit.default').trigger('click');
		}

		$box.on('focus click', open);
		$box.on('input', open);
		$box.on('keydown', function (e) {
			if ($list.prop('hidden')) {
				if (e.key === 'ArrowDown') { open(); highlight(0); e.preventDefault(); }
				return;
			}
			if (e.key === 'ArrowDown') { highlight(active + 1); e.preventDefault(); }
			else if (e.key === 'ArrowUp') { highlight(active - 1); e.preventDefault(); }
			else if (e.key === 'Escape') { close(); e.stopPropagation(); }
			else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick($list.children('li').eq(active).attr('data-text')); }
		});
		$list.on('mousedown', function (e) { e.preventDefault(); }); // keep focus in the box
		$list.on('click', 'li', function (e) {
			var text = $(this).attr('data-text');
			if ($(e.target).closest('button.remove').length) {
				save($.grep(load(), function (t) { return t !== text; }));
				open();
				return;
			}
			pick(text);
		});
		$box.on('blur', function () { setTimeout(close, 120); });
		$box.closest('form').on('submit', function () { remember($box.val()); close(); });
	});
})();

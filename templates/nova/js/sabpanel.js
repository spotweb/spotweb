function sabBaseURL() {
    var apikey = $("div.sabnzbdPanel input.apikey").val();
    return createBaseURL()+'?page=nzbhandlerapi&nzbhandlerapikey='+encodeURIComponent(apikey);
}

function sabActions(start,limit,action,slot) {
    var baseURL = sabBaseURL();
    var url = null;

    if(action == 'pause') {
        url = baseURL+'&action=pause&id='+encodeURIComponent(slot);
    } else if(action == 'resume') {
        url = baseURL+'&action=resume&id='+encodeURIComponent(slot);
    } else if(action == 'speedlimit') {
        url = baseURL+'&action=setspeedlimit&limit='+encodeURIComponent(sabSpeedLimitValue());
    } else if(action == 'up') {
        url = baseURL+'&action=moveup&id='+encodeURIComponent(slot);
    } else if(action == 'down') {
        url = baseURL+'&action=movedown&id='+encodeURIComponent(slot);
    } else if(action == 'delete') {
        url = baseURL+'&action=delete&id='+encodeURIComponent(slot);
    } else if(action == 'pausequeue') {
        url = baseURL+'&action=pausequeue';
    } else if(action == 'category') {
        url = baseURL+'&action=setcategory&id='+encodeURIComponent(slot)+'&category='+encodeURIComponent(arguments[4] || '*');
    } else if(action == 'resumequeue') {
        url = baseURL+'&action=resumequeue';
    }

    if (url) {
        $.get(url, function(){
            updateSabPanel(start,limit);
        });
    }
}

// SABnzbd takes a percentage of the line speed, or MB/s with an M suffix
function sabSpeedUnit() {
    var $unit = $(".sabLimit select[name=speedLimitUnit]");
    return $unit.length ? $unit.val() : '';
}

function sabSpeedLimitValue() {
    var value = $.trim($(".sabLimit input[name=speedLimit]").val());
    if (value !== '' && sabSpeedUnit() === 'M') {
        value = value.replace(',', '.') + 'M';
    }
    return value;
}

$(function () {
    var $unit = $(".sabLimit select[name=speedLimitUnit]");
    if (!$unit.length) { return; }
    var stored = null;
    try { stored = localStorage.getItem('spotweb_sablimitunit'); } catch (e) {}
    if (stored === 'M' || stored === '%') { $unit.val(stored); }
    $(".sabLimit input[name=speedLimit]").attr('max', $unit.val() === 'M' ? null : 100);
    $unit.on('change', function () {
        try { localStorage.setItem('spotweb_sablimitunit', $unit.val()); } catch (e) {}
        $(".sabLimit input[name=speedLimit]").attr('max', $unit.val() === 'M' ? null : 100).val('');
        if (sabBarOpen()) { updateSabPanel(1, SAB_QUEUE_LIMIT); }
    });
});

// SABnzbd category for sent NZBs; empty means Spotweb picks one from the spot
function sabSelectedCategory() {
    return $(".sabStatusBar select[name=sabCategory]").val() || '';
}

var sabCategoriesLoaded = false;
var sabCategoriesList = [];
function sabLoadCategories() {
    var $sel = $(".sabStatusBar select[name=sabCategory]");
    if (!$sel.length || sabCategoriesLoaded) { return; }
    $.getJSON(sabBaseURL() + '&action=getcategories', function (json) {
        if (!json || !Array.isArray(json.categories)) { return; }
        sabCategoriesLoaded = true;
        sabCategoriesList = $.map(json.categories, function (c) { return String(c); });
        if (sabBarOpen()) { updateSabPanel(1, SAB_QUEUE_LIMIT); }
        var current = sabSelectedCategory();
        $sel.find('option:not([value=""])').remove();
        $.each(json.categories, function (i, cat) {
            cat = String(cat);
            $('<option></option>').val(cat).text(cat === '*' ? ($sel.data('default-label') || cat) : cat).appendTo($sel);
        });
        // A category that no longer exists in SABnzbd falls back to automatic
        $sel.val($sel.find('option').filter(function () { return this.value === current; }).length ? current : '').trigger('change');
    });
}

$(function () {
    var $sel = $(".sabStatusBar select[name=sabCategory]");
    if (!$sel.length) { return; }
    var current = '';
    try { current = localStorage.getItem('spotweb_sabcategory') || ''; } catch (e) {}
    if (current !== '') { $('<option></option>').val(current).text(current === '*' ? ($sel.data('default-label') || current) : current).appendTo($sel); $sel.val(current); }
    $sel.on('change', function () {
        try { localStorage.setItem('spotweb_sabcategory', $sel.val() || ''); } catch (e) {}
        $sel.toggleClass('chosen', ($sel.val() || '') !== '');
    }).toggleClass('chosen', current !== '');
});

// Download-client status bar, a second row under the toolbar
var sabSpeedHistory = []; // {t: time, v: bytes/s}
var sabTimer = null;
var SAB_INTERVAL = 5000;
var SAB_WINDOW = 120000; // the graph shows the last two minutes
var SAB_GAP = SAB_INTERVAL * 2.5; // samples further apart were not measured in between: the line breaks
var SAB_RETRY = [5000, 10000, 30000, 60000]; // while the client can't be reached
var sabFailures = 0;
var sabPaused = null; // [start, limit] of the update skipped while the tab was hidden
var SAB_QUEUE_LIMIT = 5;

function sabFormatSpeed(bytesPerSec) {
    var kb = (parseFloat(bytesPerSec) || 0) / 1024;
    if (kb >= 1024) { return formatNumber(kb / 1024, 1) + ' MB/s'; }
    return formatNumber(kb, 0) + ' KB/s';
}

function sabFormatDuration(sec) {
    sec = Math.max(0, Math.round(sec));
    var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
    return (h > 0 ? h + ':' + pad_zeros(m, 2) : m) + ':' + pad_zeros(s, 2);
}

function sabFormatMb(mb) {
    mb = parseFloat(mb) || 0;
    return mb >= 1024 ? formatNumber(mb / 1024, 2) + ' GB' : formatNumber(mb, 0) + ' MB';
}

// Speed of the last two minutes as a sparkline
function drawGraph() {
    var canvas = document.getElementById('graph');
    if (!canvas || !canvas.getContext) { return; }
    var cssW = canvas.clientWidth, cssH = canvas.clientHeight;
    if (!cssW || !cssH) { return; }
    var dpr = window.devicePixelRatio || 1;
    canvas.width = cssW * dpr;
    canvas.height = cssH * dpr;
    var ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, cssW, cssH);

    var now = Date.now();
    var data = sabSpeedHistory.filter(function (s) { return s.t >= now - SAB_WINDOW; });
    var max = Math.max.apply(null, data.map(function (s) { return s.v; }).concat([1024]));
    canvas.title = '<t>Last 2 minutes</t>: <t>max</t> ' + sabFormatSpeed(max);
    if (data.length < 2) { return; }

    var accent = getComputedStyle(canvas).getPropertyValue('--accent').trim() || '#2457D6';
    var pad = 2, w = cssW - pad * 2, h = cssH - pad * 2;
    // Placed by time; a gap in the measurements starts a new segment
    var segments = [], seg = null;
    data.forEach(function (s, i) {
        if (!seg || s.t - data[i - 1].t > SAB_GAP) { seg = []; segments.push(seg); }
        seg.push([pad + w - ((now - s.t) / SAB_WINDOW) * w, pad + h - (s.v / max) * h]);
    });

    var grad = ctx.createLinearGradient(0, pad, 0, pad + h);
    // Normalised by the canvas, so an accent written as rgb() or #abc also works
    ctx.fillStyle = accent;
    var hex = /^#[0-9a-f]{6}$/i.test(ctx.fillStyle) ? ctx.fillStyle : '#2457D6';
    grad.addColorStop(0, hex + '55');
    grad.addColorStop(1, hex + '00');

    segments.forEach(function (pts) {
        if (pts.length < 2) {
            // A lone measurement between two gaps: a dot
            ctx.beginPath();
            ctx.arc(pts[0][0], pts[0][1], 1.5, 0, 2 * Math.PI);
            ctx.fillStyle = accent;
            ctx.fill();
            return;
        }
        ctx.beginPath();
        ctx.moveTo(pts[0][0], pad + h);
        pts.forEach(function (p) { ctx.lineTo(p[0], p[1]); });
        ctx.lineTo(pts[pts.length - 1][0], pad + h);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        ctx.beginPath();
        pts.forEach(function (p, i) { if (i) { ctx.lineTo(p[0], p[1]); } else { ctx.moveTo(p[0], p[1]); } });
        ctx.strokeStyle = accent;
        ctx.lineWidth = 1.5;
        ctx.lineJoin = 'round';
        ctx.stroke();
    });
}

function sabBarOpen() {
    var $bar = $("div.sabStatusBar");
    return $bar.length > 0 && !$bar.prop('hidden');
}

// Open/close the bar; it stays open across pages until closed
function toggleSabBar(open) {
    var $bar = $("div.sabStatusBar");
    if (!$bar.length) { return; }
    if (typeof open !== 'boolean') { open = $bar.prop('hidden'); }
    $bar.prop('hidden', !open);
    $("#toolbar .sabToggle").attr('aria-pressed', open ? 'true' : 'false');
    try { localStorage.setItem('spotweb_sabbar', open ? '1' : '0'); } catch (e) {}
    if (open) {
        sabLoadCategories();
        updateSabPanel(1, SAB_QUEUE_LIMIT);
    } else {
        sabShowQueue(false);
        if (sabTimer) { clearTimeout(sabTimer); }
        sabPaused = null;
    }
}

function sabShowQueue(show) {
    var $pop = $("div.sabStatusBar .sabQueuePop");
    if (typeof show !== 'boolean') { show = $pop.prop('hidden'); }
    $pop.prop('hidden', !show);
    $("div.sabStatusBar .sabQueueToggle").attr('aria-expanded', show ? 'true' : 'false');
}

$(function () {
    $(document).on('click', 'div.sabStatusBar .sabQueueToggle', function () { sabShowQueue(); });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.sabQueuePop, .sabQueueToggle').length) { sabShowQueue(false); }
    });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') { sabShowQueue(false); } });

    var stored = null;
    try { stored = localStorage.getItem('spotweb_sabbar'); } catch (e) {}
    if (stored === '1') { toggleSabBar(true); }

    // No polling in a hidden tab; catch up as soon as it is visible again
    $(document).on('visibilitychange', function () {
        if (document.hidden || !sabPaused) { return; }
        var args = sabPaused;
        sabPaused = null;
        if (sabBarOpen()) { updateSabPanel(args[0], args[1]); }
    });
});

function sabScheduleUpdate(start, limit) {
    if (sabTimer) { clearTimeout(sabTimer); }
    var delay = sabFailures ? SAB_RETRY[Math.min(sabFailures, SAB_RETRY.length) - 1] : SAB_INTERVAL;
    sabTimer = setTimeout(function () {
        if (!sabBarOpen()) { return; }
        if (document.hidden) { sabPaused = [start, limit]; return; }
        if ($(".sabLimit input, .sabLimit select, .sabCat select, select.sabItemCat").is(":focus")) { sabScheduleUpdate(start, limit); return; }
        updateSabPanel(start, limit);
    }, delay);
}

var sabStatusSeq = 0;

function sabShowUnreachable(start, limit) {
    sabFailures++;
    $("div.sabStatusBar").attr('data-state', 'error');
    $("div.sabStatusBar .sabState").attr('data-state', 'error').text('<t>Cannot reach the download client</t>');
    sabScheduleUpdate(start, limit);
}

function updateSabPanel(start, limit) {
    var url = sabBaseURL() + '&action=getstatus';
    // Only the newest request counts: an older, slower answer must not undo a newer one
    var seq = ++sabStatusSeq;

    $.getJSON(url, function (json) {
        if (seq !== sabStatusSeq) { return; }
        if (!json || !json.queue) { sabShowUnreachable(start, limit); return; }
        sabFailures = 0;
        var queue = json.queue;
        var $bar = $("div.sabStatusBar");

        var paused = !!queue.paused;
        var stateKey = paused ? 'paused' : (queue.bytepersec > 0 ? 'downloading' : 'idle');
        $bar.attr('data-state', stateKey);
        // NZBVortex always reports 'Active', also when nothing is downloading
        var stateText = (queue.status === 'Active' && stateKey === 'idle') ? '<t>Idle</t>' : queue.status;
        $bar.find('.sabState').attr('data-state', stateKey).text(stateText);
        $bar.find('.sabPause').attr('data-ready', 'true')
            .text(paused ? '<t>Resume</t>' : '<t>Pause</t>')
            .attr('data-action', paused ? 'resumequeue' : 'pausequeue')
            .off('click').on('click', function () { sabActions(start, limit, $(this).attr('data-action')); });

        $bar.find('.speed').text(sabFormatSpeed(queue.bytepersec));
        // NZBVortex doesn't report the time left; derive it from speed and size
        var secs = parseFloat(queue.secondsremaining) || 0;
        if (secs <= 0 && queue.bytepersec > 0 && parseFloat(queue.mbremaining) > 0) {
            secs = parseFloat(queue.mbremaining) * 1048576 / queue.bytepersec;
        }
        $bar.find('.timeleft').text(secs > 0 ? sabFormatDuration(secs) : '-');
        var eta = '-';
        if (secs > 0) {
            var d = new Date(Date.now() + secs * 1000);
            eta = (d.toDateString() === new Date().toDateString())
                ? d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                : d.toLocaleString([], { weekday: 'short', hour: '2-digit', minute: '2-digit' });
        }
        $bar.find('.eta').text(eta);
        var hasQueue = parseFloat(queue.mbsize) > 0;
        $bar.find('.sabQueueToggle .mb').text(hasQueue ? sabFormatMb(queue.mbremaining) + ' (' + queue.nrofdownloads + ')' : '<t>Empty</t>')
            .attr('title', hasQueue ? sabFormatMb(queue.mbremaining) + ' / ' + sabFormatMb(queue.mbsize) : '');

        // What is downloading now
        var current = (queue.nrofdownloads > 0 && queue.slots && queue.slots.length) ? queue.slots[0] : null;
        var $current = $bar.find('.sabCurrent');
        var wasHidden = $current.hasClass('none');
        $current.toggleClass('none', !current);
        if (current) {
            var curPct = Math.max(0, Math.min(100, parseFloat(current.percentage) || 0));
            $current.attr('title', current.filename + ' (' + Math.round(curPct) + '%)');
            $current.find('.name').text(current.filename);
            $current.find('.pct').text(Math.round(curPct) + '%');
            // Only animate progress, not the first appearance after a page load
            var $fill = $current.find('.fill');
            if (wasHidden) {
                $fill.css('transition', 'none').css('width', curPct + '%');
                $fill[0].offsetWidth;
                $fill.css('transition', '');
            } else {
                $fill.css('width', curPct + '%');
            }
        }

        // Disk space; NZBGet and NZBVortex don't report it
        var free = parseFloat(queue.freediskspace) || 0, total = parseFloat(queue.totaldiskspace) || 0;
        $bar.find('.diskspace').text(total > 0 ? formatNumber(free, 0) + ' GB' : '-')
            .toggleClass('low', total > 0 && free / total < 0.1);
        $bar.find('.sabDisk').prop('hidden', !(total > 0)).attr('title', total > 0 ? formatNumber(free, 0) + ' GB <t>free of</t> ' + formatNumber(total, 0) + ' GB' : '');

        // Speed limit; leave it alone while the user is typing
        var $limit = $bar.find('.sabLimit input');
        if (!$limit.is(':focus')) {
            if (sabSpeedUnit() === 'M') {
                var abs = parseFloat(queue.speedlimitabs) || 0;
                $limit.val(abs > 0 && queue.speedlimit != 0 && queue.speedlimit < 100 ? Math.round(abs / 1048576 * 10) / 10 : '');
            } else {
                $limit.val(queue.speedlimit != 0 ? queue.speedlimit : '');
            }
        }
        $limit.off('.sab')
            .on('keyup.sab', function (e) { if (e.keyCode == 13) { this.blur(); } })
            .on('change.sab', function () { sabActions(start, limit, 'speedlimit'); });

        // Queue (drops down from the Queue button)
        while (start > queue.nrofdownloads && start > 1) { start -= limit; }
        if (start < 1) { start = 1; }
        var end = start + limit - 1;
        var $list = $bar.find('ul.sabQueue').empty();

        if (queue.nrofdownloads == 0) {
            $list.append($('<li class="empty"></li>').text('<t>No items in queue</t>'));
        } else {
            $.each(queue.slots, function (i) {
                var slot = this, index = i + 1;
                if (index < start || index > end) { return; }
                var pct = Math.max(0, Math.min(100, parseFloat(slot.percentage) || 0));
                var $li = $('<li class="sabItem"></li>').toggleClass('paused', !!slot.paused);
                var $top = $('<div class="sabItemTop"></div>').appendTo($li);
                $('<span class="idx"></span>').text(index).appendTo($top);
                $('<span class="name"></span>').text(slot.filename).attr('title', slot.filename).appendTo($top);
                var $act = $('<span class="acts"></span>').appendTo($top);
                if (index > 1) {
                    $('<button type="button" class="up" title="<t>Up</t>" aria-label="<t>Up</t>"></button>')
                        .on('click', function () { sabActions(start, limit, 'up', slot.id); }).appendTo($act);
                }
                if (index < queue.nrofdownloads) {
                    $('<button type="button" class="down" title="<t>Down</t>" aria-label="<t>Down</t>"></button>')
                        .on('click', function () { sabActions(start, limit, 'down', slot.id); }).appendTo($act);
                }
                if (slot.paused) {
                    $('<button type="button" class="resume" title="<t>Resume</t>" aria-label="<t>Resume</t>"></button>')
                        .on('click', function () { sabActions(start, limit, 'resume', slot.id); }).appendTo($act);
                } else {
                    $('<button type="button" class="pause" title="<t>Pause</t>" aria-label="<t>Pause</t>"></button>')
                        .on('click', function () { sabActions(start, limit, 'pause', slot.id); }).appendTo($act);
                }
                $('<button type="button" class="delete" title="<t>Delete from queue</t>" aria-label="<t>Delete from queue</t>"></button>')
                    .on('click', function () { sabActions(start, limit, 'delete', slot.id); }).appendTo($act);
                var $prog = $('<div class="sabBar"><div class="fill"></div></div>').appendTo($li);
                $prog.find('.fill').css('width', pct + '%');
                var done = (parseFloat(slot.mbsize) || 0) - (parseFloat(slot.mbremaining) || 0);
                var $meta = $('<div class="sabItemMeta"></div>').appendTo($li);
                $('<span class="size"></span>').text(sabFormatMb(done) + ' / ' + sabFormatMb(slot.mbsize) + ' (' + Math.round(pct) + '%)').appendTo($meta);
                // Change the category of a job that is already in the queue
                if (sabCategoriesList.length) {
                    var cur = (slot.category === undefined || slot.category === null || slot.category === '') ? '*' : String(slot.category);
                    var defLabel = $(".sabStatusBar select[name=sabCategory]").data('default-label') || '*';
                    var $cat = $('<select class="sabItemCat"></select>').attr({ title: '<t>Category</t>', 'aria-label': '<t>Category</t>' });
                    $.each(sabCategoriesList, function (i, c) { $('<option></option>').val(c).text(c === '*' ? defLabel : c).appendTo($cat); });
                    if (!$cat.find('option').filter(function () { return this.value === cur; }).length) { $('<option></option>').val(cur).text(cur).appendTo($cat); }
                    $cat.val(cur).on('change', function () { sabActions(start, limit, 'category', slot.id, $(this).val()); });
                    $cat.appendTo($meta);
                }
                $list.append($li);
            });
        }

        var $nav = $bar.find('.sabNav').empty();
        if (queue.nrofdownloads > limit) {
            var last = Math.min(end, queue.nrofdownloads);
            if (start > 1) {
                $('<button type="button" class="prev"><t>Previous</t></button>').on('click', function () { updateSabPanel(start - limit, limit); }).appendTo($nav);
            }
            $('<span></span>').text(start + ' - ' + last + ' / ' + queue.nrofdownloads).appendTo($nav);
            if (queue.nrofdownloads > end) {
                $('<button type="button" class="next"><t>Next</t></button>').on('click', function () { updateSabPanel(start + limit, limit); }).appendTo($nav);
            }
        }

        var sampleTime = Date.now();
        var last = sabSpeedHistory[sabSpeedHistory.length - 1];
        // An extra refresh right after a poll (e.g. after loading the categories) replaces that sample
        if (last && sampleTime - last.t < 1000) { sabSpeedHistory.pop(); }
        sabSpeedHistory.push({ t: sampleTime, v: parseFloat(queue.bytepersec) || 0 });
        while (sabSpeedHistory.length && sabSpeedHistory[0].t < sampleTime - SAB_WINDOW) { sabSpeedHistory.shift(); }
        drawGraph();

        sabScheduleUpdate(start, limit);
    }).fail(function () {
        if (seq !== sabStatusSeq) { return; }
        sabShowUnreachable(start, limit);
    });
}

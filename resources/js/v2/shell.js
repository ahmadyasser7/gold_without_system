/**
 * غلاف واجهة V2 (resources/views/v2/layouts/app.blade.php): قوائم الشريط العلوي، النوافذ المحفوظة بالمتصفح،
 * البحث الشامل Ctrl+Shift+F، حجم العرض Aa، المفضلة. لا يعتمد على أي مكتبة، ولا يحمّل شيئًا من app.js.
 * مفاتيح لوحة المفاتيح تُقرأ بـ e.code (تعمل مع تخطيط الكيبورد العربي). لا يلتقط Enter/الأسهم خارج القوائم المفتوحة —
 * تنقّل Enter/الأسهم الخاص بلوحة التحكم في dashboard.js فقط حتى لا يتأثر أي نموذج بالصفحات القديمة.
 */
(function () {
    'use strict';

    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var body = document.body;
    var ws = body.dataset.v2Ws || '0';
    var home = body.dataset.v2Home || '/';

    function store(key, fallback) {
        try { var v = localStorage.getItem(key); return v === null ? fallback : JSON.parse(v); } catch (e) { return fallback; }
    }
    function save(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* التخزين ممتلئ/ممنوع: نتجاهل */ }
    }

    var toastTimer;
    function toast(text) {
        var el = $('#v2Toast');
        if (!el) return;
        el.textContent = text;
        el.classList.add('on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.classList.remove('on'); }, 1600);
    }

    var cleanTitle = function () { return (document.title || '').split(' — ')[0].trim() || 'لوحة التحكم'; };
    var currentUrl = function () { return location.pathname + location.search; };

    window.V2 = { navigate: function (u) { location.href = u; }, $: $, $$: $$, toast: toast, store: store, save: save, ws: ws, home: home, cleanTitle: cleanTitle, currentUrl: currentUrl };

    /* ───── حجم العرض (Aa) ───── */
    var zoom = parseInt(store('v2.zoom', 100), 10) || 100;
    var hostMode = !!body.dataset.v2Host;
    /* بالمضيف: التكبير على الشريط ولوحة البحث فقط (لو طُبّق على <html> تضاعف مع تكبير صفحة كل iframe)، ثم يُنقل لصفحات النوافذ */
    function zoomTargets() { return hostMode ? [$('#v2Host'), $('#v2Jump')].filter(Boolean) : [document.documentElement]; }
    function eachFrameDoc(fn) {
        if (!hostMode) return;
        $$('#v2Panes iframe').forEach(function (f) { try { fn(f.contentDocument.documentElement); } catch (e) { /* لم تُحمَّل بعد: تقرأ التخزين عند تحميلها */ } });
    }
    function applyZoom(v) {
        zoom = Math.max(70, Math.min(150, v));
        var z = zoom === 100 ? '' : String(zoom / 100);
        zoomTargets().forEach(function (el) { el.style.zoom = z; });
        eachFrameDoc(function (el) { el.style.zoom = z; });
        save('v2.zoom', zoom);
        var label = $('#v2ZoomVal');
        if (label) label.textContent = zoom + '%';
    }
    var zoomLabel = $('#v2ZoomVal');
    if (zoomLabel) zoomLabel.textContent = zoom + '%';
    if (hostMode && zoom !== 100) zoomTargets().forEach(function (el) { el.style.zoom = String(zoom / 100); });
    $$('[data-zoom]').forEach(function (b) {
        b.addEventListener('click', function () {
            var step = parseInt(b.dataset.zoom, 10);
            applyZoom(step === 0 ? 100 : zoom + step);
        });
    });

    /* ───── تقوية الألوان (0 عادية · 1 قوية · 2 أقوى) — الـCSS في ghyarak.css على html[data-color-boost] ───── */
    var boost = parseInt(store('v2.boost', 0), 10) || 0;
    function applyBoost(v) {
        boost = v === 1 || v === 2 ? v : 0;
        if (boost) document.documentElement.dataset.colorBoost = boost; else delete document.documentElement.dataset.colorBoost;
        eachFrameDoc(function (el) { if (boost) el.dataset.colorBoost = boost; else delete el.dataset.colorBoost; });
        save('v2.boost', boost);
        $$('[data-boost]').forEach(function (b) { b.setAttribute('aria-pressed', String(parseInt(b.dataset.boost, 10) === boost)); });
    }
    applyBoost(boost);
    $$('[data-boost]').forEach(function (b) {
        b.addEventListener('click', function () { applyBoost(parseInt(b.dataset.boost, 10)); });
    });

    /* ───── قوائم الشريط العلوي (cmp-top من غيارك): [data-pop] > [data-pb] + (.hpop | .cmp-top__menu | .cmp-disp__pop)[hidden] ───── */
    var POP = '.hpop, .cmp-top__menu, .cmp-disp__pop';
    function popOf(g) { return g.querySelector(POP); }
    function closePops(except) {
        $$('#v2Host [data-pop]').forEach(function (g) {
            var m = popOf(g);
            if (!m || m === except || m.hidden) return;
            m.hidden = true;
            var b = g.querySelector('[data-pb]');
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    }
    $$('#v2Host [data-pop]').forEach(function (g) {
        var b = g.querySelector('[data-pb]');
        var m = popOf(g);
        if (!b || !m) return;
        function toggle() {
            var open = m.hidden;
            closePops(open ? m : null);
            m.hidden = !open;
            b.setAttribute('aria-expanded', String(open));
            if (open) {
                /* القوائم قرب حافة الشاشة تُزاح لتبقى كاملة داخل النافذة (لا تُقصّ من اليسار/اليمين) */
                m.style.translate = '';
                var r = m.getBoundingClientRect(), vw = document.documentElement.clientWidth, dx = 0;
                if (r.left < 8) dx = 8 - r.left; else if (r.right > vw - 8) dx = vw - 8 - r.right;
                if (dx) m.style.translate = Math.round(dx) + 'px 0';
                var first = m.querySelector('[data-stop2]');
                if (first) first.focus();
            }
        }
        b.addEventListener('click', function (e) { e.stopPropagation(); e.preventDefault(); toggle(); });
        b.addEventListener('keydown', function (e) {
            if (e.code === 'Space' || e.code === 'ArrowDown') { e.preventDefault(); e.stopPropagation(); if (m.hidden) toggle(); }
        });
        m.addEventListener('click', function (e) { e.stopPropagation(); });
        m.addEventListener('keydown', function (e) {
            var items = $$('[data-stop2]', m);
            var i = items.indexOf(document.activeElement);
            if (e.code === 'ArrowDown') { e.preventDefault(); if (items.length) items[(i + 1) % items.length].focus(); }
            else if (e.code === 'ArrowUp') { e.preventDefault(); if (items.length) items[(i - 1 + items.length) % items.length].focus(); }
            else if (e.code === 'Escape') { e.preventDefault(); closePops(); b.focus(); }
            e.stopPropagation();
        });
    });
    document.addEventListener('click', function () { closePops(); });

    /* طيّ الأدوات (⋯) وإخفاء الشريط (سهم أسفله) — كلاهما محفوظ */
    var host = $('#v2Host'), bar = $('#v2Bar'), fold = $('#v2Fold'), hide = $('#v2Hide');
    var foldT;
    function setFold(on, animate) {
        if (!bar || !fold) return;
        if (animate) { bar.classList.add('is-anim'); clearTimeout(foldT); foldT = setTimeout(function () { bar.classList.remove('is-anim'); }, 650); }
        bar.classList.toggle('is-folded', on);
        fold.setAttribute('aria-expanded', String(!on));
        save('v2.fold', on);
    }
    if (fold) { setFold(!!store('v2.fold', false)); fold.addEventListener('click', function (e) { e.stopPropagation(); setFold(!bar.classList.contains('is-folded'), true); }); }
    function setHide(on) {
        if (!host || !hide) return;
        host.classList.toggle('cmp-bar-off', on);
        hide.setAttribute('aria-expanded', String(!on));
        hide.title = on ? 'إظهار الشريط' : 'إخفاء الشريط';
        save('v2.barOff', on);
    }
    if (hide) { setHide(!!store('v2.barOff', false)); hide.addEventListener('click', function () { setHide(!host.classList.contains('cmp-bar-off')); }); }

    var lo = $('#v2Logout');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); var f = $('#v2LogoutForm'); if (f) f.submit(); });

    var fs = $('#v2Fullscreen');
    if (fs) fs.addEventListener('click', function () {
        if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen && document.documentElement.requestFullscreen();
    });

    /* ───── النوافذ ─────
       وضع المضيف (الأساسي، كما بغيارك): الصفحة /windows تحمل الشريط وكل نافذة = iframe خاص بها يبقى حيًا بصفحته ومرشحاته ومكان تمريره، فالتبديل فوري
       ولا يُعاد تحميل شيء. النافذة الأولى فقط تُحمَّل عند الفتح والبقية عند أول عرض. غطاء تحميل خفيف يظهر فوق النافذة ريثما تصل صفحتها.
       الوضع القديم (بدون #v2Panes، حين UI_V2_WINDOWS=false): تبويبات محفوظة بالمتصفح وكل تبديل تحميل كامل للصفحة.
       كل نافذة = {id, url, title}. القائمة محفوظة (localStorage) والنافذة النشطة لكل تبويب متصفح بـ sessionStorage. الحد الأقصى 8 نوافذ. */
    var tabsBox = $('#v2Tabs');
    var addBtn = $('#v2TabAdd');
    var panes = $('#v2Panes');
    var TKEY = 'v2.tabs.' + ws;
    var AKEY = 'v2.active.' + ws;
    var MAX_TABS = 8;
    var tabs = store(TKEY, []);
    if (!Array.isArray(tabs)) tabs = [];
    var activeId = null;
    try { activeId = sessionStorage.getItem(AKEY) || localStorage.getItem(AKEY + '.last'); } catch (e) { /* no-op */ }
    var appSuffix = (document.title.split(' — ')[1] || '').trim();

    function uid() { return 't' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6); }
    function persist() {
        save(TKEY, tabs.map(function (t) { return { id: t.id, url: t.url, title: t.title }; }));
        try { sessionStorage.setItem(AKEY, activeId || ''); localStorage.setItem(AKEY + '.last', activeId || ''); } catch (e) { /* no-op */ }
    }
    /* مسار من هذا الموقع فقط (المتصفح يقرأ «\» كـ «/» ويحذف التبويبات): نحلّله كما يفعل المتصفح ونقارن الأصل */
    function safePath(p) {
        if (typeof p !== 'string' || p.charAt(0) !== '/') return null;
        try {
            var u = new URL(p, location.origin);
            return u.origin === location.origin && u.pathname.indexOf('//') !== 0 ? u.pathname + u.search + u.hash : null;
        } catch (e) { return null; }
    }
    var homeUrl = safePath(home.replace(/^https?:\/\/[^/]+/i, '') || '/') || '/';
    function current() { return tabs.filter(function (x) { return x.id === activeId; })[0] || null; }

    var cover = $('#v2Cover'), coverText = $('#v2CoverText');
    function drawCover() {
        var t = current();
        if (!cover) return;
        cover.classList.toggle('is-on', !!(t && t.loading));
        if (t && t.loading && coverText) coverText.textContent = 'جارٍ فتح «' + t.title + '»…';
    }
    function loaded(t) { clearInterval(t.watch); t.loading = false; drawCover(); }
    function loading(t) {
        clearInterval(t.watch);
        t.loading = true;
        var began = Date.now();
        t.watch = setInterval(function () {
            try {
                var d = t.frame && t.frame.contentDocument;
                /* الصفحة وصلت (DOM جاهز) — نكشفها قبل انتظار الصور والخطوط. الوثيقة القديمة موسومة data-v2-old فلا تُحسب */
                if (d && d.URL !== 'about:blank' && d.readyState !== 'loading' && d.body && !d.documentElement.dataset.v2Old) { loaded(t); return; }
            } catch (e) { /* لم تصل بعد */ }
            if (Date.now() - began > 20000) loaded(t);
        }, 60);
        drawCover();
    }

    function frameDocTitle(d) { return (d.title || '').split(' — ')[0].trim(); }
    function onFrameLoad(t) {
        try {
            var w = t.frame.contentWindow;
            var u = w.location.pathname + w.location.search;
            if (u !== 'about:blank') t.url = u;
            var title = frameDocTitle(w.document);
            if (title) t.title = title;
        } catch (e) { /* صفحة من أصل آخر لا تُعرض داخل نافذة */ }
        loaded(t);
        renderTabs();
        persist();
        if (t.id === activeId) setDocTitle(t);
    }
    function setDocTitle(t) { document.title = t.title + (appSuffix ? ' — ' + appSuffix : ''); }
    function ensureFrame(t) {
        if (t.frame) return;
        var f = document.createElement('iframe');
        f.className = 'v2-frame';
        f.title = t.title;
        f.src = t.url;
        f.addEventListener('load', function () { onFrameLoad(t); });
        panes.appendChild(f);
        t.frame = f;
        loading(t);
    }
    function activateTab(t) {
        activeId = t.id;
        ensureFrame(t);
        tabs.forEach(function (x) { if (x.frame) x.frame.hidden = x !== t; });
        drawCover();
        renderTabs();
        persist();
        setDocTitle(t);
        var fw = t.frame && t.frame.contentWindow;
        try { if (fw && !t.loading) fw.focus(); } catch (e) { /* no-op */ }
    }
    /* Enter في المضيف دون عنصر مركَّز (الإطار لم يأخذ التركيز بعد): أعطِ التركيز للنافذة المعروضة ووجّهه لأول حقل/زر فيها */
    window.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.isComposing || e.altKey || e.metaKey || e.ctrlKey || e.defaultPrevented) return;
        if (e.target !== document.body && e.target !== document.documentElement) return;
        if (document.querySelector('dialog[open], [role=dialog]:not([hidden])')) return;
        var t = current(), fw = t && t.frame && !t.frame.hidden && !t.loading && t.frame.contentWindow;
        if (!fw) return;
        try { fw.focus(); if (fw.GkNav && fw.GkNav.focusFirst && fw.GkNav.focusFirst(e.shiftKey)) { e.preventDefault(); e.stopPropagation(); } } catch (err) { /* صفحة من أصل آخر */ }
    }, true);
    /* تنقّل داخل النافذة المعروضة (رابط بالشريط/لوحة البحث/Alt+…): الإطار نفسه يتغيّر، والنوافذ الأخرى لا تتأثر */
    function goActive(url) {
        var t = current();
        if (!t) return;
        ensureFrame(t);
        t.frame.hidden = false;
        try { t.frame.contentDocument.documentElement.dataset.v2Old = '1'; } catch (e) { /* لم يُحمَّل شيء بعد */ }
        t.frame.src = url;
        loading(t);
    }

    function bootHost() {
        tabs = tabs.map(function (x) { var u = safePath(x && x.url); return u ? { id: String(x.id || uid()), url: u, title: String(x.title || 'لوحة التحكم'), frame: null } : null; })
            .filter(Boolean).slice(0, MAX_TABS);
        var open = safePath(new URLSearchParams(location.search).get('open'));
        if (!tabs.length) tabs.push({ id: uid(), url: open || homeUrl, title: 'لوحة التحكم', frame: null });
        var start = current() || tabs[0];
        /* صفحة فُتحت وحدها ثم سُلّمت للمضيف: تُفتح بنافذتها إن كانت مفتوحة، وإلا بنافذة جديدة (أو مكان الحالية عند بلوغ الحد) */
        if (open) {
            var same = tabs.filter(function (x) { return x.url === open; })[0];
            if (same) start = same;
            else if (tabs.length < MAX_TABS) { start = { id: uid(), url: open, title: 'جارٍ التحميل', frame: null }; tabs.push(start); }
            else { start.url = open; start.title = 'جارٍ التحميل'; }
            try { history.replaceState(null, '', location.pathname); } catch (e) { /* no-op */ }
        }
        activateTab(start);
    }

    function renderTabs() {
        if (!tabsBox) return;
        $$('.cmp-win__tab', tabsBox).forEach(function (n) { n.remove(); });
        tabs.forEach(function (t) {
            var d = document.createElement('div');
            d.className = 'cmp-win__tab' + (t.id === activeId ? ' is-on' : '');
            d.style.setProperty('--h', '#155eef');
            d.dataset.id = t.id;
            d.tabIndex = 0;
            d.title = t.title;
            d.setAttribute('role', 'tab');
            d.setAttribute('aria-selected', String(t.id === activeId));
            d.innerHTML = '<span class="cmp-win__dot"></span><span class="cmp-win__name"></span>' +
                '<button type="button" class="cmp-win__x" aria-label="إغلاق النافذة"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>';
            d.querySelector('.cmp-win__name').textContent = t.title;
            function go(e) {
                if (e.target.closest('.cmp-win__x')) { e.preventDefault(); e.stopPropagation(); closeTab(t.id); return; }
                if (t.id === activeId) return;
                if (panes) { activateTab(t); return; }
                activeId = t.id; persist();
                window.V2.navigate(t.url);
            }
            d.addEventListener('click', go);
            d.addEventListener('keydown', function (e) { if (e.code === 'Enter' || e.code === 'Space') { e.preventDefault(); go(e); } });
            tabsBox.insertBefore(d, addBtn);
        });
        tabsBox.classList.toggle('is-single', tabs.length < 2);
        if (addBtn) addBtn.disabled = tabs.length >= MAX_TABS;
        var on = $('.cmp-win__tab.is-on', tabsBox);
        if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    function closeTab(id) {
        if (tabs.length < 2) { toast('لا يمكن إغلاق آخر نافذة'); return; }
        var i = tabs.findIndex(function (x) { return x.id === id; });
        if (i < 0) return;
        var wasActive = id === activeId;
        var gone = tabs.splice(i, 1)[0];
        if (gone.frame) { clearInterval(gone.watch); gone.frame.remove(); }
        if (wasActive) {
            var next = tabs[Math.min(i, tabs.length - 1)];
            if (panes) { activateTab(next); return; }
            activeId = next.id;
            persist();
            window.V2.navigate(next.url);
            return;
        }
        persist();
        renderTabs();
    }

    function newTab() {
        if (tabs.length >= MAX_TABS) { toast('الحد الأقصى ' + MAX_TABS + ' نوافذ — أغلق نافذة أولًا'); return; }
        var t = { id: uid(), url: homeUrl, title: 'لوحة التحكم', frame: null };
        tabs.push(t);
        if (panes) { activateTab(t); return; }
        activeId = t.id;
        persist();
        window.V2.navigate(home);
    }
    if (addBtn) addBtn.addEventListener('click', function (e) { e.preventDefault(); newTab(); });
    window.V2.newTab = newTab;

    if (panes) {
        window.V2.navigate = goActive;
        window.V2.isHost = true;
        /* روابط الشريط (الشعار/التنبيهات/الإعدادات/ما الجديد…) تفتح بالنافذة المعروضة؛ الخروج وتبديل الشركة/الواجهة تبقى بالصفحة الكاملة */
        if (host) host.addEventListener('click', function (e) {
            var a = e.target.closest && e.target.closest('a[href]');
            if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (a.target && a.target !== '_self')) return;
            var u = new URL(a.href, location.href);
            if (u.origin !== location.origin || /^\/(logout|workspaces|ui)(\/|$)/.test(u.pathname)) return;
            e.preventDefault();
            goActive(u.pathname + u.search);
        });
        /* النقر داخل صفحة نافذة لا يصل للمضيف فتبقى قوائم الشريط مفتوحة: عند انتقال التركيز لإطار نغلقها كنقرة خارجية */
        window.addEventListener('blur', function () {
            setTimeout(function () { if (document.activeElement && document.activeElement.tagName === 'IFRAME') { closePops(); closePal(); } }, 0);
        });
        /* Ctrl+P والتركيز بالمضيف: تُطبع صفحة النافذة لا الغلاف كله */
        window.addEventListener('keydown', function (e) {
            if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey || e.code !== 'KeyP' || e.defaultPrevented) return;
            var t = current(), w = t && t.frame && t.frame.contentWindow;
            if (!w) return;
            e.preventDefault();
            try { w.focus(); w.print(); } catch (err) { /* الصفحة ما زالت تُحمَّل */ }
        });
        bootHost();
    } else {
        (function bootTabs() {
            if (!tabsBox) return;
            var url = currentUrl();
            var t = tabs.filter(function (x) { return x.id === activeId; })[0];
            if (!t) t = tabs.filter(function (x) { return x.url === url; })[0];
            if (!t) {
                t = { id: uid(), url: url, title: cleanTitle() };
                tabs.push(t);
                while (tabs.length > MAX_TABS) {
                    var drop = tabs.filter(function (x) { return x !== t; })[0];
                    tabs.splice(tabs.indexOf(drop), 1);
                }
            }
            t.url = url;
            t.title = cleanTitle();
            activeId = t.id;
            persist();
            renderTabs();
        })();
    }

    /* ───── المفضلة (نجمة بالصفحة + قائمة بلوحة التحكم) ───── */
    var FKEY = 'v2.fav.' + ws;
    function favs() { var f = store(FKEY, []); return Array.isArray(f) ? f : []; }
    window.V2.favs = favs;
    var favBtn = $('#v2FavBtn');
    function paintFav() {
        if (!favBtn) return;
        var on = favs().some(function (f) { return f.url === currentUrl(); });
        favBtn.textContent = (on ? '★' : '☆') + ' المفضلة';
        favBtn.setAttribute('aria-pressed', String(on));
        favBtn.title = on ? 'إزالة هذه الصفحة من المفضلة' : 'إضافة هذه الصفحة إلى المفضلة';
    }
    if (favBtn) {
        favBtn.addEventListener('click', function () {
            var list = favs();
            var i = list.findIndex(function (f) { return f.url === currentUrl(); });
            if (i >= 0) { list.splice(i, 1); toast('أُزيلت من المفضلة'); }
            else { list.push({ url: currentUrl(), title: cleanTitle() }); toast('أُضيفت إلى المفضلة'); }
            save(FKEY, list);
            paintFav();
        });
        paintFav();
    }

    /* ───── البحث الشامل Ctrl+Shift+F (cmp-jump من غيارك) ───── */
    var scrim = $('#v2Jump');
    var qInput = $('#v2Q');
    var resBox = $('#v2Res');
    var tabsEl = $('#v2JT');
    var items = [];
    try { items = JSON.parse(($('#v2PaletteData') || {}).textContent || '[]'); } catch (e) { items = []; }
    var TABS = ['الكل', 'صفحات'];
    var tab = 'الكل';
    var shown = [];
    var sel = 0;
    var lastFocus = null;
    var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };

    function norm(s) {
        return String(s).toLowerCase().replace(/[\u064B-\u065F\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
    }
    function paint() {
        var q = norm(qInput.value.trim());
        shown = tab === 'الكل' || tab === 'صفحات' ? items.filter(function (p) { return !q || norm(p.label + ' ' + p.group).indexOf(q) !== -1; }).slice(0, 40) : [];
        if (qInput.value.trim() && tab === 'الكل') shown.push({ quick: true, label: 'بحث عن «' + qInput.value.trim() + '» في القطع والعملاء والفواتير', group: '/' });
        if (sel >= shown.length) sel = 0;
        tabsEl.innerHTML = TABS.map(function (t) { return '<button type="button" role="tab" class="cmp-jump__tab ease' + (t === tab ? ' is-on' : '') + '" data-t="' + t + '" aria-selected="' + (t === tab) + '">' + t + '</button>'; }).join('');
        var h = '', open = false;
        shown.forEach(function (p, i) {
            var g = p.quick ? 'بحث' : 'صفحات';
            if (!i || (shown[i - 1].quick ? 'بحث' : 'صفحات') !== g) { if (open) h += '</div>'; h += '<div class="cmp-jump__section" role="group"><p class="cmp-jump__head"><span>' + g + '</span></p>'; open = true; }
            h += '<div class="cmp-jump__item' + (i === sel ? ' is-on' : '') + '" role="option" aria-selected="' + (i === sel) + '" style="--c:#155eef" data-i="' + i + '"><a class="cmp-jump__main" tabindex="-1" href="' + (p.url ? esc(p.url) : '#') + '"><span class="cmp-jump__ic"><svg class="cmp-jump__ico" viewBox="0 0 24 24" width="14" height="14" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span><span class="cmp-jump__txt"><span class="cmp-jump__title">' + esc(p.label) + '</span><small>' + esc(p.group) + '</small></span></a></div>';
        });
        if (open) h += '</div>';
        resBox.innerHTML = h || '<p class="cmp-jump__state">لا نتائج</p>';
        var on = $('.is-on', resBox);
        if (on && on.scrollIntoView) on.scrollIntoView({ block: 'nearest' });
    }
    function activate(p) {
        if (!p) return;
        if (p.quick) openQuick(); else window.V2.navigate(p.url);
    }
    function openQuick() {
        var text = qInput.value.trim();
        closePal();
        var btn = $('#v2OpenQuick');
        if (btn) btn.click();
        setTimeout(function () {
            var input = $('#quickItemSearchInput');
            if (input && text) { input.value = text; input.dispatchEvent(new Event('input', { bubbles: true })); }
        }, 60);
    }
    function openPal() {
        if (!scrim) return;
        closePops();
        lastFocus = document.activeElement;
        scrim.hidden = false;
        qInput.value = '';
        tab = 'الكل';
        sel = 0;
        paint();
        qInput.focus();
    }
    function closePal() {
        if (!scrim || scrim.hidden) return false;
        scrim.hidden = true;
        if (lastFocus && lastFocus.focus) lastFocus.focus();
        return true;
    }
    function palOpen() { return !!scrim && !scrim.hidden; }
    window.V2.palOpen = palOpen;
    window.V2.openPalette = openPal;

    if (scrim) {
        var srch = $('#v2Search');
        if (srch) srch.addEventListener('click', openPal);
        qInput.addEventListener('input', function () { sel = 0; paint(); });
        scrim.addEventListener('mousedown', function (e) { if (e.target.classList.contains('cmp-jump__scrim')) closePal(); });
        scrim.addEventListener('click', function (e) {
            var tb = e.target.closest('.cmp-jump__tab');
            if (tb) { tab = tb.dataset.t; sel = 0; paint(); qInput.focus(); return; }
            var it = e.target.closest('.cmp-jump__item');
            if (it) { e.preventDefault(); activate(shown[+it.dataset.i]); }
        });
        qInput.addEventListener('keydown', function (e) {
            if (e.code === 'ArrowDown') { e.preventDefault(); if (shown.length) { sel = (sel + 1) % shown.length; paint(); } }
            else if (e.code === 'ArrowUp') { e.preventDefault(); if (shown.length) { sel = (sel - 1 + shown.length) % shown.length; paint(); } }
            else if ((e.code === 'ArrowLeft' || e.code === 'ArrowRight') && !qInput.value) { e.preventDefault(); var i = TABS.indexOf(tab) + (e.code === 'ArrowLeft' ? 1 : -1); tab = TABS[(i + TABS.length) % TABS.length]; sel = 0; paint(); }
            else if (e.code === 'Enter' || e.code === 'NumpadEnter') { e.preventDefault(); activate(shown[sel]); }
            e.stopPropagation();
        });
    }

    /* مفاتيح عامة (مرحلة capture حتى تعمل حتى داخل الحقول) */
    /* صفحة نافذة داخل iframe: الشريط والبحث وإنشاء النوافذ عند المضيف، فنمرّر إليه مفاتيحها */
    var parentV2 = null;
    try { if (window.top !== window && window.parent.V2 && window.parent.V2.isHost) parentV2 = window.parent.V2; } catch (e) { parentV2 = null; }
    document.addEventListener('keydown', function (e) {
        if (parentV2) {
            if ((e.ctrlKey || e.metaKey) && e.shiftKey && !e.altKey && e.code === 'KeyF') { e.preventDefault(); e.stopPropagation(); parentV2.openPalette(); return; }
            if (e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.code === 'KeyT') { e.preventDefault(); parentV2.newTab(); return; }
        }
        if ((e.ctrlKey || e.metaKey) && e.shiftKey && !e.altKey && e.code === 'KeyF') {
            e.preventDefault(); e.stopPropagation();
            if (palOpen()) closePal(); else openPal();
            return;
        }
        if (e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.code === 'KeyT') {
            e.preventDefault(); newTab(); return;
        }
        if (e.code === 'Escape') {
            if (closePal()) { e.preventDefault(); return; }
            closePops();
        }
    }, true);
})();

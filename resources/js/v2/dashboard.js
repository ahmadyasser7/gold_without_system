/**
 * تنقّل لوحة التحكم V2 بالكيبورد (يُحمَّل فقط مع v2/dashboard.blade.php):
 *   Enter = التالي (Shift+Enter = السابق) ولا يفتح شيئًا · Ctrl+Enter = فتح العنصر · الأسهم حسب الموضع على الشاشة
 *   Alt+1..6 = ناقل الحركة. يعمل فقط والتركيز على عنصر من اللوحة أو على الصفحة نفسها — لا يلتقط أي حقل إدخال.
 */
(function () {
    'use strict';
    var V = window.V2 || {};
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var $ = function (s, r) { return (r || document).querySelector(s); };

    /* المفضلة (p56u-fav من غيارك) */
    var favBox = $('#v2Favs');
    function paintFavs() {
        if (!favBox || !V.favs) return;
        var list = V.favs();
        if (!list.length) return;
        var add = favBox.querySelector('.p56u-fav--add');
        favBox.textContent = '';
        list.forEach(function (f) {
            var a = document.createElement('a'); a.className = 'p56u-fav'; a.href = f.url; a.setAttribute('data-stop', '');
            var ic = document.createElement('span'); ic.className = 'p56u-fav__ico'; ic.setAttribute('aria-hidden', 'true');
            ic.innerHTML = '<svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="1.8"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"></path></svg>';
            var t = document.createElement('span'), b = document.createElement('b'); b.textContent = f.title || f.url; t.appendChild(b);
            a.appendChild(ic); a.appendChild(t); favBox.appendChild(a);
        });
        if (add) favBox.appendChild(add);
    }
    paintFavs();

    function stops() {
        var head = [$('#v2Search')].concat($$('#v2Host [data-pb]'));
        return head.concat($$('[data-stop]')).filter(function (s) { return s && s.offsetParent !== null; });
    }
    function stopOf(el) {
        return stops().filter(function (s) { return s === el || s.contains(el); })[0] || null;
    }
    function nearest(el, dir) {
        var me = stopOf(el);
        if (!me) return null;
        var r = me.getBoundingClientRect(), cx = (r.left + r.right) / 2, cy = (r.top + r.bottom) / 2, best = null, bd = 1e9;
        stops().forEach(function (s) {
            if (s === me) return;
            var b = s.getBoundingClientRect(), dx = (b.left + b.right) / 2 - cx, dy = (b.top + b.bottom) / 2 - cy;
            var same = Math.abs(dy) < Math.max(14, (r.bottom - r.top) / 2);
            var ok = dir === 'right' ? same && dx > 4 : dir === 'left' ? same && dx < -4 : dir === 'down' ? dy > 14 && !same : dy < -14 && !same;
            if (!ok) return;
            var d = (dir === 'left' || dir === 'right') ? Math.abs(dx) : Math.abs(dy) * 4 + Math.abs(dx);
            if (d < bd) { bd = d; best = s; }
        });
        return best;
    }
    function openStop(s) {
        if (!s) return;
        if (s.dataset.href) { (V.navigate || function (u) { location.href = u; })(s.dataset.href); return; }
        s.click();
    }

    // بطاقة القسم: نقرة على الخلفية تفتح القسم (الروابط داخلها تعمل بنفسها)
    $$('.cmp-g__sc').forEach(function (c) {
        c.addEventListener('click', function (e) {
            if (e.target.closest('a')) return;
            openStop(c);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.defaultPrevented || e.isComposing) return;
        if (V.palOpen && V.palOpen()) return;
        if ($('dialog[open]')) return;
        var t = e.target;
        var onBody = t === document.body || t === document.documentElement;
        var cur = stopOf(t);
        if (!onBody && !cur) return; // تركيز داخل حقل/قائمة/عنصر آخر: لا نتدخل

        if (e.altKey && !e.ctrlKey && !e.metaKey && /^Digit[1-9]$/.test(e.code)) {
            var p = $('[data-alt="' + e.code.slice(5) + '"]');
            if (p) { e.preventDefault(); (V.navigate || function (u) { location.href = u; })(p.href); }
            return;
        }
        if ((e.ctrlKey || e.metaKey) && e.code === 'Enter') {
            e.preventDefault(); openStop(cur); return;
        }
        if (e.ctrlKey || e.altKey || e.metaKey) return;
        var list = stops();
        if (e.code === 'Enter' || e.code === 'NumpadEnter') {
            e.preventDefault();
            if (!list.length) return;
            var i = list.indexOf(cur);
            var n = i < 0 ? (e.shiftKey ? list.length - 1 : 0) : (i + (e.shiftKey ? -1 : 1) + list.length) % list.length;
            list[n].focus();
            return;
        }
        var dir = { ArrowRight: 'right', ArrowLeft: 'left', ArrowDown: 'down', ArrowUp: 'up' }[e.code];
        if (dir) {
            e.preventDefault();
            if (!cur) { if (list.length) list[0].focus(); return; }
            var nx = nearest(t, dir);
            if (nx) nx.focus();
        }
    });
})();

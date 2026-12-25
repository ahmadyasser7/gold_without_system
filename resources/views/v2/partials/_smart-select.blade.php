{{-- V2 · الحقل الذكي: كل select (وأزرار ui-sel) يفتح قائمة موحّدة فيها بحث وفلترة بدل القائمة الأصلية للمتصفح.
     الـselect الأصلي يبقى مصدر الحقيقة (القيمة/الأحداث/الإرسال/التنقل) والمظهر كما هو؛ نعترض فقط الفتح (ضغط الفأرة، F4، Space، Alt+↓، زر ui-sel) ونُطلق input+change عند الاختيار.
     البحث يظهر عند أكثر من 6 خيارات (يتجاهل التشكيل والهمزات). استثناء: data-native أو multiple أو size>1 أو قوائم التقويم (data-dp). ↑↓ تتنقل، Enter يختار، Esc يغلق القائمة فقط. --}}
<style>
.gk-ss{position:fixed;z-index:100000;background:#fff;border:1px solid #9fb0cf;border-radius:6px;box-shadow:0 10px 28px rgba(20,32,60,.22);display:flex;flex-direction:column;min-width:200px;max-width:min(520px,94vw);direction:rtl;font:inherit;font-size:13px;color:#16233b;outline:0}
.gk-ss__q{margin:6px;height:28px;box-sizing:border-box;border:1px solid #8f9aab;border-radius:4px;padding:0 8px;font:inherit;font-size:13px;outline:0;direction:rtl}
.gk-ss__q:focus{border-color:#155eef;box-shadow:0 0 0 2px #c9d6ee}
.gk-ss__l{overflow:auto;padding:3px 0;max-height:300px;overscroll-behavior:contain}
.gk-ss__o{padding:5px 12px;cursor:pointer;line-height:1.5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gk-ss__o.on{background:#e8f0ff}.gk-ss__o.cur{font-weight:700;color:#155eef}.gk-ss__o.dis{color:#9aa5b8;cursor:not-allowed}
.gk-ss__g{padding:4px 12px;font-size:11.5px;font-weight:700;color:#6b7893;background:#f3f5f9}
.gk-ss__e{padding:10px 12px;color:#6b7893;text-align:center}
</style>
<script>
(function () {
  var pop = null, st = null;
  var norm = function (s) { return String(s || '').replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }).replace(/[\u064B-\u065F\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase(); };
  var eligible = function (s) { return s && s.tagName === 'SELECT' && !s.multiple && !(s.size > 1) && !s.disabled && !s.hasAttribute('data-native') && !s.hasAttribute('data-dp'); };
  function close(refocus) { if (!pop) return; var a = st && st.anchor; pop.remove(); pop = null; st = null; if (refocus && a && a.focus) a.focus(); }
  function place() {
    if (!pop || !st) return; var r = st.anchor.getBoundingClientRect(), w = Math.max(r.width, 220); pop.style.width = w + 'px';
    var h = pop.offsetHeight, left = Math.max(8, Math.min(r.right - w, innerWidth - w - 8)), top = r.bottom + 2;
    if (top + h > innerHeight - 8 && r.top - h - 2 >= 8) top = r.top - h - 2; else if (top + h > innerHeight - 8) top = Math.max(8, innerHeight - h - 8);
    pop.style.left = Math.round(left) + 'px'; pop.style.top = Math.round(top) + 'px';
  }
  function choose(o) {
    if (!o || o.disabled) return; var sel = st.sel, changed = sel.selectedIndex !== o.index; sel.selectedIndex = o.index;
    close(true); if (changed) { sel.dispatchEvent(new Event('input', { bubbles: true })); sel.dispatchEvent(new Event('change', { bubbles: true })); }
  }
  function render() {
    var q = norm(st.q.value).split(/\s+/).filter(Boolean), html = '', n = 0, grp = null; st.items = [];
    [].forEach.call(st.sel.children, function (ch) {
      var opts = ch.tagName === 'OPTGROUP' ? [].slice.call(ch.children) : [ch], head = ch.tagName === 'OPTGROUP' ? ch.label : null, rows = '';
      opts.forEach(function (o) {
        if (o.tagName !== 'OPTION' || o.hidden) return; var t = o.textContent.trim(), nt = norm(t);
        if (q.length && !q.every(function (w) { return nt.indexOf(w) > -1; })) return;
        st.items.push(o); rows += '<div class="gk-ss__o' + (o.index === st.sel.selectedIndex ? ' cur' : '') + (o.disabled ? ' dis' : '') + '" role="option" data-i="' + (st.items.length - 1) + '">' + (t === '' ? '&nbsp;' : t.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; })) + '</div>';
      });
      if (rows) html += (head ? '<div class="gk-ss__g">' + head.replace(/[&<>]/g, '') + '</div>' : '') + rows;
    });
    st.list.innerHTML = html || '<div class="gk-ss__e">لا توجد نتائج</div>';
    var cur = st.items.findIndex(function (o) { return o.index === st.sel.selectedIndex; });
    st.act = st.q.value ? 0 : (cur > -1 ? cur : 0); mark(true); place();
  }
  function mark(scroll) {
    [].forEach.call(st.list.querySelectorAll('.gk-ss__o'), function (el) { var on = +el.dataset.i === st.act; el.classList.toggle('on', on); if (on && scroll) el.scrollIntoView({ block: 'nearest' }); });
  }
  function open(sel, anchor) {
    if (!eligible(sel)) return; close(); var many = sel.options.length > 6;
    pop = document.createElement('div'); pop.className = 'gk-ss'; pop.tabIndex = -1; pop.setAttribute('role', 'listbox');
    pop.innerHTML = (many ? '<input class="gk-ss__q" type="text" placeholder="ابحث…" autocomplete="off" aria-label="بحث">' : '') + '<div class="gk-ss__l"></div>';
    document.body.appendChild(pop);
    st = { sel: sel, anchor: anchor || sel, q: pop.querySelector('.gk-ss__q') || { value: '' }, list: pop.querySelector('.gk-ss__l'), items: [], act: 0 };
    render(); (pop.querySelector('.gk-ss__q') || pop).focus(); if (st.q.addEventListener) st.q.addEventListener('input', render);
    pop.addEventListener('mousedown', function (e) { if (!e.target.closest('.gk-ss__q')) e.preventDefault(); });
    pop.addEventListener('click', function (e) { var o = e.target.closest('.gk-ss__o'); if (o) choose(st.items[+o.dataset.i]); });
    pop.addEventListener('mousemove', function (e) { var o = e.target.closest('.gk-ss__o'); if (o && +o.dataset.i !== st.act) { st.act = +o.dataset.i; mark(false); } });
  }
  document.addEventListener('mousedown', function (e) {
    var t = e.target; if (pop && st.anchor === t && eligible(t)) { e.preventDefault(); e.stopPropagation(); close(true); return; }
    if (pop && !pop.contains(t)) close(false);
    if (e.button !== 0 || !(t instanceof HTMLElement)) return;
    if (eligible(t)) { e.preventDefault(); e.stopPropagation(); t.focus(); open(t, t); }
  }, true);
  document.addEventListener('click', function (e) {
    var b = e.target instanceof HTMLElement && e.target.closest('[data-sel-btn]'); if (!b || b.disabled) return;
    var sel = document.getElementById(b.dataset.for); if (!eligible(sel)) return;
    e.preventDefault(); e.stopImmediatePropagation(); if (pop && st.anchor === b) { close(true); return; } open(sel, b);
  }, true);
  document.addEventListener('keydown', function (e) {
    if (pop) {
      var k = e.key; if (!pop.contains(e.target) && e.target !== st.anchor) { close(false); return; }
      if (k === 'Tab') { close(false); return; }
      e.stopPropagation();
      if (k === 'Escape') { e.preventDefault(); close(true); }
      else if (k === 'ArrowDown') { e.preventDefault(); if (st.items.length) { st.act = (st.act + 1) % st.items.length; mark(true); } }
      else if (k === 'ArrowUp') { e.preventDefault(); if (st.items.length) { st.act = (st.act - 1 + st.items.length) % st.items.length; mark(true); } }
      else if (k === 'Home' && !st.q.value) { e.preventDefault(); st.act = 0; mark(true); }
      else if (k === 'End' && !st.q.value) { e.preventDefault(); st.act = Math.max(0, st.items.length - 1); mark(true); }
      else if (k === 'Enter') { e.preventDefault(); choose(st.items[st.act]); }
      else if (k.length === 1 && !st.q.addEventListener) { e.preventDefault(); } /* بلا بحث: تجاهل الكتابة */
      return;
    }
    var t = e.target; if (!eligible(t) || e.ctrlKey || e.metaKey) return;
    if (e.key === 'F4' || (e.altKey && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) || e.key === ' ') { e.preventDefault(); e.stopPropagation(); open(t, t); }
  }, true);
  window.addEventListener('resize', function () { close(false); });
  document.addEventListener('scroll', function (e) { if (pop && !pop.contains(e.target)) close(false); }, true);
})();
</script>

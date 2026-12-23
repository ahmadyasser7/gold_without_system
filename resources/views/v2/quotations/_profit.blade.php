{{-- لوحة «ربح سند الأمانة» (Ctrl+Q) — مشتركة بين العرض والإنشاء والتعديل. الربح = صافي البيع قبل الضريبة − تكلفة القطعة
     (نفس تقرير المبيعات والأرباح). العرض: يجلب من الخادم (quotations.profit)؛ الإنشاء/التعديل: يحسب من الأسطر الحالية بنفس المعادلة.
     الصفحة تضبط QtProfit.provider = function () { return Promise<{rows,totals,released?}> } ثم Ctrl+Q/الزر يفتحان اللوحة. --}}
<style>
.qp-dlg{position:fixed;inset:0;z-index:85;background:rgba(15,23,42,.35);display:flex;align-items:center;justify-content:center}
.qp-dlg[hidden]{display:none!important}
.qp-box{width:760px;max-width:95vw;max-height:88vh;display:flex;flex-direction:column;background:#fff;border-radius:6px;padding:12px 14px;gap:8px;outline:none}
.qp-head{display:flex;align-items:center;gap:8px}.qp-head b{font-size:14px}.qp-sp{flex:1}
.qp-wrap{overflow:auto;border:1px solid var(--c-line,#d9dee7);border-radius:4px}
.qp-tbl{width:100%;border-collapse:collapse;font-size:12px}
.qp-tbl th{background:#f4f6f9;font-weight:600;text-align:start;padding:5px 8px;position:sticky;top:0;white-space:nowrap}
.qp-tbl td{padding:4px 8px;border-top:1px solid #e4e7ec}
.qp-tbl .n{text-align:end;font-variant-numeric:tabular-nums}
.qp-neg{color:#c0392b}.qp-pos{color:#087a55}
.qp-tbl tfoot td{font-weight:700;background:#f4f6f9;border-top:2px solid #c3c9d3}
.qp-kpis{display:flex;gap:8px;flex-wrap:wrap}
.qp-kpi{flex:1 1 120px;border:1px solid #d9dee7;border-radius:4px;padding:6px 10px}
.qp-kpi span{display:block;font-size:11px;color:#667085}.qp-kpi b{font-size:15px}
.qp-note{margin:0;font-size:11px;color:#667085}
</style>
<div id="qpDlg" class="qp-dlg" role="dialog" aria-modal="true" aria-labelledby="qpTitle" hidden>
    <div class="qp-box ui-card" id="qpBox" tabindex="-1">
        <div class="qp-head"><b id="qpTitle">ربح السند</b><span class="qp-sp"></span><button type="button" class="ui-btn ui-btn--plain ui-btn--sm" id="qpClose">إغلاق <kbd class="p3-kbd" dir="ltr">Esc</kbd></button></div>
        <div class="qp-kpis" id="qpKpis"></div>
        <div class="qp-wrap"><table class="qp-tbl"><thead><tr><th>كود القطعة</th><th>القطعة</th><th class="n">سعر البيع</th><th class="n">التكلفة</th><th class="n">صافي البيع (قبل الضريبة)</th><th class="n">الربح</th><th class="n">الهامش</th></tr></thead><tbody id="qpRows"></tbody><tfoot id="qpFoot"></tfoot></table></div>
        <p class="qp-note" id="qpNote"></p>
    </div>
</div>
<script>
window.QtProfit = (function () {
  var dlg = document.getElementById('qpDlg'), box = document.getElementById('qpBox'), last = null, busy = false;
  var API = { provider: null, isOpen: function () { return !dlg.hidden; } };
  var r2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
  var f = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var cls = function (n) { return n < 0 ? 'qp-neg' : 'qp-pos'; };

  /* نفس QuotationProfit::compute بالخادم (للمعاينة قبل الحفظ). lines: [{code,name,pr,cost,cond}] */
  API.compute = function (lines, mode) {
    var rows = [], t = { count: 0, price: 0, cost: 0, net: 0, tax: 0, profit: 0 };
    lines.forEach(function (l) {
      var price = r2(+l.pr || 0), cost = r2(+l.cost || 0), base = l.cond === 'used' ? Math.max(0, price - cost) : price, tax = 0, net = price;
      if (mode === 'inclusive') { tax = r2(base - r2(base / 1.15)); net = r2(price - tax); } else if (mode === 'exclusive') { tax = r2(base * 0.15); }
      var profit = r2(net - cost);
      rows.push({ code: l.code, name: l.name, price: price, cost: cost, net: net, tax: tax, profit: profit, margin: net > 0 ? Math.round(profit / net * 1000) / 10 : 0 });
      t.count++; t.price += price; t.cost += cost; t.net += net; t.tax += tax; t.profit += profit;
    });
    ['price', 'cost', 'net', 'tax', 'profit'].forEach(function (k) { t[k] = r2(t[k]); });
    t.margin = t.net > 0 ? Math.round(t.profit / t.net * 1000) / 10 : 0;
    return { rows: rows, totals: t };
  };

  function paint(d) {
    var t = d.totals;
    document.getElementById('qpKpis').innerHTML =
      '<div class="qp-kpi"><span>صافي البيع (قبل الضريبة)</span><b class="mono">' + f(t.net) + '</b></div>' +
      '<div class="qp-kpi"><span>إجمالي التكلفة</span><b class="mono">' + f(t.cost) + '</b></div>' +
      '<div class="qp-kpi"><span>الربح</span><b class="mono ' + cls(t.profit) + '">' + f(t.profit) + '</b></div>' +
      '<div class="qp-kpi"><span>الهامش</span><b class="mono ' + cls(t.profit) + '">' + t.margin + '%</b></div>';
    document.getElementById('qpRows').innerHTML = d.rows.length ? d.rows.map(function (r) {
      return '<tr><td class="mono">' + esc(r.code) + '</td><td>' + esc(r.name || '') + '</td><td class="n mono">' + f(r.price) + '</td><td class="n mono">' + f(r.cost) + '</td><td class="n mono">' + f(r.net) + '</td><td class="n mono ' + cls(r.profit) + '">' + f(r.profit) + '</td><td class="n mono ' + cls(r.profit) + '">' + r.margin + '%</td></tr>';
    }).join('') : '<tr><td colspan="7" style="color:#667085">لا قطع نشطة في السند.</td></tr>';
    document.getElementById('qpFoot').innerHTML = '<tr><td colspan="2">الإجمالي (' + t.count + ' قطعة)</td><td class="n mono">' + f(t.price) + '</td><td class="n mono">' + f(t.cost) + '</td><td class="n mono">' + f(t.net) + '</td><td class="n mono ' + cls(t.profit) + '">' + f(t.profit) + '</td><td class="n mono ' + cls(t.profit) + '">' + t.margin + '%</td></tr>';
    document.getElementById('qpNote').textContent = 'الربح = صافي البيع قبل الضريبة − تكلفة القطعة (القطعة المستعملة تُحسب ضريبتها على الهامش فقط).' + (d.released ? ' استُبعدت ' + d.released + ' قطعة محرَّرة بمرتجع.' : '');
  }
  API.close = function () { if (dlg.hidden) return; dlg.hidden = true; if (last && last.focus) try { last.focus(); } catch (e) {} };
  API.open = function () {
    if (!API.provider || busy) return;
    busy = true; last = document.activeElement;
    Promise.resolve(API.provider()).then(function (d) { paint(d); dlg.hidden = false; box.focus(); })
      .catch(function (m) { if (window.GkUi && GkUi.toast) GkUi.toast(typeof m === 'string' ? m : 'تعذّر تحميل ربح السند'); })
      .then(function () { busy = false; });
  };
  API.toggle = function () { API.isOpen() ? API.close() : API.open(); };
  /* مفاتيح (capture: قبل مفاتيح الصفحة): Ctrl+Q تبديل، Esc إغلاق، وتحبس Tab داخل اللوحة */
  document.addEventListener('keydown', function (e) {
    if (API.isOpen()) {
      if (e.key === 'Escape' || ((e.ctrlKey || e.metaKey) && e.code === 'KeyQ')) { e.preventDefault(); e.stopImmediatePropagation(); API.close(); return; }
      if (e.key === 'Tab') { e.preventDefault(); e.stopImmediatePropagation(); document.getElementById('qpClose').focus(); return; }
      if (!e.ctrlKey && !e.altKey && !e.metaKey && e.key !== 'F5') { e.stopImmediatePropagation(); }
      return;
    }
    if ((e.ctrlKey || e.metaKey) && e.code === 'KeyQ' && API.provider && !(window.GkUi && GkUi.dialogOpen())) { e.preventDefault(); e.stopImmediatePropagation(); API.open(); }
  }, true);
  document.getElementById('qpClose').addEventListener('click', API.close);
  dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) API.close(); });
  return API;
})();
</script>

/**
 * يبني resources/css/v2/ghyarak.css و ghyarak-host.css من CSS غيارك المُصرَّف (المرجع في docs/design-proposals/.../ghy/company.css).
 * الفكرة: غيارك يعرض كل صفحة في iframe بوثيقة خاصة (html/body)، أما V2 فيعرض الصفحات في وثيقة واحدة مع Tailwind للصفحات
 * القديمة. لذلك نحصر كل قواعد غيارك داخل الجذر .gk-root (عنصر div يأخذ كلاسات html/body الأصلية: cmp-framed, pv2, cmp-d ...)
 * فلا تتسرب إلى الصفحات القديمة. الاستخدام: node scripts/build-ghyarak-css.cjs
 */
const fs = require('fs');
const path = require('path');
const postcss = require('postcss');

const SRC = path.join(__dirname, '..', 'docs/design-proposals/sales-invoices/create/ghy/company.css');
const OUT = path.join(__dirname, '..', 'resources/css/v2');
const ROOT = '.gk-root';
// كلاسات الشريط العلوي (host) — القواعد الخاصة بها تدخل ghyarak-host.css الذي يُحمَّل في كل صفحات V2
const HOST_RE = /\.(cmp-top|cmp-win|cmp-disp|cmp-jump|cmp-host|pv2-top|pv2-pop|pv2-pop-wrap|ui-icon-btn|ui-icon|wn-pill|ui-count|cmp-nav__who|sr-only|ease)(?![A-Za-z0-9])/;

/** يقسم سلسلة بحسب فاصلة على المستوى الأعلى فقط */
function splitTop(s, ch) {
  const out = []; let d = 0, b = 0, q = '', cur = '';
  for (let i = 0; i < s.length; i++) {
    const c = s[i];
    if (q) { cur += c; if (c === q && s[i - 1] !== '\\') q = ''; continue; }
    if (c === '"' || c === "'") { q = c; cur += c; continue; }
    if (c === '(') d++; if (c === ')') d--; if (c === '[') b++; if (c === ']') b--;
    if (c === ch && d === 0 && b === 0) { out.push(cur); cur = ''; } else cur += c;
  }
  out.push(cur); return out;
}
/** يقرأ المؤهِّلات (.class #id [attr] :pseudo(...)) من بداية s حتى أول فراغ/رابط على المستوى الأعلى */
function takeQualifiers(s) {
  let i = 0, d = 0, b = 0;
  while (i < s.length) {
    const c = s[i];
    if (c === '(') d++; else if (c === ')') d--; else if (c === '[') b++; else if (c === ']') b--;
    else if (d === 0 && b === 0 && /[\s>+~]/.test(c)) break;
    i++;
  }
  return [s.slice(0, i), s.slice(i)];
}
function scopeOne(sel) {
  sel = sel.trim();
  if (!sel) return sel;
  if (sel === ':root') return ROOT;
  let m = /^:root(?![\w-])/.exec(sel);
  if (m) return ROOT + sel.slice(5);
  if (/^(html|body)(?![\w-])/.test(sel)) {
    // html<q> [body<q>] rest   |   body<q> rest
    let rest = sel, quals = '';
    const mm = /^(html|body)(?![\w-])/.exec(rest);
    let [q1, r1] = takeQualifiers(rest.slice(mm[0].length)); quals += q1; rest = r1;
    const t = /^\s+body(?![\w-])/.exec(rest);
    if (mm[1] === 'html' && t) { const [q2, r2] = takeQualifiers(rest.slice(t[0].length)); quals += q2; rest = r2; }
    return ROOT + quals + rest;
  }
  return ROOT + ' ' + sel;
}
const hasClass = (sel) => /[.#]\w/.test(sel);

const css = fs.readFileSync(SRC, 'utf8');
const root = postcss.parse(css);
const full = postcss.root(), host = postcss.root();
const fontsOut = [];

function processRule(rule, target, hostOnly) {
  const sels = splitTop(rule.selector, ',').map(s => s.trim()).filter(Boolean);
  const scoped = sels.map(scopeOne);
  const clone = rule.clone({ selector: scoped.join(',') });
  target.push(clone);
  return sels;
}

root.each(node => {
  if (node.type === 'atrule' && node.name === 'font-face') {
    const fam = (node.nodes.find(n => n.prop === 'font-family') || {}).value || '';
    if (/Readex/i.test(fam)) return; // الملف غير متوفر وغير مستخدم
    const c = node.clone();
    c.walkDecls('src', d => { d.value = d.value.replace(/url\((?:["']?)fonts\//g, 'url(/fonts/v2/').replace(/url\(\/fonts\/v2\/([^)"']+)(["']?)\)/g, 'url(/fonts/v2/$1)'); });
    fontsOut.push(c);
    return;
  }
  if (node.type === 'atrule' && node.name === 'keyframes') { full.append(node.clone()); if (HOST_RE.test(node.params) || /spin|pulse|fade|ui-/.test(node.params)) host.append(node.clone()); return; }
  if (node.type === 'atrule' && (node.name === 'media' || node.name === 'supports')) {
    const fm = node.clone({ nodes: [] }), hm = node.clone({ nodes: [] });
    node.each(r => {
      if (r.type !== 'rule') { fm.append(r.clone()); return; }
      const sels = splitTop(r.selector, ',').map(s => s.trim()).filter(Boolean);
      fm.append(r.clone({ selector: sels.map(scopeOne).join(',') }));
      const keep = sels.filter(s => HOST_RE.test(s));
      if (keep.length) hm.append(r.clone({ selector: keep.map(scopeOne).join(',') }));
    });
    if (fm.nodes.length) full.append(fm);
    if (hm.nodes.length) host.append(hm);
    return;
  }
  if (node.type === 'atrule') { full.append(node.clone()); return; }
  if (node.type === 'rule') {
    const sels = splitTop(node.selector, ',').map(s => s.trim()).filter(Boolean);
    full.append(node.clone({ selector: sels.map(scopeOne).join(',') }));
    // host: كل ما يخص كلاسات الشريط + القواعد العامة (:root / html / body / وسوم بلا كلاسات)
    const keep = sels.filter(s => HOST_RE.test(s) || /^(:root|html|body)(?![\w-])/.test(s) && !/\.[\w-]/.test(s.replace(/\(.*?\)/g, '')) || (!hasClass(s) && !/^[A-Za-z]*(\.|#)/.test(s)));
    if (keep.length) host.append(node.clone({ selector: keep.map(scopeOne).join(',') }));
    return;
  }
  full.append(node.clone());
});

const head = (title) => `/* ${title}\n   مولَّد آليًا بـ scripts/build-ghyarak-css.cjs من CSS غيارك المُصرَّف — لا تعدّله يدويًا (أعد التوليد).\n   كل القواعد محصورة داخل .gk-root (يحل محل html/body الأصليين) كي لا تؤثر في الصفحات القديمة (Tailwind). */\n`;
const fonts = fontsOut.map(f => f.toString()).join('\n') + '\n';
fs.writeFileSync(path.join(OUT, 'ghyarak.css'), head('CSS غيارك الكامل لصفحات V2 المبنية على تصميم غيارك') + fonts + full.toString());
fs.writeFileSync(path.join(OUT, 'ghyarak-host.css'), head('الجزء الخاص بالشريط العلوي من CSS غيارك (يُحمَّل في غلاف V2 كله)') + fonts + host.toString());
for (const f of ['ghyarak.css', 'ghyarak-host.css']) console.log(f, (fs.statSync(path.join(OUT, f)).size / 1024).toFixed(0) + ' KB');

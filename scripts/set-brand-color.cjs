#!/usr/bin/env node
/**
 * تغيير لون العلامة (الأخضر سابقًا) في كل المشروع بأمر واحد.
 *
 *   node scripts/set-brand-color.cjs "#7F1D2D"        ← لون أساسي جديد (الدرجات الأخرى تُشتقّ منه)
 *   node scripts/set-brand-color.cjs --show           ← عرض اللوحة الحالية
 *
 * اللوحة الحالية محفوظة في brand-palette.json؛ السكربت يستبدل كل قيمة hex وكل rgba() بنفس القناة
 * في resources/ و app/ و config/ (css/php/js)، ثم يحدّث الملف. بعده شغّل: npm run build
 * لا يمسّ ألوان الحالات (نجاح/خطأ/تحذير) ولا فئات tailwind (emerald/green) لأنها دلالية.
 */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const paletteFile = path.join(root, 'brand-palette.json');
const palette = JSON.parse(fs.readFileSync(paletteFile, 'utf8'));
const KEYS = ['primary', 'dark', 'mid', 'accent', 'deep'];
// ألوان المشروع الأساس (العالمية، الأخضر): الملفات المنسوخة منه بالمزامنة تحملها دائمًا، فتُحوَّل هي أيضًا مع اللوحة الحالية.
const BASE_PALETTE = { primary: '#14532D', dark: '#0B3D21', mid: '#0F4427', accent: '#166534', deep: '#082F1A' };

if (process.argv.includes('--show')) { console.log(palette); process.exit(0); }

const arg = process.argv.slice(2).find((a) => /^#?[0-9a-f]{6}$/i.test(a));
if (!arg) { console.error('أعطني لونًا أساسيًا بصيغة #RRGGBB، أو استخدم --show'); process.exit(1); }

const toRgb = (h) => { h = h.replace('#', ''); return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16)); };
const toHex = (c) => '#' + c.map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
const scale = (c, k) => c.map((v) => v * k);

const primary = toRgb(arg);
const next = {
  primary: toHex(primary),
  dark: toHex(scale(primary, 0.72)),
  mid: toHex(scale(primary, 0.82)),
  accent: toHex(scale(primary, 1.12)),
  deep: toHex(scale(primary, 0.5)),
};

const IGNORE = new Set(['vendor', 'node_modules', 'build', '.git', 'storage']);
const EXT = /\.(css|php|js|cjs|mjs)$/;
function* walk(dir) {
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    if (IGNORE.has(e.name)) continue;
    const p = path.join(dir, e.name);
    if (e.isDirectory()) yield* walk(p);
    else if (EXT.test(e.name)) yield p;
  }
}

let files = 0, hits = 0;
for (const top of ['resources', 'app', 'config']) {
  const base = path.join(root, top);
  if (!fs.existsSync(base)) continue;
  for (const f of walk(base)) {
    let s = fs.readFileSync(f, 'utf8'), t = s;
    for (const src of [palette, BASE_PALETTE]) for (const k of KEYS) {
      const oldHex = src[k], newHex = next[k];
      if (!oldHex || oldHex.toUpperCase() === newHex.toUpperCase()) continue;
      t = t.replace(new RegExp(oldHex.replace('#', '#'), 'gi'), () => { hits++; return newHex; });
      t = t.replace(new RegExp("FF" + oldHex.slice(1), "gi"), () => { hits++; return "FF" + newHex.slice(1); }); // ألوان Excel بصيغة ARGB
      const [r, g, b] = toRgb(oldHex), [nr, ng, nb] = toRgb(newHex);
      t = t.replace(new RegExp('rgba?\\(\\s*' + r + '\\s*,\\s*' + g + '\\s*,\\s*' + b + '\\s*(,[^)]*)?\\)', 'gi'), (m, tail) => { hits++; return (tail ? 'rgba(' : 'rgb(') + nr + ',' + ng + ',' + nb + (tail || '') + ')'; });
    }
    if (t !== s) { fs.writeFileSync(f, t); files++; }
  }
}
fs.writeFileSync(paletteFile, JSON.stringify(next, null, 2) + '\n');
console.log('اللوحة الجديدة:', next);
console.log(`تم تعديل ${files} ملف (${hits} استبدال). شغّل الآن: npm run build`);

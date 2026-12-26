#!/usr/bin/env node
/**
 * مزامنة مطابقة بالملّي من المشروع الأساس (العالمية) إلى هذا المشروع (التصميمان: العصري/القديم والكلاسيكي/V2، حسب ثيم المستخدم).
 *   node scripts/sync-from-base.cjs            # عرض ما سيتغير فقط
 *   node scripts/sync-from-base.cjs --apply    # نسخ الملفات ثم تطبيق لون الهوية واسم الشركة
 * بعدها: php artisan migrate && npm run build && php artisan view:clear
 *
 * القواعد: كل الصفحات (القديمة وV2) تُنسخ كاملة؛
 * الملفات المخصّصة لهذا المشروع (CUSTOM) لا تُمسّ؛ بعد النسخ يُعاد لون الهوية (brand-palette.json) واسم الشركة.
 */
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const BASE = process.env.BASE_PROJECT || path.resolve(__dirname, '..', '..', '..', 'Alalmaiah');
const HERE = path.resolve(__dirname, '..');
const APPLY = process.argv.includes('--apply');

const ROOTS = ['app', 'config', 'database/migrations', 'database/seeders', 'resources', 'routes/console.php', 'public/fonts', 'lang'];
const CUSTOM = new Set([
  'app/Console/Commands/LinkStoreWorkspaces.php', 'app/Http/Controllers/Api/StoreCatalogController.php', 'database/seeders/AzizChartOfAccountsSeeder.php', 'database/seeders/ProposedChartOfAccountsSeeder.php',
  'config/app.php', 'config/workspaces.php',   'app/Models/Account.php', 'app/Http/Middleware/ResolveWorkspace.php', 'app/Providers/AppServiceProvider.php',
  'app/Http/Controllers/WorkspaceController.php', 'resources/views/v2/workspaces/choose.blade.php', 'resources/views/workspaces/choose.blade.php',
]);
const SKIP = [
  /^database\/migrations\/central\/.*ui_v2/, /^resources\/views\/errors\/schema-updating/,
  /^app\/Http\/Middleware\/EnsureSchemaIsCurrent\.php$/, /^app\/Support\/SchemaSentinels\.php$/, /^app\/Console\/Commands\/V2Preflight\.php$/,
  /^config\/schema_guard\.php$/, /\.rej$|\.orig$|\.bak/, /^resources\/(css|js)\/.*\.map$/,
];

function walk(dir, out = []) {
  if (!fs.existsSync(dir)) return out;
  const st = fs.statSync(dir);
  if (st.isFile()) { out.push(dir); return out; }
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    e.isDirectory() ? walk(p, out) : out.push(p);
  }
  return out;
}
const rel = (root, p) => path.relative(root, p).split(path.sep).join('/');

const ROUTE_DROP = [/workspaces\.ui'\)/, /workspaces\.design'\)/, /ui\.switch/];
const changed = [];
for (const r of ROOTS) {
  for (const f of walk(path.join(BASE, r))) {
    const rp = rel(BASE, f);
    if (CUSTOM.has(rp) || SKIP.some((re) => re.test(rp))) continue;
    const dst = path.join(HERE, rp);
    const exists = fs.existsSync(dst);
    const a = fs.readFileSync(f);
    if (exists && a.equals(fs.readFileSync(dst))) continue;
    changed.push({ rp, f, dst, isNew: !exists });
  }
}

// routes/web.php: يُنسخ من الأساس مع حذف أسطر تبديل التصميم/تحويل المساحة
const webSrc = fs.readFileSync(path.join(BASE, 'routes/web.php'), 'utf8').split('\n').filter((l) => !ROUTE_DROP.some((re) => re.test(l))).join('\n');
const webDst = path.join(HERE, 'routes/web.php');
const webChanged = webSrc !== fs.readFileSync(webDst, 'utf8');

const stale = []; // لا حذف لصفحات التصميم القديم: هي ثيم «العصري»

console.log(`ملفات ستتغير: ${changed.length} (جديد: ${changed.filter((c) => c.isNew).length})`);
console.log(`routes/web.php: ${webChanged ? 'يتغير' : 'مطابق'} · صفحات v1 قديمة للحذف: ${stale.length}`);
if (!APPLY) { stale.forEach((x) => console.log('- ' + x)); changed.slice(0, 400).forEach((c) => console.log((c.isNew ? '+ ' : '~ ') + c.rp)); process.exit(0); }

for (const c of changed) {
  fs.mkdirSync(path.dirname(c.dst), { recursive: true });
  fs.copyFileSync(c.f, c.dst);
}
if (webChanged) fs.writeFileSync(webDst, webSrc);
for (const x of stale) fs.unlinkSync(path.join(HERE, x));
// اسم الشركة: الاسم الثابت الظاهر للمستخدم يصير من الإعداد المركزي، والباقي (تعليقات) يُستبدل باسم الشركة الحالي
for (const c of changed) {
  if (!/\.(php|js|css)$/.test(c.rp) || !fs.existsSync(c.dst)) continue;
  let t = fs.readFileSync(c.dst, 'utf8');
  if (!t.includes('العالمية')) continue;
  t = t.replace(/'العالمية'/g, "config('app.short_name')").replace(/العالمية/g, 'الأفق');
  fs.writeFileSync(c.dst, t);
}
// تبويب القائمة المحدد (الثيم العصري): نص أبيض على لون الهوية بدل الرمادي — مطلوب في هذا المشروع فقط
{
  const css = path.join(HERE, 'resources/css/app.css');
  const t = fs.readFileSync(css, 'utf8');
  const n = t.replace(/(\.tb-(?:nav-item|dd-link)\.is-active\s*\{[^}]*?color:\s*)var\(--color-brand-accent\)/g, '$1#fff');
  if (n !== t) fs.writeFileSync(css, n);
}
// لون الهوية (idempotent)
execSync('node scripts/set-brand-color.cjs "' + JSON.parse(fs.readFileSync(path.join(HERE, 'brand-palette.json'), 'utf8')).primary + '"', { cwd: HERE, stdio: 'inherit' });
console.log('تم. شغّل: php artisan migrate && npm run build && php artisan view:clear');

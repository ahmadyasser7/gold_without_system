# CLAUDE.md — roae_erp

نظام ERP لإدارة محل/شركة مجوهرات (مخزون، مبيعات، مشتريات، حسابات، معارض، متجر إلكتروني). لوحة تحكم ويب فقط — لا تطبيق جوال ولا API منفصل.

هذا الملف خاص بمشروع roae_erp فقط. لا تُنقل معلومات من هنا لمشاريع أخرى. منهجية العمل العامة (الفريق الافتراضي، تسلسل المراجعة) موجودة في `../AI-TEAM/emp-web.md` — طبّقها على كل مهمة بهذا المشروع.

اقرأ أيضًا قبل أي مهمة: `project-memory.md`, `design-system.md`, `decisions.md`, `lessons-learned.md`. حدّث `changelog.md` بعد كل مهمة معتمدة.

## التقنيات

- **Backend**: Laravel 12 / PHP 8.2. قاعدة البيانات محليًا: SQLite (`database/database.sqlite`).
- **Frontend**: Blade templates + Tailwind CSS v4 (عبر `@tailwindcss/vite`) + جافاسكربت خام (vanilla JS) فقط — **لا Alpine ولا Vue ولا React مثبّت**.
- **الأيقونات**: مكتبة `lucide` — تُستورد وتُربط يدويًا في `resources/js/app.js` (كائن `icons`)، وتُستخدم بالـ Blade عبر `<i data-lucide="icon-name">`. أي أيقونة جديدة تحتاج إضافتها لقائمتي الاستيراد والـ `icons` object معًا.
- **PDF/طباعة**: لا مكتبة PDF — "الطباعة" تعني HTML مُنسّق للطباعة عبر المتصفح (`window.print()` / Ctrl+P)، وليس توليد PDF على الخادم.
- **Excel**: `phpoffice/phpspreadsheet` مباشرة (بدون Laravel-Excel/Maatwebsite). نمطان مستخدمان: `response()->streamDownload(fn () => $writer->save('php://output'), ...)` أو `tempnam()` + `response()->download()->deleteFileAfterSend(true)`.
- **QR**: `endroid/qr-code` — الـ API constructor-based: `new Builder(writer: new SvgWriter(), data: $data, size: 160, margin: 4)`, **ليس** `Builder::create()`.
- **المصادقة**: guard واحد `web`، لكن بمزوّد `accounts` (موديل `Account` مركزي على اتصال `central` منفصل عن بيانات الشركة) — **ليس** `employees` مباشرة. حساب واحد (`Account`) يقدر يوصل عدة شركات (`account_workspace`)، وبعد اختيار الشركة يُحل `Employee` المطابق (بروفايل الموظف داخل تلك الشركة تحديدًا) عبر middleware `ResolveWorkspace`. استخدم `current_employee()` (هيلبر بـ`app/helpers.php`) بدل `Auth::user()`/`Auth::id()` لأي منطق يحتاج بروفايل الموظف — `Auth::user()` صحيح فقط بمنطق اختيار/إنشاء الشركة نفسه. **يوجد فعليًا نظام صلاحيات لكل موظف** (`employees.is_admin` + جدول `employee_page_permissions` بنمط **مغلق افتراضيًا (fail-closed)** منذ commit 108d3e1: غير المدير بلا منح صريحة ممنوع من الراوتات المفهرسة بالكتالوج، وكذلك نطاق المستودعات/الصناديق في `EmployeeScopeService`؛ الراوت خارج الكتالوج يبقى مسموحًا) — مو "middleware auth عام فقط". راجع `project-memory.md`/`decisions.md` للتفاصيل الكاملة.
- **الاتجاه**: عربي RTL حصرًا — لا نسخة إنجليزية.

## بنية المشروع

- `routes/web.php` — كل الراوتات بملف واحد، مجمّعة بتعليقات عربية حسب الموديول، تحت `Route::middleware('auth')->group(...)`.
- `app/Http/Controllers/` — فلات (بدون مجلدات فرعية)، اسم كل كنترولر مطابق للموديول.
- `app/Models/` — فلات.
- `app/Services/` — منطق الأعمال المعقّد (مثل `AccountingPostingService`, `CashDocumentPostingService`, `PartyLedgerService`, `FinancialReportService`, `InventoryReportService`).
- `app/Support/` — كلاسات ثوابت/مساعدات ساكنة (مثل `PrintDocumentTypes`, `NumberToArabicWords`).
- `resources/views/` — مجلد لكل موديول (accounting, sales-invoices, purchases, stocktakes, print-templates, settings, statements, exhibitions, ecommerce, …)، و `partials/` للعناصر المشتركة (مثل ملفات اختيار العناصر بالبحث `_*-item-picker.blade.php`)، و`components/` لمكونات Blade.
- `resources/views/print/` — قوالب الطباعة **المستقلة** (standalone) — ليها `<html><head>` خاص بها ولا تُحمّل `resources/js/app.js`، فقط `@vite(['resources/css/app.css'])`. **أي أيقونة `data-lucide` جوّاها لن تتحول لـ SVG فعليًا** (JS غير محمّل) — استخدم نص أو SVG خام بدلها.
- الراوتات تتبع نمط RESTful قياسي: `GET create` + `POST store`، `GET {id}/edit` + `PUT {id}`، `DELETE {id}`. الصفحات البسيطة (قوائم بحقول قليلة) تُحوَّل لمودال داخل صفحة الـ index بدل صفحة `create`/`edit` منفصلة عند الطلب — راجع `decisions.md`.

## أوامر التشغيل

```bash
npm run build          # إلزامي بعد أي تعديل CSS/JS — لا يوجد dev server شغّال (تحقق من عدم وجود public/hot)
php artisan migrate
php artisan view:clear # إلزامي بعد حذف/إعادة تسمية route names — الكاش المُصرّف يحتفظ بمراجع قديمة ويسبب 500
php -l <file>           # فحص أخطاء syntax بعد كل تعديل PHP/Blade
php artisan route:list --name=<pattern>
```

المشروع يعمل عبر `php artisan serve` على `http://127.0.0.1:8000` (وليس عبر Apache/XAMPP رغم أن المجلد تحت `htdocs`).

## اختبار E2E (بدون بيئة اختبار آلية شاملة)

النمط المتّبع بهذا المشروع: تسجيل دخول عبر curl، استخراج `_token` بـ `grep | head -1` (تنبيه: تكرار حقل `_token` بنفس الصفحة يفسد الاستخراج إن ما استُخدم `head -1`)، ثم POST/GET للراوت المطلوب، والتحقق عبر `grep -c` على الناتج. نظّف أي صفوف اختبارية بحذف بالـ ID الدقيق — **ممنوع** `truncate()` أو حذف جماعي على جداول مشتركة. يوجد بعض اختبارات Feature بـ `tests/Feature/` لكن التغطية محدودة — الاعتماد الأساسي على اختبار curl يدوي بعد كل تعديل.

## ملاحظات حرجة

- Windows Git-Bash يشوّه الأحرف العربية إذا مرّرتها inline بأمر curl مباشر — استخدم أداة Write لإنشاء سكربتات اختبار عند الحاجة لمحتوى عربي دقيق.
- شِل الـ Bash tool لا يحتفظ بمتغيرات بين استدعاءات منفصلة — استخرج التوكن واستخدمه بنفس الاستدعاء.

<?php

namespace App\Support;

/**
 * مساعدات صفحات الإعدادات V2 (resources/views/v2/settings/** و v2/print-templates/**):
 * أيقونات التصميم المعتمد (docs/design-proposals/settings/_lib.cjs::IC) + هيكل الرف الموحّد.
 * عرض فقط — لا منطق أعمال.
 */
class V2SettingsData
{
    /** مسارات أيقونات التصميم (SVG خطي 24×24 بسمك 1.8). */
    public const IC = [
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'save' => '<path d="M5 3h11l4 4v14H5z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'pencil' => '<path d="M4 20l4-1 11-11-3-3L5 16z"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="1"/><path d="M8 11V8a4 4 0 018 0v3"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
        'check' => '<path d="M5 12l5 5 9-10"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'chev' => '<path d="M6 9l6 6 6-6"/>',
        'printer' => '<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3"/><rect x="7" y="14" width="10" height="7"/>',
        'tag' => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="9" cy="10" r="2"/><path d="M3 18l5-5 4 4 3-3 6 6"/>',
        'building' => '<path d="M4 21V4h10v17M14 9h6v12M8 8h2M8 12h2M8 16h2M3 21h18"/>',
        'coins' => '<circle cx="9" cy="9" r="6"/><path d="M15 12a6 6 0 11-6 6"/>',
        'lang' => '<path d="M4 5h9M8 3v2M6 5c0 5 3 8 6 9M12 5c0 4-3 8-7 9M13 21l4-10 4 10M14.5 18h5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 4-7 8-7s7 2 8 7"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/>',
        'undo' => '<path d="M9 14L4 9l5-5M4 9h10a6 6 0 010 12h-3"/>',
        'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'grip' => '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eyeoff' => '<path d="M3 3l18 18M10 6a9 9 0 0112 6c-1 2-2 3-4 4M6 7c-2 1-3 3-4 5 2 4 6 7 10 7 1 0 2 0 3-.5"/>',
        'history' => '<path d="M3 12a9 9 0 109-9 9 9 0 00-7 3M3 4v4h4M12 8v5l3 2"/>',
        'db' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 2 4 3 8 3s8-1 8-3V5M4 12c0 2 4 3 8 3s8-1 8-3"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/>',
        'spark' => '<path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>',
        'store' => '<path d="M3 9l2-5h14l2 5M3 9h18v2a3 3 0 01-6 0 3 3 0 01-6 0 3 3 0 01-6 0zM5 14v7h14v-7"/>',
        'file' => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'layout' => '<rect x="3" y="4" width="18" height="16" rx="1"/><path d="M3 9h18M9 9v11"/>',
        'hash' => '<path d="M5 9h14M5 15h14M10 4L8 20M16 4l-2 16"/>',
        'toggle' => '<rect x="2" y="7" width="20" height="10" rx="5"/><circle cx="16" cy="12" r="3"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'nav' => '<path d="M3 6h18M3 12h18M3 18h12"/>',
        'book' => '<path d="M4 4h7a3 3 0 013 3v14a2 2 0 00-2-2H4zM20 4h-7"/><path d="M20 4v15h-6"/>',
        'wallet' => '<path d="M3 7h16a2 2 0 012 2v10H5a2 2 0 01-2-2zM3 7V5a2 2 0 012-2h12M17 14h2"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'warn' => '<path d="M12 3l10 18H2zM12 10v5M12 18v.5"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="1"/><path d="M16 8V4H4v12h4"/>',
        'cube' => '<path d="M12 3l9 5v8l-9 5-9-5V8zM3 8l9 5 9-5M12 13v8"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3M21 14v7h-4M14 21v-3"/>',
        'bar' => '<path d="M4 5v14M7 5v14M11 5v14M14 5v14M18 5v14M20 5v14"/>',
        'text' => '<path d="M5 6V4h14v2M12 4v16M9 20h6"/>',
        'move' => '<path d="M12 3v18M3 12h18M9 6l3-3 3 3M9 18l3 3 3-3M6 9l-3 3 3 3M18 9l3 3-3 3"/>',
    ];

    /** هيكل الرف الموحّد: [عنوان المجموعة, [[مفتاح, نص, أيقونة, اسم الراوت, (اختياري) راوتات تُفعّل العنصر]]] */
    public const RAIL = [
        ['الشركة', [
            ['general', 'الإعدادات العامة', 'building', 'settings.general', ['settings.general*']],
            ['features', 'المميزات', 'toggle', 'settings.features', ['settings.features*']],
            ['modules', 'الوحدات', 'layout', 'settings.modules', ['settings.modules*']],
            ['numbering', 'ترقيم المستندات', 'hash', 'settings.numbering', ['settings.numbering*']],
            ['sales-defaults', 'افتراضيات البيع والدفع', 'wallet', 'settings.sales-defaults', ['settings.sales-defaults*', 'settings.payment-defaults*']],
            ['payroll-accounts', 'حسابات الرواتب', 'coins', 'settings.payroll-accounts', ['settings.payroll-accounts*']],
            ['card-types', 'أنواع البطاقات', 'card', 'settings.card-types.index', ['settings.card-types*']],
        ]],
        ['الطباعة والتصاميم', [
            ['printing', 'قوالب الطباعة', 'printer', 'settings.printing', ['settings.printing', 'print-templates.*']],
            ['card-designs', 'تصميم كروت القطع', 'tag', 'settings.card-designs.index', ['settings.card-designs*']],
            ['printers', 'الطابعات', 'printer', 'settings.printers.index', ['settings.printers*']],
            ['instructions', 'التعليمات', 'book', 'settings.instructions', ['settings.instructions']],
        ]],
        ['النظام', [
            ['navigation', 'ترتيب شريط التنقل', 'nav', 'settings.navigation', ['settings.navigation*']],
            ['activity-log', 'سجل العمليات', 'history', 'settings.activity-log', ['settings.activity-log*']],
            ['backups', 'النسخ الاحتياطي', 'db', 'settings.backups', ['settings.backups*']],
            ['ai-images', 'توليد الصور بالذكاء الاصطناعي', 'spark', 'settings.ai-image-generation', ['settings.ai-image-generation*']],
            // المتجر الإلكتروني مخفي من الرف حتى الإطلاق (قرار المالك)؛ الصفحة /ecommerce تعمل بالرابط:
            // ['ecommerce', 'المتجر الإلكتروني', 'store', 'ecommerce.index', ['ecommerce.*']],
        ]],
    ];

    /** أيقونة SVG خطية بنفس تصميم الإعدادات (فئة x-ic). */
    public static function ic(string $name, int $size = 14): string
    {
        return '<svg class="x-ic" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.(self::IC[$name] ?? '').'</svg>';
    }

    /** العنصر النشط بالرف حسب الراوت الحالي (أو المفتاح الممرَّر صراحةً). */
    public static function activeKey(?string $force = null): ?string
    {
        if ($force) {
            return $force;
        }
        foreach (self::RAIL as [, $items]) {
            foreach ($items as [$key, , , , $patterns]) {
                if (request()->routeIs(...$patterns)) {
                    return $key;
                }
            }
        }

        return null;
    }
}

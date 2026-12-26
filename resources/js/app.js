import './bootstrap';
import {
    createIcons, Gem, Search, Bell, ChevronDown, LogOut, LayoutGrid, Users, Contact, User, Truck, Wallet, Receipt,
    Boxes, ClipboardCheck, Tag, Package, Warehouse, SlidersHorizontal, CircleAlert, Phone, Mail, Check,
    Archive, FileText, Filter, Pencil, Plus, RotateCcw, SearchX, TrendingDown, TrendingUp, UserPlus, UsersRound, X,
    CircleCheckBig, Info, TriangleAlert,
    BadgePercent, List, MapPin,
    Landmark, ListTree, BookText, Scale, Flame, BookOpen, ShieldCheck, ArrowDownToLine, ArrowUpFromLine, ArrowLeftRight,
    ArrowRight, ArrowLeft, Layers, Image, ClipboardList, Diamond,
    ShoppingCart, Undo2, Gift, HandCoins, Banknote, Coins,
    Calculator, Save, CheckCircle, CalendarClock, CalendarDays,
    MessageSquare, Percent, XCircle, Table2,
    ZoomIn, ChevronRight, ChevronLeft, Download, Upload, FileSpreadsheet, CloudUpload,
    UserSearch, Loader, FileX, PackageX, Columns3, CreditCard, Store, Star, Lock, Eye,
    ArrowUp, ArrowDown, ChevronsUpDown, History, EllipsisVertical, EyeOff, ImagePlus,
    Clock, Zap, UserCheck, UserX, Badge,
    Settings, Printer, Building2,
    Hash, PackagePlus, Trash2,
    LayoutTemplate, BarChart3, File, RectangleHorizontal,
    ArrowUpRight, ArrowDownLeft, FolderTree, Sparkles, KeyRound, ImageOff, Copy, Timer, Link2Off, LockOpen,
    Menu, Database, Hourglass,
    ListFilter, SearchCheck, UnfoldVertical, FoldVertical,
    ChartNoAxesCombined, FileDown, Handshake, Link2, NotebookTabs, PackageCheck,
    Briefcase, WalletCards,
    Barcode, Minus, PencilRuler, QrCode, Square, Type, Columns2, Grid2x2,
    ExternalLink, Settings2, CircleHelp,
    GitBranch, FileSignature, IdCard, Share2,
    FilePlus2, Tags, BadgeCheck, Images, MessageCircle,
} from 'lucide';
import { bindOnboardingTour } from './onboarding';
import { initDatePickers } from './date-picker';

const icons = {
    Gem, Search, Bell, ChevronDown, LogOut, LayoutGrid, Users, Contact, User, Truck, Wallet, Receipt,
    Boxes, ClipboardCheck, Tag, Package, Warehouse, SlidersHorizontal, CircleAlert, Phone, Mail, Check,
    Archive, FileText, Filter, Pencil, Plus, RotateCcw, SearchX, TrendingDown, TrendingUp, UserPlus, UsersRound, X,
    CircleCheckBig, Info, TriangleAlert,
    BadgePercent, List, MapPin,
    Landmark, ListTree, BookText, Scale, Flame, BookOpen, ShieldCheck, ArrowDownToLine, ArrowUpFromLine, ArrowLeftRight,
    ArrowRight, ArrowLeft, Layers, Image, ClipboardList, Diamond,
    ShoppingCart, Undo2, Gift, HandCoins, Banknote, Coins,
    Calculator, Save, CheckCircle, CalendarClock, CalendarDays,
    MessageSquare, Percent, XCircle, Table2,
    ZoomIn, ChevronRight, ChevronLeft, Download, Upload, FileSpreadsheet, CloudUpload,
    UserSearch, Loader, FileX, PackageX, Columns3, CreditCard, Store, Star, Lock, Eye,
    ArrowUp, ArrowDown, ChevronsUpDown, History, EllipsisVertical, EyeOff, ImagePlus,
    Clock, Zap, UserCheck, UserX, Badge,
    Settings, Printer, Building2,
    Hash, PackagePlus, Trash2,
    LayoutTemplate, BarChart3, File, RectangleHorizontal,
    ArrowUpRight, ArrowDownLeft, FolderTree, Sparkles, KeyRound, ImageOff, Copy, Timer, Link2Off, LockOpen,
    Menu, Database, Hourglass,
    ListFilter, SearchCheck, UnfoldVertical, FoldVertical,
    ChartNoAxesCombined, FileDown, Handshake, Link2, NotebookTabs, PackageCheck,
    Briefcase, WalletCards,
    Barcode, Minus, PencilRuler, QrCode, Square, Type, Columns2, Grid2x2,
    ExternalLink, Settings2, CircleHelp,
    GitBranch, FileSignature, IdCard, Share2,
    FilePlus2, Tags, BadgeCheck, Images, MessageCircle,
};

function renderIcons() {
    createIcons({ icons });
}

// عدة أجزاء بلايد تستدعي window.lucide.createIcons() لرسم أيقونات تُضاف ديناميكيًا بعد تحميل الصفحة (صفوف جداول، عناصر منسدلة، إلخ) —
// بدون هذا الربط تبقى تلك العناصر <i data-lucide="..."> بدون تحويل لأيقونة SVG فعلية
window.lucide = { createIcons: renderIcons };

function bindDropdowns() {
    document.querySelectorAll('[data-dd-toggle]').forEach(function (btn) {
        if (btn.dataset.ddBound) return;
        btn.dataset.ddBound = '1';

        var dd = btn.closest('.tb-dropdown');
        var menu = dd ? dd.querySelector('.tb-dd-menu') : null;

        // .tb-dd-menu صار position:fixed (يفلت من قصّ overflow-x-auto لصف التنقل — راجع
        // app.css) فموضعه ما يُحسب من CSS تلقائيًا بعد الآن، لازم يُضبط يدويًا هنا بناءً على
        // موضع الزر الفعلي بالـviewport وقت كل فتح (نفس فكرة positionDropdown() لـsearch-select).
        function position() {
            if (!menu) return;
            var rect = btn.getBoundingClientRect();
            menu.style.top = (rect.bottom + 8) + 'px';
            // القوائم العريضة (مثل «التقارير» بعمودين) قد تخرج عن الشاشة لو حوذيت بحافة الزر فقط:
            // نقيّد عرضها بعرض الشاشة ونزيحها لتبقى كلها داخل الـviewport بهامش 8px.
            var margin = 8;
            menu.style.maxWidth = (window.innerWidth - margin * 2) + 'px';
            var width = menu.offsetWidth;
            if (menu.classList.contains('origin-top-left')) {
                var left = Math.min(rect.left, window.innerWidth - width - margin);
                menu.style.left = Math.max(left, margin) + 'px';
                menu.style.right = 'auto';
            } else {
                var right = Math.min(window.innerWidth - rect.right, window.innerWidth - width - margin);
                menu.style.right = Math.max(right, margin) + 'px';
                menu.style.left = 'auto';
            }
        }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (!dd) return;
            var wasOpen = dd.classList.contains('open');
            document.querySelectorAll('.tb-dropdown.open').forEach(function (o) {
                o.classList.remove('open');
            });
            if (!wasOpen) {
                position();
                dd.classList.add('open');
            }
        });

        // القائمة تفتح بالتحويم أيضًا بشاشات الفأرة (:hover بـapp.css) بدون أي حدث JS —
        // لازم نحسب الموضع وقت دخول الفأرة، قبل ما يبدأ انتقال opacity/visibility المرئي.
        if (dd) {
            dd.addEventListener('mouseenter', position);
        }
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('.tb-dropdown.open').forEach(function (o) {
            o.classList.remove('open');
        });
    });

    // القائمة fixed بالنسبة للـviewport، ما تتبع الزر تلقائيًا لو تحرّك تحتها — تحريك صف
    // التنقل أفقيًا (#mainNav قابل للتمرير) أو تصغير/تكبير النافذة يخلّيها بمكان خاطئ منفصل
    // عن زرها، فنغلق أي قائمة مفتوحة بدل ما نعيد حساب موضعها باستمرار.
    var nav = document.getElementById('mainNav');
    if (nav) {
        nav.addEventListener('scroll', function () {
            document.querySelectorAll('.tb-dropdown.open').forEach(function (o) {
                o.classList.remove('open');
            });
        });
    }
    window.addEventListener('resize', function () {
        document.querySelectorAll('.tb-dropdown.open').forEach(function (o) {
            o.classList.remove('open');
        });
    });
}

// صف التنقل الثاني (#mainNav، من 1280px فما فوق) — بدل ما يعتمد فورًا على overflow-x-auto،
// نجرّب تصغير الخط/الحشوة تدريجيًا (.nav-compact-1/2/3 بـapp.css) لحد ما يفسح المجال لكل الأقسام
// بدون تمرير، وإن ما كفت أصغر درجة يبقى overflow-x-auto هو الحل الأخير. يُعاد القياس عند تغيير
// حجم النافذة (يشمل تكبير/تصغير المتصفح zoom في المتصفحات الحديثة).
function fitMainNav() {
    var nav = document.getElementById('mainNav');
    if (!nav) return;

    var levels = ['', 'nav-compact-1', 'nav-compact-2', 'nav-compact-3'];
    levels.forEach(function (level) { if (level) nav.classList.remove(level); });

    if (nav.scrollWidth <= nav.clientWidth + 1) return;

    for (var i = 1; i < levels.length; i++) {
        nav.classList.add(levels[i]);
        if (nav.scrollWidth <= nav.clientWidth + 1) return;
    }
}

function bindMainNavFit() {
    var nav = document.getElementById('mainNav');
    if (!nav) return;

    fitMainNav();

    // الخط (Google Fonts) يتحمّل غير متزامن — عرض النصوص يتغيّر بعد اكتمال تحميله، فنعيد القياس حينها
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fitMainNav);
    }

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(fitMainNav, 120);
    });
}

// لوحة تنقّل الجوال/التابلت (تحت 1280px) — كلاس/منطق مستقل عمدًا عن bindDropdowns()
// تجنّبًا لتعارض منطق "أغلق كل .tb-dropdown.open".
function bindMobileNav() {
    var toggle = document.querySelector('[data-mobile-nav-toggle]');
    var panel = document.getElementById('mobileNavPanel');
    if (!toggle || !panel) return;

    function closePanel() {
        panel.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    function openPanel() {
        panel.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        if (panel.classList.contains('open')) {
            closePanel();
        } else {
            openPanel();
        }
    });

    panel.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closePanel);
    });

    document.addEventListener('click', function (event) {
        if (!panel.classList.contains('open')) return;
        if (panel.contains(event.target) || toggle.contains(event.target)) return;
        closePanel();
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 1280) closePanel();
    });
}

// شريط تقدّم أعلى الصفحة (نمط GitHub/YouTube) — النظام كامل صفحات خادم-محورة (Blade MPA)
// بلا توجيه من جهة العميل، فكل تنقّل فعلي "إعادة تحميل" حقيقية بالمتصفح. الشريط لا يقدر
// يقيس تقدّم التحميل الفعلي (ما فيه API لذلك بمتصفح عادي)، فيحاكيه: يبدأ فورًا (نقرة/إرسال
// فورم) بحركة تقترب من 85% ببطء متزايد، ويكمل لـ100% وقت حدث `load` بالصفحة الجديدة نفسها —
// نفس فكرة NProgress، بدون مكتبة خارجية.
function bindPageProgress() {
    var bar = document.getElementById('page-progress');
    if (!bar) return;

    var hideTimer = null;
    var safetyTimer = null;

    function start() {
        window.clearTimeout(hideTimer);
        window.clearTimeout(safetyTimer);
        bar.style.transition = 'none';
        bar.classList.remove('opacity-0');
        bar.style.transform = 'scaleX(0)';
        void bar.offsetWidth; // إجبار reflow — بدونه المتصفح يدمج التصفير مع الحركة التالية فما يبان أي انتقال
        bar.style.transition = 'transform 3.5s cubic-bezier(0.1, 0.7, 0.3, 1)';
        bar.style.transform = 'scaleX(0.85)';
        // شبكة أمان: لو الصفحة ما "انتهت" فعليًا خلال 8 ثواني (مثلًا رابط تنزيل ملف
        // ما يسبب تنقّل حقيقي)، يكمل وياختفي تلقائيًا بدل ما يعلّق للأبد
        safetyTimer = window.setTimeout(finish, 8000);
    }

    function finish() {
        window.clearTimeout(safetyTimer);
        bar.style.transition = 'transform 0.25s ease-out';
        bar.style.transform = 'scaleX(1)';
        hideTimer = window.setTimeout(function () {
            bar.style.transition = 'opacity 0.35s ease';
            bar.classList.add('opacity-0');
            hideTimer = window.setTimeout(function () {
                bar.style.transition = 'none';
                bar.style.transform = 'scaleX(0)';
            }, 350);
        }, 200);
    }

    start();
    window.addEventListener('load', finish);

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('data-no-progress')) return;
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        var href = link.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;

        var url;
        try { url = new URL(href, window.location.href); } catch (e) { return; }
        if (url.origin !== window.location.origin) return;
        // نفس الصفحة بالضبط + رابط لعنصر بنفس الصفحة (Anchor) — قفزة داخلية، مو تنقّل فعلي
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

        start();
    });

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented || event.target.hasAttribute('data-no-progress')) return;
        start();
    });

    // رجوع لصفحة محفوظة بذاكرة المتصفح (bfcache) بزر رجوع — يضمن الشريط ما يبقى عالق بحالة قديمة
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        window.clearTimeout(hideTimer);
        window.clearTimeout(safetyTimer);
        bar.style.transition = 'none';
        bar.classList.add('opacity-0');
        bar.style.transform = 'scaleX(0)';
    });
}

function bindToasts(root) {
    (root || document).querySelectorAll('[data-toast]:not([data-toast-bound])').forEach(function (toast) {
        toast.dataset.toastBound = '1';
        var duration = Number(toast.dataset.timeout) || 5000;
        var remaining = duration;
        var startedAt = Date.now();
        var timer;
        var closed = false;
        var running = false;
        var hovered = false;
        var focused = false;

        function dismiss() {
            if (closed) return;
            closed = true;
            running = false;
            window.clearTimeout(timer);
            toast.classList.add('is-leaving');
            toast.addEventListener('animationend', function () {
                toast.remove();
            }, { once: true });
        }

        function startTimer() {
            if (closed || running || hovered || focused) return;
            running = true;
            startedAt = Date.now();
            timer = window.setTimeout(dismiss, remaining);
            toast.classList.remove('is-paused');
        }

        function pauseTimer() {
            if (!running) return;
            window.clearTimeout(timer);
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
            running = false;
            toast.classList.add('is-paused');
        }

        toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', function () {
            hovered = true;
            pauseTimer();
        });
        toast.addEventListener('mouseleave', function () {
            hovered = false;
            startTimer();
        });
        toast.addEventListener('focusin', function () {
            focused = true;
            pauseTimer();
        });
        toast.addEventListener('focusout', function (event) {
            if (!toast.contains(event.relatedTarget)) {
                focused = false;
                startTimer();
            }
        });

        startTimer();
    });
}

// رسالة نجاح/خطأ بتصميم V2 الجديد (مكوّن ui-toast في ghyarak.css) تُستدعى من الجافاسكربت: window.appToast(message, type = 'success')
// تُضاف داخل .gk-root (أنماط ui-toast مقيّدة بنطاقه) — أسفل اليسار.
window.appToast = function (message, type) {
    type = type || 'success';
    var cfg = {
        success: { title: 'تمت العملية بنجاح', ms: 5000, cls: '', svg: '<path d="M20 6 9 17l-5-5"/>' },
        error: { title: 'تعذر إكمال العملية', ms: 7000, cls: ' ui-toast--error', svg: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>' },
        warning: { title: 'تنبيه', ms: 6500, cls: ' ui-toast--warn', svg: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>' },
        info: { title: 'معلومة', ms: 5500, cls: '', svg: '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/>' }
    }[type];
    if (!cfg) return;
    var host = document.querySelector('.gk-root.cmp-framed') || document.querySelector('.gk-root') || document.body;
    var old = host.querySelector(':scope > .ui-toast[data-app-toast]');
    if (old) old.remove();
    var el = document.createElement('div');
    el.className = 'ui-toast ui-toast--floating' + cfg.cls;
    el.setAttribute('data-app-toast', '');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = '<span class="ui-toast__check"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + cfg.svg + '</svg></span>'
        + '<div class="ui-toast__body"><span class="ui-toast__title"></span><span class="ui-toast__text"></span></div>'
        + '<button type="button" class="ui-toast__close" aria-label="إغلاق">×</button>'
        + '<span class="ui-toast__bar" style="animation-duration:' + cfg.ms + 'ms"></span>';
    el.querySelector('.ui-toast__title').textContent = cfg.title;
    el.querySelector('.ui-toast__text').textContent = message;
    var t;
    function close() { clearTimeout(t); el.remove(); }
    el.querySelector('.ui-toast__close').addEventListener('click', close);
    host.appendChild(el);
    t = setTimeout(close, cfg.ms);
};

function bindConfirmDialog() {
    var modal = document.getElementById('appConfirmDialog');
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';

    var titleEl = modal.querySelector('[data-confirm-title]');
    var messageEl = modal.querySelector('[data-confirm-message]');
    var iconWrap = modal.querySelector('[data-confirm-icon]');
    var okBtn = modal.querySelector('[data-confirm-ok]');
    var cancelBtn = modal.querySelector('[data-confirm-cancel]');

    var TONES = {
        danger: {
            iconWrapClass: 'mb-4 flex h-12 w-12 items-center justify-center rounded-xl ring-1 bg-red-50 text-red-600 ring-red-100',
            icon: 'trash-2',
            okClass: 'rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white shadow-[0_8px_20px_rgba(220,38,38,.18)] transition hover:-translate-y-0.5 hover:bg-red-700',
            okLabel: 'حذف',
        },
        warning: {
            iconWrapClass: 'mb-4 flex h-12 w-12 items-center justify-center rounded-xl ring-1 bg-[#7F1D2D]/[0.08] text-[#7F1D2D] ring-[#7F1D2D]/10',
            icon: 'circle-alert',
            okClass: 'rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5',
            okLabel: 'تأكيد',
        },
    };

    var resolveOpen = null;

    function open(message, options) {
        options = options || {};
        var tone = TONES[options.tone] || TONES.warning;

        titleEl.textContent = options.title || 'تأكيد العملية';
        messageEl.textContent = message;
        iconWrap.className = tone.iconWrapClass;
        // يُعاد بناء <i data-lucide> من الصفر بكل فتحة — Lucide يستبدل <i> بـ<svg> فعلي عند
        // renderIcons() الأولى وقت تحميل الصفحة، فمرجع <i> الأصلي ما يبقى موجود بالـDOM بعدها.
        iconWrap.innerHTML = '<i data-lucide="' + tone.icon + '" class="h-6 w-6"></i>';
        okBtn.className = tone.okClass;
        okBtn.textContent = options.confirmLabel || tone.okLabel;
        cancelBtn.textContent = options.cancelLabel || 'إلغاء';

        if (!modal.open) modal.showModal();
        document.body.classList.add('overflow-hidden');
        // بعد فتح المودال عمدًا (مو قبله) — خطأ بأيقونة غير مسجّلة بمكان ثاني بالصفحة ما ينبغي
        // يمنع ظهور مودال التأكيد نفسه.
        try { if (window.lucide) window.lucide.createIcons(); } catch (err) { /* icon render failure is non-fatal */ }

        return new Promise(function (resolve) {
            resolveOpen = resolve;
        });
    }

    function close(result) {
        modal.close();
        document.body.classList.remove('overflow-hidden');
        if (resolveOpen) {
            var resolve = resolveOpen;
            resolveOpen = null;
            resolve(result);
        }
    }

    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    modal.addEventListener('cancel', function (e) { e.preventDefault(); close(false); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(false); });

    window.appConfirm = open;

    // اعتراض أي <form data-confirm="..."> بأي مكان بالصفحة — يمنع الإرسال الفوري، يعرض
    // المودال، وبعد الموافقة يعيد الإرسال عبر form.submit() (الدالة الأصلية، مو requestSubmit)
    // اللي عمدًا ما تُطلق حدث submit من جديد — فما فيه حلقة لا نهائية بهالمعترض.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

        e.preventDefault();
        open(form.dataset.confirm, { tone: form.dataset.confirmTone }).then(function (ok) {
            if (ok) form.submit();
        });
    });
}

function bindReportTabs() {
    document.querySelectorAll('[data-report-tabs]').forEach(function (wrap) {
        if (wrap.dataset.rtBound) return;
        wrap.dataset.rtBound = '1';

        var buttons = wrap.querySelectorAll('[data-report-tab]');
        var panels = wrap.querySelectorAll('[data-report-panel]');

        function activate(key) {
            buttons.forEach(function (btn) {
                var active = btn.dataset.reportTab === key;
                btn.classList.toggle('bg-[#7F1D2D]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-sm', active);
                btn.classList.toggle('text-slate-600', !active);
                btn.classList.toggle('hover:bg-slate-50', !active);
            });
            panels.forEach(function (panel) {
                panel.classList.toggle('hidden', panel.dataset.reportPanel !== key);
            });
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activate(btn.dataset.reportTab);
            });
        });

        if (buttons.length) activate(buttons[0].dataset.reportTab);
    });
}

function bindSearchSelects() {
    function closeAllDropdowns(except) {
        document.querySelectorAll('[data-ss-dropdown]').forEach(function (dropdown) {
            if (dropdown !== except && dropdown.matches(':popover-open')) dropdown.hidePopover();
        });
    }

    document.querySelectorAll('[data-search-select]').forEach(function (wrap) {
        if (wrap.dataset.bound === '1') return;
        wrap.dataset.bound = '1';

        var options = JSON.parse(wrap.dataset.options || '[]');
        var excludedIds = [];
        var hiddenField = wrap.querySelector('[data-ss-field]');
        var toggleButton = wrap.querySelector('[data-ss-toggle]');
        var display = wrap.querySelector('[data-ss-display]');
        var dropdown = wrap.querySelector('[data-ss-dropdown]');
        var searchInput = wrap.querySelector('[data-ss-search]');
        var optionsBox = wrap.querySelector('[data-ss-options]');
        var errorText = wrap.querySelector('[data-ss-error]');
        var placeholder = display.dataset.placeholder || display.textContent;

        function selectOption(option) {
            // نقارن بالقيمة القديمة قبل التغيير — بدونها، مزامنة القيمة الابتدائية وقت تحميل
            // الصفحة (خط 341 تحت) كانت تُطلق change حتى لو ما تغيّر شي فعليًا. لو الحقل عنده
            // onchange="this.form.submit()" (زي حقل per_page بصفحات القطع/تقرير المخزون)،
            // هذا كان يسبب submit فوري وقت التحميل → إعادة تحميل → نفس الشي من جديد → حلقة
            // تحديث تلقائي بلا نهاية.
            var previousValue = hiddenField.value;
            var newValue = option ? String(option.id) : '';

            hiddenField.value = newValue;
            display.textContent = option ? option.label : placeholder;
            display.classList.toggle('text-slate-400', !option);
            display.classList.toggle('text-slate-700', !!option);
            display.classList.toggle('font-semibold', !!option);
            if (option && errorText) {
                errorText.classList.add('hidden');
                toggleButton.classList.remove('border-red-400');
            }
            if (String(previousValue || '') !== newValue) {
                hiddenField.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        // يُستخدم من كود خارجي يحتاج يضبط القيمة برمجيًا (مثل زر "تعديل" يفتح مودال بقيمة جاهزة)
        // بدون هذا، ضبط hiddenField.value مباشرة كان يحدّث القيمة المرسلة بس دون النص الظاهر بالحقل.
        wrap._setSearchSelectValue = function (id) {
            var option = options.find(function (o) { return String(o.id) === String(id); });
            selectOption(option || null);
        };

        // يُستخدم لإضافة خيار جديد بالحال (مثل مودال "إضافة سريعة" ينشئ عميل/مورد ويحتاج يظهر
        // بالحقل فورًا) — بديل عن select.appendChild(option) بالـselect العادي، لأن قائمة الخيارات
        // هنا محفوظة بمصفوفة JS داخل الإغلاق (closure) مو بعناصر <option> حقيقية بالـDOM.
        wrap._addSearchSelectOption = function (option) {
            options.push(option);
            wrap.dataset.options = JSON.stringify(options);
            selectOption(option);
        };

        // نفس الأعلى لكن بدون تحديد الخيار الجديد كقيمة مختارة — يُستخدم لإضافة خيار لحقول
        // أخرى غير الحقل اللي فُتح منه مودال الإضافة السريعة (مثال: تصنيف ذهب بالوزن جديد
        // يُضاف لكل أسطر الشراء الظاهرة بالصفحة، لكن يُختار تلقائيًا فقط بالسطر اللي فتح المودال).
        wrap._addSearchSelectOptionSilently = function (option) {
            options.push(option);
            wrap.dataset.options = JSON.stringify(options);
        };

        // يُستخدم لمنع اختيار قيمة معيّنة بحقل بناءً على قيمة حقل آخر (مثال: صندوق "إلى" لازم
        // يستثني الصندوق المختار بحقل "من" بنفس الفورم). لو القيمة المختارة حاليًا صارت
        // مستثناة، تُصفَّر تلقائيًا بدل ما تبقى محفوظة بحقل مخفي بقيمة غير ظاهرة بالقائمة.
        wrap._setSearchSelectExcluded = function (ids) {
            excludedIds = (ids || []).map(String);
            if (hiddenField.value && excludedIds.indexOf(String(hiddenField.value)) !== -1) {
                selectOption(null);
            }
        };

        function renderOptions(term) {
            var normalized = (term || '').trim().toLowerCase();
            var list = options.filter(function (o) {
                if (excludedIds.indexOf(String(o.id)) !== -1) return false;
                if (!normalized) return true;
                return (o.label || '').toLowerCase().indexOf(normalized) !== -1
                    || String(o.sublabel || '').toLowerCase().indexOf(normalized) !== -1;
            });

            optionsBox.replaceChildren();

            if (!list.length) {
                var empty = document.createElement('p');
                empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
                empty.textContent = 'لا توجد نتائج مطابقة';
                optionsBox.appendChild(empty);
                return;
            }

            list.forEach(function (option) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-right text-sm text-slate-700 transition hover:bg-[#7F1D2D]/[0.055]';
                var labelSpan = document.createElement('span');
                labelSpan.className = 'truncate font-semibold';
                labelSpan.textContent = option.label;
                btn.appendChild(labelSpan);
                if (option.sublabel) {
                    var subSpan = document.createElement('span');
                    subSpan.className = 'shrink-0 text-[11px] text-slate-400';
                    subSpan.textContent = option.sublabel;
                    btn.appendChild(subSpan);
                }
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    selectOption(option);
                    // إخفاء الـpopover يُؤجَّل خطوة واحدة (بدل فوري بنفس معالج mousedown): إخفاؤه فورًا
                    // يخفي الزر قبل ما يوصّل المتصفح حدث click الطبيعي، فيعيد المتصفح تحديد target لحدث
                    // click بناءً على العنصر الظاهر تحته الآن (الـdialog نفسه) — وهذا كان يُطلق إغلاق
                    // المودال بالخطأ (المستمع بالأسفل يغلق المودال لو target === modal).
                    window.setTimeout(function () {
                        if (dropdown.matches(':popover-open')) dropdown.hidePopover();
                    }, 0);
                });
                optionsBox.appendChild(btn);
            });
        }

        function positionDropdown() {
            var rect = toggleButton.getBoundingClientRect();
            // offsetHeight يُقاس بعد showPopover() (openDropdown يستدعيها قبل هذي الدالة) — قبلها
            // العنصر display:none فعليًا (سلوك popover الافتراضي) ويرجّع 0 دائمًا.
            var dropdownHeight = dropdown.offsetHeight;
            var spaceBelow = window.innerHeight - rect.bottom;
            var spaceAbove = rect.top;
            // نفتح للأعلى بس لو ما فيه مساحة كافية تحت **و** فوق أوسع من تحت — نفس منطق
            // "اقلب بس لو يحسّن الوضع فعليًا"، بدل قلب حتى لو الأعلى أضيق (يصير أسوأ).
            var openUpward = spaceBelow < dropdownHeight + 8 && spaceAbove > spaceBelow;

            // لازم تصفير الأطراف الأربعة صراحة بكل استدعاء (مو بس المستخدمة) — راجع lessons-learned.md
            // درس #25: قيمة inset الافتراضية لـpopover تبقى مفروضة على أي طرف ما تُصفَّر يدويًا.
            dropdown.style.left = rect.left + 'px';
            dropdown.style.right = 'auto';
            dropdown.style.width = rect.width + 'px';
            if (openUpward) {
                dropdown.style.top = 'auto';
                dropdown.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
            } else {
                dropdown.style.top = (rect.bottom + 4) + 'px';
                dropdown.style.bottom = 'auto';
            }
        }
        // يُستخدم بالمستمع العام بالأسفل لإعادة تموضع القائمة أثناء التمرير بدل إغلاقها —
        // إغلاقها كانت تسبب خطأ حقيقي: أي سكرول داخلي (حتى التمرير التلقائي للمتصفح عند
        // الضغط على عنصر بالقائمة نفسها) يُطلق حدث scroll فيغلقها قبل ما يوصلها الضغط.
        dropdown._reposition = positionDropdown;

        function openDropdown() {
            renderOptions('');
            searchInput.value = '';
            // popover="auto" يخلي المتصفح يرسمها بأعلى طبقة (top layer) — يشتغل صح حتى لو الحقل جوّا <dialog>.
            // showPopover() قبل positionDropdown() عمدًا: قياس ارتفاع القائمة الفعلي (offsetHeight)
            // لتحديد الفتح لأعلى أو لأسفل يحتاج العنصر معروض أولًا، وإلا يرجع صفر دائمًا.
            dropdown.showPopover();
            positionDropdown();
            window.setTimeout(function () { searchInput.focus(); }, 0);
        }

        toggleButton.addEventListener('click', function (e) {
            e.stopPropagation();
            if (toggleButton.disabled) return;
            if (dropdown.matches(':popover-open')) {
                dropdown.hidePopover();
            } else {
                closeAllDropdowns();
                openDropdown();
            }
        });

        searchInput.addEventListener('input', function () {
            renderOptions(searchInput.value);
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.stopPropagation();
                toggleButton.focus();
            }
        });

        var initial = options.find(function (o) { return String(o.id) === String(hiddenField.value || ''); });
        selectOption(initial || null);
    });

    function repositionOpenDropdowns() {
        document.querySelectorAll('[data-ss-dropdown]').forEach(function (dropdown) {
            if (dropdown.matches(':popover-open') && dropdown._reposition) dropdown._reposition();
        });
    }
    window.addEventListener('scroll', repositionOpenDropdowns, true);
    window.addEventListener('resize', repositionOpenDropdowns);

    // نوع الحقل الفعلي المرسَل بالفورم هو hidden، والـhidden لا يدعم قيد required بالمتصفح —
    // هذا المستمع يعوّض ذلك بتحقق يدوي عند الإرسال، بنفس شكل رسائل @error الموجودة بباقي الفورمات.
    if (!document.body.dataset.ssValidationBound) {
        document.body.dataset.ssValidationBound = '1';
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            var invalid = null;
            form.querySelectorAll('[data-search-select][data-ss-required]').forEach(function (wrap) {
                var hiddenField = wrap.querySelector('[data-ss-field]');
                // حقل مُعطَّل (disabled) لا يُرسَل مع الفورم أصلًا (مثال: قسم "ذهب بالوزن" بمكرر
                // أسطر الشراء وهو غير مفعّل بالسطر) — تجاهله هنا بدل اعتباره فارغًا خطأً، وإلا
                // يمنع الإرسال بقيد "مطلوب" على حقل المستخدم لا يقصده أصلًا.
                if (hiddenField && hiddenField.disabled) return;
                var errorText = wrap.querySelector('[data-ss-error]');
                var toggleButton = wrap.querySelector('[data-ss-toggle]');
                var isEmpty = !hiddenField || !hiddenField.value;
                if (errorText) errorText.classList.toggle('hidden', !isEmpty);
                if (errorText && isEmpty) errorText.textContent = 'هذا الحقل مطلوب';
                if (toggleButton) toggleButton.classList.toggle('border-red-400', isEmpty);
                if (isEmpty && !invalid) invalid = wrap;
            });
            if (invalid) {
                e.preventDefault();
                e.stopPropagation();
                var invalidToggle = invalid.querySelector('[data-ss-toggle]');
                if (invalidToggle) invalidToggle.focus();
                invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, true);
    }
}

// يُعرَّض على window بنفس نمط window.lucide (أعلى الملف) عشان أجزاء Blade تقدر تعيد ربط
// حقول ذكية تُضاف ديناميكيًا (صفوف مكرر أسطر المشتريات مثلًا) — bindSearchSelects نفسها
// idempotent (تتحقق من data-bound) فاستدعاؤها بعد كل إدراج صف جديد آمن.
window.bindSearchSelects = bindSearchSelects;

// لضبط قيمة حقل ذكي برمجيًا (بدل select.value = x على select عادي) مع تحديث النص الظاهر بالحقل.
// hiddenOrWrapEl يقدر يكون حقل الـhidden نفسه (بحال كود قديم يستهدفه بـgetElementById/querySelector)
// أو الـwrapper مباشرة.
window.setSearchSelectValue = function (hiddenOrWrapEl, id) {
    if (!hiddenOrWrapEl) return;
    var wrap = hiddenOrWrapEl.closest('[data-search-select]') || hiddenOrWrapEl;
    if (wrap && wrap._setSearchSelectValue) wrap._setSearchSelectValue(id);
};

// لإضافة خيار جديد (id/label) لحقل ذكي وتحديده فورًا — بديل نمط "select.appendChild(option)"
// المستخدم بمودالات الإضافة السريعة (عميل/مورد جديد) على select عادي.
window.addSearchSelectOption = function (hiddenOrWrapEl, option) {
    if (!hiddenOrWrapEl) return;
    var wrap = hiddenOrWrapEl.closest('[data-search-select]') || hiddenOrWrapEl;
    if (wrap && wrap._addSearchSelectOption) wrap._addSearchSelectOption(option);
};

// نفس الأعلى لكن بدون تحديد القيمة الجديدة كقيمة مختارة (راجع _addSearchSelectOptionSilently أعلاه).
window.addSearchSelectOptionSilently = function (hiddenOrWrapEl, option) {
    if (!hiddenOrWrapEl) return;
    var wrap = hiddenOrWrapEl.closest('[data-search-select]') || hiddenOrWrapEl;
    if (wrap && wrap._addSearchSelectOptionSilently) wrap._addSearchSelectOptionSilently(option);
};

function bindQuickItemSearch() {
    var modal = document.getElementById('quickItemSearchModal');
    var input = document.getElementById('quickItemSearchInput');
    var resultsBox = document.getElementById('quickItemSearchResults');
    var rowTemplate = document.getElementById('quickItemSearchRowTemplate');
    var thinRowTemplate = document.getElementById('quickSearchThinRowTemplate');
    var variantSelect = document.getElementById('quickItemSearchVariantSelect');
    var variantRow = document.getElementById('quickItemSearchVariantRow');
    var tabButtons = document.querySelectorAll('[data-qs-tab]');
    if (!modal || !input || !resultsBox || !rowTemplate) return;

    // كل تبويب يبحث بـendpoint موجود أصلًا بالمشروع (نفس اللي تستخدمه حقول <x-search-select> بصفحاته)
    // بدل endpoint موحّد جديد — أسهل صيانة، وأي تعديل مستقبلي بمنطق بحث كيان معيّن يطبَّق بمكان واحد.
    var ENTITY_TABS = {
        items: { url: '/items/search', linkBase: '/items/', placeholder: 'ابحث بكود القطعة أو الاسم أو الرقم الإضافي...' },
        customers: { url: '/customers/search', linkBase: '/customers/', linkSuffix: '/edit', icon: 'contact', placeholder: 'ابحث باسم العميل أو رقمه...' },
        suppliers: { url: '/suppliers/search', linkBase: '/suppliers/', linkSuffix: '/edit', icon: 'truck', placeholder: 'ابحث باسم المورد أو رقمه...' },
        'sales-invoices': { url: '/sales-invoices/search', linkBase: '/sales-invoices/', icon: 'receipt', placeholder: 'ابحث برقم فاتورة البيع أو اسم العميل...' },
        'purchase-invoices': { url: '/purchase-invoices/search', linkBase: '/purchase-invoices/', icon: 'shopping-cart', placeholder: 'ابحث برقم فاتورة الشراء أو اسم الطرف...' },
        exhibitions: { url: '/exhibitions/search', linkBase: '/exhibitions/', icon: 'building-2', placeholder: 'ابحث برمز المعرض أو اسمه...' },
    };

    var debounceTimer = null;
    var currentRequestId = 0;
    var definitionsLoaded = false;
    var activeTabKey = 'items';

    function activeTab() {
        return ENTITY_TABS[activeTabKey];
    }

    function loadVariantDefinitions() {
        if (definitionsLoaded || !variantSelect) return;
        definitionsLoaded = true;
        fetch('/items/variant-definitions', { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (definitions) {
                definitions.forEach(function (def) {
                    var option = document.createElement('option');
                    option.value = def.id;
                    option.textContent = def.name + (def.unit ? ' (' + def.unit + ')' : '');
                    variantSelect.appendChild(option);
                });
            })
            .catch(function () { definitionsLoaded = false; });
    }

    function currentMinLength() {
        if (activeTabKey !== 'items') return 2;
        return variantSelect && variantSelect.value ? 1 : 2;
    }

    function updatePlaceholder() {
        if (activeTabKey === 'items' && variantSelect && variantSelect.value) {
            var label = variantSelect.options[variantSelect.selectedIndex].textContent;
            input.placeholder = 'ابحث بقيمة ' + label + '...';
            return;
        }
        input.placeholder = activeTab().placeholder;
    }

    function setActiveTab(key) {
        if (!ENTITY_TABS[key] || activeTabKey === key) return;
        activeTabKey = key;

        tabButtons.forEach(function (btn) {
            var active = btn.dataset.qsTab === key;
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('hover:bg-slate-50', !active);
        });

        if (variantRow) variantRow.classList.toggle('hidden', key !== 'items');
        updatePlaceholder();

        var term = input.value.trim();
        if (term.length >= currentMinLength()) {
            performSearch(term);
        } else {
            renderEmpty('اكتب حرفين على الأقل للبحث');
        }
    }

    function openModal() {
        if (modal.open) return;
        loadVariantDefinitions();
        modal.showModal();
        document.body.classList.add('overflow-hidden');
        window.setTimeout(function () { input.focus(); }, 0);
    }

    function closeModal() {
        if (!modal.open) return;
        modal.close();
        document.body.classList.remove('overflow-hidden');
        input.value = '';
        if (variantSelect) {
            variantSelect.value = '';
            updatePlaceholder();
        }
        renderEmpty('اكتب حرفين على الأقل للبحث');
    }

    function renderEmpty(message) {
        resultsBox.replaceChildren();
        var p = document.createElement('p');
        p.className = 'px-3 py-8 text-center text-xs text-slate-400';
        p.textContent = message;
        resultsBox.appendChild(p);
    }

    function renderResults(items) {
        resultsBox.replaceChildren();

        if (!items.length) {
            renderEmpty('لا توجد نتائج مطابقة');
            return;
        }

        items.forEach(function (item) {
            var row = rowTemplate.content.firstElementChild.cloneNode(true);
            var url = '/items/' + item.id;

            var img = row.querySelector('[data-row-image]');
            var placeholder = row.querySelector('[data-row-placeholder]');
            if (item.image) {
                img.src = item.image;
                img.classList.remove('hidden');
                placeholder.classList.add('hidden');
            }

            row.querySelector('[data-row-name]').textContent = item.name || '—';
            row.querySelector('[data-row-code]').textContent = item.item_code;
            row.querySelector('[data-row-meta]').textContent = [item.category, item.weight_g ? (item.weight_g + ' جم') : null, item.party_name, item.status]
                .filter(Boolean).join(' · ');

            row.querySelector('[data-row-link]').setAttribute('href', url);
            row.querySelector('[data-row-view]').setAttribute('href', url);

            row.querySelector('[data-row-copy]').addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var btn = e.currentTarget;
                navigator.clipboard.writeText(item.item_code).then(function () {
                    // Lucide's createIcons() يستبدل عنصر <i data-lucide> بعنصر <svg> فعلي (لا يبقي عليه) —
                    // فأي مرجع سابق لـ<i> يصير غير صالح. نعيد بناء innerHTML بالكامل بدل تعديل عنصر قائم.
                    btn.innerHTML = '<i data-lucide="check" class="h-4 w-4"></i>';
                    btn.classList.add('text-[#16856B]');
                    if (window.lucide) window.lucide.createIcons();
                    window.setTimeout(function () {
                        btn.innerHTML = '<i data-lucide="copy" class="h-4 w-4"></i>';
                        btn.classList.remove('text-[#16856B]');
                        if (window.lucide) window.lucide.createIcons();
                    }, 1200);
                });
            });

            resultsBox.appendChild(row);
        });

        if (window.lucide) window.lucide.createIcons();
    }

    function renderThinResults(rows, tab) {
        resultsBox.replaceChildren();

        if (!rows.length) {
            renderEmpty('لا توجد نتائج مطابقة');
            return;
        }

        if (!thinRowTemplate) return;

        rows.forEach(function (row) {
            var el = thinRowTemplate.content.firstElementChild.cloneNode(true);
            var url = tab.linkBase + row.id + (tab.linkSuffix || '');

            el.querySelector('[data-row-icon]').setAttribute('data-lucide', tab.icon);
            el.querySelector('[data-row-name]').textContent = row.name || '—';
            el.querySelector('[data-row-code]').textContent = row.number || '';
            el.querySelector('[data-row-link]').setAttribute('href', url);
            el.querySelector('[data-row-view]').setAttribute('href', url);

            resultsBox.appendChild(el);
        });

        if (window.lucide) window.lucide.createIcons();
    }

    function performSearch(term) {
        var requestId = ++currentRequestId;
        var tab = activeTab();
        var url = tab.url + '?q=' + encodeURIComponent(term);
        if (activeTabKey === 'items' && variantSelect && variantSelect.value) {
            url += '&variant_definition_id=' + encodeURIComponent(variantSelect.value);
        }
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (rows) {
                if (requestId !== currentRequestId) return; // استجابة متأخرة لطلب سابق، تجاهلها
                if (activeTabKey === 'items') {
                    renderResults(rows);
                } else {
                    renderThinResults(rows, tab);
                }
            })
            .catch(function () {
                if (requestId !== currentRequestId) return;
                renderEmpty('تعذّر البحث، حاول مرة أخرى');
            });
    }

    input.addEventListener('input', function () {
        var term = input.value.trim();
        window.clearTimeout(debounceTimer);

        if (term.length < currentMinLength()) {
            renderEmpty('اكتب حرفين على الأقل للبحث');
            return;
        }

        debounceTimer = window.setTimeout(function () { performSearch(term); }, 250);
    });

    if (variantSelect) {
        variantSelect.addEventListener('change', function () {
            updatePlaceholder();
            var term = input.value.trim();
            window.clearTimeout(debounceTimer);
            if (term.length >= currentMinLength()) {
                performSearch(term);
            } else {
                renderEmpty(variantSelect.value ? 'اكتب قيمة للبحث' : 'اكتب حرفين على الأقل للبحث');
            }
        });
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setActiveTab(btn.dataset.qsTab);
            input.focus();
        });
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var firstLink = resultsBox.querySelector('[data-row-link]');
            if (firstLink) window.location.href = firstLink.getAttribute('href');
        }
    });

    document.querySelectorAll('[data-open-quick-search]').forEach(function (btn) {
        btn.addEventListener('click', openModal);
    });

    document.querySelectorAll('[data-close-quick-search]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    modal.addEventListener('cancel', function () {
        document.body.classList.remove('overflow-hidden');
    });

    modal.addEventListener('close', function () {
        document.body.classList.remove('overflow-hidden');
    });

    modal.addEventListener('click', function (event) {
        // نقارن target بدل الإحداثيات — راجع نفس السبب الموثّق بمودالات الكومبوبكس
        if (event.target === modal) closeModal();
    });

    function isTypingTarget(el) {
        if (!el) return false;
        var tag = el.tagName;
        return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
    }

    document.addEventListener('keydown', function (e) {
        // Ctrl/Cmd+K محجوز بمتصفح Chrome (يفتح شريط العنوان) ولا يمكن تجاوزه بـpreventDefault —
        // نتركه كبديل صامت يشتغل بمتصفحات ثانية، لكن "/" هو الاختصار المُعلَن والمضمون بكل متصفح.
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openModal();
            return;
        }

        if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && !isTypingTarget(document.activeElement)) {
            e.preventDefault();
            openModal();
        }
    });
}

// جداول القوائم داخل حاوية التمرير الأفقي (.overflow-x-auto): لو الجدول أعرض من الحاوية (شاشة ضيقة
// أو zoom) نصغّره بنسبة مستمرة (zoom من 1 إلى 0.6) بحيث تتسع كل الأعمدة بدون قصّ، ويرجع للحجم
// الأصلي لما يتسع العرض. لو ما كفى حتى 0.6 يبقى التمرير الأفقي كحل أخير. يُعاد عند تغيير النافذة.
function fitWideTables() {
    document.querySelectorAll('.overflow-x-auto > table').forEach(function (table) {
        var box = table.parentElement;
        function fits(scale) {
            table.style.zoom = scale;
            return box.scrollWidth <= box.clientWidth + 1;
        }

        table.style.zoom = '';
        if (box.scrollWidth <= box.clientWidth + 1) return;

        var lo = 0.6;
        var hi = 1;
        for (var i = 0; i < 8; i++) {
            var mid = (lo + hi) / 2;
            if (fits(mid)) {
                lo = mid;
            } else {
                hi = mid;
            }
        }
        table.style.zoom = lo;
    });
}

function bindFitWideTables() {
    fitWideTables();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fitWideTables);
    }
    var timer = null;
    window.addEventListener('resize', function () {
        clearTimeout(timer);
        timer = setTimeout(fitWideTables, 120);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initDatePickers(document);
    renderIcons();
    bindFitWideTables();
    bindDropdowns();
    bindMainNavFit();
    bindMobileNav();
    bindPageProgress();
    bindToasts();
    bindConfirmDialog();
    bindReportTabs();
    bindSearchSelects();
    bindQuickItemSearch();
    bindOnboardingTour();
});

/**
 * حارس زر Enter: الضغط غير المقصود على Enter داخل حقل في نموذج إنشاء/تعديل (فاتورة، سند، نافذة...) لا يحفظ
 * ولا يرحّل. يُمنع «الإرسال الضمني» فقط (preventDefault) فتبقى معالجات Enter المقصودة في حقول البحث والباركود
 * تعمل كما هي. المستثنى: نماذج البحث والتصفية (method=get) وأي نموذج يحمل data-enter-submit (مثل تسجيل الدخول).
 * الأزرار والروابط وحقول النص الطويل (textarea) لا تتأثر، فتبقى Enter على زر «حفظ» المُركَّز تعمل.
 */
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.isComposing) return;
    var el = e.target;
    if (!el || !el.tagName) return;
    var tag = el.tagName;
    if (tag !== 'INPUT' && tag !== 'SELECT') return;
    var type = (el.getAttribute('type') || 'text').toLowerCase();
    if (['submit', 'button', 'reset', 'image'].indexOf(type) !== -1) return;
    var form = el.form || el.closest('form');
    if (!form || form.hasAttribute('data-enter-submit')) return;
    if ((form.getAttribute('method') || '').toLowerCase() === 'get') return;
    e.preventDefault();
}, true);

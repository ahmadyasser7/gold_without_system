// صفحة «اختيار مساحة العمل» (التصميم المسطّح المعتمد: docs/design-proposals/workspaces/A-1-choose.html).
// يُحمَّل من workspaces/choose.blade.php فقط. منطق التنقل منقول من لوحة شركات غيارك (enter-next / arrow-nav / list-sheet) ومُعاد كتابته بدون Alpine:
//   · Enter = Tab (Shift+Enter للخلف) على نقاط الصفحة: الفرع الرئيسي ← البحث ← الفلاتر (نقطة واحدة) ← «مساحة جديدة» ← البطاقات؛ Enter لا يدخل ولا يحفظ ولا يضغط زرًا.
//   · Ctrl+Enter = دخول المساحة (بطاقة/الفرع الرئيسي، ومن البحث أو الفلاتر أو الزر: البطاقة المظللة).
//   · الأسهم بين النقاط حسب موضعها على الشاشة؛ نص البحث يحتفظ بـ ← → حتى يعجز المؤشر؛ الفلاتر تحتفظ بـ ← → لاختيار المجاور.
//   · الحروف بحسب موضع المفتاح (e.code) فتعمل مع الكيبورد العربي. / و Ctrl+F بحث · Ins و F7 مساحة جديدة · F2 تعديل الاسم · Del أرشفة · Esc.
export function initWorkspaces() {
    const root = document.querySelector('.ws-page');
    if (!root) return;

    const $ = (selector, scope = document) => scope.querySelector(selector);
    const grid = $('[data-ws-grid]');
    const search = $('[data-workspace-search]');
    const tabs = $('[data-ws-tabs]');
    const newBtn = $('[data-toggle-create]');
    const main = $('[data-ws-main]');
    const countEl = $('[data-workspace-count]');
    const emptyEl = $('[data-workspace-empty]');
    const cards = grid ? Array.from(grid.querySelectorAll('[data-workspace-card]')) : [];
    let kind = 'all';
    let cur = 0;

    const shown = () => cards.filter((card) => !card.hidden);
    const curCard = () => shown()[cur];
    const anyDialog = () => document.querySelector('dialog[open]');

    // التظليل (is-cur) للتنقل بالكيبورد فقط: لا يظهر عند فتح الصفحة ولا مع استخدام الماوس.
    let kbd = false;
    function setCur(i) {
        const list = shown();
        cards.forEach((card) => card.classList.remove('is-cur'));
        cur = Math.max(0, Math.min(i, list.length - 1));
        if (kbd && list[cur]) list[cur].classList.add('is-cur');
    }

    function apply() {
        const q = search ? search.value.trim().toLowerCase() : '';
        cards.forEach((card) => {
            card.hidden = !((kind === 'all' || card.dataset.kind === kind) && (!q || card.dataset.name.toLowerCase().indexOf(q) !== -1));
        });
        const n = shown().length;
        if (countEl) countEl.textContent = n + ' مساحة عمل';
        if (emptyEl) emptyEl.hidden = n > 0;
        if (grid) grid.hidden = n === 0;
        setCur(cur);
    }

    /* ---------- القوائم ⋯ ---------- */
    let menuCard = null;
    function closeMenu() {
        document.querySelectorAll('[data-menu].is-open').forEach((menu) => {
            menu.classList.remove('is-open');
            const toggle = menu.parentElement.querySelector('[data-menu-toggle]');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
        menuCard = null;
    }
    function openMenu(card) {
        closeMenu();
        const menu = card && $('[data-menu]', card);
        if (!menu) return;
        menu.classList.add('is-open');
        $('[data-menu-toggle]', card).setAttribute('aria-expanded', 'true');
        menuCard = card;
        const first = menu.querySelector('button');
        if (first) first.focus();
    }
    document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const card = toggle.closest('[data-workspace-card]');
            setCur(shown().indexOf(card));
            toggle.getAttribute('aria-expanded') === 'true' ? closeMenu() : openMenu(card);
        });
    });
    document.addEventListener('click', (event) => { if (!event.target.closest('[data-menu], [data-menu-toggle]')) closeMenu(); });

    /* ---------- البحث والفلاتر ---------- */
    if (search) search.addEventListener('input', () => { cur = 0; apply(); });
    const filterButtons = tabs ? Array.from(tabs.querySelectorAll('[data-filter]')) : [];
    function pick(button) {
        kind = button.dataset.filter;
        filterButtons.forEach((other) => other.setAttribute('aria-pressed', other === button ? 'true' : 'false'));
        cur = 0;
        apply();
    }
    filterButtons.forEach((button) => button.addEventListener('click', () => pick(button)));

    /* ---------- نافذة الإنشاء ونوافذ الأرشفة/التعديل/الاستنساخ ---------- */
    const createModal = document.getElementById('workspaceCreateModal');
    if (newBtn && createModal) {
        newBtn.addEventListener('click', () => {
            closeMenu();
            createModal.showModal();
            const field = $('input[name="name"]', createModal);
            if (field) window.setTimeout(() => field.focus(), 30);
        });
        if (createModal.dataset.open === '1') newBtn.click();
    }
    document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));

    const renameModal = document.getElementById('workspaceRenameModal');
    if (renameModal) {
        const form = $('[data-workspace-rename-form]', renameModal);
        const input = $('[data-rename-input]', renameModal);
        const idField = $('[data-rename-id]', renameModal);
        document.querySelectorAll('[data-open-workspace-rename]').forEach((button) => {
            button.addEventListener('click', () => {
                closeMenu();
                form.action = button.dataset.workspaceAction;
                idField.value = button.dataset.workspaceId;
                input.value = button.dataset.workspaceName;
                renameModal.showModal();
                window.setTimeout(() => { input.focus(); input.select(); }, 30);
            });
        });
        const failed = renameModal.dataset.failedId;
        if (failed) {
            const failedButton = document.querySelector('[data-open-workspace-rename][data-workspace-id="' + failed + '"]');
            if (failedButton) { form.action = failedButton.dataset.workspaceAction; renameModal.showModal(); }
        }
    }

    // أرشفة / استنساخ: أغلق القائمة عند فتح النافذة (منطق النافذتين نفسه في الصفحة)
    document.querySelectorAll('[data-open-workspace-archive], [data-open-chart-clone]').forEach((button) => button.addEventListener('click', closeMenu));

    /* ---------- التنقل ---------- */
    const stops = () => [main, search, tabs, newBtn, ...shown()].filter(Boolean);
    const stopOf = (el) => stops().find((stop) => stop === el || stop.contains(el));
    function focusStop(stop) {
        if (!stop) return;
        if (stop.matches('[data-workspace-card]')) { setCur(shown().indexOf(stop)); stop.focus(); stop.scrollIntoView({ block: 'nearest' }); }
        else if (stop === tabs) (tabs.querySelector('[aria-pressed="true"]') || tabs.querySelector('button')).focus();
        else { stop.focus(); if (stop === search) search.select(); }
    }
    function stepStop(el, d) {
        const list = stops();
        const i = list.indexOf(stopOf(el));
        focusStop(list[(i + d + list.length) % list.length]);
    }
    function nearest(el, dir) {
        const me = stopOf(el);
        if (!me) return null;
        const r = me.getBoundingClientRect();
        const cx = (r.left + r.right) / 2;
        const cy = (r.top + r.bottom) / 2;
        let best = null;
        let bd = 1e9;
        stops().forEach((stop) => {
            if (stop === me) return;
            const b = stop.getBoundingClientRect();
            const dx = (b.left + b.right) / 2 - cx;
            const dy = (b.top + b.bottom) / 2 - cy;
            const same = Math.abs(dy) < 14;
            const ok = dir === 'right' ? same && dx > 4 : dir === 'left' ? same && dx < -4 : dir === 'down' ? dy > 14 : dy < -14;
            if (!ok) return;
            const d = (dir === 'left' || dir === 'right') ? Math.abs(dx) : Math.abs(dy) * 4 + Math.abs(dx);
            if (d < bd) { bd = d; best = stop; }
        });
        return best;
    }
    function enterWorkspace(el) {
        const stop = stopOf(el);
        const target = stop && (stop === main || stop.matches('[data-workspace-card]')) ? stop : curCard();
        const form = target && (target === main ? target.closest('form') : $('form', target));
        if (form) form.requestSubmit();
    }

    document.addEventListener('pointerdown', () => { if (kbd) { kbd = false; setCur(cur); } }, true);
    document.addEventListener('keydown', (e) => {
        if (e.isComposing) return;
        if (!kbd && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Enter', 'Tab'].includes(e.key)) { kbd = true; setCur(cur); }
        const typing = e.target.matches('input, select, textarea');
        const dialog = anyDialog();
        const ctrlEnter = (e.ctrlKey || e.metaKey) && !e.altKey && e.key === 'Enter';

        if (dialog) { // نافذة: Enter = الحقل التالي، وآخر حقل يذهب للزر الرئيسي؛ Ctrl+Enter يحفظ؛ Esc يغلق (المتصفح)
            if (ctrlEnter) {
                e.preventDefault();
                const ok = dialog.querySelector('button[type=submit]:not([disabled]), [data-create-with-default]');
                if (ok) ok.click();
                return;
            }
            if (e.key === 'Enter' && typing && !e.target.matches('textarea')) {
                e.preventDefault();
                const fields = Array.from(dialog.querySelectorAll('input:not([type=hidden]):not([disabled]), select:not([disabled])')).filter((n) => n.getClientRects().length);
                const next = fields[fields.indexOf(e.target) + (e.shiftKey ? -1 : 1)];
                (next || dialog.querySelector('button[type=submit]'))?.focus();
            }
            return;
        }

        if (e.key === 'Escape') {
            if (menuCard) { e.preventDefault(); const card = menuCard; closeMenu(); focusStop(card); return; }
            if (e.target === search) { e.preventDefault(); if (search.value) { search.value = ''; cur = 0; apply(); } else focusStop(curCard()); }
            return;
        }
        if (menuCard) {
            const items = Array.from($('[data-menu]', menuCard).querySelectorAll('button'));
            const i = items.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
            else if (e.key === 'Enter') { e.preventDefault(); items[i]?.click(); }
            return;
        }
        if (ctrlEnter) { e.preventDefault(); enterWorkspace(e.target); return; }
        if (e.code === 'Slash' && !e.ctrlKey && !e.metaKey && !e.altKey && !typing) { e.preventDefault(); focusStop(search); return; }
        if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.code === 'KeyF') { e.preventDefault(); focusStop(search); return; }
        if ((e.key === 'Insert' || e.key === 'F7') && newBtn) { e.preventDefault(); newBtn.click(); return; }
        if (e.ctrlKey || e.altKey || e.metaKey) return;

        if (e.key === 'Enter') { e.preventDefault(); stepStop(e.target, e.shiftKey ? -1 : 1); return; } // Enter = Tab: لا يضغط زرًا (المسافة تضغط)
        if (e.shiftKey) return;

        const map = { ArrowRight: 'right', ArrowLeft: 'left', ArrowDown: 'down', ArrowUp: 'up' };
        const dir = map[e.key];
        if (dir) {
            if (e.target === search && (dir === 'left' || dir === 'right')) { // نص مكتوب: ← → تتحرك مع المؤشر حتى طرفه
                const atEdge = !search.value || (search.selectionStart === search.selectionEnd && (dir === 'left' ? search.selectionEnd === search.value.length : search.selectionStart === 0));
                if (!atEdge) return;
            }
            if (e.target.closest('[data-ws-tabs]') && (dir === 'left' || dir === 'right')) { // RTL: → هو السابق
                const i = filterButtons.indexOf(e.target.closest('button'));
                const n = filterButtons[i + (dir === 'left' ? 1 : -1)];
                e.preventDefault();
                if (n) { n.click(); n.focus(); } else { const stop = nearest(e.target, dir); if (stop) focusStop(stop); }
                return;
            }
            const stop = nearest(e.target, dir);
            e.preventDefault();
            if (stop) focusStop(stop);
            return;
        }
        if (typing) return;
        if (e.key === 'Home') { e.preventDefault(); focusStop(shown()[0]); }
        else if (e.key === 'End') { e.preventDefault(); focusStop(shown().at(-1)); }
        else if (e.key === 'F2') { e.preventDefault(); $('[data-open-workspace-rename]', curCard() || root)?.click(); }
        else if (e.key === 'Delete') { e.preventDefault(); $('[data-open-workspace-archive]', curCard() || root)?.click(); }
        else if (e.key === 'ContextMenu' || (e.shiftKey && e.key === 'F10')) { e.preventDefault(); openMenu(curCard()); }
    });

    // النقر على بطاقة يجعلها الحالية
    grid?.addEventListener('click', (event) => {
        const card = event.target.closest('[data-workspace-card]');
        if (card) setCur(shown().indexOf(card));
    });

    apply();
}

initWorkspaces();

<script>
(function () {
    var root = document.getElementById('cardBuilder');
    if (!root) return;

    var PX_PER_MM = parseFloat(root.dataset.pxPerMm);
    var DESIGN_ID = root.dataset.designId;
    var SAVE_URL = root.dataset.saveUrl;
    var PREVIEW_URL = root.dataset.previewUrl;
    var FIELDS = JSON.parse(root.dataset.fields || '[]');
    var IDENTIFIER_FIELDS = JSON.parse(root.dataset.identifierFields || '[]');
    var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    var canvas = document.getElementById('cardCanvas');
    var layersList = document.getElementById('layersList');
    var propertiesPanel = document.getElementById('propertiesPanel');
    var previewItemSelect = document.getElementById('previewItemSelect');
    var saveBtn = document.getElementById('saveLayoutBtn');
    var saveStatus = document.getElementById('builderSaveStatus');

    var elements = JSON.parse(root.dataset.initialElements || '[]');
    // تحديد متعدد: مصفوفة معرّفات بدل معرّف واحد — Shift+نقر يضيف/يزيل عنصر من التحديد،
    // ونقر عادي على عنصر خارج التحديد الحالي يستبدله بعنصر واحد (نفس سلوك أدوات التصميم المعتادة).
    var selectedIds = [];
    var previewValues = {};
    var elIdCounter = 1;

    function isSelected(id) { return selectedIds.indexOf(id) !== -1; }

    function mmToPx(mm) { return mm * PX_PER_MM; }
    function pxToMm(px) { return Math.round((px / PX_PER_MM) * 2) / 2; } // يقرّب لأقرب نصف مم

    function nextZIndex() {
        return elements.reduce(function (max, el) { return Math.max(max, el.z_index || 0); }, 0) + 1;
    }

    function defaultProps(type) {
        switch (type) {
            case 'text':
                return { content: 'نص', font_size: 10, color: '#000000', bold: false, text_align: 'right' };
            case 'dynamic_text':
                return { field_key: FIELDS[0] ? FIELDS[0].key : '', prefix: '', suffix: '', fallback_text: '', hide_if_empty: false, font_size: 10, color: '#000000', bold: false, text_align: 'right' };
            case 'rectangle':
                return { background_color: '#f1f5f9', border_color: '#94a3b8', border_width: 1 };
            case 'line':
                return { color: '#000000', thickness: 1 };
            case 'barcode':
                return { field_key: IDENTIFIER_FIELDS[0] || '', show_text: true };
            case 'qr_code':
                return { field_key: IDENTIFIER_FIELDS[0] || '' };
            default:
                return {};
        }
    }

    function defaultSize(type) {
        switch (type) {
            case 'barcode': return { width: 30, height: 12 };
            case 'qr_code': return { width: 15, height: 15 };
            case 'line': return { width: 20, height: 0.5 };
            case 'rectangle': return { width: 20, height: 10 };
            default: return { width: 25, height: 6 };
        }
    }

    function addElement(type) {
        var size = defaultSize(type);
        var el = {
            id: 'el_' + (elIdCounter++) + '_' + Date.now(),
            type: type,
            x: 2, y: 2,
            width: size.width, height: size.height,
            z_index: nextZIndex(),
            props: defaultProps(type),
        };
        elements.push(el);
        selectedIds = [el.id];
        render();
    }

    function findElement(id) {
        for (var i = 0; i < elements.length; i++) if (elements[i].id === id) return elements[i];
        return null;
    }

    function removeElements(ids) {
        elements = elements.filter(function (el) { return ids.indexOf(el.id) === -1; });
        selectedIds = selectedIds.filter(function (id) { return ids.indexOf(id) === -1; });
        render();
    }

    function fieldLabel(key) {
        for (var i = 0; i < FIELDS.length; i++) if (FIELDS[i].key === key) return FIELDS[i].label;
        return key;
    }

    // ===== العرض =====

    function elementText(el) {
        if (el.type === 'text') return el.props.content || '';
        if (el.type === 'dynamic_text') {
            var value = previewValues[el.props.field_key];
            if (value === undefined) value = '{' + '{ ' + fieldLabel(el.props.field_key) + ' }' + '}';
            if (value === '' && el.props.fallback_text) value = el.props.fallback_text;
            return (el.props.prefix || '') + value + (el.props.suffix || '');
        }
        return '';
    }

    function renderElementNode(el) {
        var node = document.createElement('div');
        node.className = 'cb-element' + (isSelected(el.id) ? ' is-selected' : '');
        node.dataset.elId = el.id;
        node.style.left = mmToPx(el.x) + 'px';
        node.style.top = mmToPx(el.y) + 'px';
        node.style.width = mmToPx(el.width) + 'px';
        node.style.height = mmToPx(el.height) + 'px';
        node.style.zIndex = el.z_index;

        if (el.type === 'text' || el.type === 'dynamic_text') {
            node.style.fontSize = (el.props.font_size || 10) + 'px';
            node.style.color = el.props.color || '#000';
            node.style.fontWeight = el.props.bold ? '800' : '500';
            node.style.textAlign = el.props.text_align || 'right';
            node.style.overflow = 'hidden';
            node.style.lineHeight = '1.15';
            node.style.whiteSpace = 'nowrap';
            node.textContent = elementText(el);
        } else if (el.type === 'rectangle') {
            node.style.background = el.props.background_color || 'transparent';
            node.style.border = (el.props.border_width || 0) + 'px solid ' + (el.props.border_color || '#000');
        } else if (el.type === 'line') {
            node.style.borderTop = (el.props.thickness || 1) + 'px solid ' + (el.props.color || '#000');
        } else if (el.type === 'barcode') {
            node.style.background = 'repeating-linear-gradient(90deg,#000 0 2px,#fff 2px 4px)';
            node.style.display = 'flex';
            node.style.alignItems = 'flex-end';
            node.style.justifyContent = 'center';
            node.style.fontSize = '7px';
            node.style.color = '#334155';
            var label = document.createElement('span');
            label.style.background = '#fff';
            label.style.padding = '0 2px';
            label.textContent = previewValues[el.props.field_key] || fieldLabel(el.props.field_key);
            node.style.background = 'repeating-linear-gradient(90deg,#000 0 2px,#fff 2px 4px)';
            node.appendChild(label);
        } else if (el.type === 'qr_code') {
            node.style.background = '#fff';
            node.style.border = '1px solid #cbd5e1';
            node.style.display = 'flex';
            node.style.alignItems = 'center';
            node.style.justifyContent = 'center';
            node.innerHTML = '<i data-lucide="qr-code" style="width:70%;height:70%;color:#334155"></i>';
        }

        var handle = document.createElement('div');
        handle.className = 'cb-resize-handle';
        handle.addEventListener('mousedown', function (e) { startResize(e, el); });
        node.appendChild(handle);

        node.addEventListener('mousedown', function (e) {
            if (e.target === handle) return;
            if (e.shiftKey) {
                var idx = selectedIds.indexOf(el.id);
                if (idx === -1) selectedIds.push(el.id); else selectedIds.splice(idx, 1);
            } else if (selectedIds.indexOf(el.id) === -1) {
                // نقر عادي على عنصر خارج التحديد الحالي يستبدله؛ نقر عادي على عنصر
                // أصلًا داخل تحديد متعدد يبقي المجموعة كاملة محددة (يقدر يسحبها كلها سوا)
                selectedIds = [el.id];
            }
            startDrag(e, el);
            renderLayers();
            renderProperties();
        });

        return node;
    }

    function render() {
        canvas.querySelectorAll('.cb-element').forEach(function (n) { n.remove(); });
        elements.slice().sort(function (a, b) { return (a.z_index || 0) - (b.z_index || 0); }).forEach(function (el) {
            canvas.appendChild(renderElementNode(el));
        });
        if (window.lucide) window.lucide.createIcons();
        renderLayers();
        renderProperties();
    }

    var TYPE_LABELS = { text: 'نص ثابت', dynamic_text: 'نص من بيانات', rectangle: 'مستطيل', line: 'خط', barcode: 'باركود', qr_code: 'QR' };
    var TYPE_ICONS = { text: 'type', dynamic_text: 'database', rectangle: 'square', line: 'minus', barcode: 'barcode', qr_code: 'qr-code' };

    function renderLayers() {
        layersList.innerHTML = '';
        if (!elements.length) {
            layersList.innerHTML = '<p class="px-1 text-[11px] text-slate-400">ما فيه عناصر بعد</p>';
            return;
        }
        elements.slice().sort(function (a, b) { return (b.z_index || 0) - (a.z_index || 0); }).forEach(function (el) {
            var row = document.createElement('div');
            row.className = 'cb-layer-row' + (isSelected(el.id) ? ' is-selected' : '');
            row.innerHTML = '<i data-lucide="' + TYPE_ICONS[el.type] + '" style="width:13px;height:13px;flex-shrink:0"></i><span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + TYPE_LABELS[el.type] + (el.type === 'dynamic_text' || el.type === 'barcode' || el.type === 'qr_code' ? (': ' + fieldLabel(el.props.field_key)) : '') + '</span>';
            row.addEventListener('click', function (e) {
                if (e.shiftKey) {
                    var idx = selectedIds.indexOf(el.id);
                    if (idx === -1) selectedIds.push(el.id); else selectedIds.splice(idx, 1);
                } else {
                    selectedIds = [el.id];
                }
                render();
            });
            layersList.appendChild(row);
        });
        if (window.lucide) window.lucide.createIcons();
    }

    // ===== لوحة الخصائص =====

    function propField(label, inputHtml) {
        return '<div><label class="cb-prop-label">' + label + '</label>' + inputHtml + '</div>';
    }

    function fieldOptions(list, selected) {
        return list.map(function (f) {
            var key = typeof f === 'string' ? f : f.key;
            var label = typeof f === 'string' ? fieldLabel(f) : f.label;
            return '<option value="' + key + '"' + (key === selected ? ' selected' : '') + '>' + label + '</option>';
        }).join('');
    }

    function renderMultiSelectProperties() {
        var html = '<p class="px-1 py-2 text-xs font-bold text-slate-700">' + selectedIds.length + ' عناصر محددة</p>';
        html += '<p class="px-1 pb-3 text-[11px] leading-5 text-slate-400">اسحب أي عنصر منها لتحريك المجموعة كاملة معًا بنفس المسافة. Shift+نقر على عنصر يضيفه أو يزيله من التحديد.</p>';
        html += '<button type="button" id="deleteSelectedBtn" class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-600 transition hover:bg-red-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i> حذف العناصر المحددة</button>';
        propertiesPanel.innerHTML = html;
        if (window.lucide) window.lucide.createIcons();
        document.getElementById('deleteSelectedBtn').addEventListener('click', function () {
            removeElements(selectedIds.slice());
        });
    }

    function renderProperties() {
        if (selectedIds.length > 1) {
            renderMultiSelectProperties();
            return;
        }

        var el = findElement(selectedIds[0]);
        if (!el) {
            propertiesPanel.innerHTML = '<p class="px-1 py-6 text-center text-slate-400">اختر عنصرًا من الكانفاس أو الطبقات لتعديل خصائصه</p>';
            return;
        }

        var html = '';
        html += '<div class="cb-prop-row">' +
            propField('X (مم)', '<input type="number" step="0.5" class="cb-prop-input" data-prop="x" value="' + el.x + '">') +
            propField('Y (مم)', '<input type="number" step="0.5" class="cb-prop-input" data-prop="y" value="' + el.y + '">') +
            '</div>';
        html += '<div class="cb-prop-row">' +
            propField('العرض (مم)', '<input type="number" step="0.5" min="1" class="cb-prop-input" data-prop="width" value="' + el.width + '">') +
            propField('الطول (مم)', '<input type="number" step="0.5" min="0.2" class="cb-prop-input" data-prop="height" value="' + el.height + '">') +
            '</div>';

        if (el.type === 'text') {
            html += propField('النص', '<textarea class="cb-prop-input" rows="2" data-prop="content">' + (el.props.content || '') + '</textarea>');
        }
        if (el.type === 'dynamic_text') {
            html += propField('الحقل', '<select class="cb-prop-input" data-prop="field_key">' + fieldOptions(FIELDS, el.props.field_key) + '</select>');
            html += '<div class="cb-prop-row">' +
                propField('قبل النص', '<input type="text" class="cb-prop-input" data-prop="prefix" value="' + (el.props.prefix || '') + '">') +
                propField('بعد النص', '<input type="text" class="cb-prop-input" data-prop="suffix" value="' + (el.props.suffix || '') + '">') +
                '</div>';
        }
        if (el.type === 'text' || el.type === 'dynamic_text') {
            html += '<div class="cb-prop-row">' +
                propField('حجم الخط', '<input type="number" min="4" max="72" class="cb-prop-input" data-prop="font_size" value="' + (el.props.font_size || 10) + '">') +
                propField('اللون', '<input type="color" class="cb-prop-input" data-prop="color" value="' + (el.props.color || '#000000') + '">') +
                '</div>';
            html += '<div class="cb-prop-row">' +
                propField('المحاذاة', '<select class="cb-prop-input" data-prop="text_align"><option value="right"' + (el.props.text_align === 'right' ? ' selected' : '') + '>يمين</option><option value="center"' + (el.props.text_align === 'center' ? ' selected' : '') + '>وسط</option><option value="left"' + (el.props.text_align === 'left' ? ' selected' : '') + '>يسار</option></select>') +
                propField('عريض', '<select class="cb-prop-input" data-prop="bold"><option value="0"' + (!el.props.bold ? ' selected' : '') + '>لا</option><option value="1"' + (el.props.bold ? ' selected' : '') + '>نعم</option></select>') +
                '</div>';
        }
        if (el.type === 'rectangle') {
            html += '<div class="cb-prop-row">' +
                propField('لون التعبئة', '<input type="color" class="cb-prop-input" data-prop="background_color" value="' + (el.props.background_color || '#f1f5f9') + '">') +
                propField('لون الحد', '<input type="color" class="cb-prop-input" data-prop="border_color" value="' + (el.props.border_color || '#94a3b8') + '">') +
                '</div>';
            html += propField('سماكة الحد', '<input type="number" min="0" max="10" class="cb-prop-input" data-prop="border_width" value="' + (el.props.border_width || 1) + '">');
        }
        if (el.type === 'line') {
            html += propField('اللون', '<input type="color" class="cb-prop-input" data-prop="color" value="' + (el.props.color || '#000000') + '">');
            html += propField('السماكة (مم)', '<input type="number" step="0.1" min="0.1" class="cb-prop-input" data-prop="thickness" value="' + (el.props.thickness || 1) + '">');
        }
        if (el.type === 'barcode') {
            html += propField('الحقل (معرّف فقط)', '<select class="cb-prop-input" data-prop="field_key">' + fieldOptions(IDENTIFIER_FIELDS, el.props.field_key) + '</select>');
        }
        if (el.type === 'qr_code') {
            html += propField('الحقل (معرّف فقط)', '<select class="cb-prop-input" data-prop="field_key">' + fieldOptions(IDENTIFIER_FIELDS, el.props.field_key) + '</select>');
        }

        html += '<button type="button" id="deleteElementBtn" class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-600 transition hover:bg-red-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i> حذف العنصر</button>';

        propertiesPanel.innerHTML = html;
        if (window.lucide) window.lucide.createIcons();

        propertiesPanel.querySelectorAll('[data-prop]').forEach(function (input) {
            input.addEventListener('input', function () { applyPropChange(el, input); });
            input.addEventListener('change', function () { applyPropChange(el, input); });
        });
        var delBtn = document.getElementById('deleteElementBtn');
        if (delBtn) delBtn.addEventListener('click', function () { removeElements([el.id]); });
    }

    function applyPropChange(el, input) {
        var prop = input.dataset.prop;
        var value = input.value;
        if (['x', 'y', 'width', 'height'].indexOf(prop) !== -1) {
            el[prop] = parseFloat(value) || 0;
        } else if (prop === 'font_size' || prop === 'border_width') {
            el.props[prop] = parseInt(value, 10) || 0;
        } else if (prop === 'thickness') {
            el.props[prop] = parseFloat(value) || 0;
        } else if (prop === 'bold') {
            el.props[prop] = value === '1';
        } else {
            el.props[prop] = value;
        }
        renderElementInPlace(el.id);
        if (window.lucide) window.lucide.createIcons();
        renderLayers();
    }

    function renderElementInPlace(id) {
        var node = canvas.querySelector('[data-el-id="' + id + '"]');
        var el = findElement(id);
        if (node && el) {
            var fresh = renderElementNode(el);
            node.replaceWith(fresh);
        }
    }

    // ===== السحب والتحجيم =====

    var dragState = null;

    function startDrag(e, el) {
        e.preventDefault();
        // يحفظ موضع البداية لكل عنصر بالتحديد الحالي (مو بس العنصر المضغوط عليه) — عشان
        // سحب أي عنصر من مجموعة محددة يحرّك المجموعة كاملة بنفس المسافة معًا.
        var origins = {};
        selectedIds.forEach(function (id) {
            var target = findElement(id);
            if (target) origins[id] = { x: target.x, y: target.y };
        });
        if (!origins[el.id]) origins[el.id] = { x: el.x, y: el.y };
        dragState = { mode: 'move', startX: e.clientX, startY: e.clientY, origins: origins };
        document.addEventListener('mousemove', onDragMove);
        document.addEventListener('mouseup', onDragEnd);
    }

    function startResize(e, el) {
        e.preventDefault();
        e.stopPropagation();
        selectedIds = [el.id];
        dragState = { mode: 'resize', el: el, startX: e.clientX, startY: e.clientY, origW: el.width, origH: el.height };
        document.addEventListener('mousemove', onDragMove);
        document.addEventListener('mouseup', onDragEnd);
    }

    function onDragMove(e) {
        if (!dragState) return;
        var deltaXMm = pxToMm(e.clientX - dragState.startX);
        var deltaYMm = pxToMm(e.clientY - dragState.startY);

        if (dragState.mode === 'move') {
            Object.keys(dragState.origins).forEach(function (id) {
                var target = findElement(id);
                var origin = dragState.origins[id];
                if (target) {
                    target.x = Math.max(0, origin.x + deltaXMm);
                    target.y = Math.max(0, origin.y + deltaYMm);
                }
            });
            Object.keys(dragState.origins).forEach(renderElementInPlace);
        } else {
            dragState.el.width = Math.max(1, dragState.origW + deltaXMm);
            dragState.el.height = Math.max(0.2, dragState.origH + deltaYMm);
            renderElementInPlace(dragState.el.id);
        }
        if (window.lucide) window.lucide.createIcons();
    }

    function onDragEnd() {
        dragState = null;
        document.removeEventListener('mousemove', onDragMove);
        document.removeEventListener('mouseup', onDragEnd);
        renderProperties();
    }

    canvas.addEventListener('mousedown', function (e) {
        if (e.target === canvas) {
            selectedIds = [];
            render();
        }
    });

    document.querySelectorAll('[data-add-element]').forEach(function (btn) {
        btn.addEventListener('click', function () { addElement(btn.dataset.addElement); });
    });

    // ===== المعاينة ببيانات قطعة حقيقية =====

    var previewSearchInput = document.createElement('input');
    previewSearchInput.type = 'text';
    previewSearchInput.placeholder = 'ابحث بكود القطعة للمعاينة...';
    previewSearchInput.className = 'rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-600 outline-none focus:border-[#A8B0BB]';
    previewItemSelect.replaceWith(previewSearchInput);

    var previewResultsBox = document.createElement('div');
    previewResultsBox.style.position = 'absolute';
    previewResultsBox.style.zIndex = '100';
    previewResultsBox.className = 'mt-1 max-h-52 w-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg';
    previewResultsBox.hidden = true;
    previewSearchInput.insertAdjacentElement('afterend', previewResultsBox);

    var previewDebounce = null;
    previewSearchInput.addEventListener('input', function () {
        window.clearTimeout(previewDebounce);
        var term = previewSearchInput.value.trim();
        if (term.length < 2) { previewResultsBox.hidden = true; return; }
        previewDebounce = window.setTimeout(function () {
            fetch('{{ route('items.search') }}?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } })
                .then(function (res) { return res.json(); })
                .then(function (items) {
                    previewResultsBox.innerHTML = '';
                    items.forEach(function (item) {
                        var row = document.createElement('button');
                        row.type = 'button';
                        row.className = 'block w-full rounded-lg px-2.5 py-1.5 text-right text-xs font-semibold text-slate-700 hover:bg-slate-50';
                        row.textContent = item.item_code + ' — ' + (item.name || '');
                        row.addEventListener('click', function () {
                            previewSearchInput.value = item.item_code;
                            previewResultsBox.hidden = true;
                            loadPreviewValues(item.id);
                        });
                        previewResultsBox.appendChild(row);
                    });
                    previewResultsBox.hidden = items.length === 0;
                });
        }, 250);
    });

    document.addEventListener('click', function (e) {
        if (e.target !== previewSearchInput) previewResultsBox.hidden = true;
    });

    function loadPreviewValues(itemId) {
        var url = PREVIEW_URL + (itemId ? '?item_id=' + itemId : '');
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                previewValues = data.fields || {};
                render();
            });
    }

    // ===== الحفظ =====

    saveBtn.addEventListener('click', function () {
        saveBtn.disabled = true;
        fetch(SAVE_URL, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
            body: JSON.stringify({ layout_json: { version: 1, elements: elements } }),
        })
            .then(function (res) { return res.json(); })
            .then(function () {
                saveStatus.textContent = 'تم الحفظ';
                saveStatus.style.opacity = '1';
                window.setTimeout(function () { saveStatus.style.opacity = '0'; }, 2000);
            })
            .catch(function () {
                saveStatus.textContent = 'تعذّر الحفظ';
                saveStatus.className = 'text-xs font-semibold text-red-600';
                saveStatus.style.opacity = '1';
            })
            .finally(function () { saveBtn.disabled = false; });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Delete' && selectedIds.length && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'SELECT') {
            removeElements(selectedIds.slice());
        }
    });

    loadPreviewValues(null);
    render();
})();
</script>

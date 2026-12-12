(function () {
    function boot(root) {
        const payloadNode = root.querySelector('.dg-pdf-editor__payload');
        if (!payloadNode) return;

        const state = JSON.parse(payloadNode.textContent || '{}');
        state.fields = Array.isArray(state.fields) ? state.fields : [];
        state.pages = Array.isArray(state.pages) ? state.pages : [];
        state.availableFields = Array.isArray(state.availableFields) ? state.availableFields : [];
        state.currentPage = state.pages[0] ? state.pages[0].number : 1;
        state.selectedFieldId = state.fields[0] ? state.fields[0].id || '__new_0' : null;

        const saveButton = root.querySelector('.dg-pdf-editor__save');
        const removeButton = root.querySelector('.dg-pdf-editor__remove');
        const pageNav = root.querySelector('.dg-pdf-editor__pages-nav');
        const palette = root.querySelector('.dg-pdf-editor__fields-palette');
        const pagesWrap = root.querySelector('.dg-pdf-editor__pages');
        const form = root.querySelector('.dg-pdf-editor__form');
        const modal = root.querySelector('.dg-pdf-editor__modal');
        const modalBackdrop = root.querySelector('.dg-pdf-editor__modal-backdrop');
        const modalCloseButtons = root.querySelectorAll('.dg-pdf-editor__modal-close');
        const status = document.createElement('div');
        status.className = 'dg-pdf-editor__status';
        status.setAttribute('role', 'status');
        root.querySelector('.dg-pdf-editor__sidebar-header').appendChild(status);

        function clearSavedStatus() {
            if (status.textContent === 'Layout saved.') status.textContent = '';
        }

        function fieldKey(field, index) {
            return field.id || field._clientId || ('__new_' + index);
        }

        function normalizeColor(color) {
            if (!color) return '#000000';
            if (color.charAt(0) === '#') return color;
            const parts = color.split(',').map(Number);
            if (parts.length !== 3) return '#000000';
            return '#' + parts.map(function (value) {
                const safe = Math.max(0, Math.min(255, value || 0));
                return safe.toString(16).padStart(2, '0');
            }).join('');
        }

        function serializeColor(color) {
            const normalized = normalizeColor(color).replace('#', '');
            return [
                parseInt(normalized.substring(0, 2), 16),
                parseInt(normalized.substring(2, 4), 16),
                parseInt(normalized.substring(4, 6), 16)
            ].join(',');
        }

        function getSelectedField() {
            return state.fields.find(function (field, index) {
                return fieldKey(field, index) === state.selectedFieldId;
            }) || null;
        }

        function countForField(name) {
            return state.fields.filter(function (field) { return field.field === name; }).length;
        }

        function renderPageNav() {
            pageNav.innerHTML = '';
            state.pages.forEach(function (page) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = 'Page ' + page.number;
                if (page.number === state.currentPage) button.classList.add('is-active');
                button.addEventListener('click', function () {
                    state.currentPage = page.number;
                    renderAll();
                });
                pageNav.appendChild(button);
            });
        }

        function renderPalette() {
            palette.innerHTML = '';
            state.availableFields.forEach(function (group) {
                const wrap = document.createElement('div');
                wrap.className = 'dg-pdf-editor__palette-group';
                const title = document.createElement('h3');
                title.textContent = group.label || group.name;
                wrap.appendChild(title);

                (group.fields || []).forEach(function (fieldDefinition) {
                    const row = document.createElement('div');
                    row.className = 'dg-pdf-editor__palette-item';
                    const meta = document.createElement('div');
                    const strong = document.createElement('strong');
                    strong.textContent = fieldDefinition.label || fieldDefinition.name;
                    const small = document.createElement('small');
                    small.textContent = countForField(fieldDefinition.name) + ' placed';
                    meta.appendChild(strong);
                    meta.appendChild(document.createElement('br'));
                    meta.appendChild(small);

                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = 'Add';
                    button.addEventListener('click', function () {
                        const page = state.pages.find(function (item) { return item.number === state.currentPage; }) || state.pages[0];
                        const next = {
                            _clientId: String(Date.now()) + Math.random(),
                            field: fieldDefinition.name,
                            label: fieldDefinition.label || fieldDefinition.name,
                            type: fieldDefinition.type || null,
                            x: page ? page.width / 2 : 40,
                            y: page ? page.height / 2 : 40,
                            page: state.currentPage,
                            size: 12,
                            align: 'left',
                            color: '0,0,0',
                            textTransform: 'none'
                        };
                        state.fields.push(next);
                        clearSavedStatus();
                        state.selectedFieldId = fieldKey(next, state.fields.length - 1);
                        renderAll();
                    });

                    row.appendChild(meta);
                    row.appendChild(button);
                    wrap.appendChild(row);
                });
                palette.appendChild(wrap);
            });
        }

        function renderPages() {
            state.pages.forEach(function (page) {
                const pageNode = pagesWrap.querySelector('[data-page="' + page.number + '"]');
                if (!pageNode) return;
                const overlay = pageNode.querySelector('.dg-pdf-editor__overlay');
                if (!overlay) return;
                overlay.innerHTML = '';

                state.fields.forEach(function (field, index) {
                    if ((field.page || 1) !== page.number) return;
                    const node = document.createElement('div');
                    node.className = 'dg-pdf-editor__field';
                    if (fieldKey(field, index) === state.selectedFieldId) node.classList.add('is-selected');
                    const label = document.createElement('span');
                    label.className = 'dg-pdf-editor__field-label';
                    label.textContent = field.label || field.field;
                    const editButton = document.createElement('button');
                    editButton.type = 'button';
                    editButton.className = 'dg-pdf-editor__field-edit';
                    editButton.textContent = 'Edit';
                    editButton.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        state.selectedFieldId = node.dataset.key;
                        openModal();
                    });
                    node.appendChild(label);
                    node.appendChild(editButton);
                    node.style.left = ((field.x / page.width) * 100) + '%';
                    node.style.top = ((field.y / page.height) * 100) + '%';
                    node.style.color = normalizeColor(field.color);
                    applyPdfMetrics(node, overlay, page, field);
                    node.dataset.key = fieldKey(field, index);
                    node.addEventListener('click', function () {
                        state.selectedFieldId = node.dataset.key;
                        renderAll();
                    });
                    bindDragging(node, overlay, page, field);
                    overlay.appendChild(node);
                });
            });
        }

        // Mirror TCPDF's Text(x, y): (x, y) is the top-left corner of a text cell (shifted left by
        // half / full text width for center / right alignment, see PdfHelper::pdfXPosition), the
        // cell is fontSize * K_CELL_HEIGHT_RATIO high and the text starts after the default
        // horizontal cell padding. Page dimensions are in mm, the font size is in pt.
        const PT_TO_MM = 25.4 / 72;
        const PDF_CELL_PADDING_X = 1; // mm, TCPDF default (10mm margin / 10)
        const PDF_CELL_HEIGHT_RATIO = 1.25;

        function applyPdfMetrics(node, overlay, page, field) {
            const pxPerUnit = (overlay.clientWidth || 900) / (page.width || 1);
            node.style.fontSize = ((field.size || 12) * PT_TO_MM * pxPerUnit) + 'px';
            node.style.lineHeight = String(PDF_CELL_HEIGHT_RATIO);
            node.style.marginLeft = (PDF_CELL_PADDING_X * pxPerUnit) + 'px';
            const shift = field.align === 'center' ? '-50%' : (field.align === 'right' ? '-100%' : '0');
            node.style.transform = 'translateX(' + shift + ')';
        }

        function openModal() {
            if (!modal) return;
            renderForm();
            modal.hidden = false;
            document.body.classList.add('dg-pdf-editor-modal-open');
        }

        function closeModal() {
            if (!modal) return;
            modal.hidden = true;
            document.body.classList.remove('dg-pdf-editor-modal-open');
        }

        function bindDragging(node, overlay, page, field) {
            let dragging = false;
            let scheduledUpdate = null;
            // Distance between the pointer and the field anchor, so grabbing doesn't make it jump.
            let grabOffsetX = 0;
            let grabOffsetY = 0;

            function applyFieldPosition(event) {
                const rect = overlay.getBoundingClientRect();
                const x = Math.max(0, Math.min(rect.width, event.clientX - grabOffsetX - rect.left));
                const y = Math.max(0, Math.min(rect.height, event.clientY - grabOffsetY - rect.top));
                const nextX = Number(((x / rect.width) * page.width).toFixed(2));
                const nextY = Number(((y / rect.height) * page.height).toFixed(2));

                field.x = nextX;
                field.y = nextY;
                field.page = page.number;
                clearSavedStatus();

                node.style.left = ((nextX / page.width) * 100) + '%';
                node.style.top = ((nextY / page.height) * 100) + '%';

                if (state.selectedFieldId === node.dataset.key) {
                    renderForm();
                }
            }

            function stopDragging(event) {
                dragging = false;
                scheduledUpdate = null;
                if (node.hasPointerCapture && node.hasPointerCapture(event.pointerId)) {
                    node.releasePointerCapture(event.pointerId);
                }
            }

            node.addEventListener('pointerdown', function (event) {
                if (event.target && event.target.closest('.dg-pdf-editor__field-edit')) {
                    return;
                }
                const key = node.dataset.key;
                if (key && state.selectedFieldId !== key) {
                    state.selectedFieldId = key;
                    renderPages();
                    renderForm();
                }

                const rect = overlay.getBoundingClientRect();
                grabOffsetX = event.clientX - (rect.left + (field.x / page.width) * rect.width);
                grabOffsetY = event.clientY - (rect.top + (field.y / page.height) * rect.height);

                dragging = true;
                event.preventDefault();
                if (node.setPointerCapture) {
                    node.setPointerCapture(event.pointerId);
                }
            });

            node.addEventListener('pointermove', function (event) {
                if (!dragging) return;
                event.preventDefault();

                if (scheduledUpdate !== null) return;
                scheduledUpdate = requestAnimationFrame(function () {
                    scheduledUpdate = null;
                    applyFieldPosition(event);
                });
            });

            node.addEventListener('pointerup', stopDragging);
            node.addEventListener('pointercancel', stopDragging);
            node.addEventListener('lostpointercapture', function () {
                dragging = false;
                scheduledUpdate = null;
            });
        }

        function renderForm() {
            const field = getSelectedField();
            Array.from(form.elements).forEach(function (element) {
                if (!element.name) return;
                if (!field) {
                    element.value = '';
                    element.disabled = true;
                    return;
                }
                element.disabled = false;
                if (element.name === 'color') {
                    element.value = normalizeColor(field.color);
                    return;
                }
                element.value = field[element.name] == null ? '' : field[element.name];
                // Empty/unknown values (e.g. textTransform '') fall back to the first option.
                if (element.tagName === 'SELECT' && element.selectedIndex === -1) {
                    element.selectedIndex = 0;
                }
            });
        }

        // The PDF is loaded through a blob: URL instead of pointing the iframes at the server URL:
        // the server may send X-Frame-Options: DENY, and huge data: URIs render blank in Chromium.
        function loadPdfFrames() {
            const frames = Array.from(root.querySelectorAll('iframe[data-pdf-fragment]'));
            if (!frames.length || !state.pdfSource) return;

            fetch(state.pdfSource, { credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) throw new Error('PDF request failed');
                    return response.blob();
                })
                .then(function (blob) {
                    const url = URL.createObjectURL(new Blob([blob], { type: 'application/pdf' }));
                    frames.forEach(function (frame) {
                        frame.src = url + frame.getAttribute('data-pdf-fragment');
                    });
                })
                .catch(function () {
                    status.textContent = 'Unable to load the PDF preview.';
                });
        }

        function renderAll() {
            renderPageNav();
            renderPalette();
            renderPages();
            renderForm();
        }

        form.addEventListener('input', function (event) {
            const field = getSelectedField();
            if (!field || !event.target.name) return;
            const name = event.target.name;
            let value = event.target.value;
            if (name === 'color') {
                value = serializeColor(value);
            } else if (['x', 'y', 'size', 'page'].indexOf(name) !== -1) {
                value = Number(value);
            }
            field[name] = value;
            clearSavedStatus();
            renderPages();
            renderPalette();
        });

        removeButton.addEventListener('click', function () {
            if (!state.selectedFieldId) return;
            clearSavedStatus();
            state.fields = state.fields.filter(function (field, index) {
                return fieldKey(field, index) !== state.selectedFieldId;
            });
            state.selectedFieldId = state.fields[0] ? fieldKey(state.fields[0], 0) : null;
            renderAll();
            closeModal();
        });

        modalCloseButtons.forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        if (modalBackdrop) {
            modalBackdrop.addEventListener('click', closeModal);
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.hidden) {
                closeModal();
            }
        });

        saveButton.addEventListener('click', function () {
            const saveUrl = root.dataset.saveUrl;
            if (!saveUrl) {
                status.textContent = 'No save URL configured.';
                return;
            }

            saveButton.disabled = true;
            status.textContent = 'Saving…';
            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ fields: state.fields })
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Save failed');
                    return response.json();
                })
                .then(function (response) {
                    if (!Array.isArray(response.fields)) throw new Error('Invalid save response');
                    state.fields = response.fields;
                    state.availableFields = Array.isArray(response.availableFields) ? response.availableFields : state.availableFields;
                    state.selectedFieldId = state.fields[0] ? fieldKey(state.fields[0], 0) : null;
                    status.textContent = 'Layout saved.';
                    renderAll();
                })
                .catch(function () {
                    status.textContent = 'Failed to save layout.';
                })
                .finally(function () {
                    saveButton.disabled = false;
                });
        });

        // Field font sizes depend on the rendered page width.
        if (typeof window !== 'undefined') window.addEventListener('resize', renderPages);

        renderAll();
        loadPdfFrames();
    }

    document.querySelectorAll('.dg-pdf-editor').forEach(boot);
})();

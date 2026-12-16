<script>
(function () {
    const CONFIG = window.__PC_LISTING__ || {};
    const AJAX_URL = CONFIG.ajaxUrl || '/laptopre/mayban_filter';
    const PRODUCT_TYPE = CONFIG.productType || 'may-ban';
    const CATEGORY_SLUG = CONFIG.categorySlug || '';
    const BASE_PREFIX = CONFIG.basePrefix || 'may-ban-';
    let selectedFilters = {};
    let currentPage = CONFIG.page || 1;
    let isLoading = false;
    let currentAbort = null;

    const $grid = () => document.getElementById('related-products');
    const $pag = () => document.getElementById('pagination-container');
    const $empty = () => document.getElementById('empty-state-container');
    const $btnMore = () => document.getElementById('btn-load-more');

    function getSortValue() {
        const g = document.querySelector('input[name="sap-xep-gia"]:checked');
        if (g) return g.value;
        const s = document.querySelector('input[name="sap-xep-theo"]:checked');
        return s ? s.value : 'noi-bat';
    }

    function applyCounts(counts) {
        if (!counts) return;
        document.querySelectorAll('.filter-criteria-wrapper input[type="radio"], .tgdd-needs-row input[type="radio"], .tgdd-brands-row input[type="radio"]').forEach(function (radio) {
            const name = radio.getAttribute('name');
            const val = (radio.value || '').toLowerCase();
            if (!val || val === 'tat-ca' || name === 'sap-xep-theo' || name === 'sap-xep-gia') return;
            const key = name + '|' + val;
            if (!Object.prototype.hasOwnProperty.call(counts, key)) return;
            const count = counts[key];
            const label = radio.closest('label');
            if (!label) return;
            if (!label.closest('.tgdd-brands-row')) {
                let span = label.querySelector('.filter-count');
                if (!span) {
                    span = document.createElement('span');
                    span.className = 'filter-count text-danger';
                    span.style.cssText = 'font-size:13px;font-weight:bold;margin-left:4px;';
                    label.appendChild(span);
                }
                span.textContent = '(' + count + ')';
            }
            label.style.opacity = count === 0 ? '0.4' : '1';
        });
    }

    function updateTags() {
        const container = document.getElementById('filter-tags');
        const area = document.getElementById('active-filters-area');
        if (!container || !area) return;
        let html = '';
        let has = false;
        Object.keys(selectedFilters).forEach(function (key) {
            if (key === 'sap-xep-theo' || key === 'sap-xep-gia') return;
            has = true;
            const txt = String(selectedFilters[key]).replace(/[<>&"]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]; });
            html += '<span class="badge p-2 d-inline-flex align-items-center" style="font-size:13px;font-weight:normal;background:#e6f3ff;color:#0159a0;border:1px solid #0159a0;border-radius:4px;">'
                + txt + ' <i class="fas fa-times ml-2" style="cursor:pointer;" onclick="clearFilter(\'' + key + '\', \'filter-' + key + '\')"></i></span>';
        });
        container.innerHTML = html;
        area.style.display = has ? 'flex' : 'none';
    }

    function syncUrlParams() {
        if (!window.history || !window.history.replaceState) return;
        const p = new URLSearchParams();
        Object.keys(selectedFilters).forEach(function (key) {
            const radio = document.querySelector('input[name="' + key + '"]:checked');
            if (radio && radio.value) p.set(key, radio.value);
        });
        const sort = getSortValue();
        if (sort && sort !== 'noi-bat') p.set('sort', sort);
        const qs = p.toString();
        window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    }

    function fetchProducts(isAppend) {
        if (isAppend && isLoading) return;
        if (!isAppend && currentAbort) {
            try { currentAbort.abort(); } catch (e) {}
            currentAbort = null;
            isLoading = false;
        }
        isLoading = true;
        currentAbort = (typeof AbortController !== 'undefined') ? new AbortController() : null;
        const grid = $grid();
        const pag = $pag();
        const empty = $empty();
        const btn = $btnMore();

        if (isAppend && btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (CONFIG.loadingText || 'Đang tải...');
        } else if (grid) {
            if (pag) pag.style.display = 'none';
            if (empty) empty.style.display = 'none';
            grid.innerHTML = '<div class="col-12 text-center py-5" style="grid-column:1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color:#0159a0;"></i></div>';
        }

        const qs = new URLSearchParams();
        if (PRODUCT_TYPE) qs.set('type', PRODUCT_TYPE);
        if (CATEGORY_SLUG) qs.set('category_slug', CATEGORY_SLUG);
        qs.set('page', String(currentPage));
        qs.set('sort', getSortValue());
        Object.keys(selectedFilters).forEach(function (key) {
            const radio = document.querySelector('input[name="' + key + '"]:checked');
            if (radio && radio.value) qs.set('filters[' + key + ']', radio.value);
        });

        const fetchOpts = { headers: { 'X-Requested-With': 'XMLHttpRequest' } };
        if (currentAbort) fetchOpts.signal = currentAbort.signal;

        fetch(AJAX_URL + '?' + qs.toString(), fetchOpts)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                isLoading = false;
                currentAbort = null;
                if (grid) {
                    if (isAppend) {
                        grid.insertAdjacentHTML('beforeend', res.html || '');
                    } else {
                        grid.innerHTML = res.html || '';
                    }
                }
                if (window.lazySizes && window.lazySizes.loader) {
                    window.lazySizes.loader.checkElems();
                }
                if (empty) {
                    empty.style.display = res.total === 0 ? 'block' : 'none';
                }
                if (pag && btn) {
                    if (res.remaining > 0) {
                        pag.style.display = 'flex';
                        btn.disabled = false;
                        btn.innerHTML = (CONFIG.viewMoreText || 'Xem thêm') + ' <span id="remaining-count">' + res.remaining + '</span> ' + (CONFIG.unitText || 'sản phẩm') + ' <i class="fas fa-caret-down ml-2"></i>';
                    } else {
                        pag.style.display = 'none';
                    }
                }
                if (res.counts) applyCounts(res.counts);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                isLoading = false;
                currentAbort = null;
                if (btn) btn.disabled = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.forEach(function (value, key) {
            if (key === 'sort') {
                const sr = document.querySelector('input[name="sap-xep-theo"][value="' + value + '"], input[name="sap-xep-gia"][value="' + value + '"]');
                if (sr) sr.checked = true;
                return;
            }
            const radio = document.querySelector('input[name="' + key + '"][value="' + value + '"]');
            if (radio) radio.checked = true;
        });

        document.querySelectorAll('#filter-form input[type="radio"], .filter-criteria-wrapper input[type="radio"], .app-checkbox').forEach(function (radio) {
            if (!radio.checked || !radio.value || radio.value === 'tat-ca') return;
            const g = radio.getAttribute('name');
            if (g === 'sap-xep-theo' || g === 'sap-xep-gia') {
                if (radio.closest('label')) radio.closest('label').classList.add('active');
                return;
            }
            const label = radio.closest('label');
            const span = label ? label.querySelector('span:not(.filter-count)') : null;
            const img = label ? label.querySelector('img') : null;
            const labelText = span
                ? span.textContent.trim()
                : ((label ? label.textContent.replace(/\(\d+\)/g, '').trim() : '') || (img ? (img.getAttribute('alt') || '').trim() : '') || (label ? (label.getAttribute('title') || '').trim() : '') || radio.value);
            selectedFilters[g] = labelText;
            if (label) label.classList.add('active');
            const item = document.getElementById('filter-' + g);
            if (item) item.classList.add('has-value');
        });

        updateTags();
        if (CONFIG.initialCounts) applyCounts(CONFIG.initialCounts);

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.filter-item')) {
                document.querySelectorAll('.filter-item').forEach(function (el) { el.classList.remove('active'); });
            }
            if (!e.target.closest('.tgdd-dropdown-wrapper')) {
                closeAllPopups();
            }
        });

        // Khử trùng lặp nội dung SEO modal: nhân bản khi người dùng bấm mở modal
        if (window.jQuery) {
            window.jQuery('#seoContentModal').on('show.bs.modal', function () {
                const $modalBody = window.jQuery('#seo-modal-body-content');
                if ($modalBody.length && $modalBody.is(':empty')) {
                    const $src = window.jQuery('#seo-source-content');
                    if ($src.length) {
                        const $clone = $src.clone();
                        $clone.find('h1, .seo-fade-overlay').remove();
                        $modalBody.html($clone.html());
                    }
                }
            });
        }
    });

    window.toggleFilter = function (filterId) {
        const cur = document.getElementById(filterId);
        if (!cur) return;
        const was = cur.classList.contains('active');
        document.querySelectorAll('.filter-item').forEach(function (el) { el.classList.remove('active'); });
        if (!was) cur.classList.add('active');
    };
    window.togglePopup = function (event, popupId) {
        event.stopPropagation();
        const p = document.getElementById(popupId);
        closeAllPopups();
        if (p) p.classList.toggle('show');
    };
    window.closeAllPopups = function () {
        document.querySelectorAll('.simple-popup.show').forEach(function (p) { p.classList.remove('show'); });
    };
    window.handleModalFilterChange = function (el, groupName, textValue, elementId) {
        document.querySelectorAll('input[name="' + groupName + '"]').forEach(function (r) {
            if (r.closest('label')) r.closest('label').classList.remove('active');
        });
        if (selectedFilters[groupName] === textValue) {
            el.checked = false;
            delete selectedFilters[groupName];
            const box = document.getElementById(elementId);
            if (box) box.classList.remove('has-value');
        } else {
            el.checked = true;
            if (el.closest('label')) el.closest('label').classList.add('active');
            selectedFilters[groupName] = textValue;
            const box = document.getElementById(elementId);
            if (box) box.classList.add('has-value');
        }
        updateTags();
    };
    window.handleChipClick = function (el, groupName, textValue, chipClass, popupId) {
        if (groupName === 'sap-xep-theo' || el.name === 'sap-xep-gia') {
            document.querySelectorAll('input[name="sap-xep-theo"], input[name="sap-xep-gia"]').forEach(function (r) {
                r.checked = false;
                if (r.closest('label')) r.closest('label').classList.remove('active');
            });
            const labelGia = document.getElementById('label-gia');
            if (labelGia) labelGia.classList.remove('active');
            el.checked = true;
            if (el.closest('label')) el.closest('label').classList.add('active');
            if ((popupId || el.name === 'sap-xep-gia') && labelGia) {
                labelGia.classList.add('active');
                labelGia.innerHTML = textValue + ' <i class="fas fa-caret-down ml-1"></i>';
            }
        } else {
            document.querySelectorAll('input[name="' + groupName + '"]').forEach(function (r) {
                if (r.closest('label')) r.closest('label').classList.remove('active');
            });
            if (selectedFilters[groupName] === textValue) {
                el.checked = false;
                delete selectedFilters[groupName];
            } else {
                el.checked = true;
                if (el.closest('label')) el.closest('label').classList.add('active');
                selectedFilters[groupName] = textValue;
            }
            updateTags();
        }
        currentPage = 1;
        syncUrlParams();
        fetchProducts(false);
    };
    window.clearFilter = function (paramName, elementId) {
        document.querySelectorAll('input[name="' + paramName + '"]').forEach(function (r) {
            r.checked = false;
            if (r.closest('label')) r.closest('label').classList.remove('active');
        });
        delete selectedFilters[paramName];
        const box = elementId ? document.getElementById(elementId) : null;
        if (box) box.classList.remove('has-value', 'active');
        updateTags();
        currentPage = 1;
        syncUrlParams();
        fetchProducts(false);
    };
    window.clearAllFilters = function () {
        document.querySelectorAll('#filter-form input[type="radio"], .filter-criteria-wrapper input[type="radio"], .app-checkbox').forEach(function (r) {
            r.checked = false;
            if (r.closest('label')) r.closest('label').classList.remove('active');
        });
        document.querySelectorAll('.filter-item, .filter-need-chip, .app-icon-label').forEach(function (el) {
            el.classList.remove('has-value', 'active');
        });
        selectedFilters = {};
        updateTags();
        currentPage = 1;
        syncUrlParams();
        fetchProducts(false);
    };
    window.applyAndViewResults = function () {
        document.querySelectorAll('.filter-item').forEach(function (el) { el.classList.remove('active'); });
        if (window.jQuery) {
            var fm = document.getElementById('filterModal');
            if (fm) window.jQuery(fm).modal('hide');
        }
        currentPage = 1;
        syncUrlParams();
        fetchProducts(false);
    };
    window.loadMore = function () {
        currentPage += 1;
        fetchProducts(true);
    };
})();
</script>

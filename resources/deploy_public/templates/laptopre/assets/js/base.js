(function () {
    // 0A. Helper toàn cục: Tự động cuộn tab/pill đang active vào chính giữa thanh ngang trên Mobile & Tablet
    if (typeof window.thCenterHorizontalActivePill !== 'function') {
        window.thCenterHorizontalActivePill = function (container, pill, instant) {
            if (!container || !pill) return;
            var cw = container.clientWidth;
            var maxScroll = container.scrollWidth - cw;
            if (cw <= 0 || maxScroll <= 2) return;
            var cRect = container.getBoundingClientRect();
            var pRect = pill.getBoundingClientRect();
            var desiredLeft = container.scrollLeft + (pRect.left - cRect.left) - (cw / 2) + (pRect.width / 2);
            var targetLeft = Math.max(0, Math.min(maxScroll, Math.round(desiredLeft)));
            if (Math.abs(container.scrollLeft - targetLeft) <= 2) return;
            var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            if (typeof container.scrollTo === 'function') {
                try {
                    container.scrollTo({
                        left: targetLeft,
                        behavior: (instant || reduceMotion) ? 'auto' : 'smooth'
                    });
                    return;
                } catch (err) {}
            }
            container.scrollLeft = targetLeft;
        };
    }

    // 0. Ủy quyền xử lý ảnh product-card lỗi tập trung (tránh nhúng onerror inline lặp lại trên hàng trăm thẻ <img>)
    if (!window.__thImgErrBound) {
        window.__thImgErrBound = true;
        var fallbackLogo = '/templates/laptopre/assets/images/logo-thanh-huong-xanh-new.webp';
        document.addEventListener('error', function (e) {
            var img = e.target;
            if (!img || img.tagName !== 'IMG' || !img.classList || !img.classList.contains('product-card-img')) return;
            if (img.getAttribute('data-fb-done')) return;
            img.setAttribute('data-fb-done', '1');
            img.src = img.getAttribute('data-fallback') || fallbackLogo;
            img.style.opacity = '0.35';
        }, true);
    }

    // 1. Mobile drawer delegation (fallback if header inline wasn't rendered)
    if (!window.__thMobMenuBound) {
        window.__thMobMenuBound = true;
        var drawerScrollY = 0;
        var isDrawerLocked = false;
        function isDrawerOpen() {
            var d = document.querySelector('.nav-menu-wrap');
            return !!(d && d.classList.contains('active'));
        }
        function activateMobPane(targetId) {
            if (!targetId) return;
            document.querySelectorAll('.th-mob-pane').forEach(function (pane) {
                pane.classList.toggle('is-active', pane.getAttribute('data-pane') === targetId);
            });
            var panesWrap = document.getElementById('thMobPanes');
            if (panesWrap) panesWrap.scrollTop = 0;
        }
        window.__thEnsureMobPanesLoaded = function () {
            var pw = document.getElementById('thMobPanes');
            if (!pw || window.__thMobPanesLoaded || window.__thMobPanesLoading) return;
            var src = pw.getAttribute('data-src');
            if (!src) { window.__thMobPanesLoaded = true; return; }
            window.__thMobPanesLoading = true;
            fetch(src, { credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
                .then(function (html) {
                    pw.innerHTML = html;
                    window.__thMobPanesLoaded = true;
                    window.__thMobPanesLoading = false;
                    var activeBtn = document.querySelector('.th-mob-rail-btn.is-active');
                    activateMobPane(activeBtn ? activeBtn.getAttribute('data-tab') : 'featured');
                })
                .catch(function () {
                    window.__thMobPanesLoading = false;
                });
        };
        function setDrawerOpen(open) {
            var drawer = document.querySelector('.nav-menu-wrap');
            var backdrop = document.querySelector('.nav-menu-background');
            if (!drawer) return;
            var wantOpen = !!open;
            drawer.classList.toggle('active', wantOpen);
            if (backdrop) backdrop.classList.toggle('active', wantOpen);
            if (wantOpen) {
                if (!isDrawerLocked) {
                    drawerScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
                    isDrawerLocked = true;
                    document.documentElement.classList.add('th-drawer-open', 'th-modal-open');
                    document.body.classList.add('th-drawer-open', 'modal-open');
                    document.body.style.position = 'fixed';
                    document.body.style.top = (-drawerScrollY) + 'px';
                    document.body.style.left = '0';
                    document.body.style.right = '0';
                    document.body.style.width = '100%';
                }
                window.__thEnsureMobPanesLoaded();
            } else {
                document.documentElement.classList.remove('th-drawer-open');
                document.body.classList.remove('th-drawer-open');
                if (document.querySelectorAll('.modal.show').length === 0) {
                    document.documentElement.classList.remove('th-modal-open');
                    document.body.classList.remove('modal-open');
                }
                if (isDrawerLocked) {
                    document.body.style.position = '';
                    document.body.style.top = '';
                    document.body.style.left = '';
                    document.body.style.right = '';
                    document.body.style.width = '';
                    var docEl = document.documentElement;
                    var prevBehavior = docEl.style.scrollBehavior;
                    docEl.style.scrollBehavior = 'auto';
                    window.scrollTo(0, drawerScrollY);
                    docEl.style.scrollBehavior = prevBehavior;
                    isDrawerLocked = false;
                }
            }
        }
        function shouldBlockDrawerScroll(target) {
            if (!isDrawerOpen()) return false;
            var scrollBox = target && target.closest ? target.closest('.th-mob-rail, .th-mob-panes') : null;
            if (!scrollBox) return true;
            return scrollBox.scrollHeight <= scrollBox.clientHeight + 1;
        }
        document.addEventListener('touchmove', function (e) {
            if (shouldBlockDrawerScroll(e.target)) {
                e.preventDefault();
            }
        }, { passive: false });
        document.addEventListener('wheel', function (e) {
            if (shouldBlockDrawerScroll(e.target)) {
                e.preventDefault();
            }
        }, { passive: false });
        document.addEventListener('click', function (e) {
            var t = e.target;
            if (!t || !t.closest) return;
            if (t.closest('.nav-menu-toggle, #th-menu-open')) {
                e.preventDefault();
                setDrawerOpen(!isDrawerOpen());
                return;
            }
            if (t.closest('#th-mob-menu-close, .nav-menu-background, .nav-menu .close')) {
                e.preventDefault();
                setDrawerOpen(false);
                return;
            }
            var railBtn = t.closest('.th-mob-rail-btn');
            if (railBtn) {
                var targetId = railBtn.getAttribute('data-tab');
                document.querySelectorAll('.th-mob-rail-btn').forEach(function (b) {
                    var active = b === railBtn;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                window.__thEnsureMobPanesLoaded();
                activateMobPane(targetId);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isDrawerOpen()) {
                setDrawerOpen(false);
            }
        });
    }

    // 2. Chống dịch chuyển trang (Zero Layout Shift) khi mở/đóng bất kỳ Bootstrap modal nào
    if (!window.__thModalNoShiftBound) {
        window.__thModalNoShiftBound = true;
        var hasNativeGutter = !!(window.CSS && typeof window.CSS.supports === 'function' && window.CSS.supports('scrollbar-gutter', 'stable'));

        function patchBootstrapModalScrollbar() {
            if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.modal || !window.jQuery.fn.modal.Constructor) {
                return false;
            }
            var proto = window.jQuery.fn.modal.Constructor.prototype;
            if (!proto || proto.__thNoShiftPatched) return true;
            proto.__thNoShiftPatched = true;
            proto._setScrollbar = function () {};
            proto._resetScrollbar = function () {};
            proto._adjustDialog = function () {};
            proto._resetAdjustments = function () {};
            return true;
        }

        function lockHtmlForModal(isOpening, targetModal) {
            var docEl = document.documentElement;
            if (isOpening) {
                if (!hasNativeGutter && !docEl.classList.contains('th-modal-open')) {
                    var sbw = Math.max(0, window.innerWidth - docEl.clientWidth);
                    if (sbw > 0) docEl.style.paddingRight = sbw + 'px';
                }
                docEl.classList.add('th-modal-open');
                document.body.style.paddingRight = '';
                if (targetModal && targetModal.style) targetModal.style.paddingRight = '';
            } else {
                var openCount = document.querySelectorAll('.modal.show').length;
                if (openCount === 0) {
                    docEl.classList.remove('th-modal-open');
                    docEl.style.paddingRight = '';
                    document.body.style.paddingRight = '';
                }
            }
        }

        function bindModalEvents() {
            patchBootstrapModalScrollbar();
            if (!window.jQuery || window.__thModalEventsHooked) return;
            window.__thModalEventsHooked = true;
            window.jQuery(document)
                .on('show.bs.modal shown.bs.modal', '.modal', function () {
                    patchBootstrapModalScrollbar();
                    lockHtmlForModal(true, this);
                })
                .on('hidden.bs.modal', '.modal', function () {
                    lockHtmlForModal(false, this);
                });
        }

        patchBootstrapModalScrollbar();
        window.addEventListener('load', bindModalEvents);
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindModalEvents);
        } else {
            bindModalEvents();
        }
    }

    function initReady() {
        var pl = document.getElementById('preload-block');
        if (pl) pl.style.display = 'none';

        var slider = document.querySelector('.tgdd-needs-row');
        if (slider) {
            var isDown = false, startX = 0, scrollLeft = 0;
            slider.addEventListener('mousedown', function (e) {
                isDown = true;
                slider.classList.add('active');
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });
            slider.addEventListener('mouseleave', function () { isDown = false; slider.classList.remove('active'); });
            slider.addEventListener('mouseup', function () { isDown = false; slider.classList.remove('active'); });
            slider.addEventListener('mousemove', function (e) {
                if (!isDown) return;
                e.preventDefault();
                slider.scrollLeft = scrollLeft - ((e.pageX - slider.offsetLeft - startX) * 1.5);
            });
        }

        // Tự động căn giữa chip đang active trên các thanh lọc ngang (Danh mục / Hãng / Nhu cầu / Sắp xếp)
        var horizFilterSelectors = '.tgdd-brands-row, .chon-laptop-theo-nhu-cau, .tgdd-needs-row, .tgdd-sort-row, .th-subparam-bar, .pc-cat-list, .quick-category-nav';
        document.querySelectorAll(horizFilterSelectors).forEach(function (track) {
            var activeChip = track.querySelector('.active, .is-active');
            if (activeChip && window.thCenterHorizontalActivePill) {
                window.thCenterHorizontalActivePill(track, activeChip, true);
            }
        });
        document.addEventListener('click', function (ev) {
            var t = ev.target;
            if (!t || !t.closest || !window.thCenterHorizontalActivePill) return;
            var track = t.closest(horizFilterSelectors);
            if (!track || track.scrollWidth <= track.clientWidth + 4) return;
            var chip = t.closest('a, button, label');
            if (chip && track.contains(chip)) {
                setTimeout(function () {
                    window.thCenterHorizontalActivePill(track, chip, false);
                }, 35);
            }
        });

        if (window.jQuery) {
            jQuery(function ($) {
                $('#preload-block').hide();
                $('.main-content').css('margin-top', '');

                if ($('.show').length > 0 && typeof $.fn.zoomImage === 'function') {
                    $('.show').zoomImage();
                }

                $('.show-small-img:first-of-type').css({ border: 'solid 1px #951b25', padding: '2px' }).attr('alt', 'now').siblings().removeAttr('alt');
                $(document).on('click', '.show-small-img', function () {
                    $('#show-img, #big-img').attr('src', $(this).attr('src'));
                    $(this).attr('alt', 'now').css({ border: 'solid 1px #951b25', padding: '2px' })
                        .siblings().removeAttr('alt').css({ border: 'none', padding: '0' });
                    if ($('#small-img-roll').children().length > 4) {
                        var idx = $(this).index(), len = $('#small-img-roll').children().length;
                        if (idx >= 3 && idx < len - 1) $('#small-img-roll').css('left', -(idx - 2) * 76 + 'px');
                        else if (idx === len - 1) $('#small-img-roll').css('left', -(len - 4) * 76 + 'px');
                        else $('#small-img-roll').css('left', '0');
                    }
                });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReady);
    } else {
        initReady();
    }

    // 4. Thanh lọc & sắp xếp nổi trên các trang Danh mục: Ẩn khi cuộn xuống (chỉ giữ Header), hiện lại khi cuộn lên (tham khảo TGDD)
    if (!window.__thCatScrollRevealBound) {
        window.__thCatScrollRevealBound = true;

        var initCategoryScrollReveal = function () {
            var sortRow = document.querySelector('.tgdd-sort-row');
            if (!sortRow || document.getElementById('thCatScrollBar')) return;

            var legacyFixedNav = document.querySelector('.quick-category-nav.is-fixed');
            if (legacyFixedNav) legacyFixedNav.classList.remove('is-fixed');

            var getStickyHeaderHeight = function () {
                var isDesk = window.innerWidth >= 992;
                var hdr = document.getElementById(isDesk ? 'thDesktopHeader' : 'thMobFixedChrome') || (!isDesk ? document.getElementById('thMobileHeader') : null);
                if (hdr) {
                    var r = hdr.getBoundingClientRect();
                    if (r.height > 0) return Math.max(0, Math.floor(r.bottom));
                }
                return isDesk ? 64 : 88;
            };

            // Tạo DOM thanh Lọc + Sắp xếp trượt ra khi cuộn lên
            var isEnDoc = !!(document.documentElement && (document.documentElement.lang || '').toLowerCase().indexOf('en') === 0);
            var bar = document.createElement('div');
            bar.id = 'thCatScrollBar';
            bar.className = 'th-cat-scroll-bar';
            bar.setAttribute('aria-label', isEnDoc ? 'Quick Filters & Sort' : 'Bộ lọc & Sắp xếp nhanh');

            var inner = document.createElement('div');
            inner.className = 'th-csb-inner';

            var rowChips = document.createElement('div');
            rowChips.className = 'th-csb-row-chips';

            // 4.1 Nút Lọc + badge số bộ lọc đang chọn (đồng bộ VI/EN)
            var modalTriggerInit = document.querySelector('.btn-filter-modal');
            var filterBtnLabel = modalTriggerInit
                ? (modalTriggerInit.textContent || '').replace(/\s+/g, ' ').trim()
                : '';
            if (!filterBtnLabel) filterBtnLabel = isEnDoc ? 'Filter' : 'Lọc';

            var filterBtn = document.createElement('button');
            filterBtn.type = 'button';
            filterBtn.className = 'th-csb-filter-btn';
            filterBtn.innerHTML = '<i class="fas fa-filter"></i><span></span><span class="th-csb-filter-count" style="display:none;">0</span>';
            filterBtn.querySelector('span').textContent = filterBtnLabel;
            filterBtn.addEventListener('click', function () {
                var modalTrigger = document.querySelector('.btn-filter-modal');
                if (modalTrigger) {
                    modalTrigger.click();
                    return;
                }
                var critWrap = document.querySelector('.filter-criteria-wrapper') || document.querySelector('.tgdd-filter-container');
                if (critWrap) {
                    var hdrH = getStickyHeaderHeight();
                    var y = critWrap.getBoundingClientRect().top + window.pageYOffset - hdrH - 12;
                    window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
                }
            });
            rowChips.appendChild(filterBtn);

            // Track sync callbacks
            var syncFns = [];

            // Helper: tạo chip clone từ node gốc
            var appendChipFromLinkOrLabel = function (el, isGaming) {
                var isLabel = el.tagName === 'LABEL';
                var clone = document.createElement(isLabel ? 'button' : 'a');
                if (isLabel) {
                    clone.type = 'button';
                } else {
                    clone.href = el.getAttribute('href') || '#';
                }
                clone.className = 'th-csb-chip';

                var img = el.querySelector('img');
                var svg = el.querySelector('svg');
                var icon = el.querySelector('i');
                if (img) {
                    var im = document.createElement('img');
                    im.src = img.getAttribute('src') || img.getAttribute('data-src') || '';
                    im.alt = img.getAttribute('alt') || '';
                    im.loading = 'lazy';
                    clone.appendChild(im);
                } else if (svg) {
                    var sv = svg.cloneNode(true);
                    clone.appendChild(sv);
                    var spTxt = (el.textContent || '').replace(/\s+/g, ' ').trim();
                    if (spTxt) {
                        var sp1 = document.createElement('span');
                        sp1.textContent = spTxt;
                        clone.appendChild(sp1);
                    }
                } else {
                    if (icon && !el.querySelector('.th-subparam-cnt')) {
                        clone.appendChild(icon.cloneNode(true));
                    }
                    var nameEl = el.querySelector('.pc-cat-name, .q-text, .th-subparam-label');
                    var labelText = nameEl
                        ? (nameEl.textContent || '').replace(/\s+/g, ' ').trim()
                        : (el.textContent || '').replace(/\s+/g, ' ').trim();
                    if (labelText) {
                        var sp2 = document.createElement('span');
                        sp2.textContent = labelText;
                        clone.appendChild(sp2);
                    }
                }

                if (isLabel) {
                    clone.addEventListener('click', function () {
                        var inp = el.querySelector('input');
                        if (inp) inp.click();
                        else el.click();
                        setTimeout(syncStates, 30);
                    });
                }

                syncFns.push(function () {
                    var inp = el.querySelector('input');
                    var active = el.classList.contains('active') || (inp && inp.checked);
                    clone.classList.toggle('is-active', !!active);
                });

                rowChips.appendChild(clone);
            };

            // 4.2 Chọn nguồn chip bên cạnh nút "Lọc" theo ưu tiên
            var brandChips = document.querySelectorAll('.tgdd-brands-row .filter-brand-chip');
            var subParamChips = document.querySelectorAll('.th-subparam-bar label.th-subparam-chip');
            var pcCatItems = document.querySelectorAll('.pc-cat-list a.pc-cat-item');
            var quickCatItems = document.querySelectorAll('.quick-category-nav a.q-cat-item');

            if (brandChips.length > 0) {
                Array.prototype.forEach.call(brandChips, function (el) {
                    appendChipFromLinkOrLabel(el, false);
                });
                var gamingLink = document.querySelector('.tgdd-brands-row a[href*="laptop-gaming"]');
                if (gamingLink && !gamingLink.classList.contains('filter-brand-chip')) {
                    appendChipFromLinkOrLabel(gamingLink, true);
                }
            } else if (subParamChips.length > 0) {
                Array.prototype.forEach.call(subParamChips, function (el) {
                    appendChipFromLinkOrLabel(el, false);
                });
            } else if (pcCatItems.length > 0) {
                Array.prototype.forEach.call(pcCatItems, function (el) {
                    appendChipFromLinkOrLabel(el, false);
                });
            } else if (quickCatItems.length > 0) {
                Array.prototype.forEach.call(quickCatItems, function (el) {
                    appendChipFromLinkOrLabel(el, false);
                });
            }

            // 4.3 Hàng 2: Sắp xếp (Nổi bật • Bán chạy • Giảm giá • Mới nhất • Giá ⇅)
            var rowSort = document.createElement('div');
            rowSort.className = 'th-csb-row-sort';

            var sortChips = sortRow.querySelectorAll('label.filter-sort-chip');
            Array.prototype.forEach.call(sortChips, function (lbl, idx) {
                if (idx > 0) {
                    var dot = document.createElement('span');
                    dot.className = 'th-csb-dot';
                    rowSort.appendChild(dot);
                }
                var inp = lbl.querySelector('input');
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'th-csb-sort-btn';
                btn.textContent = (lbl.textContent || '').replace(/\s+/g, ' ').trim();

                btn.addEventListener('click', function () {
                    if (inp) inp.click();
                    else lbl.click();
                    setTimeout(syncStates, 30);
                });

                syncFns.push(function () {
                    var active = lbl.classList.contains('active') || (inp && inp.checked);
                    btn.classList.toggle('is-active', !!active);
                });

                rowSort.appendChild(btn);
            });

            var lowPriceInp = sortRow.querySelector('input[name="sap-xep-gia"][value="gia-thap"]');
            var highPriceInp = sortRow.querySelector('input[name="sap-xep-gia"][value="gia-cao"]');
            if (lowPriceInp || highPriceInp) {
                if (sortChips.length > 0) {
                    var dotP = document.createElement('span');
                    dotP.className = 'th-csb-dot';
                    rowSort.appendChild(dotP);
                }
                var priceLabelEl = sortRow.querySelector('#label-gia');
                var priceBaseLabel = priceLabelEl ? (priceLabelEl.textContent || '').replace(/\s+/g, ' ').trim() : '';
                if (!priceBaseLabel) priceBaseLabel = isEnDoc ? 'Price' : 'Giá';
                var priceBtn = document.createElement('button');
                priceBtn.type = 'button';
                priceBtn.className = 'th-csb-sort-btn th-csb-price-btn';
                priceBtn.appendChild(document.createTextNode(priceBaseLabel + ' '));
                var priceArrow = document.createElement('span');
                priceArrow.className = 'th-csb-price-arrow';
                priceArrow.textContent = '⇅';
                priceBtn.appendChild(priceArrow);
                priceBtn.addEventListener('click', function () {
                    if (lowPriceInp && !lowPriceInp.checked) {
                        lowPriceInp.click();
                    } else if (highPriceInp) {
                        highPriceInp.click();
                    }
                    setTimeout(syncStates, 30);
                });

                syncFns.push(function () {
                    var isLow = !!(lowPriceInp && lowPriceInp.checked);
                    var isHigh = !!(highPriceInp && highPriceInp.checked);
                    priceBtn.classList.toggle('is-active', isLow || isHigh);
                    var arrowEl = priceBtn.querySelector('.th-csb-price-arrow');
                    if (arrowEl) {
                        arrowEl.textContent = isLow ? '↑' : (isHigh ? '↓' : '⇅');
                    }
                });

                rowSort.appendChild(priceBtn);
            }

            var syncStates = function () {
                for (var i = 0; i < syncFns.length; i++) {
                    syncFns[i]();
                }
                var cntEl = filterBtn.querySelector('.th-csb-filter-count');
                if (cntEl) {
                    var activeTags = document.querySelectorAll('#filter-tags > *').length;
                    cntEl.textContent = String(activeTags);
                    cntEl.style.display = activeTags > 0 ? 'inline-flex' : 'none';
                    filterBtn.classList.toggle('has-filters', activeTags > 0);
                }
                if (window.thCenterHorizontalActivePill) {
                    var activeChipClone = rowChips.querySelector('.th-csb-chip.is-active');
                    if (activeChipClone) window.thCenterHorizontalActivePill(rowChips, activeChipClone, false);
                    var activeSortClone = rowSort.querySelector('.th-csb-sort-btn.is-active');
                    if (activeSortClone) window.thCenterHorizontalActivePill(rowSort, activeSortClone, false);
                }
            };

            inner.appendChild(rowChips);
            if (rowSort.children.length > 0) {
                inner.appendChild(rowSort);
            }
            bar.appendChild(inner);
            document.body.appendChild(bar);

            syncStates();
            document.addEventListener('change', function () {
                setTimeout(syncStates, 20);
            });
            var tagsEl = document.getElementById('filter-tags');
            if (tagsEl && typeof MutationObserver !== 'undefined') {
                new MutationObserver(syncStates).observe(tagsEl, { childList: true });
            }

            // 4.4 Logic cuộn: Cuộn xuống -> ẩn (chỉ còn header), Cuộn lên -> hiện thanh Lọc/Sắp xếp
            var lastY = window.pageYOffset || document.documentElement.scrollTop || 0;
            var accumDown = 0;
            var accumUp = 0;
            var isVisible = false;
            var tick = false;

            var updateScrollBar = function () {
                tick = false;
                var y = window.pageYOffset || document.documentElement.scrollTop || 0;
                var delta = y - lastY;
                lastY = y;

                var hdrH = getStickyHeaderHeight();
                bar.style.setProperty('--th-sticky-hdr-h', hdrH + 'px');

                var sortRect = sortRow.getBoundingClientRect();
                var pastTrigger = sortRect.bottom < (hdrH - 10);

                if (!pastTrigger) {
                    if (isVisible) {
                        isVisible = false;
                        bar.classList.remove('is-visible');
                    }
                    accumDown = 0;
                    accumUp = 0;
                    return;
                }

                if (delta > 0) {
                    accumDown += delta;
                    accumUp = 0;
                    if (accumDown >= 10 && isVisible) {
                        isVisible = false;
                        bar.classList.remove('is-visible');
                    }
                } else if (delta < 0) {
                    accumUp += (-delta);
                    accumDown = 0;
                    if (accumUp >= 12 && !isVisible) {
                        isVisible = true;
                        syncStates();
                        bar.classList.add('is-visible');
                    }
                }
            };

            var scheduleSync = function () {
                if (!tick) {
                    tick = true;
                    window.requestAnimationFrame(updateScrollBar);
                }
            };

            window.addEventListener('scroll', scheduleSync, { passive: true });
            window.addEventListener('resize', scheduleSync, { passive: true });
            var hdrDesk = document.getElementById('thDesktopHeader');
            var hdrMob = document.getElementById('thMobFixedChrome') || document.getElementById('thMobileHeader');
            if (hdrDesk) hdrDesk.addEventListener('transitionend', scheduleSync);
            if (hdrMob) hdrMob.addEventListener('transitionend', scheduleSync);
            window.requestAnimationFrame(updateScrollBar);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initCategoryScrollReveal);
        } else {
            initCategoryScrollReveal();
        }
    }

    // 5. Sticky Hover Intent cho Desktop Megamenu (tránh tắt menu khi rê chuột xuống)
    if (!window.__thCatbarIntentBound) {
        window.__thCatbarIntentBound = true;
        var bindCatbarIntent = function () {
            var items = document.querySelectorAll('.th-catbar-item.has-sub');
            if (!items.length) return;
            var closeTimer = null;
            var activeItem = null;

            function positionMega(el) {
                var mega = el ? el.querySelector('.th-catbar-mega') : null;
                if (!mega) return;
                if (!mega.classList.contains('is-mega-w1') && !mega.classList.contains('is-mega-w2')) return;
                var container = el.closest('.th-catbar-container');
                if (!container) return;
                var cW = container.clientWidth;
                var mW = mega.offsetWidth || (mega.classList.contains('is-mega-w1') ? Math.min(560, cW) : Math.min(880, cW));
                if (mega.classList.contains('is-mega-right')) {
                    var rightGap = Math.max(0, cW - (el.offsetLeft + el.offsetWidth));
                    var clampedRight = Math.max(0, Math.min(rightGap, Math.max(0, cW - mW)));
                    mega.style.left = 'auto';
                    mega.style.right = clampedRight + 'px';
                } else {
                    var targetLeft = el.offsetLeft + (el.offsetWidth / 2) - (mW / 2);
                    var clampedLeft = Math.max(0, Math.min(targetLeft, Math.max(0, cW - mW)));
                    mega.style.left = clampedLeft + 'px';
                    mega.style.right = 'auto';
                }
            }

            function openItem(el) {
                if (closeTimer) {
                    clearTimeout(closeTimer);
                    closeTimer = null;
                }
                if (activeItem && activeItem !== el) {
                    activeItem.classList.remove('is-mega-open');
                }
                activeItem = el;
                positionMega(el);
                el.classList.add('is-mega-open');
            }

            function scheduleClose(el) {
                if (closeTimer) clearTimeout(closeTimer);
                closeTimer = setTimeout(function () {
                    if (el) el.classList.remove('is-mega-open');
                    if (activeItem === el) activeItem = null;
                }, 240);
            }

            items.forEach(function (item) {
                item.addEventListener('mouseenter', function () {
                    openItem(item);
                });
                item.addEventListener('mouseleave', function () {
                    scheduleClose(item);
                });
                var mega = item.querySelector('.th-catbar-mega');
                if (mega) {
                    mega.addEventListener('mouseenter', function () {
                        openItem(item);
                    });
                    mega.addEventListener('mouseleave', function () {
                        scheduleClose(item);
                    });
                }
            });
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindCatbarIntent);
        } else {
            bindCatbarIntent();
        }
    }

    // 6. Placeholder luân phiên 3,5 giây + Bảng gợi ý chạm (Từ khóa hot & 4 máy giảm sâu) + Live Search AJAX
    if (!window.__thSmartSearchBound) {
        window.__thSmartSearchBound = true;
        var initSmartSearch = function () {
            var cfg = window.__thSearchConfig || {};
            var data = cfg.data || {};
            var placeholders = Array.isArray(data.placeholders) && data.placeholders.length ? data.placeholders : [];
            var hotKeywords = Array.isArray(data.hot_keywords) ? data.hot_keywords : [];
            var hotDeals = Array.isArray(data.deals) ? data.deals : [];
            var inputs = document.querySelectorAll('.liveSearch');
            if (!inputs.length) return;

            var numFmt = (typeof Intl !== 'undefined' && Intl.NumberFormat) ? new Intl.NumberFormat('vi-VN') : null;
            function esc(v) {
                return String(v == null ? '' : v)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function fmtMoney(val) {
                var n = Math.round(Number(val) || 0);
                return (numFmt ? numFmt.format(n) : String(n)) + (cfg.currencyUnit || '₫');
            }

            // Luân phiên 5 câu placeholder mỗi 3,5 giây
            if (placeholders.length > 1) {
                var pIdx = 0;
                setInterval(function () {
                    pIdx = (pIdx + 1) % placeholders.length;
                    inputs.forEach(function (inp) {
                        if (document.activeElement !== inp && String(inp.value || '').trim() === '') {
                            inp.setAttribute('placeholder', placeholders[pIdx]);
                        }
                    });
                }, 3500);
            }

            function renderDealRows(items) {
                if (!items || !items.length) return '';
                return '<div class="th-ss-deals-list">' + items.map(function (it) {
                    var priceHtml = '<span class="th-ss-price-red">' + esc(fmtMoney(it.pro_price || it.price)) + '</span>';
                    if (Number(it.price) > Number(it.pro_price) && Number(it.pro_price) > 0) {
                        priceHtml += '<span class="th-ss-price-old">' + esc(fmtMoney(it.price)) + '</span>';
                    }
                    if (Number(it.discount_pct) > 0) {
                        priceHtml += '<span class="th-ss-discount-badge">-' + Number(it.discount_pct) + '%</span>';
                    }
                    return '<a href="' + esc(it.url) + '" class="th-ss-deal-row">'
                        + '<img src="' + esc(it.img) + '" onerror="this.onerror=null;this.src=\'/templates/laptopre/assets/images/default-laptop.jpg\';" alt="' + esc(it.name) + '" class="th-ss-deal-thumb" width="48" height="48">'
                        + '<div class="th-ss-deal-info">'
                        + '<div class="th-ss-deal-name">' + esc(it.name) + '</div>'
                        + '<div class="th-ss-deal-prices">' + priceHtml + '</div>'
                        + '</div></a>';
                }).join('') + '</div>';
            }

            function renderEmptySuggestHtml() {
                var kwHtml = '';
                if (hotKeywords.length) {
                    kwHtml += '<div class="th-ss-header"><span>' + esc(cfg.hotTitle || 'Từ khóa tìm nhiều') + '</span>'
                        + '<button type="button" class="th-ss-close" aria-label="' + esc(cfg.closeLabel || 'Đóng') + '">&times;</button></div>'
                        + '<div class="th-ss-keywords">'
                        + hotKeywords.map(function (kw) {
                            var kwLabel = (typeof kw === 'string') ? kw : (kw && kw.label ? String(kw.label) : '');
                            var kwUrl = (typeof kw === 'object' && kw && kw.url) ? String(kw.url) : '';
                            if (kwUrl && cfg.isEn && kwUrl.charAt(0) === '/' && kwUrl.indexOf('/en/') !== 0 && kwUrl !== '/en') {
                                kwUrl = '/en' + kwUrl;
                            }
                            var href = kwUrl || (cfg.searchUrl + '?title=' + encodeURIComponent(kwLabel));
                            return '<a href="' + esc(href) + '" class="th-ss-kw-chip">'
                                + '<i class="fas fa-search" style="font-size:10px;color:#1b7ad8;"></i><span>' + esc(kwLabel) + '</span></a>';
                        }).join('')
                        + '</div>';
                }
                var dealsHtml = '';
                if (hotDeals.length) {
                    dealsHtml += '<div class="th-ss-header"><span>' + esc(cfg.dealsTitle || '4 mẫu máy đang giảm sâu') + '</span></div>'
                        + renderDealRows(hotDeals);
                }
                return kwHtml + dealsHtml;
            }

            function resolvePanel(inp) {
                var mode = inp.getAttribute('data-suggest-panel');
                return document.getElementById(mode === 'mobile' ? 'thMobSearchSuggest' : 'thDeskSearchSuggest');
            }

            function hideAllPanels() {
                ['thDeskSearchSuggest', 'thMobSearchSuggest'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.setAttribute('hidden', 'hidden');
                });
            }

            var liveTimers = {};
            inputs.forEach(function (inp) {
                var panel = resolvePanel(inp);
                if (!panel) return;

                function showEmptyOrLive() {
                    var q = String(inp.value || '').trim();
                    if (q.length < 2) {
                        var html = renderEmptySuggestHtml();
                        if (html) {
                            panel.innerHTML = html;
                            panel.removeAttribute('hidden');
                        }
                    } else {
                        triggerLiveFetch(q);
                    }
                }

                function triggerLiveFetch(q) {
                    var key = inp.getAttribute('data-suggest-panel') || 'default';
                    if (liveTimers[key]) clearTimeout(liveTimers[key]);
                    liveTimers[key] = setTimeout(function () {
                        if (!cfg.suggestApi) return;
                        fetch(cfg.suggestApi + '?q=' + encodeURIComponent(q))
                            .then(function (r) { return r.json(); })
                            .then(function (res) {
                                if (String(inp.value || '').trim() !== q) return;
                                var items = res && Array.isArray(res.items) ? res.items : [];
                                var body = '<div class="th-ss-header"><span>' + esc(cfg.liveTitle || 'Sản phẩm gợi ý') + '</span>'
                                    + '<button type="button" class="th-ss-close" aria-label="' + esc(cfg.closeLabel || 'Đóng') + '">&times;</button></div>';
                                if (items.length) {
                                    body += renderDealRows(items);
                                } else {
                                    body += '<div style="font-size:12.5px;color:#64748b;padding:4px 0;">' + esc(cfg.emptyLive || 'Nhấn Enter để tìm tất cả...') + '</div>';
                                }
                                panel.innerHTML = body;
                                panel.removeAttribute('hidden');
                            })
                            .catch(function () {});
                    }, 220);
                }

                inp.addEventListener('focus', showEmptyOrLive);
                inp.addEventListener('click', showEmptyOrLive);
                inp.addEventListener('input', showEmptyOrLive);
                panel.addEventListener('click', function (ev) {
                    if (ev.target && ev.target.closest && ev.target.closest('.th-ss-close')) {
                        ev.preventDefault();
                        panel.setAttribute('hidden', 'hidden');
                    }
                });
            });

            document.addEventListener('click', function (ev) {
                var t = ev.target;
                if (!t || !t.closest) return;
                if (t.closest('.th-search-box') || t.closest('#thMobileHeader')) return;
                hideAllPanels();
            });
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSmartSearch);
        } else {
            initSmartSearch();
        }
    }

    // 7. Quản lý phiên Chi nhánh đã chọn (sessionStorage + session-only cookie, nhẹ bộ nhớ) & đính kèm form POST
    if (!window.__thBranchSessionBound) {
        window.__thBranchSessionBound = true;
        var BRANCH_COOKIE = 'th_branch';

        function readBranchKey() {
            try {
                var ss = window.sessionStorage ? window.sessionStorage.getItem(BRANCH_COOKIE) : '';
                if (ss) return ss;
            } catch (e) {}
            var m = document.cookie.match(/(?:^|;\s*)th_branch=([^;]+)/);
            return m ? decodeURIComponent(m[1]) : '';
        }

        function writeBranchKey(key) {
            var clean = String(key || '').trim();
            try {
                if (window.sessionStorage) {
                    if (clean) window.sessionStorage.setItem(BRANCH_COOKIE, clean);
                    else window.sessionStorage.removeItem(BRANCH_COOKIE);
                }
            } catch (e) {}
            if (clean) {
                document.cookie = BRANCH_COOKIE + '=' + encodeURIComponent(clean) + '; path=/; SameSite=Lax';
            } else {
                document.cookie = BRANCH_COOKIE + '=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
            }
        }

        window.thGetSelectedBranchKey = readBranchKey;

        function syncBranchUI(activeKey) {
            var key = String(activeKey || '').trim();
            var pillBtn = document.getElementById('thBranchPillBtn');
            var pillLbl = document.getElementById('thBranchPillLabel');
            var mobSel = document.getElementById('thMobBranchSelect');
            var mobBtn = document.getElementById('thMobBranchBtn');
            var mobLbl = document.getElementById('thMobBranchLabel');
            var pickedShort = '';
            var pickedMobText = '';

            document.querySelectorAll('.js-th-branch-option').forEach(function (opt) {
                var optKey = opt.getAttribute('data-branch-key') || '';
                var matched = !!key && optKey === key;
                opt.classList.toggle('is-selected', matched);
                opt.setAttribute('aria-pressed', matched ? 'true' : 'false');
                opt.setAttribute('aria-selected', matched ? 'true' : 'false');
                if (matched) {
                    if (opt.classList.contains('th-mob-branch-opt')) {
                        pickedMobText = opt.getAttribute('data-branch-short') || '';
                    } else if (!pickedShort) {
                        pickedShort = opt.getAttribute('data-branch-short') || '';
                    }
                }
            });

            if (pillBtn && pillLbl) {
                var defLbl = pillBtn.getAttribute('data-default-label') || 'Chọn chi nhánh';
                pillLbl.textContent = pickedShort || defLbl;
                pillBtn.classList.toggle('is-branch-picked', !!pickedShort);
            }
            if (mobBtn && mobLbl) {
                var defMobLbl = mobBtn.getAttribute('data-default-label') || 'Chọn chi nhánh giao dịch';
                mobLbl.textContent = pickedMobText || pickedShort || defMobLbl;
                mobBtn.classList.toggle('is-branch-picked', !!(pickedMobText || pickedShort));
            }
            var mobTopLocLbl = document.getElementById('thMobTopLocLabel');
            if (mobTopLocLbl) {
                var isEnDoc = document.documentElement && document.documentElement.lang === 'en';
                mobTopLocLbl.textContent = pickedShort || (isEnDoc ? 'Da Nang' : 'Đà Nẵng');
            }
            if (mobSel) {
                mobSel.value = key || '';
            }
            // Đồng bộ hidden input trên các form POST hiện hữu
            document.querySelectorAll('form').forEach(function (form) {
                if (String(form.method || 'get').toLowerCase() !== 'post') return;
                var hidden = form.querySelector('input[name="th_selected_branch"]');
                if (key) {
                    if (!hidden) {
                        hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'th_selected_branch';
                        form.appendChild(hidden);
                    }
                    hidden.value = key;
                } else if (hidden) {
                    hidden.parentNode.removeChild(hidden);
                }
            });
        }

        function initBranchSession() {
            var wrap = document.getElementById('thBranchWrap');
            var pillBtn = document.getElementById('thBranchPillBtn');
            var mobSel = document.getElementById('thMobBranchSelect');
            var mobDrop = document.getElementById('thMobBranchDropdown');
            var mobBtn = document.getElementById('thMobBranchBtn');
            var mobMenu = document.getElementById('thMobBranchMenu');

            function setMobBranchOpen(open) {
                if (!mobDrop || !mobBtn || !mobMenu) return;
                var next = !!open;
                mobDrop.classList.toggle('is-open', next);
                mobBtn.setAttribute('aria-expanded', next ? 'true' : 'false');
                if (next) mobMenu.removeAttribute('hidden');
                else mobMenu.setAttribute('hidden', 'hidden');
            }

            syncBranchUI(readBranchKey());

            var mobTopLocBtn = document.getElementById('thMobTopLocBtn');
            if (mobTopLocBtn) {
                mobTopLocBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var openToggle = document.querySelector('.nav-menu-toggle');
                    if (openToggle && !document.body.classList.contains('th-drawer-open')) {
                        openToggle.click();
                    }
                    setTimeout(function () {
                        setMobBranchOpen(true);
                    }, 90);
                });
            }

            if (pillBtn && wrap) {
                pillBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var next = !wrap.classList.contains('is-open');
                    wrap.classList.toggle('is-open', next);
                    pillBtn.setAttribute('aria-expanded', next ? 'true' : 'false');
                });
                document.addEventListener('click', function (e) {
                    if (wrap.classList.contains('is-open') && (!e.target || !wrap.contains(e.target))) {
                        wrap.classList.remove('is-open');
                        pillBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            if (mobBtn && mobDrop) {
                mobBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    setMobBranchOpen(!mobDrop.classList.contains('is-open'));
                });
                document.addEventListener('click', function (e) {
                    if (mobDrop.classList.contains('is-open') && (!e.target || !mobDrop.contains(e.target))) {
                        setMobBranchOpen(false);
                    }
                });
            }

            document.querySelectorAll('.js-th-branch-clear').forEach(function (clr) {
                clr.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    writeBranchKey('');
                    syncBranchUI('');
                    setMobBranchOpen(false);
                });
            });

            document.querySelectorAll('.js-th-branch-option').forEach(function (opt) {
                opt.addEventListener('click', function () {
                    var clickedKey = opt.getAttribute('data-branch-key') || '';
                    var currKey = readBranchKey();
                    var nextKey = (currKey === clickedKey) ? '' : clickedKey;
                    writeBranchKey(nextKey);
                    syncBranchUI(nextKey);
                    if (wrap && pillBtn) {
                        wrap.classList.remove('is-open');
                        pillBtn.setAttribute('aria-expanded', 'false');
                    }
                    setMobBranchOpen(false);
                });
            });

            if (mobSel) {
                mobSel.addEventListener('change', function () {
                    writeBranchKey(mobSel.value || '');
                    syncBranchUI(mobSel.value || '');
                });
            }

            // Đảm bảo mọi form POST đều kẹp chi nhánh đang chọn khi gửi (kể cả form render động)
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || form.tagName !== 'FORM') return;
                if (String(form.method || 'get').toLowerCase() !== 'post') return;
                var key = readBranchKey();
                var hidden = form.querySelector('input[name="th_selected_branch"]');
                if (key) {
                    if (!hidden) {
                        hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'th_selected_branch';
                        form.appendChild(hidden);
                    }
                    hidden.value = key;
                } else if (hidden) {
                    hidden.parentNode.removeChild(hidden);
                }
            }, true);

            // Bổ sung cho mọi AJAX POST qua jQuery (Đặt hàng nhanh, B2B, Trả góp, Tuyển dụng...)
            function bindAjaxPrefilter() {
                if (!window.jQuery || !window.jQuery.ajaxPrefilter || window.__thBranchAjaxPrefilter) return;
                window.__thBranchAjaxPrefilter = true;
                window.jQuery.ajaxPrefilter(function (options) {
                    if (!options || String(options.type || options.method || 'GET').toUpperCase() !== 'POST') return;
                    var key = readBranchKey();
                    if (!key) return;
                    if (typeof FormData !== 'undefined' && options.data instanceof FormData) {
                        if (!options.data.has('th_selected_branch')) {
                            options.data.append('th_selected_branch', key);
                        }
                    } else if (typeof options.data === 'string') {
                        if (options.data.indexOf('th_selected_branch=') === -1) {
                            options.data = options.data ? (options.data + '&th_selected_branch=' + encodeURIComponent(key)) : ('th_selected_branch=' + encodeURIComponent(key));
                        }
                    } else if (options.data && typeof options.data === 'object') {
                        if (!options.data.th_selected_branch) options.data.th_selected_branch = key;
                    } else if (!options.data) {
                        options.data = 'th_selected_branch=' + encodeURIComponent(key);
                    }
                });
            }
            bindAjaxPrefilter();
            window.addEventListener('load', bindAjaxPrefilter);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initBranchSession);
        } else {
            initBranchSession();
        }
    }
})();

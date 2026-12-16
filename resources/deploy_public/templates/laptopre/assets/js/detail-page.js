(function() {
    var cfg = window.TH_DETAIL_CFG || {};
    var urls = cfg.urls || {};
    var i18n = cfg.i18n || {};

    // =========================================================================
    // 1. POLICY & ECOSYSTEM LAZY MODALS
    // =========================================================================
    var policyCache = {};
    document.addEventListener('click', function(e) {
        var trigger = e.target.closest ? e.target.closest('.js-open-detail-policy') : null;
        if (!trigger) return;
        e.preventDefault();

        var policyId = trigger.getAttribute('data-policy-id') || '';
        var productId = trigger.getAttribute('data-product-id') || '';
        var slot = trigger.getAttribute('data-slot') || '';
        var fallbackTitle = trigger.getAttribute('data-policy-title') || '';
        var cacheKey = policyId ? ('p:' + policyId) : ('s:' + productId + ':' + slot);

        var titleEl = document.getElementById('modalPolicyDynamicTitle');
        var bodyEl = document.getElementById('modalPolicyDynamicBody');
        if (titleEl) titleEl.textContent = fallbackTitle;
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            window.jQuery('#modal-policy-dynamic').modal('show');
        }

        if (policyCache[cacheKey]) {
            if (titleEl && policyCache[cacheKey].title) titleEl.textContent = policyCache[cacheKey].title;
            if (bodyEl) bodyEl.innerHTML = policyCache[cacheKey].content || '';
            return;
        }

        if (bodyEl) {
            bodyEl.innerHTML = '<div class="th-lazy-loading-box"><i class="fas fa-spinner fa-spin"></i> ' + (i18n.loading || 'Đang tải...') + '</div>';
        }

        var qs = policyId
            ? ('policy_id=' + encodeURIComponent(policyId))
            : ('product_id=' + encodeURIComponent(productId) + '&slot=' + encodeURIComponent(slot));

        fetch((urls.policy || '/laptopre/detail-policy') + '?' + qs, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (res && res.ok) {
                policyCache[cacheKey] = res;
                if (titleEl && res.title) titleEl.textContent = res.title;
                if (bodyEl) bodyEl.innerHTML = res.content || '';
            } else if (bodyEl) {
                bodyEl.innerHTML = '<div class="th-lazy-loading-box">' + (i18n.error_try_again || 'Có lỗi xảy ra, vui lòng thử lại sau!') + '</div>';
            }
        }).catch(function() {
            if (bodyEl) bodyEl.innerHTML = '<div class="th-lazy-loading-box">' + (i18n.error_try_again || 'Có lỗi xảy ra, vui lòng thử lại sau!') + '</div>';
        });
    });

    window.togglePolicyContent = function(el) {
        var parentSection = document.getElementById('chinh-sach');
        if (!parentSection) return;
        var hiddenItems = parentSection.querySelectorAll('.hidden-policy');
        var isExpanded = el.getAttribute('data-expanded') === 'true';
        if (isExpanded) {
            hiddenItems.forEach(function(item) { item.classList.add('d-none'); });
            el.innerHTML = (i18n.policy_more || 'Xem thêm tất cả đặc quyền') + ' <i class="fa fa-angle-down"></i>';
            el.setAttribute('data-expanded', 'false');
            parentSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            hiddenItems.forEach(function(item) { item.classList.remove('d-none'); });
            el.innerHTML = (i18n.policy_collapse || 'Thu gọn danh sách đặc quyền') + ' <i class="fa fa-angle-up"></i>';
            el.setAttribute('data-expanded', 'true');
        }
    };

    function bindEcosystemModalLoader() {
        var ecoBody = document.getElementById('ecosystemModalBody');
        if (!ecoBody || !window.jQuery) return;
        window.jQuery('#modalHeSinhThaiPremium').on('show.bs.modal', function() {
            if (ecoBody.getAttribute('data-loaded') === '1') return;
            ecoBody.setAttribute('data-loaded', '1');
            fetch(urls.ecosystem || '/laptopre/detail-ecosystem', {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(r) { return r.text(); }).then(function(html) {
                ecoBody.innerHTML = html;
            }).catch(function() {
                ecoBody.setAttribute('data-loaded', '0');
                ecoBody.innerHTML = '<div class="th-lazy-loading-box">' + (i18n.error_try_again || 'Có lỗi xảy ra, vui lòng thử lại sau!') + '</div>';
            });
        });
    }

    // =========================================================================
    // 2. ARTICLE MODAL (DEDUPLICATED FROM SSR PREVIEW)
    // =========================================================================
    window.openArticleModal = function() {
        var modal = document.getElementById('articleModal');
        if (!modal) return;
        var modalBody = document.getElementById('articleModalBody');
        if (modalBody && modalBody.getAttribute('data-cloned') !== '1') {
            var srcInner = document.querySelector('#info .article-content-inner');
            if (srcInner) {
                modalBody.innerHTML = srcInner.innerHTML;
                modalBody.setAttribute('data-cloned', '1');
            }
        }
        modal.style.display = 'flex';
        setTimeout(function() { modal.classList.add('show'); }, 10);
        document.body.style.overflow = 'hidden';
    };

    window.closeArticleModal = function() {
        var modal = document.getElementById('articleModal');
        if (!modal) return;
        modal.classList.remove('show');
        setTimeout(function() { modal.style.display = 'none'; }, 300);
        document.body.style.overflow = '';
    };

    window.addEventListener('click', function(e) {
        var modal = document.getElementById('articleModal');
        if (modal && e.target === modal) {
            window.closeArticleModal();
        }
    });

    // =========================================================================
    // 3. UPSALE COUNTDOWN ENGINE & LAZY #zComboModal
    // =========================================================================
    var currentActiveComboGroup = null;
    var upsaleModalBound = false;

    function formatRemainingTime(diffMs, useBoxStyle) {
        if (diffMs <= 0) return null;
        var totalSeconds = Math.floor(diffMs / 1000);
        var days = Math.floor(totalSeconds / 86400);
        var hours = Math.floor((totalSeconds % 86400) / 3600);
        var minutes = Math.floor((totalSeconds % 3600) / 60);
        var seconds = totalSeconds % 60;
        var pad = function(n) { return String(n).padStart(2, '0'); };
        if (useBoxStyle) {
            var dayPart = days > 0 ? '<span class="z-cd-box">' + days + 'n</span>:' : '';
            return dayPart + '<span class="z-cd-box">' + pad(hours) + '</span>:<span class="z-cd-box">' + pad(minutes) + '</span>:<span class="z-cd-box">' + pad(seconds) + '</span>';
        }
        var dayStr = days > 0 ? (days + 'd ') : '';
        return dayStr + pad(hours) + ':' + pad(minutes) + ':' + pad(seconds);
    }

    window.updateAllUpsaleCountdowns = function() {
        var now = Date.now();
        document.querySelectorAll('.js-upsale-countdown').forEach(function(el) {
            var isoStr = el.getAttribute('data-countdown');
            if (!isoStr) { el.style.display = 'none'; return; }
            var targetTime = new Date(isoStr).getTime();
            if (isNaN(targetTime)) { el.style.display = 'none'; return; }
            var diff = targetTime - now;
            var timerSpan = el.querySelector('[data-role="timer"]');
            if (diff <= 0) {
                if (timerSpan) timerSpan.textContent = i18n.ended || 'Đã kết thúc';
                el.classList.add('is-expired');
                return;
            }
            el.style.display = 'inline-flex';
            el.classList.remove('is-expired');
            var isSidebar = el.classList.contains('z-combo-countdown');
            if (timerSpan) timerSpan.innerHTML = formatRemainingTime(diff, isSidebar);
        });
    };

    function bindUpsaleModalInner() {
        if (upsaleModalBound) return;
        upsaleModalBound = true;
        var searchInput = document.getElementById('zModalSearchInput');
        var searchClear = document.getElementById('zModalSearchClear');
        if (searchInput) searchInput.addEventListener('input', window.filterModalItems);
        if (searchClear) {
            searchClear.addEventListener('click', function() {
                window.resetModalSearch();
                if (searchInput) searchInput.focus();
            });
        }
        document.querySelectorAll('#zComboModal .z-tab-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                window.switchComboTab(this.getAttribute('data-group'));
            });
        });
    }

    function activateComboTabAndMatch(groupKey) {
        currentActiveComboGroup = groupKey;
        window.resetModalSearch();
        window.switchComboTab(groupKey);
        var chkEl = document.getElementById('chk_' + groupKey);
        var activeTab = document.getElementById('tab-upsale-' + groupKey);
        if (chkEl && activeTab) {
            var matchedCard = activeTab.querySelector('.z-modal-item-card[data-config-id="' + chkEl.value + '"]');
            if (matchedCard) window.selectModalCard(matchedCard);
        }
        window.updateAllUpsaleCountdowns();
    }

    window.openComboModal = function(groupKey) {
        currentActiveComboGroup = groupKey;
        var wrap = document.getElementById('zComboModalDynamicWrap');
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            window.jQuery('#zComboModal').modal('show');
        }
        if (wrap && wrap.getAttribute('data-loaded') !== '1') {
            var endpoint = wrap.getAttribute('data-url') || urls.upsaleModal;
            wrap.setAttribute('data-loaded', 'loading');
            fetch(endpoint, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(r) { return r.text(); }).then(function(html) {
                wrap.innerHTML = html;
                wrap.setAttribute('data-loaded', '1');
                upsaleModalBound = false;
                bindUpsaleModalInner();
                activateComboTabAndMatch(groupKey);
            }).catch(function() {
                wrap.setAttribute('data-loaded', '0');
                wrap.innerHTML = '<div class="th-lazy-loading-box">' + (i18n.error_try_again || 'Có lỗi xảy ra, vui lòng thử lại sau!') + '</div>';
            });
            return;
        }
        if (wrap && wrap.getAttribute('data-loaded') === '1') {
            activateComboTabAndMatch(groupKey);
        }
    };

    window.switchComboTab = function(groupKey) {
        currentActiveComboGroup = groupKey;
        document.querySelectorAll('#zComboModal .z-tab-btn').forEach(function(btn) {
            var isActive = btn.getAttribute('data-group') === groupKey;
            btn.classList.toggle('active', isActive);
            if (isActive && typeof btn.scrollIntoView === 'function') {
                btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });
        document.querySelectorAll('#zComboModal .z-tab-content').forEach(function(tab) {
            tab.classList.toggle('active', tab.getAttribute('data-group') === groupKey);
        });
        var activeTab = document.getElementById('tab-upsale-' + groupKey);
        var searchWrap = document.getElementById('zModalSearchWrap');
        if (searchWrap && activeTab) {
            var cardCount = activeTab.querySelectorAll('.z-modal-item-card').length;
            searchWrap.style.display = cardCount >= 4 ? 'flex' : 'none';
        }
        window.filterModalItems();
        window.updateModalFooterSummary();
    };

    window.resetModalSearch = function() {
        var input = document.getElementById('zModalSearchInput');
        var clearBtn = document.getElementById('zModalSearchClear');
        if (input) input.value = '';
        if (clearBtn) clearBtn.style.display = 'none';
        window.filterModalItems();
    };

    window.filterModalItems = function() {
        var input = document.getElementById('zModalSearchInput');
        var clearBtn = document.getElementById('zModalSearchClear');
        var keyword = input ? input.value.trim().toLowerCase() : '';
        if (clearBtn) clearBtn.style.display = keyword.length > 0 ? 'inline-flex' : 'none';
        var activeTab = document.querySelector('#zComboModal .z-tab-content.active');
        if (!activeTab) return;
        var visibleCount = 0;
        activeTab.querySelectorAll('.z-modal-item-card').forEach(function(card) {
            var haystack = (card.getAttribute('data-search-text') || '').toLowerCase();
            var matched = keyword === '' || haystack.indexOf(keyword) !== -1;
            card.style.display = matched ? '' : 'none';
            if (matched) visibleCount++;
        });
        var emptyBox = activeTab.querySelector('.z-modal-empty-search');
        if (emptyBox) emptyBox.style.display = visibleCount === 0 ? 'flex' : 'none';
    };

    window.selectModalCard = function(cardEl) {
        var tabContainer = cardEl.closest('.z-tab-content');
        if (!tabContainer) return;
        tabContainer.querySelectorAll('.z-modal-item-card').forEach(function(c) { c.classList.remove('selected'); });
        cardEl.classList.add('selected');
        var radio = cardEl.querySelector('.z-modal-radio');
        if (radio) radio.checked = true;
        window.updateModalFooterSummary();
    };

    window.syncAllComboActiveStates = function() {
        var selectedCount = 0;
        var totalExtraPrice = 0;
        var totalSaved = 0;
        document.querySelectorAll('.z-combo-checkbox').forEach(function(chk) {
            var groupKey = chk.getAttribute('data-group');
            var cardEl = document.getElementById('card_' + groupKey);
            var priceEl = document.getElementById('price-preview-' + groupKey);
            var qtyEl = document.getElementById('qty_input_' + groupKey);
            if (chk.checked) {
                if (cardEl) cardEl.classList.add('is-active');
                selectedCount++;
                var unitPrice = parseFloat(priceEl ? priceEl.getAttribute('data-raw-price') : 0) || 0;
                var unitSaved = parseFloat(priceEl ? priceEl.getAttribute('data-raw-saved') : 0) || 0;
                var qty = parseInt(qtyEl ? qtyEl.value : 1, 10) || 1;
                totalExtraPrice += (unitPrice * qty);
                totalSaved += (unitSaved * qty);
            } else {
                if (cardEl) cardEl.classList.remove('is-active');
            }
        });
        var summaryBar = document.getElementById('zComboSummaryBar');
        var countSpan = document.getElementById('zComboTotalCount');
        var priceSpan = document.getElementById('zComboTotalPrice');
        var savedWrap = document.getElementById('zComboTotalSavedWrap');
        var savedSpan = document.getElementById('zComboTotalSaved');
        if (summaryBar) {
            if (selectedCount > 0) {
                summaryBar.style.display = 'flex';
                if (countSpan) countSpan.textContent = selectedCount;
                if (priceSpan) priceSpan.textContent = '+' + totalExtraPrice.toLocaleString('vi-VN') + 'đ';
                if (savedWrap && savedSpan) {
                    if (totalSaved > 0) {
                        savedSpan.textContent = totalSaved.toLocaleString('vi-VN') + 'đ';
                        savedWrap.style.display = 'block';
                    } else {
                        savedWrap.style.display = 'none';
                    }
                }
            } else {
                summaryBar.style.display = 'none';
            }
        }
    };

    window.updateModalFooterSummary = function() {
        var activeTab = document.querySelector('#zComboModal .z-tab-content.active');
        if (!activeTab) return;
        var selectedCard = activeTab.querySelector('.z-modal-item-card.selected');
        if (!selectedCard) return;
        var radio = selectedCard.querySelector('.z-modal-radio');
        if (!radio) return;
        var unitPrice = parseFloat(radio.getAttribute('data-raw-price')) || 0;
        var unitSaved = parseFloat(radio.getAttribute('data-saved')) || 0;
        var countdownIso = radio.getAttribute('data-countdown') || '';
        var nameEl = document.getElementById('z-modal-selected-name');
        var priceEl = document.getElementById('z-modal-selected-price');
        var savedEl = document.getElementById('z-modal-selected-saved');
        var cdFooterEl = document.getElementById('z-modal-selected-countdown');
        if (nameEl) nameEl.textContent = radio.getAttribute('data-name') || '';
        if (priceEl) priceEl.textContent = unitPrice.toLocaleString('vi-VN') + 'đ';
        if (savedEl) savedEl.textContent = unitSaved > 0 ? ('(' + (i18n.save_prefix || 'Tiết kiệm') + ' ' + unitSaved.toLocaleString('vi-VN') + 'đ)') : '';
        if (cdFooterEl) {
            cdFooterEl.setAttribute('data-countdown', countdownIso);
            cdFooterEl.style.display = countdownIso !== '' ? 'inline-flex' : 'none';
            window.updateAllUpsaleCountdowns();
        }
    };

    // =========================================================================
    // 4. B2B FORM, CART, INSTALLMENT, HISTORY, CLIPBOARD, SCROLL TO SPECS
    // =========================================================================
    window.SubmitCustomerRegister = function() {
        var $ = window.jQuery;
        var name = $('#formB2bContact input[name="fullname"]').val().trim();
        var phone = $('#formB2bContact input[name="phone"]').val().trim();
        var company = $('#formB2bContact input[name="company"]').val().trim();
        var masothue = $('#formB2bContact input[name="masothue"]').val().trim();
        var email = $('#formB2bContact input[name="email"]').val().trim();
        var note = $('#formB2bContact textarea[name="note"]').val().trim();
        var gender = $('#formB2bContact input[name="gender"]:checked').val();
        var config_id = $('#formB2bContact input[name="config_id"]').val();
        var token = $('#formB2bContact input[name="_token"]').val();

        if (name === '') {
            alert(i18n.alert_enter_name || 'Vui lòng nhập Họ và Tên!');
            $('#formB2bContact input[name="fullname"]').focus();
            return;
        }
        if (phone === '' || phone.length < 9) {
            alert(i18n.alert_enter_phone || 'Vui lòng nhập Số điện thoại hợp lệ!');
            $('#formB2bContact input[name="phone"]').focus();
            return;
        }

        var $btn = $('#formB2bContact button[onclick="SubmitCustomerRegister()"]');
        var originalText = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> ' + (i18n.sending_upper || 'ĐANG GỬI...')).prop('disabled', true);

        $.ajax({
            url: urls.b2bContact || '/ban-hang-doanh-nghiep',
            type: 'POST',
            data: {
                _token: token,
                txtGender: gender,
                txtCustomerName: name,
                txtCustomerMobile: phone,
                txtCompanyName: company,
                txtMasothue: masothue,
                txtCustomerEmail: email,
                txtNote: note,
                config_id: config_id
            },
            success: function(res) {
                if (res.success) {
                    alert(res.message || i18n.b2b_send_success || 'Gửi yêu cầu thành công! Chúng tôi sẽ sớm liên hệ.');
                    $('#formB2bContact textarea[name="note"]').val('');
                    $('#b2bContactModal').modal('hide');
                } else {
                    alert(res.message || i18n.error_try_again || 'Có lỗi xảy ra, vui lòng thử lại.');
                }
                $btn.html(originalText).prop('disabled', false);
            },
            error: function() {
                alert(i18n.server_error || 'Lỗi kết nối mạng, vui lòng thử lại sau!');
                $btn.html(originalText).prop('disabled', false);
            }
        });
    };

    window.fireTiktokAddToCart = function() {
        if (!window.tiktokCurrentProduct || typeof window.fireTiktokBrowserSafe !== 'function') return;
        window.fireTiktokBrowserSafe('AddToCart', {
            content_id: window.tiktokCurrentProduct.content_id,
            contents: [window.tiktokCurrentProduct],
            content_type: 'product',
            value: window.tiktokCurrentProduct.price || 0,
            currency: 'VND'
        }, 'atc_' + window.tiktokCurrentProduct.content_id + '_' + Date.now(), null);
    };

    window.getSelectedUpsaleConfigIds = function() {
        var ids = [];
        window.jQuery('.z-combo-checkbox:checked, .addon-checkbox:checked').each(function() {
            var val = String(this.value || '').trim();
            if (val && val !== '0' && ids.indexOf(val) === -1) ids.push(val);
        });
        return ids;
    };

    window.onSubmitCart = function(idConfig, triggerEl) {
        var $ = window.jQuery;
        var combos = window.getSelectedUpsaleConfigIds();
        var promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
        var colorValue = $("input[type='radio'][name='colorSelect']:checked").val();
        var giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
        var noGiftValue = (giftSelectOption && giftSelectOption !== 'has_gift') ? giftSelectOption : null;

        var payload = {
            _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
            main_config_id: idConfig,
            color_id: colorValue,
            combo_ids: combos,
            promotion_id: promotionValue || 0,
            no_gift_value: noGiftValue
        };

        var $btn = triggerEl ? $(triggerEl) : ($('.btn-buy-combo').length ? $('.btn-buy-combo') : $('.btn-buy-now'));
        var originalHtml = $btn.html();
        $btn.html('<div style="font-size: 14px; font-weight: bold;"><i class="fas fa-spinner fa-spin"></i> ' + (i18n.processing || 'Đang xử lý...') + '</div>').css('pointer-events', 'none');

        $.ajax({
            url: '/cart/buy-now',
            type: 'POST',
            data: payload,
            success: function(res) {
                if (res.success && res.redirect_url) {
                    window.fireTiktokAddToCart();
                    setTimeout(function() { window.location.href = res.redirect_url; }, 150);
                } else {
                    alert(res.message || i18n.error_try_again || 'Có lỗi xảy ra khi thêm giỏ hàng!');
                    $btn.html(originalHtml).css('pointer-events', 'auto');
                }
            },
            error: function(err) {
                alert((err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : (i18n.server_error || 'Lỗi kết nối máy chủ. Vui lòng thử lại!'));
                $btn.html(originalHtml).css('pointer-events', 'auto');
            }
        });
    };

    window.onAddToCart = function(idConfig, btnElement) {
        var $ = window.jQuery;
        var combos = window.getSelectedUpsaleConfigIds();
        var promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
        var colorValue = $("input[type='radio'][name='colorSelect']:checked").val();
        var giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
        var noGiftValue = (giftSelectOption && giftSelectOption !== 'has_gift') ? giftSelectOption : null;

        var payload = {
            _token: $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content'),
            main_config_id: idConfig,
            color_id: colorValue,
            combo_ids: combos,
            promotion_id: promotionValue || 0,
            no_gift_value: noGiftValue,
            is_ajax_add: 1
        };

        var $btn = $(btnElement);
        var originalHtml = $btn.html();
        $btn.prop('disabled', true).css('pointer-events', 'none');

        if ($btn.hasClass('btn-add-cart')) {
            $btn.html('<strong><i class="fas fa-spinner fa-spin"></i> ' + (i18n.adding_upper || 'ĐANG THÊM...') + '</strong><span>' + (i18n.please_wait || 'Vui lòng đợi') + '</span>');
        } else {
            $btn.html('<i class="fas fa-spinner fa-spin"></i><span>' + (i18n.adding || 'Đang thêm...') + '</span>');
        }

        $.ajax({
            url: '/cart/buy-now',
            type: 'POST',
            data: payload,
            success: function(res) {
                if (res.success) {
                    window.fireTiktokAddToCart();
                    if ($btn.hasClass('btn-add-cart')) {
                        $btn.html('<strong><i class="fas fa-check text-success"></i> ' + (i18n.added_upper || 'ĐÃ THÊM') + '</strong><span class="text-success">' + (i18n.to_cart || 'Vào giỏ hàng') + '</span>');
                    } else {
                        $btn.html('<i class="fas fa-check text-success"></i><span class="text-success">' + (i18n.added_full || 'Đã thêm vào giỏ') + '</span>');
                    }
                    var $cartCountEl = $('.th-cart-count');
                    var currentCount = parseInt($cartCountEl.first().text(), 10) || 0;
                    var newCount = res.total_items ? res.total_items : (currentCount + 1 + combos.length);
                    $cartCountEl.text(newCount).toggleClass('has-items', newCount > 0);
                    $cartCountEl.addClass('pulse-animation');
                    setTimeout(function() { $cartCountEl.removeClass('pulse-animation'); }, 500);

                    setTimeout(function() {
                        $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                        var $toast = $('#customToast');
                        $toast.addClass('toast-active');
                        setTimeout(function() { $toast.removeClass('toast-active'); }, 3000);
                    }, 2000);
                } else {
                    alert(res.message || i18n.error_try_again || 'Có lỗi xảy ra khi thêm giỏ hàng!');
                    $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
                }
            },
            error: function(err) {
                alert((err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : (i18n.server_error || 'Lỗi kết nối máy chủ. Vui lòng thử lại!'));
                $btn.html(originalHtml).prop('disabled', false).css('pointer-events', 'auto');
            }
        });
    };

    window.onSubmitInstallment = function(idConfig, baseUrl) {
        var $ = window.jQuery;
        var combos = window.getSelectedUpsaleConfigIds();
        var promotionValue = $("input[type='radio'][name='promoSelect']:checked").val();
        var giftSelectOption = $("input[type='radio'][name='giftSelectOption']:checked").val();
        var noGiftValue = (giftSelectOption && giftSelectOption !== 'has_gift') ? giftSelectOption : null;
        var params = new URLSearchParams();
        if (promotionValue) params.append('promotion_id', promotionValue);
        if (noGiftValue) params.append('no_gift_value', noGiftValue);
        combos.forEach(function(comboId) { params.append('combo_id[]', comboId); });

        var $btn = $('.btn-installment');
        $btn.html('<div style="font-size: 15px; font-weight: bold;"><i class="fas fa-spinner fa-spin"></i> ' + (i18n.redirecting || 'Đang chuyển hướng...') + '</div>').css('pointer-events', 'none');

        var finalUrl = baseUrl;
        if (params.toString() !== '') finalUrl += '?' + params.toString();
        window.location.href = finalUrl;
    };

    window.clearViewedHistory = function(id, btnElement) {
        if (typeof id === 'undefined') id = 'all';
        var $ = window.jQuery;
        var $slider = $('.compact-slider');
        if (id === 'all') {
            $('#daxem').fadeOut(300);
        } else if (btnElement) {
            if ($slider.hasClass('slick-initialized')) {
                var totalSlides = $slider.slick('getSlick').slideCount;
                if (totalSlides <= 1) {
                    $('#daxem').fadeOut(300);
                } else {
                    var slideIndex = $(btnElement).closest('.slick-slide').attr('data-slick-index');
                    $slider.slick('slickRemove', parseInt(slideIndex, 10));
                }
            } else {
                $(btnElement).closest('.v-product-card-compact').fadeOut(300, function() { $(this).remove(); });
            }
        }
        var requestData = (id !== 'all') ? { id: id } : {};
        $.ajax({ url: '/laptopre/xoa-lich-su', type: 'GET', data: requestData });
    };

    window.copyConfigText = function(btn, event) {
        event.preventDefault();
        event.stopPropagation();
        var textToCopy = btn.getAttribute('data-text');
        navigator.clipboard.writeText(textToCopy).then(function() {
            var originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color: #28a745;"></i>';
            setTimeout(function() { btn.innerHTML = originalHTML; }, 1500);
        }).catch(function() {
            alert('Trình duyệt không hỗ trợ copy tự động, vui lòng copy thủ công!');
        });
    };

    function getDetailScrollOffset() {
        var desktopHeader = document.getElementById('thDesktopHeader') || document.querySelector('.th-header');
        var mobileHeader = document.getElementById('thMobFixedChrome') || document.getElementById('thMobileHeader') || document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top');
        var isDesktop = window.innerWidth >= 992;
        var activeHdr = isDesktop ? desktopHeader : mobileHeader;
        var hdrRect = activeHdr ? activeHdr.getBoundingClientRect() : null;
        var headerHeight = (hdrRect && hdrRect.height > 0)
            ? Math.max(0, Math.ceil(hdrRect.bottom))
            : (isDesktop ? 108 : 64);

        var stickyNav = document.getElementById('mobile-sticky-nav');
        var stickyVisible = stickyNav && !stickyNav.classList.contains('is-nav-empty') && window.getComputedStyle(stickyNav).display !== 'none';
        var stickyHeight = stickyVisible ? (stickyNav.offsetHeight || 42) : 0;

        return headerHeight + stickyHeight + 14;
    }

    window.scrollToSpecs = function(event) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        var specTab = document.querySelector('.tab-btn[data-target="specs"]');
        if (specTab) specTab.click();
        var targetSection = document.getElementById('thong-so');
        if (targetSection) {
            var sectionPos = Math.max(0, Math.round(targetSection.getBoundingClientRect().top + window.scrollY - getDetailScrollOffset()));
            window.scrollTo({ top: sectionPos, behavior: 'smooth' });
        }
    };

    window.calculateCombo = function() {
        var mainPriceNode = document.getElementById('main-price-val');
        if (!mainPriceNode) return;
        var mainPriceOldNode = document.getElementById('main-price-old-val');
        var totalNew = parseInt(mainPriceNode.getAttribute('data-price') || 0, 10);
        var totalOld = mainPriceOldNode ? parseInt(mainPriceOldNode.getAttribute('data-price') || 0, 10) : totalNew;
        var itemCount = 1;
        document.querySelectorAll('.addon-checkbox:checked').forEach(function(checkbox) {
            var label = checkbox.closest('.addon-label');
            var newPrice = parseInt(label.querySelector('.addon-price-val').getAttribute('data-price') || 0, 10);
            var oldPriceNode = label.querySelector('.addon-price-old-val');
            var oldPrice = oldPriceNode ? parseInt(oldPriceNode.getAttribute('data-price') || 0, 10) : newPrice;
            totalNew += newPrice;
            totalOld += oldPrice;
            itemCount++;
        });
        var moneySaved = totalOld - totalNew;
        var formatVND = function(num) { return new Intl.NumberFormat('vi-VN').format(num) + '₫'; };
        var elNew = document.getElementById('combo-total-new');
        var elCnt = document.getElementById('combo-count-items');
        if (elNew) elNew.innerText = formatVND(totalNew);
        if (elCnt) elCnt.innerText = itemCount;
        var oldPriceEl = document.getElementById('combo-total-old');
        var saveMoneyEl = document.getElementById('combo-saved-money');
        if (oldPriceEl && saveMoneyEl) {
            if (moneySaved > 0) {
                oldPriceEl.innerText = formatVND(totalOld);
                oldPriceEl.style.display = 'inline-block';
                saveMoneyEl.innerText = formatVND(moneySaved);
                saveMoneyEl.parentElement.style.display = 'block';
            } else {
                oldPriceEl.style.display = 'none';
                saveMoneyEl.parentElement.style.display = 'none';
            }
        }
    };

    window.toggleOptions = function(el, event) {
        event.preventDefault();
        event.stopPropagation();
        var parent = el.parentElement;
        var hiddenItems = parent.querySelectorAll('.hidden-option');
        var isExpanded = el.getAttribute('data-expanded') === 'true';
        var baseText = el.innerText.replace('Xem thêm ', '').replace('Thu gọn ', '').trim();
        if (isExpanded) {
            hiddenItems.forEach(function(item) { item.classList.add('d-none'); });
            el.innerHTML = 'Xem thêm ' + baseText + ' <i class="fa fa-angle-down"></i>';
            el.setAttribute('data-expanded', 'false');
        } else {
            hiddenItems.forEach(function(item) { item.classList.remove('d-none'); });
            el.innerHTML = 'Thu gọn ' + baseText + ' <i class="fa fa-angle-up"></i>';
            el.setAttribute('data-expanded', 'true');
        }
    };

    // =========================================================================
    // 5. DOM READY INITIALIZERS
    // =========================================================================
    function initAll() {
        var $ = window.jQuery;

        bindEcosystemModalLoader();

        // Usecase mobile dropdown
        var usecaseWrappers = document.querySelectorAll('.usecase-dropdown-wrapper');
        usecaseWrappers.forEach(function(wrapper) {
            var trigger = wrapper.querySelector('.usecase-trigger');
            if (!trigger) return;
            trigger.addEventListener('click', function(e) {
                if (window.innerWidth < 992) {
                    e.preventDefault();
                    e.stopPropagation();
                    usecaseWrappers.forEach(function(w) { if (w !== wrapper) w.classList.remove('is-open'); });
                    wrapper.classList.toggle('is-open');
                }
            });
        });
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 992 && !e.target.closest('.usecase-dropdown-wrapper')) {
                usecaseWrappers.forEach(function(w) { w.classList.remove('is-open'); });
            }
        });

        // Upsale sidebar & confirm modal button
        window.updateAllUpsaleCountdowns();
        setInterval(window.updateAllUpsaleCountdowns, 1000);
        document.querySelectorAll('.z-combo-checkbox').forEach(function(chk) {
            chk.addEventListener('change', window.syncAllComboActiveStates);
        });
        window.syncAllComboActiveStates();

        var btnConfirm = document.getElementById('btnConfirmZCombo');
        if (btnConfirm) {
            btnConfirm.addEventListener('click', function() {
                if (!currentActiveComboGroup) return;
                var groupKey = currentActiveComboGroup;
                var activeTab = document.getElementById('tab-upsale-' + groupKey);
                if (!activeTab) return;
                var selectedCard = activeTab.querySelector('.z-modal-item-card.selected');
                if (!selectedCard) return;
                var radio = selectedCard.querySelector('.z-modal-radio');
                if (!radio) return;

                var configId = radio.value;
                var name = radio.getAttribute('data-name');
                var img = radio.getAttribute('data-img');
                var isHot = radio.getAttribute('data-hot') === '1';
                var rawPrice = parseFloat(radio.getAttribute('data-raw-price')) || 0;
                var rawOldPrice = parseFloat(radio.getAttribute('data-raw-oldprice')) || 0;
                var rawSaved = parseFloat(radio.getAttribute('data-saved')) || 0;
                var badgeText = radio.getAttribute('data-badge-text') || '';
                var countdownIso = radio.getAttribute('data-countdown') || '';
                var link = radio.getAttribute('data-link');

                var chkEl = document.getElementById('chk_' + groupKey);
                var hiddenQtyEl = document.getElementById('qty_input_' + groupKey);
                if (chkEl) { chkEl.value = configId; chkEl.checked = true; }
                if (hiddenQtyEl) hiddenQtyEl.value = 1;

                var imgPreview = document.getElementById('img-preview-' + groupKey);
                var hotPreview = document.getElementById('hot-preview-' + groupKey);
                var namePreview = document.getElementById('name-preview-' + groupKey);
                if (imgPreview) imgPreview.src = img;
                if (hotPreview) hotPreview.style.display = isHot ? '' : 'none';
                if (namePreview) { namePreview.textContent = name; namePreview.href = link; }

                var pricePreview = document.getElementById('price-preview-' + groupKey);
                var oldPricePreview = document.getElementById('old-price-preview-' + groupKey);
                var badgePreview = document.getElementById('badge-preview-' + groupKey);
                var cdPreview = document.getElementById('countdown-preview-' + groupKey);

                if (pricePreview) {
                    pricePreview.setAttribute('data-raw-price', rawPrice);
                    pricePreview.setAttribute('data-raw-saved', rawSaved);
                    pricePreview.setAttribute('data-qty', 1);
                    pricePreview.textContent = rawPrice.toLocaleString('vi-VN') + 'đ';
                }
                if (oldPricePreview) {
                    oldPricePreview.setAttribute('data-raw-oldprice', rawOldPrice);
                    oldPricePreview.textContent = rawOldPrice.toLocaleString('vi-VN') + 'đ';
                    oldPricePreview.style.display = rawOldPrice > rawPrice ? '' : 'none';
                }
                if (badgePreview) {
                    badgePreview.textContent = badgeText;
                    badgePreview.style.display = badgeText !== '' ? '' : 'none';
                }
                if (cdPreview) {
                    cdPreview.setAttribute('data-countdown', countdownIso);
                    cdPreview.style.display = countdownIso !== '' ? 'inline-flex' : 'none';
                    window.updateAllUpsaleCountdowns();
                }
                if (chkEl) chkEl.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        // Review module
        initReviewsModule($);

        // Policy empty guard + sticky + video
        if ($) {
            var $policyList = $('#chinh-sach .policy-list');
            if ($policyList.children().length === 0 || $.trim($policyList.html()) === '') {
                $('#chinh-sach').hide();
            }
            $(window).scroll(function() {
                if ($(window).scrollTop() == $(document).height() - $(window).height()) {
                    $('.sticky_detail').addClass('change-bg-stick');
                } else {
                    $('.sticky_detail').removeClass('change-bg-stick');
                }
            });
            $('.map-point-sm').click(function() { $('.c-user-rate').toggleClass('d-none'); });
            $('.video').css({ 'width': $('#player').css('width'), 'height': $('#player').css('height') });
            $('.button').click(function() {
                $('.video-wrapper').fadeIn('fast', function() { $('.video').fadeIn().center(); });
            });
            $('.video-wrapper').click(function(e) {
                if ($(e.target).is('.video-wrapper')) {
                    $('.video').fadeOut(function() {
                        $('.video-wrapper').fadeOut(function() {
                            $('.video, .video-wrapper').css({ 'display': 'none' });
                            var src = $('#player').attr('src');
                            $('#player').attr('src', '').attr('src', src);
                        });
                    });
                }
            });
            $(document).keyup(function(e) {
                if ($('.video-wrapper').css('display') !== 'none' && e.which == 27) $('.video-wrapper').click();
            });
        }

        // Promo total & final price
        window.updatePromoHeaderTotal = function() {
            var headerEl = document.getElementById('promo-total-value');
            if (!headerEl) return;
            var maxTotalDiscount = 0;
            var basePriceEl = document.querySelector('.fpt-main-price');
            var basePrice = basePriceEl ? (parseInt(basePriceEl.getAttribute('data-base-price'), 10) || 0) : 0;
            var firstPromo = document.querySelector('#promoOptions .fpt-promo-item input[type="radio"]:checked');
            if (firstPromo) {
                var maxDiscount = parseInt(firstPromo.getAttribute('data-discount'), 10) || 0;
                var percent = parseFloat(firstPromo.getAttribute('data-percent')) || 0;
                if (percent > 0) {
                    var calcDiscount = basePrice * (percent / 100);
                    maxTotalDiscount += (maxDiscount > 0 && calcDiscount > maxDiscount) ? maxDiscount : calcDiscount;
                } else {
                    maxTotalDiscount += maxDiscount;
                }
            }
            var firstGift = document.querySelector('#giftOptions .fpt-promo-item input[type="radio"]:checked');
            if (firstGift && firstGift.hasAttribute('data-discount')) {
                maxTotalDiscount += parseInt(firstGift.getAttribute('data-discount'), 10) || 0;
            }
            var goodPrice = basePriceEl ? parseInt(basePriceEl.getAttribute('data-good-price'), 10) : 1;
            if (maxTotalDiscount > 0) {
                if (goodPrice !== 0) {
                    headerEl.innerText = (i18n.promo_incl || 'Giá trên đã bao gồm khuyến mãi') + ' ' + new Intl.NumberFormat('vi-VN').format(maxTotalDiscount) + 'đ ' + (i18n.and_priv || 'và đặc quyền dịch vụ');
                } else {
                    headerEl.innerText = (i18n.promo_excl || 'Giá trên chưa bao gồm khuyến mãi') + ' ' + new Intl.NumberFormat('vi-VN').format(maxTotalDiscount) + 'đ ' + (i18n.and_priv || 'và đặc quyền dịch vụ');
                }
            } else {
                headerEl.innerText = i18n.exclusive_priv || 'Đặc quyền dịch vụ dành riêng cho bạn';
            }
        };

        var mainPriceEl = document.querySelector('.fpt-main-price');
        if (mainPriceEl) {
            var basePrice = parseInt(mainPriceEl.getAttribute('data-base-price'), 10);
            if (!basePrice || isNaN(basePrice)) {
                basePrice = parseInt(mainPriceEl.textContent.replace(/[^\d]/g, ''), 10) || 0;
                mainPriceEl.setAttribute('data-base-price', basePrice);
            }
            var origPriceAttr = parseInt(mainPriceEl.getAttribute('data-original-price'), 10);
            var origPriceElDom = document.querySelector('.fpt-original-price');
            if ((!origPriceAttr || isNaN(origPriceAttr)) && origPriceElDom) {
                origPriceAttr = parseInt(origPriceElDom.textContent.replace(/[^\d]/g, ''), 10) || 0;
                if (origPriceAttr > 0) mainPriceEl.setAttribute('data-original-price', origPriceAttr);
            }
            window.updateFinalPrice = function() {
                var currentBase = parseInt(mainPriceEl.getAttribute('data-base-price'), 10) || 0;
                var goodPrice = parseInt(mainPriceEl.getAttribute('data-good-price'), 10);
                if (isNaN(goodPrice)) goodPrice = 1;
                var hasPromoRadios = !!document.querySelector('input[name="promoSelect"]');
                var hasGiftRadios = !!document.querySelector('input[name="giftSelectOption"]');
                var effAttr = parseInt(mainPriceEl.getAttribute('data-effective-price'), 10);
                var totalDiscount = 0;
                if (goodPrice !== 0) {
                    var activePromo = document.querySelector('input[name="promoSelect"]:checked');
                    if (activePromo) {
                        var maxDiscount = parseInt(activePromo.getAttribute('data-discount'), 10) || 0;
                        var percent = parseFloat(activePromo.getAttribute('data-percent')) || 0;
                        if (percent > 0) {
                            var calcDiscount = currentBase * (percent / 100);
                            totalDiscount += (maxDiscount > 0 && calcDiscount > maxDiscount) ? maxDiscount : calcDiscount;
                        } else {
                            totalDiscount += maxDiscount;
                        }
                    } else if (!hasPromoRadios && !hasGiftRadios && effAttr > 0 && effAttr < currentBase) {
                        totalDiscount += (currentBase - effAttr);
                    }
                    var activeGift = document.querySelector('input[name="giftSelectOption"]:checked');
                    if (activeGift && activeGift.hasAttribute('data-discount')) {
                        totalDiscount += parseInt(activeGift.getAttribute('data-discount'), 10) || 0;
                    }
                }
                var finalPrice = Math.max(0, Math.round(currentBase - totalDiscount));
                mainPriceEl.innerText = new Intl.NumberFormat('vi-VN').format(finalPrice) + 'đ';

                var subWrap = document.querySelector('.fpt-sub-price');
                var origEl = document.querySelector('.fpt-original-price');
                var pctEl = document.querySelector('.fpt-discount-percent');
                var origPrice = parseInt(mainPriceEl.getAttribute('data-original-price'), 10) || 0;
                if (!origPrice && origEl) {
                    origPrice = parseInt(origEl.textContent.replace(/[^\d]/g, ''), 10) || 0;
                }
                if (origEl && origPrice > finalPrice && finalPrice > 0) {
                    origEl.innerText = new Intl.NumberFormat('vi-VN').format(origPrice) + 'đ';
                    var pct = Math.round(((origPrice - finalPrice) / origPrice) * 100);
                    if (subWrap) subWrap.style.display = '';
                    if (pctEl) {
                        if (pct > 0) {
                            pctEl.innerText = '-' + pct + '%';
                            pctEl.style.display = '';
                        } else {
                            pctEl.style.display = 'none';
                        }
                    }
                } else {
                    if (pctEl) pctEl.style.display = 'none';
                    if (subWrap && origPrice <= finalPrice) subWrap.style.display = 'none';
                }
            };
            document.addEventListener('click', function(e) {
                if (e.target.closest('.fpt-promo-item')) {
                    setTimeout(function() {
                        if (typeof window.updateFinalPrice === 'function') window.updateFinalPrice();
                        if (typeof window.updatePromoHeaderTotal === 'function') window.updatePromoHeaderTotal();
                    }, 50);
                }
            });
        }

        setTimeout(function() {
            if (typeof window.updatePromoHeaderTotal === 'function') window.updatePromoHeaderTotal();
            if (typeof window.updateFinalPrice === 'function') window.updateFinalPrice();
        }, 100);

        window.calculateCombo();
        initSmartTooltips();
        initSliders($);
        initTabsAndAccordion($);
        initMobileStickyNav();
        initB2sCountdown();
    }

    function initReviewsModule($) {
        var RV_I18N = i18n.rv || {};
        var MAX_IMG_COUNT = 3, MAX_VID_COUNT = 1;
        var MAX_IMG_BYTES = 3 * 1024 * 1024, MAX_VID_BYTES = 15 * 1024 * 1024, MAX_TOTAL_BYTES = 20 * 1024 * 1024;
        var ALLOWED_IMG_MIME = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        var ALLOWED_VID_MIME = ['video/mp4', 'video/webm', 'video/quicktime'];
        var STAR_LABELS = { 1: RV_I18N.star_1, 2: RV_I18N.star_2, 3: RV_I18N.star_3, 4: RV_I18N.star_4, 5: RV_I18N.star_5 };

        var selectedFilesArray = [];
        var formCard = document.getElementById('thReviewFormCard');
        var toggleBtn = document.getElementById('btnToggleReviewForm');
        var reviewForm = document.getElementById('thReviewAjaxForm');
        var formMsg = document.getElementById('thReviewFormMsg');
        var globalMsg = document.getElementById('thReviewGlobalMsg');
        var fileInput = document.getElementById('picture');
        var previewDiv = document.getElementById('media-preview');
        var summaryDiv = document.getElementById('file-summary');
        var summaryText = document.getElementById('summary-text');
        var ratingInput = document.getElementById('thReviewRatingVal');
        var starText = document.getElementById('thReviewStarText');
        var submitBtn = document.getElementById('btnSubmitReviewAjax');

        function showReviewAlert(el, type, msg) {
            if (!el) return;
            el.className = 'th-rv-alert ' + (type === 'success' ? 'is-success' : 'is-error');
            el.textContent = msg;
        }
        function clearReviewAlert(el) {
            if (!el) return;
            el.className = 'th-rv-alert';
            el.textContent = '';
        }

        if (toggleBtn && formCard) {
            toggleBtn.addEventListener('click', function() {
                formCard.classList.toggle('is-open');
                clearReviewAlert(formMsg);
            });
        }

        var moreBtn = document.getElementById('btnShowMoreReviews');
        if (moreBtn) {
            moreBtn.addEventListener('click', function() {
                document.querySelectorAll('#thApprovedReviewList .th-rv-item.is-hidden-extra').forEach(function(item) {
                    item.classList.remove('is-hidden-extra');
                });
                moreBtn.style.display = 'none';
            });
        }

        function paintStarPicker(activeVal, hoverVal) {
            var target = hoverVal || activeVal || 5;
            document.querySelectorAll('#thReviewStarPicker .th-rv-star-btn').forEach(function(sBtn) {
                var v = parseInt(sBtn.getAttribute('data-val'), 10);
                sBtn.classList.toggle('is-active', v <= activeVal);
                sBtn.classList.toggle('is-hover', !!(hoverVal && v <= target && v > activeVal));
                if (hoverVal) {
                    sBtn.style.color = v <= target ? '#f59e0b' : '#cbd5e1';
                } else {
                    sBtn.style.color = '';
                }
            });
            if (starText) starText.textContent = STAR_LABELS[target] || '';
        }

        document.querySelectorAll('#thReviewStarPicker .th-rv-star-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var val = parseInt(this.getAttribute('data-val'), 10) || 5;
                if (ratingInput) ratingInput.value = val;
                paintStarPicker(val, 0);
            });
            btn.addEventListener('mouseenter', function() {
                var hv = parseInt(this.getAttribute('data-val'), 10) || 5;
                var cur = parseInt((ratingInput && ratingInput.value) || '5', 10) || 5;
                paintStarPicker(cur, hv);
            });
            btn.addEventListener('mouseleave', function() {
                var cur = parseInt((ratingInput && ratingInput.value) || '5', 10) || 5;
                paintStarPicker(cur, 0);
            });
        });

        function renderMediaPreview() {
            if (!previewDiv) return;
            previewDiv.innerHTML = '';
            var imgCount = 0, vidCount = 0, totalBytes = 0;
            selectedFilesArray.forEach(function(file, idx) {
                totalBytes += file.size || 0;
                var url = URL.createObjectURL(file);
                var item = document.createElement('div');
                item.className = 'th-rv-preview-item';
                var del = document.createElement('button');
                del.type = 'button';
                del.className = 'th-rv-preview-del';
                del.innerHTML = '&times;';
                del.addEventListener('click', function() {
                    selectedFilesArray.splice(idx, 1);
                    renderMediaPreview();
                });
                var mediaEl;
                if ((file.type || '').indexOf('image/') === 0) {
                    imgCount++;
                    mediaEl = document.createElement('img');
                    mediaEl.src = url;
                } else {
                    vidCount++;
                    mediaEl = document.createElement('video');
                    mediaEl.src = url;
                    mediaEl.muted = true;
                }
                item.appendChild(del);
                item.appendChild(mediaEl);
                previewDiv.appendChild(item);
            });
            if (summaryDiv && summaryText) {
                if (selectedFilesArray.length > 0) {
                    var mb = (totalBytes / (1024 * 1024)).toFixed(2);
                    var parts = [];
                    if (imgCount > 0) parts.push(imgCount + ' ' + RV_I18N.img_unit);
                    if (vidCount > 0) parts.push(vidCount + ' video');
                    summaryText.textContent = parts.join(' + ') + ' (' + mb + ' MB)';
                    summaryDiv.classList.add('has-files');
                } else {
                    summaryDiv.classList.remove('has-files');
                }
            }
        }

        if (fileInput) {
            fileInput.addEventListener('change', function(event) {
                clearReviewAlert(formMsg);
                var incoming = Array.prototype.slice.call(event.target.files || []);
                var candidate = selectedFilesArray.concat(incoming);
                var imgCount = 0, vidCount = 0, totalBytes = 0;
                for (var i = 0; i < candidate.length; i++) {
                    var file = candidate[i];
                    var mime = (file.type || '').toLowerCase();
                    totalBytes += file.size || 0;
                    if (ALLOWED_IMG_MIME.indexOf(mime) !== -1) {
                        imgCount++;
                        if (file.size > MAX_IMG_BYTES) {
                            showReviewAlert(formMsg, 'error', RV_I18N.err_img_size + ' (' + file.name + ')');
                            fileInput.value = '';
                            return;
                        }
                    } else if (ALLOWED_VID_MIME.indexOf(mime) !== -1) {
                        vidCount++;
                        if (file.size > MAX_VID_BYTES) {
                            showReviewAlert(formMsg, 'error', RV_I18N.err_vid_size + ' (' + file.name + ')');
                            fileInput.value = '';
                            return;
                        }
                    } else {
                        showReviewAlert(formMsg, 'error', RV_I18N.err_file_type);
                        fileInput.value = '';
                        return;
                    }
                }
                if (imgCount > MAX_IMG_COUNT) { showReviewAlert(formMsg, 'error', RV_I18N.max_3_images); fileInput.value = ''; return; }
                if (vidCount > MAX_VID_COUNT) { showReviewAlert(formMsg, 'error', RV_I18N.max_1_video); fileInput.value = ''; return; }
                if (totalBytes > MAX_TOTAL_BYTES) { showReviewAlert(formMsg, 'error', RV_I18N.err_total_size); fileInput.value = ''; return; }
                selectedFilesArray = candidate;
                renderMediaPreview();
            });
        }

        if (reviewForm && $) {
            reviewForm.addEventListener('submit', function(e) {
                e.preventDefault();
                clearReviewAlert(formMsg);
                clearReviewAlert(globalMsg);
                var nameEl = document.getElementById('thReviewName');
                var phoneEl = document.getElementById('thReviewPhone');
                var descEl = document.getElementById('thReviewDesc');
                var nameVal = (nameEl ? nameEl.value : '').trim();
                var phoneVal = (phoneEl ? phoneEl.value : '').trim();
                var descVal = (descEl ? descEl.value : '').trim();
                var phoneRegex = /^(0|\+84)[\s.]?((3[2-9])|(5[689])|(7[06-9])|(8[1-689])|(9[0-46-9]))(\d)[\s.]?(\d{3})[\s.]?(\d{3})$/;

                if (nameVal.length < 2) { showReviewAlert(formMsg, 'error', RV_I18N.alert_enter_name); return; }
                if (!phoneRegex.test(phoneVal)) { showReviewAlert(formMsg, 'error', RV_I18N.alert_enter_phone); return; }
                if (descVal.length < 5) { showReviewAlert(formMsg, 'error', RV_I18N.err_desc_short); return; }

                var formData = new FormData();
                var tokEl = reviewForm.querySelector('input[name="_token"]');
                var cfgEl = reviewForm.querySelector('input[name="config_id"]');
                formData.append('_token', $('meta[name="csrf-token"]').attr('content') || (tokEl ? tokEl.value : ''));
                formData.append('config_id', cfgEl ? cfgEl.value : '');
                formData.append('rating', ratingInput ? ratingInput.value : '5');
                formData.append('name', nameVal);
                formData.append('phone', phoneVal);
                formData.append('description', descVal);
                selectedFilesArray.forEach(function(file) { formData.append('picture[]', file); });

                var origHtml = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + RV_I18N.sending;
                }
                $.ajax({
                    url: reviewForm.getAttribute('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        if (res && res.success) {
                            reviewForm.reset();
                            selectedFilesArray = [];
                            renderMediaPreview();
                            if (ratingInput) ratingInput.value = '5';
                            if (starText) starText.textContent = STAR_LABELS[5];
                            document.querySelectorAll('#thReviewStarPicker .th-rv-star-btn').forEach(function(b) { b.classList.add('is-active'); });
                            if (formCard) formCard.classList.remove('is-open');
                            showReviewAlert(globalMsg, 'success', res.message);
                        } else {
                            showReviewAlert(formMsg, 'error', (res && res.message) ? res.message : RV_I18N.error_try_again);
                        }
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : RV_I18N.error_try_again;
                        showReviewAlert(formMsg, 'error', msg);
                    },
                    complete: function() {
                        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHtml; }
                    }
                });
            });
        }
    }

    function initSmartTooltips() {
        var triggers = document.querySelectorAll('.smart-tooltip-trigger');
        if (!triggers.length) return;
        var tooltipBox = document.createElement('div');
        tooltipBox.className = 'custom-smart-tooltip';
        document.body.appendChild(tooltipBox);

        triggers.forEach(function(trigger) {
            var showTooltip = function() {
                var contentBox = this.querySelector('.tooltip-raw-content');
                if (!contentBox || contentBox.innerHTML.trim() === '') return;
                tooltipBox.innerHTML = contentBox.innerHTML;
                var rect = this.getBoundingClientRect();
                tooltipBox.style.display = 'block';
                tooltipBox.classList.add('show');
                var tooltipRect = tooltipBox.getBoundingClientRect();
                var left = rect.left + (rect.width / 2) - (tooltipRect.width / 2);
                if (left < 10) left = 10;
                if (left + tooltipRect.width > window.innerWidth - 10) left = window.innerWidth - tooltipRect.width - 10;
                var tooltipHeight = tooltipRect.height + 10;
                var top = (rect.top >= tooltipHeight || rect.top > (window.innerHeight - rect.bottom))
                    ? (rect.top - tooltipHeight)
                    : (rect.bottom + 10);
                tooltipBox.style.transform = (top < rect.top) ? 'translateY(10px)' : 'translateY(-10px)';
                tooltipBox.style.top = top + 'px';
                tooltipBox.style.left = left + 'px';
                setTimeout(function() { tooltipBox.style.transform = 'translateY(0)'; }, 10);
            };
            var hideTooltip = function() { tooltipBox.classList.remove('show'); };
            trigger.addEventListener('mouseenter', showTooltip);
            trigger.addEventListener('mouseleave', hideTooltip);
            trigger.addEventListener('touchstart', function(e) {
                if (!this.closest('.fpt-promo-item')) e.preventDefault();
                showTooltip.call(this, e);
                setTimeout(function() {
                    document.addEventListener('touchstart', function hideOnOutsideTouch() {
                        hideTooltip();
                        document.removeEventListener('touchstart', hideOnOutsideTouch);
                    }, { once: true });
                }, 100);
            });
        });
    }

    function initSliders($) {
        if (!$) return;
        var $sliderMain = $('.slider-main');
        var $sliderNav = $('.slider-nav');
        if ($sliderMain.length && typeof $sliderMain.slick === 'function') {
            $('#total-slides').text($sliderMain.children('.slide-item').length);
            $sliderMain.slick({
                slidesToShow: 1,
                slidesToScroll: 1,
                arrows: true,
                fade: false,
                infinite: false,
                asNavFor: '.slider-nav',
                prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>'
            });
            $sliderNav.slick({
                slidesToShow: 8,
                slidesToScroll: 1,
                asNavFor: '.slider-main',
                dots: false,
                arrows: true,
                centerMode: false,
                infinite: false,
                focusOnSelect: true,
                prevArrow: '<div class="slick-prev"><i class="fas fa-chevron-left"></i></div>',
                nextArrow: '<div class="slick-next"><i class="fas fa-chevron-right"></i></div>',
                responsive: [
                    { breakpoint: 1024, settings: { slidesToShow: 4 } },
                    { breakpoint: 768, settings: { slidesToShow: 4 } }
                ]
            });
            $sliderMain.on('beforeChange', function(event, slick, currentSlide, nextSlide) {
                $('#current-slide').text(nextSlide + 1);
            });
            if (typeof $sliderMain.magnificPopup === 'function') {
                $sliderMain.magnificPopup({
                    delegate: '.slide-item:not(.slick-cloned)',
                    type: 'image',
                    tLoading: i18n.loading || 'Đang tải...',
                    mainClass: 'mfp-img-mobile mfp-fade',
                    fixedContentPos: true,
                    fixedBgPos: true,
                    gallery: { enabled: true, navigateByImgClick: true, preload: [0, 1], tCounter: '<span class="mfp-counter">%curr% / %total%</span>' },
                    callbacks: {
                        elementParse: function(item) { item.src = item.el.attr('data-mfp-src'); },
                        open: function() {
                            this.stScrollPos = window.pageYOffset;
                            $('html, body').css({ overflow: 'hidden', position: 'fixed', top: '-' + this.stScrollPos + 'px', width: '100%' });
                        },
                        close: function() {
                            $('html, body').css({ overflow: '', position: '', top: '', width: '' });
                            window.scrollTo(0, this.stScrollPos);
                        }
                    }
                });
            }
        }
        if ($('.compact-slider').length > 0 && typeof $('.compact-slider').slick === 'function') {
            $('.compact-slider').not('.slick-initialized').slick({
                slidesToShow: 2,
                slidesToScroll: 1,
                autoplay: false,
                arrows: true,
                dots: false,
                infinite: false,
                prevArrow: '<button type="button" class="slick-prev"></button>',
                nextArrow: '<button type="button" class="slick-next"></button>',
                responsive: [{ breakpoint: 768, settings: { slidesToShow: 1.2, arrows: false } }]
            });
        }
    }

    function initTabsAndAccordion($) {
        var tabBtns = document.querySelectorAll('.tab-btn');
        var tabPanels = document.querySelectorAll('.tab-panel');
        if (tabBtns.length > 0) {
            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    tabBtns.forEach(function(b) { b.classList.remove('active'); });
                    tabPanels.forEach(function(p) { p.classList.remove('active'); });
                    this.classList.add('active');
                    var tabsHeader = this.closest('.tabs-header');
                    if (tabsHeader) {
                        if (typeof window.thCenterHorizontalActivePill === 'function') {
                            window.thCenterHorizontalActivePill(tabsHeader, this, false);
                        } else if (tabsHeader.scrollWidth > tabsHeader.clientWidth + 2) {
                            var thRect = tabsHeader.getBoundingClientRect();
                            var bRect = this.getBoundingClientRect();
                            var tLeft = tabsHeader.scrollLeft + (bRect.left - thRect.left) - (tabsHeader.clientWidth / 2) + (bRect.width / 2);
                            tabsHeader.scrollTo({ left: Math.max(0, Math.round(tLeft)), behavior: 'smooth' });
                        }
                    }
                    var targetPanel = document.getElementById(this.getAttribute('data-target'));
                    if (targetPanel) targetPanel.classList.add('active');
                });
            });
            if ($) $('#specs').addClass('active');

            function openReviewsTab(openForm) {
                var rvBtn = document.querySelector('.tab-btn[data-target="reviews"]');
                if (rvBtn) rvBtn.click();
                var rvEl = document.getElementById('reviews');
                if (rvEl) rvEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (openForm) {
                    var fc = document.getElementById('thReviewFormCard');
                    if (fc) fc.classList.add('is-open');
                }
            }
            document.querySelectorAll('.js-scroll-reviews').forEach(function(el) {
                el.addEventListener('click', function(e) {
                    e.preventDefault();
                    openReviewsTab(this.getAttribute('data-open-form') === '1');
                });
            });
            if (window.location.hash === '#reviews') {
                setTimeout(function() { openReviewsTab(false); }, 150);
            } else if (window.location.hash === '#thong-so') {
                setTimeout(function() { window.scrollToSpecs(); }, 180);
                setTimeout(function() { window.scrollToSpecs(); }, 550);
            } else if (window.location.hash === '#chinh-sach' || window.location.hash === '#mo-ta') {
                var hashTarget = document.getElementById(window.location.hash.substring(1));
                if (hashTarget) {
                    setTimeout(function() {
                        var y = Math.max(0, Math.round(hashTarget.getBoundingClientRect().top + window.scrollY - getDetailScrollOffset()));
                        window.scrollTo({ top: y, behavior: 'smooth' });
                    }, 180);
                }
            }

            document.addEventListener('click', function(e) {
                var link = e.target && e.target.closest ? e.target.closest('a[href="#thong-so"]') : null;
                if (!link || link.classList.contains('sticky-nav-link')) return;
                e.preventDefault();
                window.scrollToSpecs(e);
            });
        }

        document.querySelectorAll('.accordion-header').forEach(function(header) {
            header.addEventListener('click', function() {
                var currentItem = this.parentElement;
                var parentAccordion = currentItem.closest('.accordion');
                if (parentAccordion) {
                    parentAccordion.querySelectorAll('.accordion-item').forEach(function(item) {
                        if (item !== currentItem) item.classList.remove('active');
                    });
                }
                currentItem.classList.toggle('active');
            });
        });

        // Collapsible Christmas / Campaign Privilege Dropdown (Default: Closed)
        document.querySelectorAll('.js-th-priv-toggle').forEach(function(toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                var box = this.closest('.th-priv-showcase');
                if (!box) return;
                var willOpen = !box.classList.contains('is-open');
                box.classList.toggle('is-open', willOpen);
                this.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                var collapseEl = box.querySelector('.th-priv-collapse');
                if (collapseEl) {
                    collapseEl.setAttribute('aria-hidden', willOpen ? 'false' : 'true');
                }
                var lblEl = this.querySelector('.js-th-priv-toggle-txt');
                if (lblEl) {
                    var openTxt = this.getAttribute('data-label-open') || 'Thu gọn';
                    var closedTxt = this.getAttribute('data-label-closed') || 'Chi tiết';
                    lblEl.textContent = willOpen ? openTxt : closedTxt;
                }
            });
        });
    }

    function initMobileStickyNav() {
        var navContainer = document.querySelector('.sticky-nav-scroll');
        var stickyNav = document.getElementById('mobile-sticky-nav');
        var anchor = document.getElementById('nav-anchor');
        if (!navContainer || !stickyNav || !anchor) return;

        var allLinks = Array.prototype.slice.call(navContainer.querySelectorAll('.sticky-nav-link'));
        if (allLinks.length === 0) return;

        allLinks.forEach(function(link, idx) {
            link.setAttribute('data-nav-orig-idx', String(idx));
        });

        var getActiveHeader = function() {
            if (window.innerWidth >= 992) {
                return document.getElementById('thDesktopHeader') || document.querySelector('.th-header');
            }
            return document.getElementById('thMobFixedChrome') || document.getElementById('thMobileHeader') || document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top');
        };

        var getActiveHeaderBottom = function() {
            var hdr = getActiveHeader();
            if (!hdr) return 0;
            var rect = hdr.getBoundingClientRect();
            return rect.height > 0 ? Math.max(0, Math.floor(rect.bottom)) : 0;
        };

        var isSectionVisible = function(el) {
            if (!el) return false;
            var style = window.getComputedStyle(el);
            if (!style || style.display === 'none' || style.visibility === 'hidden') return false;
            var rect = el.getBoundingClientRect();
            return rect.height >= 4;
        };

        var resetFixedState = function() {
            stickyNav.classList.remove('is-fixed-global');
            stickyNav.style.top = '';
            anchor.style.height = '0px';
            anchor.style.marginBottom = '0px';
        };

        var isStickyNavCssVisible = function() {
            var wasEmpty = stickyNav.classList.contains('is-nav-empty');
            if (wasEmpty) stickyNav.classList.remove('is-nav-empty');
            var visible = window.getComputedStyle(stickyNav).display !== 'none';
            if (wasEmpty) stickyNav.classList.add('is-nav-empty');
            return visible;
        };

        var stickyHeight = stickyNav.offsetHeight || 42;
        var activeId = '';
        var visibleItems = [];
        var needsRebuild = true;
        var rafTick = false;
        var clickLockId = '';
        var clickLockTargetY = 0;
        var clickLockTimer = null;
        var scrollIdleTimer = null;

        function clearClickLock() {
            clickLockId = '';
            clickLockTargetY = 0;
            if (clickLockTimer) {
                clearTimeout(clickLockTimer);
                clickLockTimer = null;
            }
            if (scrollIdleTimer) {
                clearTimeout(scrollIdleTimer);
                scrollIdleTimer = null;
            }
        }

        function centerActiveTab(link, instant) {
            if (!link || navContainer.clientWidth <= 0) return;
            if (typeof window.thCenterHorizontalActivePill === 'function') {
                window.thCenterHorizontalActivePill(navContainer, link, instant);
                return;
            }
            var maxScroll = Math.max(0, navContainer.scrollWidth - navContainer.clientWidth);
            if (maxScroll <= 2) return;
            var cRect = navContainer.getBoundingClientRect();
            var lRect = link.getBoundingClientRect();
            var desiredLeft = navContainer.scrollLeft + (lRect.left - cRect.left) - (navContainer.clientWidth / 2) + (lRect.width / 2);
            var targetLeft = Math.max(0, Math.min(maxScroll, Math.round(desiredLeft)));
            if (Math.abs(navContainer.scrollLeft - targetLeft) > 2) {
                navContainer.scrollTo({
                    left: targetLeft,
                    behavior: instant ? 'auto' : 'smooth'
                });
            }
        }

        function setActiveLink(targetId, instant) {
            if (!targetId || targetId === activeId) return;
            activeId = targetId;
            var matchedLink = null;
            visibleItems.forEach(function(item) {
                var isMatch = item.targetId === targetId;
                item.link.classList.toggle('active', isMatch);
                if (isMatch) matchedLink = item.link;
            });
            if (matchedLink) {
                centerActiveTab(matchedLink, instant);
            }
        }

        function syncVisibleDomOrder(items) {
            var currentVisibleDom = Array.prototype.filter.call(
                navContainer.querySelectorAll('.sticky-nav-link'),
                function(node) { return node.style.display !== 'none'; }
            );
            var orderDiffers = currentVisibleDom.length !== items.length;
            if (!orderDiffers) {
                for (var i = 0; i < items.length; i++) {
                    if (currentVisibleDom[i] !== items[i].link) {
                        orderDiffers = true;
                        break;
                    }
                }
            }
            if (orderDiffers) {
                items.forEach(function(item) {
                    navContainer.appendChild(item.link);
                });
            }
        }

        function rebuildItems() {
            needsRebuild = false;
            var nextItems = [];
            allLinks.forEach(function(link) {
                var href = link.getAttribute('href') || '';
                var targetId = href.charAt(0) === '#' ? href.substring(1) : '';
                var section = targetId ? document.getElementById(targetId) : null;
                if (!isSectionVisible(section)) {
                    link.style.display = 'none';
                    link.setAttribute('aria-hidden', 'true');
                    link.classList.remove('active');
                    return;
                }
                link.style.display = '';
                link.removeAttribute('aria-hidden');
                var docTop = section.getBoundingClientRect().top + window.scrollY;
                nextItems.push({
                    link: link,
                    targetId: targetId,
                    section: section,
                    docTop: docTop,
                    rectTop: 0,
                    origIdx: parseInt(link.getAttribute('data-nav-orig-idx') || '0', 10)
                });
            });

            nextItems.sort(function(a, b) {
                if (Math.abs(a.docTop - b.docTop) > 4) {
                    return a.docTop - b.docTop;
                }
                return a.origIdx - b.origIdx;
            });

            if (nextItems.length < 2) {
                visibleItems = [];
                stickyNav.classList.add('is-nav-empty');
                resetFixedState();
                return;
            }

            stickyNav.classList.remove('is-nav-empty');
            visibleItems = nextItems;
            syncVisibleDomOrder(visibleItems);

            if (activeId && !visibleItems.some(function(it) { return it.targetId === activeId; })) {
                activeId = '';
            }
        }

        function syncStickyPosition(isInitial) {
            rafTick = false;

            if (needsRebuild || visibleItems.length === 0) {
                rebuildItems();
            }

            if (visibleItems.length < 2 || !isStickyNavCssVisible()) {
                resetFixedState();
                return;
            }

            var hdrBottom = getActiveHeaderBottom();
            if (!stickyNav.classList.contains('is-fixed-global') && stickyNav.offsetHeight > 0) {
                stickyHeight = stickyNav.offsetHeight;
            }

            if (anchor.getBoundingClientRect().top <= hdrBottom) {
                stickyNav.classList.add('is-fixed-global');
                stickyNav.style.top = hdrBottom + 'px';
                if (stickyNav.offsetHeight > 0) {
                    stickyHeight = stickyNav.offsetHeight;
                }
                anchor.style.height = stickyHeight + 'px';
                anchor.style.marginBottom = '0px';
            } else {
                resetFixedState();
            }

            if (clickLockId) {
                var currentY = window.scrollY || window.pageYOffset || 0;
                if (Math.abs(currentY - clickLockTargetY) <= 16) {
                    if (scrollIdleTimer) clearTimeout(scrollIdleTimer);
                    scrollIdleTimer = setTimeout(function() {
                        clearClickLock();
                        scheduleSync();
                    }, 120);
                }
                return;
            }

            var prevTop = -Infinity;
            var orderChanged = false;
            visibleItems.forEach(function(item) {
                var rect = item.section.getBoundingClientRect();
                item.rectTop = rect.top;
                item.docTop = rect.top + window.scrollY;
                if (item.docTop + 4 < prevTop) {
                    orderChanged = true;
                }
                prevTop = item.docTop;
            });
            if (orderChanged) {
                visibleItems.sort(function(a, b) {
                    if (Math.abs(a.docTop - b.docTop) > 4) {
                        return a.docTop - b.docTop;
                    }
                    return a.origIdx - b.origIdx;
                });
                syncVisibleDomOrder(visibleItems);
            }

            var headerOffset = hdrBottom + stickyHeight;
            var activationLine = headerOffset + 28;
            var docEl = document.documentElement;
            var scrollBottom = (window.scrollY || window.pageYOffset || 0) + window.innerHeight;
            var atBottom = docEl && docEl.scrollHeight > 0 && scrollBottom >= (docEl.scrollHeight - 8);

            var current = '';
            if (atBottom) {
                current = visibleItems[visibleItems.length - 1].targetId;
            } else if (visibleItems[0].rectTop > activationLine) {
                current = visibleItems[0].targetId;
            } else {
                for (var i = 0; i < visibleItems.length; i++) {
                    if (visibleItems[i].rectTop <= activationLine) {
                        current = visibleItems[i].targetId;
                    } else {
                        break;
                    }
                }
            }

            if (current) {
                setActiveLink(current, Boolean(isInitial));
            }
        }

        function scheduleSync() {
            if (!rafTick) {
                rafTick = true;
                window.requestAnimationFrame(function() {
                    syncStickyPosition(false);
                });
            }
        }

        function scheduleRebuildAndSync(delayMs) {
            if (delayMs > 0) {
                setTimeout(function() {
                    needsRebuild = true;
                    scheduleSync();
                }, delayMs);
            } else {
                needsRebuild = true;
                scheduleSync();
            }
        }

        allLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                rebuildItems();
                var href = this.getAttribute('href') || '';
                var targetId = href.charAt(0) === '#' ? href.substring(1) : '';
                var targetSection = targetId ? document.getElementById(targetId) : null;
                if (!targetSection || !isSectionVisible(targetSection)) return;

                clearClickLock();
                clickLockId = targetId;
                setActiveLink(targetId, false);

                var hdrBottom = getActiveHeaderBottom();
                var navH = stickyNav.offsetHeight || stickyHeight;
                var targetY = Math.max(
                    0,
                    Math.round(targetSection.getBoundingClientRect().top + window.scrollY - hdrBottom - navH - 10)
                );
                clickLockTargetY = targetY;

                clickLockTimer = setTimeout(function() {
                    clearClickLock();
                    scheduleSync();
                }, 900);

                window.scrollTo({ top: targetY, behavior: 'smooth' });
            });
        });

        var releaseLockOnUserInput = function(e) {
            if (!clickLockId) return;
            if (e && e.target && navContainer.contains(e.target)) return;
            clearClickLock();
            scheduleSync();
        };

        if ('onscrollend' in window) {
            window.addEventListener('scrollend', function() {
                if (clickLockId) {
                    clearClickLock();
                    scheduleSync();
                }
            }, { passive: true });
        }
        window.addEventListener('wheel', releaseLockOnUserInput, { passive: true });
        window.addEventListener('touchstart', releaseLockOnUserInput, { passive: true });
        window.addEventListener('pointerdown', releaseLockOnUserInput, { passive: true });

        window.addEventListener('scroll', scheduleSync, { passive: true });
        window.addEventListener('resize', function() { scheduleRebuildAndSync(0); }, { passive: true });
        window.addEventListener('load', function() { scheduleRebuildAndSync(0); });

        var hdrEl = getActiveHeader();
        if (hdrEl) {
            hdrEl.addEventListener('transitionend', scheduleSync);
            if (typeof window.ResizeObserver === 'function') {
                try {
                    var hdrObserver = new window.ResizeObserver(function() { scheduleSync(); });
                    hdrObserver.observe(hdrEl);
                } catch (err) {}
            }
        }

        document.addEventListener('click', function(e) {
            if (e.target && e.target.closest && e.target.closest('.tab-btn, .toggle-policy-btn, .accordion-header, .js-th-priv-toggle')) {
                scheduleRebuildAndSync(60);
                scheduleRebuildAndSync(280);
            }
        });

        window.requestAnimationFrame(function() {
            rebuildItems();
            syncStickyPosition(true);
        });
        setTimeout(function() {
            scheduleRebuildAndSync(0);
        }, 500);
    }

    function initB2sCountdown() {
        var countdownEl = document.getElementById('b2s-countdown-text');
        if (!countdownEl) return;
        var anchorDate = new Date('2024-01-01T00:00:00').getTime();
        var cycleMs = 15 * 24 * 60 * 60 * 1000;
        var prefix = i18n.promo_ends_in || 'Khuyến mãi kết thúc sau';
        function update() {
            var elapsed = Math.max(0, Date.now() - anchorDate);
            var rem = cycleMs - (elapsed % cycleMs);
            var d = Math.floor(rem / 86400000);
            var h = Math.floor((rem % 86400000) / 3600000);
            var m = Math.floor((rem % 3600000) / 60000);
            var s = Math.floor((rem % 60000) / 1000);
            countdownEl.innerHTML = prefix + ' <strong>' + d + 'd ' + h + 'h ' + m + 'm ' + s + 's</strong>';
        }
        update();
        setInterval(update, 1000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();

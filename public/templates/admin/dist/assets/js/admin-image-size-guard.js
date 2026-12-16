(function () {
    if (window.__thAdminImgGuardBound) return;
    window.__thAdminImgGuardBound = true;

    function injectStyles() {
        if (document.getElementById('th-img-guard-css')) return;
        var css = ''
            + '.th-img-std-hint{margin-top:5px;font-size:12px;color:#475569;display:flex;flex-wrap:wrap;align-items:center;gap:6px;line-height:1.4;}'
            + '.th-img-std-pill{display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1e40af;border:1px solid #c7d2fe;border-radius:6px;padding:2px 8px;font-weight:600;font-size:11.5px;}'
            + '.th-img-cur-badge{display:inline-flex;align-items:center;gap:4px;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;}'
            + '.th-img-cur-badge.is-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}'
            + '.th-img-cur-badge.is-warn{background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;}'
            + '.th-img-size-alert{margin-top:8px;border-radius:8px;padding:10px 12px;font-size:12.5px;line-height:1.5;border:1px solid transparent;}'
            + '.th-img-size-alert.is-ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46;}'
            + '.th-img-size-alert.is-warn{background:#fffbeb;border-color:#fcd34d;color:#78350f;}'
            + '.th-img-size-alert-row{display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap;}'
            + '.th-img-size-thumb{width:76px;height:44px;object-fit:cover;border-radius:5px;border:1px solid #cbd5e1;background:#fff;flex-shrink:0;}'
            + '.th-img-size-body{flex:1;min-width:200px;}'
            + '.th-img-size-lines{margin:2px 0 0;padding:0;list-style:none;}'
            + '.th-img-size-lines li{margin-bottom:2px;}'
            + '.th-img-auto-resize-btn{margin-top:7px;display:inline-flex;align-items:center;gap:6px;background:#0159a0;color:#fff;border:none;border-radius:6px;padding:5px 12px;font-size:12px;font-weight:600;cursor:pointer;transition:background .15s ease;}'
            + '.th-img-auto-resize-btn:hover{background:#01427a;}'
            + '.th-img-auto-resize-btn:disabled{opacity:.65;cursor:wait;}';
        var st = document.createElement('style');
        st.id = 'th-img-guard-css';
        st.textContent = css;
        document.head.appendChild(st);
    }

    function fmtRatio(w, h) {
        if (!w || !h) return '0';
        return (w / h).toFixed(2);
    }

    function fmtKb(bytes) {
        return (bytes / 1024).toFixed(1) + ' KB';
    }

    function resolvePresetByKey(key) {
        var k = String(key || '').toLowerCase();
        if (k.indexOf('first') !== -1) return { w: 805, h: 310, label: 'Slide chính đầu trang' };
        if (k.indexOf('second') !== -1 || k.indexOf('third') !== -1 || k.indexOf('fourth') !== -1) {
            return { w: 292, h: 181, label: 'Slide nhỏ dưới banner chính' };
        }
        if (k.indexOf('header_banner') !== -1 || k.indexOf('body_banner') !== -1) {
            return { w: 628, h: 125, label: 'Banner khuyến mãi ngang' };
        }
        if (k.indexOf('popup') !== -1) return { w: 600, h: 600, label: 'Banner Popup' };
        if (k.indexOf('logo') !== -1) return { w: 240, h: 80, label: 'Logo thương hiệu' };
        if (k.indexOf('banner') !== -1 || k.indexOf('slide') !== -1) return { w: 1200, h: 300, label: 'Banner ngang' };
        return { w: 800, h: 600, label: 'Ảnh cài đặt chuẩn' };
    }

    function getHostAfterElement(input) {
        var customWrap = input.closest ? input.closest('.custom-file') : null;
        return customWrap || input;
    }

    function findPreviewImg(input) {
        var scope = input.closest ? (input.closest('.bn-col') || input.closest('.form-group')) : null;
        if (!scope) return null;
        var img = scope.querySelector('img.bn-preview') || scope.querySelector('.img_thongtinsp img') || scope.querySelector('img');
        return img || null;
    }

    function getExpectedSpec(input) {
        var w = parseInt(input.getAttribute('data-std-w') || '0', 10);
        var h = parseInt(input.getAttribute('data-std-h') || '0', 10);
        var label = input.getAttribute('data-std-label') || 'Ảnh chuẩn';
        return { w: w, h: h, label: label };
    }

    function ensureUiNodes(input) {
        var host = getHostAfterElement(input);
        var container = input.__thGuardWrap;
        if (!container) {
            container = document.createElement('div');
            container.className = 'th-img-guard-wrap';
            container.innerHTML = ''
                + '<div class="th-img-std-hint">'
                + '  <span class="th-img-std-pill"></span>'
                + '  <span class="th-img-cur-badge" style="display:none;"></span>'
                + '</div>'
                + '<div class="th-img-size-alert" style="display:none;"></div>';
            if (host.nextSibling) {
                host.parentNode.insertBefore(container, host.nextSibling);
            } else {
                host.parentNode.appendChild(container);
            }
            input.__thGuardWrap = container;
        }
        return container;
    }

    function renderStdHint(input) {
        var spec = getExpectedSpec(input);
        if (!spec.w || !spec.h) return;
        var wrap = ensureUiNodes(input);
        var pill = wrap.querySelector('.th-img-std-pill');
        pill.innerHTML = 'Size chuẩn: <strong>' + spec.w + ' × ' + spec.h + ' px</strong>'
            + ' <span style="font-weight:400;opacity:.85;">(' + esc(spec.label) + ', tỉ lệ ' + fmtRatio(spec.w, spec.h) + ':1)</span>';

        var previewImg = findPreviewImg(input);
        var curBadge = wrap.querySelector('.th-img-cur-badge');
        if (previewImg && curBadge) {
            var checkCur = function () {
                if (!previewImg.complete || !previewImg.naturalWidth || !previewImg.naturalHeight) return;
                var cw = previewImg.naturalWidth;
                var ch = previewImg.naturalHeight;
                curBadge.style.display = 'inline-flex';
                if (cw === spec.w && ch === spec.h) {
                    curBadge.className = 'th-img-cur-badge is-ok';
                    curBadge.textContent = 'Ảnh hiện tại: ' + cw + ' × ' + ch + ' px (đạt chuẩn)';
                } else {
                    curBadge.className = 'th-img-cur-badge is-warn';
                    curBadge.textContent = 'Ảnh hiện tại: ' + cw + ' × ' + ch + ' px (chưa đúng chuẩn ' + spec.w + '×' + spec.h + ')';
                }
            };
            if (!previewImg.__thCurBound) {
                previewImg.__thCurBound = true;
                previewImg.addEventListener('load', checkCur);
            }
            checkCur();
        }
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function readFileImageMeta(file) {
        return new Promise(function (resolve) {
            if (!file || !file.type || file.type.indexOf('image/') !== 0) {
                resolve({ file: file, isImage: false, w: 0, h: 0, url: '' });
                return;
            }
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                resolve({
                    file: file,
                    isImage: true,
                    w: img.naturalWidth || img.width || 0,
                    h: img.naturalHeight || img.height || 0,
                    url: url
                });
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolve({ file: file, isImage: false, w: 0, h: 0, url: '' });
            };
            img.src = url;
        });
    }

    function resizeFileCover(file, targetW, targetH) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                try {
                    var sw = img.naturalWidth || img.width;
                    var sh = img.naturalHeight || img.height;
                    var canvas = document.createElement('canvas');
                    canvas.width = targetW;
                    canvas.height = targetH;
                    var ctx = canvas.getContext('2d');
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';

                    // Object-fit cover center crop
                    var srcRatio = sw / sh;
                    var dstRatio = targetW / targetH;
                    var sx = 0, sy = 0, sWidth = sw, sHeight = sh;
                    if (srcRatio > dstRatio) {
                        sWidth = sh * dstRatio;
                        sx = (sw - sWidth) / 2;
                    } else if (srcRatio < dstRatio) {
                        sHeight = sw / dstRatio;
                        sy = (sh - sHeight) / 2;
                    }
                    ctx.clearRect(0, 0, targetW, targetH);
                    ctx.drawImage(img, sx, sy, sWidth, sHeight, 0, 0, targetW, targetH);
                    URL.revokeObjectURL(url);

                    var stem = (file.name || 'image').replace(/\.[^.]+$/, '');
                    var tryMime = 'image/webp';
                    canvas.toBlob(function (blob) {
                        if (blob && blob.type === 'image/webp') {
                            resolve(new File([blob], stem + '.webp', { type: 'image/webp', lastModified: Date.now() }));
                            return;
                        }
                        canvas.toBlob(function (jpgBlob) {
                            if (!jpgBlob) { reject(new Error('Canvas encode failed')); return; }
                            resolve(new File([jpgBlob], stem + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                        }, 'image/jpeg', 0.9);
                    }, tryMime, 0.88);
                } catch (err) {
                    URL.revokeObjectURL(url);
                    reject(err);
                }
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Image load failed'));
            };
            img.src = url;
        });
    }

    function evaluateFiles(input) {
        var spec = getExpectedSpec(input);
        if (!spec.w || !spec.h) return;
        var wrap = ensureUiNodes(input);
        var alertBox = wrap.querySelector('.th-img-size-alert');

        var files = input.files ? Array.prototype.slice.call(input.files) : [];
        if (files.length === 0) {
            alertBox.style.display = 'none';
            alertBox.innerHTML = '';
            return;
        }

        // Update Bootstrap .custom-file-label if present
        var customWrap = input.closest ? input.closest('.custom-file') : null;
        if (customWrap) {
            var lbl = customWrap.querySelector('.custom-file-label');
            if (lbl) {
                lbl.textContent = files.length > 1 ? (files.length + ' ảnh đã chọn') : files[0].name;
            }
        }

        Promise.all(files.map(readFileImageMeta)).then(function (metas) {
            var imgMetas = metas.filter(function (m) { return m.isImage; });
            if (imgMetas.length === 0) {
                alertBox.style.display = 'none';
                return;
            }

            var mismatches = imgMetas.filter(function (m) { return m.w !== spec.w || m.h !== spec.h; });
            alertBox.style.display = 'block';

            if (mismatches.length === 0) {
                var okMeta = imgMetas[0];
                alertBox.className = 'th-img-size-alert is-ok';
                alertBox.innerHTML = ''
                    + '<div class="th-img-size-row">'
                    + '  <strong>✅ Đúng kích thước chuẩn!</strong> '
                    + (imgMetas.length > 1 ? (imgMetas.length + ' ảnh đều đạt ') : 'Bạn đang up ')
                    + '  <strong>' + okMeta.w + ' × ' + okMeta.h + ' px</strong> (' + fmtKb(okMeta.file.size) + ').'
                    + '</div>';
                metas.forEach(function (m) { if (m.url) URL.revokeObjectURL(m.url); });
                return;
            }

            var first = mismatches[0];
            var stdRatio = spec.w / spec.h;
            var actRatio = first.h > 0 ? (first.w / first.h) : 0;
            var ratioDiffPct = stdRatio > 0 ? Math.round((Math.abs(actRatio - stdRatio) / stdRatio) * 100) : 0;

            var detailLine = '<strong>Bạn đang up:</strong> '
                + '<span style="color:#b91c1c;font-weight:700;">' + first.w + ' × ' + first.h + ' px</span>'
                + ' (' + fmtKb(first.file.size) + ', tỉ lệ ' + fmtRatio(first.w, first.h) + ':1'
                + (ratioDiffPct > 3 ? (', lệch tỉ lệ ~' + ratioDiffPct + '%') : '') + ')';

            if (imgMetas.length > 1) {
                detailLine += ' — có <strong>' + mismatches.length + '/' + imgMetas.length + '</strong> ảnh chưa đúng chuẩn.';
            }

            alertBox.className = 'th-img-size-alert is-warn';
            alertBox.innerHTML = ''
                + '<div class="th-img-size-alert-row">'
                + '  <img class="th-img-size-thumb" src="' + esc(first.url) + '" alt="preview">'
                + '  <div class="th-img-size-body">'
                + '    <div><strong>⚠️ Cảnh báo sai kích thước ảnh!</strong></div>'
                + '    <ul class="th-img-size-lines">'
                + '      <li>• <strong>Size chuẩn:</strong> ' + spec.w + ' × ' + spec.h + ' px (tỉ lệ ' + fmtRatio(spec.w, spec.h) + ':1)</li>'
                + '      <li>• ' + detailLine + '</li>'
                + '      <li>• <strong>Cần resize thành:</strong> <strong>' + spec.w + ' × ' + spec.h + ' px</strong> để hiển thị full khung không bị cắt hoặc viền trắng.</li>'
                + '    </ul>'
                + (typeof window.DataTransfer === 'function'
                    ? '<button type="button" class="th-img-auto-resize-btn">✂️ Tự động resize về chuẩn ' + spec.w + ' × ' + spec.h + ' px</button>'
                    : '')
                + '  </div>'
                + '</div>';

            var btn = alertBox.querySelector('.th-img-auto-resize-btn');
            if (btn) {
                btn.addEventListener('click', function () {
                    btn.disabled = true;
                    btn.textContent = 'Đang resize...';

                    Promise.all(metas.map(function (m) {
                        if (!m.isImage || (m.w === spec.w && m.h === spec.h)) {
                            return Promise.resolve(m.file);
                        }
                        return resizeFileCover(m.file, spec.w, spec.h);
                    })).then(function (resizedFiles) {
                        var dt = new DataTransfer();
                        resizedFiles.forEach(function (rf) { dt.items.add(rf); });
                        input.files = dt.files;

                        // Update preview image if available
                        var previewImg = findPreviewImg(input);
                        if (previewImg && resizedFiles[0]) {
                            previewImg.src = URL.createObjectURL(resizedFiles[0]);
                            previewImg.style.display = 'block';
                        }

                        var customWrapNow = input.closest ? input.closest('.custom-file') : null;
                        if (customWrapNow && resizedFiles[0]) {
                            var lblNow = customWrapNow.querySelector('.custom-file-label');
                            if (lblNow) lblNow.textContent = resizedFiles.length > 1 ? (resizedFiles.length + ' ảnh đã resize') : resizedFiles[0].name;
                        }

                        alertBox.className = 'th-img-size-alert is-ok';
                        alertBox.innerHTML = '✅ <strong>Đã tự động resize về đúng chuẩn '
                            + spec.w + ' × ' + spec.h + ' px</strong> (' + fmtKb(resizedFiles[0].size) + '). Bấm Lưu để cập nhật!';
                        metas.forEach(function (m) { if (m.url) URL.revokeObjectURL(m.url); });
                    }).catch(function () {
                        btn.disabled = false;
                        btn.textContent = '✂️ Tự động resize về chuẩn ' + spec.w + ' × ' + spec.h + ' px';
                    });
                });
            }
        });
    }

    function bindInput(input) {
        if (!input || input.__thImgGuardBoundInput) return;
        input.__thImgGuardBoundInput = true;

        var keySelector = input.getAttribute('data-std-key-source');
        if (keySelector) {
            var keyEl = document.querySelector(keySelector);
            var syncFromKey = function () {
                var p = resolvePresetByKey(keyEl ? keyEl.value : '');
                input.setAttribute('data-std-w', String(p.w));
                input.setAttribute('data-std-h', String(p.h));
                input.setAttribute('data-std-label', p.label);
                renderStdHint(input);
                if (input.files && input.files.length > 0) evaluateFiles(input);
            };
            if (keyEl) {
                keyEl.addEventListener('input', syncFromKey);
                keyEl.addEventListener('change', syncFromKey);
            }
            syncFromKey();
        } else {
            renderStdHint(input);
        }

        input.addEventListener('change', function () {
            evaluateFiles(input);
        });
    }

    function initAll() {
        injectStyles();
        document.querySelectorAll('input[type="file"][data-std-w], input[type="file"][data-std-key-source]').forEach(bindInput);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();

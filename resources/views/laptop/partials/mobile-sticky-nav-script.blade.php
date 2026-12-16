<script>
(function() {
    'use strict';

    function initMobileStickyNav() {
        var navContainer = document.querySelector('.sticky-nav-scroll');
        var stickyNav = document.getElementById('mobile-sticky-nav');
        var anchor = document.getElementById('nav-anchor');
        if (!navContainer || !stickyNav || !anchor) return;
        if (stickyNav.getAttribute('data-sticky-nav-init') === '1') return;

        var allLinks = Array.prototype.slice.call(navContainer.querySelectorAll('.sticky-nav-link'));
        if (allLinks.length === 0) return;

        stickyNav.setAttribute('data-sticky-nav-init', '1');
        allLinks.forEach(function(link, idx) {
            link.setAttribute('data-nav-orig-idx', String(idx));
        });

        var getActiveHeader = function() {
            if (window.innerWidth >= 992) {
                return document.getElementById('thDesktopHeader') || document.querySelector('.th-header');
            }
            return document.getElementById('thMobileHeader') || document.querySelector('.nav-menumobiletablet') || document.querySelector('.nav-top');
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
            var maxScroll = Math.max(0, navContainer.scrollWidth - navContainer.clientWidth);
            if (maxScroll <= 0) return;
            var desiredLeft = link.offsetLeft - (navContainer.clientWidth / 2) + (link.offsetWidth / 2);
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
            if (e.target && e.target.closest && e.target.closest('.tab-btn, .toggle-policy-btn, .accordion-header')) {
                scheduleRebuildAndSync(60);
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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileStickyNav);
    } else {
        initMobileStickyNav();
    }
})();
</script>

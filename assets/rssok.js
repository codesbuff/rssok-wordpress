(function () {
    'use strict';

    const root = document.documentElement;
    const reduceMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const systemModeQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function prefersReducedMotion() {
        return !!(reduceMotionQuery && reduceMotionQuery.matches);
    }

    function scrollBehavior() {
        return prefersReducedMotion() ? 'auto' : 'smooth';
    }

    /* 图标加载失败时隐藏图片、露出首字兜底（替代内联 onerror，兼容 CSP） */
    function markBrokenImage(el) {
        if (el && el.tagName === 'IMG' && (
            el.classList.contains('feed-icon') ||
            el.classList.contains('brand-ico') ||
            el.classList.contains('article-shot-img')
        )) {
            el.classList.add('is-error');
        }
    }

    document.addEventListener('error', function (ev) {
        markBrokenImage(ev.target);
    }, true);

    /* 页尾脚本执行前已经失败的图片不会再触发 error，这里补一次状态扫描 */
    document.querySelectorAll('.feed-icon, .brand-ico, .article-shot-img').forEach(function (img) {
        if (img.complete && img.naturalWidth === 0) {
            markBrokenImage(img);
        }
    });

    /* 日间 / 夜间模式：无存储时跟随系统，手动切换时写入或撤销本地存储 */
    const toggle = document.getElementById('modeToggle');

    function systemMode() {
        return systemModeQuery && systemModeQuery.matches ? 'dark' : 'light';
    }

    function savedMode() {
        try {
            const saved = localStorage.getItem('site-mode');
            return saved === 'light' || saved === 'dark' ? saved : '';
        } catch (err) {
            return '';
        }
    }

    function currentMode() {
        return root.dataset.mode === 'dark' ? 'dark' : 'light';
    }

    function updateToggle() {
        if (!toggle) return;

        const next = currentMode() === 'dark' ? 'light' : 'dark';
        const label = next === 'dark' ? (toggle.dataset.labelToDark || '') : (toggle.dataset.labelToLight || '');

        if (label) {
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        }
    }

    function setMode(mode, suppressTransitions) {
        if (suppressTransitions) {
            root.classList.add('theme-switching');
        }

        root.dataset.mode = mode;

        if (suppressTransitions) {
            void root.offsetWidth;
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    root.classList.remove('theme-switching');
                });
            });
        }

        updateToggle();
    }

    /* 内联初始化脚本被 CSP 拦截时，由外部脚本补上初始主题状态 */
    if (!root.dataset.mode) {
        setMode(savedMode() || systemMode(), true);
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            const target = currentMode() === 'dark' ? 'light' : 'dark';
            const stored = target === systemMode() ? '' : target;

            setMode(target, true);

            try {
                if (stored) {
                    localStorage.setItem('site-mode', stored);
                } else {
                    localStorage.removeItem('site-mode');
                }
            } catch (err) {}
        });

        updateToggle();
    }

    if (systemModeQuery) {
        const onSystemModeChange = function () {
            if (!savedMode()) {
                setMode(systemMode(), true);
            }
        };

        if (systemModeQuery.addEventListener) {
            systemModeQuery.addEventListener('change', onSystemModeChange);
        } else if (systemModeQuery.addListener) {
            systemModeQuery.addListener(onSystemModeChange);
        }
    }

    window.addEventListener('storage', function (ev) {
        if (ev.key === 'site-mode' || ev.key === null) {
            setMode(savedMode() || systemMode(), true);
        }
    });

    /* 移动端主导航菜单 */
    const navToggle = document.getElementById('navToggle');
    const nav = document.getElementById('site-nav');

    if (navToggle && nav) {
        const navLabelOpen = navToggle.dataset.labelOpen || '';
        const navLabelClose = navToggle.dataset.labelClose || navLabelOpen;

        const setNav = function (open, returnFocus) {
            nav.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');

            const label = open ? navLabelClose : navLabelOpen;
            if (label) {
                navToggle.setAttribute('aria-label', label);
                navToggle.setAttribute('title', label);
            }

            if (open) {
                const firstLink = nav.querySelector('a');
                if (firstLink) firstLink.focus();
            } else if (returnFocus) {
                navToggle.focus();
            }
        };

        navToggle.addEventListener('click', function () {
            const isOpen = nav.classList.contains('is-open');
            setNav(!isOpen, isOpen);
        });

        document.addEventListener('keydown', function (ev) {
            if ((ev.key === 'Escape' || ev.key === 'Esc') && nav.classList.contains('is-open')) {
                setNav(false, true);
            }
        });

        document.addEventListener('click', function (ev) {
            if (!nav.classList.contains('is-open')) return;
            if (nav.contains(ev.target) || navToggle.contains(ev.target)) return;
            setNav(false, false);
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 768 && nav.classList.contains('is-open')) {
                setNav(false, false);
            }
        });
    }

    /* 每个分类独立的“加载更多网站”：AJAX 分页，服务端只返回新卡片 */
    document.querySelectorAll('[data-action="category-more"]').forEach(function (btn) {
        const section = btn.closest('.category');
        const grid = section ? section.querySelector('.feed-grid') : null;
        if (!grid) return;

        const ajaxUrl = btn.dataset.ajax || '';
        const nonce = btn.dataset.nonce || '';
        const cat = btn.dataset.cat || '';
        const limit = parseInt(btn.dataset.limit || '6', 10) || 6;
        let offset = parseInt(btn.dataset.offset || '6', 10) || limit;
        let total = parseInt(btn.dataset.total || '0', 10) || 0;
        let busy = false;

        const text = btn.querySelector('.lm-text');
        const spinner = btn.querySelector('.lm-spinner');
        const status = section.querySelector('[data-load-status]');
        let statusTimer = 0;

        /* 文案由模板注入，便于翻译 */
        const labelIdle = text ? text.textContent : '';
        const labelLoading = btn.dataset.labelLoading || labelIdle;
        const labelLoaded = btn.dataset.labelLoaded || '';
        const labelError = btn.dataset.labelError || labelIdle;

        function setStatus(message) {
            if (!status || !message) return;

            window.clearTimeout(statusTimer);
            status.textContent = '';
            statusTimer = window.setTimeout(function () {
                status.textContent = message;
            }, 30);
        }

        function hide() {
            btn.style.display = 'none';
        }

        function idle() {
            busy = false;
            btn.removeAttribute('aria-disabled');
            btn.removeAttribute('aria-busy');
            grid.removeAttribute('aria-busy');
            if (spinner) spinner.style.display = 'none';
            if (text) text.textContent = labelIdle;
        }

        function sync() {
            if (!total) return;
            if (grid.querySelectorAll('.feed-card').length >= total) hide();
        }

        btn.addEventListener('click', function () {
            if (busy) return;
            if (!ajaxUrl || !cat) return;

            busy = true;
            btn.setAttribute('aria-disabled', 'true');
            btn.setAttribute('aria-busy', 'true');
            grid.setAttribute('aria-busy', 'true');
            if (spinner) spinner.style.display = '';
            if (text) text.textContent = labelLoading;
            setStatus(labelLoading);

            const body = new URLSearchParams();
            body.append('action', 'rssok_cards');
            body.append('nonce', nonce);
            body.append('cat', cat);
            body.append('offset', String(offset));
            body.append('limit', String(limit));

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            })
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }

                    const type = res.headers.get('content-type') || '';

                    if (type.indexOf('json') === -1) {
                        throw new Error('non-json response');
                    }

                    return res.json();
                })
                .then(function (json) {
                    if (!json || !json.success || !json.data) {
                        throw new Error('bad response');
                    }

                    const prevCount = grid.querySelectorAll('.feed-card').length;
                    grid.insertAdjacentHTML('beforeend', json.data.html || '');
                    const cards = grid.querySelectorAll('.feed-card');

                    offset = parseInt(json.data.next || '0', 10) || (offset + limit);
                    total = parseInt(json.data.total || String(total), 10) || total;

                    btn.dataset.offset = String(offset);
                    btn.dataset.total = String(total);

                    idle();

                    if (labelLoaded) {
                        setStatus(labelLoaded.replace(/%1\$d|%d/, String(cards.length)));
                    }

                    const hasMore = !!json.data.has_more && offset < total && !(total && cards.length >= total);

                    if (!hasMore) {
                        /* 按钮即将隐藏时，如果焦点还在按钮上，移到新加载的卡片，避免焦点掉到 body */
                        if (document.activeElement === btn) {
                            const newCards = Array.prototype.slice.call(cards, prevCount);
                            let focusTarget = null;

                            if (newCards.length) {
                                focusTarget = newCards[0].querySelector('.article-item a') || newCards[0].querySelector('a');
                            }
                            if (!focusTarget && cards.length) {
                                const lastCard = cards[cards.length - 1];
                                focusTarget = lastCard.querySelector('.article-item a') || lastCard.querySelector('a');
                            }
                            if (focusTarget) focusTarget.focus();
                        }

                        hide();
                    } else {
                        sync();
                    }
                })
                .catch(function () {
                    idle();
                    if (text) text.textContent = labelError;
                    setStatus(labelError);
                });
        });

        sync();
    });

    /* 分类快速导航：点击跳转 + 滚动高亮（含滚到底部时高亮最后一个分类） */
    const catnav = document.querySelector('.catnav');
    if (catnav) {
        const track = catnav.querySelector('.catnav-track');
        const topbar = document.querySelector('.topbar');
        const chips = Array.prototype.slice.call(catnav.querySelectorAll('.catnav-chip'));
        const sections = chips.map(function (chip) {
            return document.getElementById(chip.dataset.target);
        }).filter(Boolean);

        let headH = 0;
        let lockUntil = 0;

        function setup() {
            const topbarH = topbar ? topbar.offsetHeight : 0;
            headH = topbarH + catnav.offsetHeight;

            const style = document.documentElement.style;
            style.setProperty('--topbar-h', topbarH + 'px');
            style.setProperty('--head-h', headH + 'px');
        }

        function centerChip(chip) {
            if (!track || !track.clientWidth) return;

            const left = chip.offsetLeft - (track.clientWidth - chip.offsetWidth) / 2;
            try {
                track.scrollTo({ left: Math.max(0, left), behavior: scrollBehavior() });
            } catch (err) {
                track.scrollLeft = Math.max(0, left);
            }
        }

        function activate(index, withCenter) {
            chips.forEach(function (chip, i) {
                const on = i === index;
                chip.classList.toggle('is-active', on);

                if (on) {
                    chip.setAttribute('aria-current', 'true');
                    if (withCenter) centerChip(chip);
                } else {
                    chip.removeAttribute('aria-current');
                }
            });
        }

        function update() {
            if (!sections.length || Date.now() < lockUntil) return;

            const line = headH + Math.min(140, window.innerHeight * 0.22);
            let active = 0;

            sections.forEach(function (sec, i) {
                if (sec.getBoundingClientRect().top <= line) active = i;
            });

            // 滚到底部时最后一个分类到不了激活线，这里强制高亮最后一个
            const docH = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
            if (window.innerHeight + window.scrollY >= docH - 2) {
                active = sections.length - 1;
            }

            activate(active, false);
        }

        chips.forEach(function (chip, i) {
            chip.addEventListener('click', function (ev) {
                const sec = document.getElementById(chip.dataset.target);
                if (!sec) return;

                ev.preventDefault();
                lockUntil = Date.now() + 700;
                activate(i, true);

                const rect = sec.getBoundingClientRect();
                const top = Math.max(0, rect.top + (window.pageYOffset || 0) - headH - 10);

                try {
                    window.scrollTo({ top: top, behavior: scrollBehavior() });
                } catch (err) {
                    window.scrollTo(0, top);
                }

                // 平滑滚动在部分环境会被打断，这里兜底确保真的到位
                window.setTimeout(function () {
                    const now = window.pageYOffset || 0;
                    if (Math.abs(now - top) > 40) {
                        window.scrollTo(0, top);
                    }
                }, 450);
            });
        });

        let ticking = false;
        window.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;

            requestAnimationFrame(function () {
                ticking = false;
                update();
            });
        }, { passive: true });

        // 兜底：某些环境（内嵌 webview / 程序化滚动）不派发 scroll 事件，用分区观察器补上高亮
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(function () {
                update();
            }, { threshold: [0, 0.15, 0.5, 1] });

            sections.forEach(function (sec) {
                io.observe(sec);
            });
        }

        window.addEventListener('resize', function () {
            setup();
            update();
        });

        setup();
        update();
    }
})();
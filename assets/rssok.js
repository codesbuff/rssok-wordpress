(function () {
    'use strict';

    var root = document.documentElement;

    /* 图标加载失败时隐藏图片、露出首字兜底（替代内联 onerror，兼容 CSP） */
    document.addEventListener('error', function (ev) {
        var el = ev.target;

        if (el && el.tagName === 'IMG' && (el.classList.contains('feed-icon') || el.classList.contains('brand-ico'))) {
            el.classList.add('is-error');
        }
    }, true);

    /* 日间 / 夜间模式切换 */
    var toggle = document.getElementById('modeToggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var next = root.dataset.mode === 'dark' ? 'light' : 'dark';
            root.dataset.mode = next;
            try {
                localStorage.setItem('site-mode', next);
            } catch (err) {}
        });
    }

    /* 每个分类独立的“加载更多网站”：AJAX 分页，服务端只返回新卡片 */
    document.querySelectorAll('[data-action="category-more"]').forEach(function (btn) {
        var section = btn.closest('.category');
        var grid = section ? section.querySelector('.feed-grid') : null;
        if (!grid) return;

        var ajaxUrl = btn.dataset.ajax || '';
        var nonce = btn.dataset.nonce || '';
        var cat = btn.dataset.cat || '';
        var limit = parseInt(btn.dataset.limit || '6', 10) || 6;
        var offset = parseInt(btn.dataset.offset || '6', 10) || limit;
        var total = parseInt(btn.dataset.total || '0', 10) || 0;
        var busy = false;

        var text = btn.querySelector('.lm-text');
        var spinner = btn.querySelector('.lm-spinner');

        /* 文案由模板注入，便于翻译 */
        var labelIdle = text ? text.textContent : '';
        var labelLoading = btn.dataset.labelLoading || labelIdle;
        var labelError = btn.dataset.labelError || labelIdle;

        function hide() {
            btn.style.display = 'none';
        }

        function idle() {
            busy = false;
            btn.disabled = false;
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
            btn.disabled = true;
            if (spinner) spinner.style.display = '';
            if (text) text.textContent = labelLoading;

            var body = new URLSearchParams();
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

                    var type = res.headers.get('content-type') || '';

                    if (type.indexOf('json') === -1) {
                        throw new Error('non-json response');
                    }

                    return res.json();
                })
                .then(function (json) {
                    if (!json || !json.success || !json.data) {
                        throw new Error('bad response');
                    }

                    grid.insertAdjacentHTML('beforeend', json.data.html || '');

                    offset = parseInt(json.data.next || '0', 10) || (offset + limit);
                    total = parseInt(json.data.total || String(total), 10) || total;

                    btn.dataset.offset = String(offset);
                    btn.dataset.total = String(total);

                    idle();
                    sync();

                    if (!json.data.has_more || offset >= total) hide();
                })
                .catch(function () {
                    idle();
                    if (text) text.textContent = labelError;
                });
        });

        sync();
    });

    /* 分类快速导航：点击跳转 + 滚动高亮（含滚到底部时高亮最后一个分类） */
    var catnav = document.querySelector('.catnav');
    if (catnav) {
        var track = catnav.querySelector('.catnav-track');
        var topbar = document.querySelector('.topbar');
        var chips = Array.prototype.slice.call(catnav.querySelectorAll('.catnav-chip'));
        var sections = chips.map(function (chip) {
            return document.getElementById(chip.dataset.target);
        }).filter(Boolean);

        var headH = 0;
        var lockUntil = 0;

        function setup() {
            var topbarH = topbar ? topbar.offsetHeight : 0;
            headH = topbarH + catnav.offsetHeight;

            var style = document.documentElement.style;
            style.setProperty('--topbar-h', topbarH + 'px');
            style.setProperty('--head-h', headH + 'px');
        }

        function centerChip(chip) {
            if (!track || !track.clientWidth) return;

            var left = chip.offsetLeft - (track.clientWidth - chip.offsetWidth) / 2;
            try {
                track.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
            } catch (err) {
                track.scrollLeft = Math.max(0, left);
            }
        }

        function activate(index, withCenter) {
            chips.forEach(function (chip, i) {
                var on = i === index;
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

            var line = headH + Math.min(140, window.innerHeight * 0.22);
            var active = 0;

            sections.forEach(function (sec, i) {
                if (sec.getBoundingClientRect().top <= line) active = i;
            });

            // 滚到底部时最后一个分类到不了激活线，这里强制高亮最后一个
            var docH = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
            if (window.innerHeight + window.scrollY >= docH - 2) {
                active = sections.length - 1;
            }

            activate(active, false);
        }

        chips.forEach(function (chip, i) {
            chip.addEventListener('click', function (ev) {
                var sec = document.getElementById(chip.dataset.target);
                if (!sec) return;

                ev.preventDefault();
                lockUntil = Date.now() + 700;
                activate(i, true);

                var rect = sec.getBoundingClientRect();
                var top = Math.max(0, rect.top + (window.pageYOffset || 0) - headH - 10);

                try {
                    window.scrollTo({ top: top, behavior: 'smooth' });
                } catch (err) {
                    window.scrollTo(0, top);
                }

                // 平滑滚动在部分环境会被打断，这里兜底确保真的到位
                window.setTimeout(function () {
                    var now = window.pageYOffset || 0;
                    if (Math.abs(now - top) > 40) {
                        window.scrollTo(0, top);
                    }
                }, 450);
            });
        });

        var ticking = false;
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
            var io = new IntersectionObserver(function () {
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

/**
 * 2565 爬虫监控 — 推送记录里查看抓取该 URL 的爬虫。
 */
(function () {
    'use strict';

    function init() {
        let modal = document.getElementById('wcm-push-crawler-modal');
        if (!modal) {
            return;
        }

        let list = document.getElementById('wcm-push-crawler-list');
        let title = document.getElementById('wcm-push-crawler-page');
        let url = document.getElementById('wcm-push-crawler-url');
        let published = document.getElementById('wcm-push-crawler-published');
        let pushed = document.getElementById('wcm-push-crawler-pushed');
        let close = modal.querySelector('.wcm-zb-push-modal-close');
        let triggers = document.querySelectorAll('[data-wcm-push-crawler]');

        if (!list || !close || !triggers.length) {
            return;
        }

        let opener = null;
        let previousOverflow = '';

        function closeModal() {
            if (modal.hidden) {
                return;
            }

            modal.hidden = true;
            document.body.style.overflow = previousOverflow;

            if (opener) {
                opener.focus();
            }
        }

        function appendCell(row, text, className) {
            let cell = document.createElement('td');
            if (className) {
                cell.className = className;
            }
            cell.textContent = text;
            row.appendChild(cell);
        }

        function appendRow(crawler) {
            let row = document.createElement('tr');
            let nameCell = document.createElement('td');
            let name = document.createElement('span');

            name.className = 'wcm-zb-push-detail-name';
            name.textContent = String(crawler.name || '');
            nameCell.appendChild(name);
            row.appendChild(nameCell);

            appendCell(row, String(crawler.type || '—'));
            appendCell(row, String(crawler.hits || 0));
            appendCell(row, String(crawler.time || '—'), 'wcm-zb-nowrap');

            list.appendChild(row);
        }

        function openModal(trigger) {
            let crawlers = [];

            try {
                crawlers = JSON.parse(trigger.getAttribute('data-wcm-push-crawlers') || '[]');
            } catch (error) {
                crawlers = [];
            }

            if (!Array.isArray(crawlers)) {
                crawlers = [];
            }

            list.innerHTML = '';

            if (crawlers.length) {
                crawlers.forEach(function (crawler) {
                    if (crawler && typeof crawler === 'object') {
                        appendRow(crawler);
                    }
                });
            } else {
                let emptyRow = document.createElement('tr');
                let emptyCell = document.createElement('td');
                emptyCell.colSpan = 4;
                emptyCell.textContent = '暂无抓取记录';
                emptyRow.appendChild(emptyCell);
                list.appendChild(emptyRow);
            }

            title.textContent = trigger.getAttribute('data-wcm-push-title') || '';
            url.textContent = trigger.getAttribute('data-wcm-push-url') || '';
            published.textContent = trigger.getAttribute('data-wcm-push-published') || '—';
            pushed.textContent = trigger.getAttribute('data-wcm-push-pushed') || '—';

            opener = trigger;
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            modal.hidden = false;
            close.focus();
        }

        Array.prototype.forEach.call(triggers, function (trigger) {
            trigger.addEventListener('click', function () {
                openModal(trigger);
            });
        });

        close.addEventListener('click', closeModal);

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (modal.hidden) {
                return;
            }

            if ('Escape' === event.key) {
                event.preventDefault();
                closeModal();
                return;
            }

            if ('Tab' !== event.key) {
                return;
            }

            let focusable = modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (!focusable.length) {
                return;
            }

            let first = focusable[0];
            let last = focusable[focusable.length - 1];

            if (!modal.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
                return;
            }

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

(function () {
    'use strict';

    function initPushTips() {
        let targets = document.querySelectorAll('[data-wcm-push-tip]');
        if (!targets.length) {
            return;
        }

        let tip = document.createElement('div');
        tip.className = 'wcm-zb-push-tip';
        tip.setAttribute('role', 'tooltip');
        tip.hidden = true;
        document.body.appendChild(tip);

        function hide() {
            tip.hidden = true;
        }

        function show(target) {
            tip.textContent = target.getAttribute('data-wcm-push-tip') || '';
            if (!tip.textContent) {
                hide();
                return;
            }

            tip.hidden = false;
            let rect = target.getBoundingClientRect();
            let gap = 8;
            let padding = 10;
            let left = rect.left;
            let top = rect.bottom + gap;

            if (left + tip.offsetWidth > window.innerWidth - padding) {
                left = window.innerWidth - tip.offsetWidth - padding;
            }
            if (left < padding) {
                left = padding;
            }
            if (top + tip.offsetHeight > window.innerHeight - padding) {
                top = Math.max(padding, rect.top - tip.offsetHeight - gap);
            }

            tip.style.left = left + 'px';
            tip.style.top = top + 'px';
        }

        Array.prototype.forEach.call(targets, function (target) {
            target.addEventListener('mouseenter', function () {
                show(target);
            });
            target.addEventListener('mouseleave', hide);
            target.addEventListener('focus', function () {
                show(target);
            });
            target.addEventListener('blur', hide);
        });

        window.addEventListener('scroll', hide, true);
        window.addEventListener('resize', hide);
        document.addEventListener('keydown', function (event) {
            if ('Escape' === event.key) {
                hide();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPushTips);
    } else {
        initPushTips();
    }
})();

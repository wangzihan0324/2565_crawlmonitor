/**
 * 2565 爬虫监控 — 后台交互。
 *
 * 只做渐进增强：确认对话框、类型全选、筛选自动提交、开关文案与防重复提交。
 * 不依赖 jQuery 或任何外部资源。
 */
(function () {
    'use strict';

    function each(list, callback) {
        Array.prototype.forEach.call(list, callback);
    }

    function onReady(callback) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback);
        } else {
            callback();
        }
    }

    function escapeSelectorValue(value) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(value);
        }

        return String(value).replace(/(["\\])/g, '\\$1');
    }

    function formatNumber(value) {
        let number = Number(value);
        if (!isFinite(number)) {
            number = 0;
        }

        try {
            return new Intl.NumberFormat(document.documentElement.lang || undefined).format(number);
        } catch (error) {
            return String(number);
        }
    }

    function formatDecimal(value) {
        let number = Number(value);
        if (!isFinite(number)) {
            number = 0;
        }

        try {
            return new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 1 }).format(number);
        } catch (error) {
            return String(Math.round(number * 10) / 10);
        }
    }

    function prefersReducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function buildDoughnutTooltipLabel(context) {
        let value = context.raw;
        let total = 0;
        if (typeof value !== 'number') {
            value = Number(value) || 0;
        }
        if (context.dataset && Array.isArray(context.dataset.data)) {
            total = context.dataset.data.reduce(function (sum, item) {
                let current = Number(item);
                return sum + (isFinite(current) ? current : 0);
            }, 0);
        }

        let percentage = total > 0 ? value / total * 100 : 0;
        let label = context.label ? context.label + ': ' : '';
        return label + formatNumber(value) + ' (' + formatDecimal(percentage) + '%)';
    }

    function buildValueTooltipLabel(context) {
        let value = context.raw;
        if (typeof value !== 'number') {
            value = context.parsed && typeof context.parsed === 'object' ? context.parsed.y : 0;
        }
        let label = context.dataset && context.dataset.label ? context.dataset.label : '';
        return label ? label + ': ' + formatNumber(value) : formatNumber(value);
    }

    function setupChart(script) {
        if (typeof window.Chart === 'undefined') {
            return;
        }

        let canvas = document.getElementById(script.getAttribute('data-wcm-chart') || '');
        if (!canvas) {
            return;
        }

        let config;
        try {
            config = JSON.parse(script.textContent || '{}');
        } catch (error) {
            return;
        }
        if (!config || !Array.isArray(config.datasets) || !config.datasets.length) {
            return;
        }

        let type = config.type === 'line' || config.type === 'doughnut' || config.type === 'pie' ? config.type : 'bar';
        let isDoughnut = type === 'doughnut' || type === 'pie';
        let chartOptions = config.options || {};
        let stacked = !!chartOptions.stacked;
        let horizontal = !!chartOptions.horizontal;
        let gridColor = 'rgba(148, 163, 184, 0.18)';
        let options = {
            responsive: true,
            maintainAspectRatio: false,
            animation: prefersReducedMotion() ? false : { duration: 600, easing: 'easeOutQuart' },
            interaction: isDoughnut ? { mode: 'nearest', intersect: true } : { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: chartOptions.legend !== false,
                    position: isDoughnut ? 'bottom' : 'top',
                    align: isDoughnut ? 'center' : 'start',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 12,
                        color: '#475569',
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleColor: '#ffffff',
                    bodyColor: '#e2e8f0',
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: true,
                    callbacks: {}
                }
            }
        };

        if (isDoughnut) {
            config.datasets.forEach(function (dataset) {
                if (dataset.cutout === undefined) {
                    dataset.cutout = '62%';
                }
            });
            options.plugins.tooltip.callbacks.title = function () { return ''; };
            options.plugins.tooltip.callbacks.label = buildDoughnutTooltipLabel;
        } else {
            options.indexAxis = horizontal ? 'y' : 'x';
            options.scales = {
                x: {
                    stacked: stacked,
                    grid: { display: horizontal, color: gridColor, drawTicks: false },
                    border: { display: false },
                    ticks: { color: '#64748b', font: { size: 11 }, maxRotation: 0, autoSkip: true }
                },
                y: {
                    stacked: stacked,
                    beginAtZero: true,
                    grid: { display: !horizontal, color: gridColor, drawTicks: false },
                    border: { display: false },
                    ticks: { color: '#64748b', font: { size: 11 }, precision: 0 }
                }
            };

            if (horizontal) {
                options.scales.x.ticks.precision = 0;
                options.scales.y.ticks.autoSkip = false;
                options.scales.y.ticks.callback = function (value) {
                    let label = this.getLabelForValue(value);
                    return typeof label === 'string' && label.length > 22 ? label.slice(0, 21) + '…' : label;
                };
            } else {
                options.scales.y.ticks.callback = function (value) {
                    return formatNumber(value);
                };
            }

            options.plugins.tooltip.callbacks.title = function (items) {
                return items && items.length ? items[0].label || '' : '';
            };
            options.plugins.tooltip.callbacks.label = buildValueTooltipLabel;
        }

        try {
            new window.Chart(canvas, {
                type: type,
                data: { labels: config.labels || [], datasets: config.datasets },
                options: options
            });
        } catch (error) {
            // 图表实例创建失败时保留卡片。
        }
    }

    function initCharts() {
        if (typeof window.Chart === 'undefined') {
            return;
        }

        window.Chart.defaults.color = '#64748b';
        window.Chart.defaults.font.size = 12;
        each(document.querySelectorAll('script[data-wcm-chart]'), setupChart);
    }

    onReady(function () {
        initCharts();

        let root = document.querySelector('#divMain2 .wcm-zb');
        if (!root) {
            return;
        }

        /* 触发 Z-Blog 左侧菜单高亮（原 main.php 内联脚本）。 */
        if (typeof window.ActiveLeftMenu === 'function') {
            window.ActiveLeftMenu('a2565crawl');
        }

        /* 危险操作确认。 */
        each(root.querySelectorAll('form[data-wcm-confirm]'), function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                let message = form.getAttribute('data-wcm-confirm') || '确定执行此操作吗？';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        each(root.querySelectorAll('button[data-wcm-confirm]'), function (button) {
            button.addEventListener('click', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                let message = button.getAttribute('data-wcm-confirm') || '确定执行此操作吗？';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        /* 复选框全选 / 取消全选。 */
        each(root.querySelectorAll('[data-wcm-check-toggle]'), function (button) {
            button.addEventListener('click', function () {
                let name = button.getAttribute('data-wcm-check-toggle') || '';
                let scope = button.closest('form') || root;
                let boxes = scope.querySelectorAll('input[type="checkbox"][name="' + escapeSelectorValue(name) + '"]');
                if (!boxes.length) {
                    return;
                }

                let allChecked = true;
                each(boxes, function (box) {
                    if (!box.checked) {
                        allChecked = false;
                    }
                });

                each(boxes, function (box) {
                    box.checked = !allChecked;
                });
            });
        });

        /* 下拉筛选变更后自动提交所在表单。 */
        each(root.querySelectorAll('[data-wcm-autosubmit]'), function (field) {
            field.addEventListener('change', function () {
                let form = field.form;
                if (!form) {
                    return;
                }

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });

        /* 开关切换时同步旁边的文案（保存后才真正生效）。 */
        each(root.querySelectorAll('.wcm-zb-switch input[type="checkbox"]'), function (checkbox) {
            let switchLabel = checkbox.closest('.wcm-zb-switch');
            if (!switchLabel) {
                return;
            }

            let text = switchLabel.querySelector('.wcm-zb-switch-text');
            if (!text) {
                return;
            }

            let onText = text.getAttribute('data-wcm-on') || text.textContent;
            let offText = text.getAttribute('data-wcm-off') || text.textContent;

            checkbox.addEventListener('change', function () {
                text.textContent = checkbox.checked ? onText : offText;
            });
        });

        /* 防止连续点击导致重复提交。 */
        each(root.querySelectorAll('form'), function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                window.setTimeout(function () {
                    each(form.querySelectorAll('button[type="submit"]'), function (button) {
                        button.disabled = true;
                    });
                }, 0);
            });
        });
    });
})();

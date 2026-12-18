(function () {
    'use strict';

    var toggle = document.getElementById('sidebar-toggle');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.querySelector('.sidebar-backdrop');

    function setSidebar(open) {
        if (!toggle || !sidebar || !backdrop) return;
        document.body.classList.toggle('sidebar-open', open);
        backdrop.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!document.body.classList.contains('sidebar-open'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebar(false);
        });
    }
    document.querySelectorAll('[data-sidebar-close]').forEach(function (element) {
        element.addEventListener('click', function () {
            setSidebar(false);
        });
    });

    var sidebarNav = document.querySelector('.sidebar-nav');
    if (sidebarNav) {
        var sidebarScrollKey = 'afms-admin-sidebar-scroll';

        sidebarNav.addEventListener('scroll', function () {
            try {
                window.sessionStorage.setItem(sidebarScrollKey, String(sidebarNav.scrollTop));
            } catch (error) {
                console.warn('Sidebar scroll position could not be saved.', error);
            }
        });

        requestAnimationFrame(function () {
            try {
                var savedScrollTop = Number(window.sessionStorage.getItem(sidebarScrollKey));
                if (Number.isFinite(savedScrollTop)) {
                    sidebarNav.scrollTop = savedScrollTop;
                }
            } catch (error) {
                console.warn('Sidebar scroll position could not be restored.', error);
            }

            var activeLink = sidebarNav.querySelector('.nav-link.is-active');
            if (activeLink) {
                var navBounds = sidebarNav.getBoundingClientRect();
                var activeBounds = activeLink.getBoundingClientRect();

                if (activeBounds.top < navBounds.top) {
                    sidebarNav.scrollTop -= navBounds.top - activeBounds.top;
                } else if (activeBounds.bottom > navBounds.bottom) {
                    sidebarNav.scrollTop += activeBounds.bottom - navBounds.bottom;
                }
            }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm') || '')) {
                event.preventDefault();
            }
        });
    });

    function setStockingsEnabled(wrapper, enabled) {
        if (!wrapper) return;
        wrapper.hidden = !enabled;
        wrapper.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.disabled = !enabled;
        });
    }

    var trackingSelect = document.querySelector('[data-tracking-mode]');
    var stockingsWrapper = document.querySelector('[data-stockings-wrapper]');
    if (trackingSelect && stockingsWrapper) {
        setStockingsEnabled(stockingsWrapper, trackingSelect.value === 'pond_cycle');
        trackingSelect.addEventListener('change', function () {
            setStockingsEnabled(stockingsWrapper, trackingSelect.value === 'pond_cycle');
        });
    }

    var sharedToggle = document.querySelector('[data-shared-toggle]');
    var sharedAllocations = document.querySelector('[data-shared-allocations]');
    var directUnitGroup = document.querySelector('[data-direct-unit-group]');
    if (sharedToggle) {
        var syncSharedExpense = function () {
            var shared = sharedToggle.checked;
            setStockingsEnabled(sharedAllocations, shared);
            setStockingsEnabled(directUnitGroup, !shared);
        };
        syncSharedExpense();
        sharedToggle.addEventListener('change', syncSharedExpense);
    }

    function refreshStockingIndexes(container) {
        container.querySelectorAll('[data-stocking-row]').forEach(function (row, index) {
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/^([a-z_]+)\[[^\]]*\]/, function (match, prefix) {
                    return prefix + '[' + index + ']';
                });
            });
            var label = row.querySelector('label .muted');
            if (label) {
                label.textContent = '#' + (index + 1);
            }
        });
    }

    document.querySelectorAll('[data-add-row]').forEach(function (button) {
        button.addEventListener('click', function () {
            var containerName = button.getAttribute('data-add-row');
            var templateId = button.getAttribute('data-template');
            var container = document.querySelector('[data-rows-container="' + containerName + '"]');
            var template = document.getElementById(templateId || '');
            if (!container || !template) return;
            var index = container.querySelectorAll('[data-stocking-row]').length;
            var html = template.innerHTML.replace(/__INDEX__/g, String(index));
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var row = wrapper.firstElementChild;
            if (!row) return;
            container.appendChild(row);
            var group = container.closest('[data-stockings-wrapper]');
            var isEnabled = !group || !group.hidden;
            row.querySelectorAll('input, select, textarea').forEach(function (field) {
                field.disabled = !isEnabled;
            });
            refreshStockingIndexes(container);
            document.dispatchEvent(new CustomEvent('afms:row-added', { detail: { row: row } }));
        });
    });

    document.querySelectorAll('[data-rows-container]').forEach(function (container) {
        container.addEventListener('click', function (event) {
            var target = event.target.closest('[data-remove-stocking-row]');
            if (!target) return;
            var rows = container.querySelectorAll('[data-stocking-row]');
            if (rows.length <= 1) return;
            var row = target.closest('[data-stocking-row]');
            if (row) row.remove();
            refreshStockingIndexes(container);
        });
    });

    var saleProductDataElement = document.getElementById('sale-product-data');
    var saleProducts = {};

    if (saleProductDataElement) {
        try {
            var parsedProducts = JSON.parse(saleProductDataElement.textContent || '[]');
            parsedProducts.forEach(function (product) {
                saleProducts[String(product.id)] = product;
            });
        } catch (error) {
            saleProducts = {};
        }
    }

    function syncSaleRow(row, resetPrice) {
        if (!row) return;
        var productSelect = row.querySelector('[data-sale-product]');
        var unitSelect = row.querySelector('[data-sale-unit]');
        var priceInput = row.querySelector('[data-sale-unit-price]');
        var directWrapper = row.querySelector('[data-sale-direct]');
        if (!productSelect || !unitSelect) return;

        var product = saleProducts[String(productSelect.value)] || null;
        var currentUnit = unitSelect.value;

        unitSelect.innerHTML = '';

        if (!product) {
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '—';
            unitSelect.appendChild(placeholder);

            if (directWrapper) {
                directWrapper.hidden = true;
                setStockingsEnabled(directWrapper, false);
            }
            return;
        }

        (product.units || []).forEach(function (unit) {
            var option = document.createElement('option');
            option.value = unit.unit;
            option.textContent = String(unit.factor) === '1'
                ? unit.unit
                : unit.unit + ' (×' + unit.factor + ')';
            option.selected = unit.unit === currentUnit;
            unitSelect.appendChild(option);
        });

        if (!unitSelect.value && unitSelect.options.length > 0) {
            unitSelect.options[0].selected = true;
        }

        var isDirect = product.stock_mode === 'direct';

        if (directWrapper) {
            directWrapper.hidden = !isDirect;
            setStockingsEnabled(directWrapper, isDirect);
        }

        if (resetPrice && priceInput) {
            priceInput.value = product.default_price;
        }
    }

    document.querySelectorAll('.sale-row').forEach(function (row) {
        syncSaleRow(row, false);
    });

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || !target.matches || !target.matches('[data-sale-product]')) return;
        syncSaleRow(target.closest('.sale-row'), true);
    });

    document.addEventListener('afms:row-added', function (event) {
        var row = event.detail && event.detail.row ? event.detail.row : null;
        if (row && row.classList && row.classList.contains('sale-row')) {
            syncSaleRow(row, true);
        }
        if (row && row.classList && row.classList.contains('payment-row')) {
            syncPaymentVoucher(row);
        }
    });

    function syncPaymentVoucher(row) {
        if (!row) return;
        var methodSelect = row.querySelector('[data-payment-method]');
        var voucherField = row.querySelector('[data-voucher-code-field]');
        if (!methodSelect || !voucherField) return;
        var isVoucher = methodSelect.value === 'voucher';
        voucherField.hidden = !isVoucher;
        voucherField.querySelectorAll('input').forEach(function (field) {
            field.disabled = !isVoucher;
        });
    }

    document.querySelectorAll('.payment-row').forEach(function (row) {
        syncPaymentVoucher(row);
    });

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || !target.matches || !target.matches('[data-payment-method]')) return;
        syncPaymentVoucher(target.closest('.payment-row'));
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    var themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        try {
            if (localStorage.getItem('afms-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            /* storage unavailable */
        }
        themeToggle.addEventListener('click', function () {
            var dark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('afms-theme', dark ? 'dark' : 'light');
            } catch (error) {
                /* ignore */
            }
        });
    }

    initDashboardCharts();

    function initDashboardCharts() {
        var dataElement = document.getElementById('dashboard-chart-data');
        var canvases = document.querySelectorAll('canvas[data-chart]');

        if (!dataElement || !canvases.length || typeof window.Chart === 'undefined') {
            return;
        }

        var chartData;
        try {
            chartData = JSON.parse(dataElement.textContent || '{}');
        } catch (error) {
            return;
        }

        var rootStyles = getComputedStyle(document.documentElement);
        var bodyStyles = getComputedStyle(document.body);
        var lang = (document.documentElement.lang || 'en').toLowerCase();
        var numberLocale = lang.indexOf('bn') === 0 ? 'bn-BD' : 'en-US';
        var moneyFormatter = new Intl.NumberFormat(numberLocale, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
        var quantityFormatter = new Intl.NumberFormat(numberLocale, {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3,
        });

        function formatMoney(value) {
            return moneyFormatter.format(value);
        }

        function formatQuantity(value) {
            return quantityFormatter.format(value);
        }

        function cssVar(name, fallback) {
            var value = rootStyles.getPropertyValue(name).trim();
            return value || fallback;
        }

        function palette() {
            return [
                cssVar('--chart-1', '#2E7D32'),
                cssVar('--chart-2', '#B45309'),
                cssVar('--chart-3', '#1D4ED8'),
                cssVar('--chart-4', '#C62828'),
                cssVar('--chart-5', '#7E22CE'),
                cssVar('--chart-6', '#0F766E'),
            ];
        }

        window.Chart.defaults.font.family = bodyStyles.fontFamily;
        window.Chart.defaults.color = cssVar('--muted-foreground', '#566657');
        window.Chart.defaults.borderColor = cssVar('--border', '#D5DFD0');

        var colors = palette();
        var gridColor = cssVar('--border', '#D5DFD0');

        function moneyScales() {
            return {
                x: {
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: {
                        callback: function (value) {
                            return formatMoney(value);
                        },
                    },
                },
            };
        }

        function baseOptions(extra) {
            return Object.assign({
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
            }, extra || {});
        }

        canvases.forEach(function (canvas) {
            var key = canvas.getAttribute('data-chart');
            var payload = key ? chartData[key] : null;

            if (!payload || typeof payload !== 'object') {
                return;
            }

            if (key === 'monthly_income_expense') {
                new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: payload.labels || [],
                        datasets: [
                            {
                                label: canvas.getAttribute('data-series-income') || '',
                                data: payload.income || [],
                                borderColor: colors[0],
                                backgroundColor: colors[0],
                                tension: 0.25,
                                fill: false,
                            },
                            {
                                label: canvas.getAttribute('data-series-expense') || '',
                                data: payload.expense || [],
                                borderColor: colors[3],
                                backgroundColor: colors[3],
                                tension: 0.25,
                                fill: false,
                            },
                        ],
                    },
                    options: baseOptions({
                        interaction: { mode: 'index', intersect: false },
                        scales: moneyScales(),
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return context.dataset.label + ': ' + formatMoney(context.raw);
                                    },
                                },
                            },
                        },
                    }),
                });

                return;
            }

            if (key === 'profit_by_sector') {
                var sectorLabels = payload.labels || [];
                new window.Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: sectorLabels,
                        datasets: [{
                            label: canvas.getAttribute('data-dataset-label') || '',
                            data: payload.values || [],
                            backgroundColor: sectorLabels.map(function (_, index) {
                                return colors[index % colors.length];
                            }),
                            borderRadius: 4,
                        }],
                    },
                    options: baseOptions({
                        scales: moneyScales(),
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return formatMoney(context.raw);
                                    },
                                },
                            },
                        },
                    }),
                });

                return;
            }

            if (key === 'expense_categories') {
                var categoryLabels = payload.labels || [];
                new window.Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels,
                        datasets: [{
                            label: canvas.getAttribute('data-dataset-label') || '',
                            data: payload.values || [],
                            backgroundColor: categoryLabels.map(function (_, index) {
                                return colors[index % colors.length];
                            }),
                            borderColor: cssVar('--card', '#FFFFFF'),
                            borderWidth: 1,
                        }],
                    },
                    options: baseOptions({
                        cutout: '55%',
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return context.label + ': ' + formatMoney(context.raw);
                                    },
                                },
                            },
                        },
                    }),
                });

                return;
            }

            if (key === 'production_trend') {
                var trendDatasets = (payload.datasets || []).map(function (series, index) {
                    var color = colors[index % colors.length];

                    return {
                        label: series.label,
                        data: series.data || [],
                        borderColor: color,
                        backgroundColor: color,
                        tension: 0.25,
                        fill: false,
                    };
                });

                new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: payload.labels || [],
                        datasets: trendDatasets,
                    },
                    options: baseOptions({
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { grid: { display: false } },
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: {
                                    callback: function (value) {
                                        return formatQuantity(value);
                                    },
                                },
                            },
                        },
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return context.dataset.label + ': ' + formatQuantity(context.raw);
                                    },
                                },
                            },
                        },
                    }),
                });
            }
        });
    }
})();

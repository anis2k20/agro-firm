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
})();

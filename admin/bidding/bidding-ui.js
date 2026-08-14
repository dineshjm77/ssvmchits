(function (window, document) {
    'use strict';

    function q(root, selector) {
        return root ? root.querySelector(selector) : null;
    }

    function all(root, selector) {
        return root ? Array.prototype.slice.call(root.querySelectorAll(selector)) : [];
    }

    function fire(root, value, option) {
        root.dispatchEvent(new CustomEvent('combo:change', {
            bubbles: false,
            detail: {value: value || '', option: option || null}
        }));
    }

    function initCombo(root) {
        if (!root || root.dataset.comboReady === '1') return;
        root.dataset.comboReady = '1';

        var input = q(root, '[data-combo-input]');
        var panel = q(root, '[data-combo-panel]');
        var toggle = q(root, '[data-combo-toggle]');
        var empty = q(root, '[data-combo-empty]');
        var options = all(root, '[data-combo-option]');
        var form = root.closest('form');
        var value = q(root, '[data-combo-value]') || (form ? q(form, '[data-combo-value]') : null);
        var keyboardIndex = -1;

        if (!input || !panel || !value) return;

        function visibleOptions() {
            return options.filter(function (option) { return !option.hidden && !option.disabled; });
        }

        function open() {
            panel.hidden = false;
            root.classList.add('open');
            input.setAttribute('aria-expanded', 'true');
        }

        function close() {
            panel.hidden = true;
            root.classList.remove('open');
            input.setAttribute('aria-expanded', 'false');
            options.forEach(function (option) { option.classList.remove('keyboard-active'); });
            keyboardIndex = -1;
        }

        function selectOption(option) {
            if (!option || option.disabled || option.getAttribute('aria-disabled') === 'true') return;
            options.forEach(function (item) {
                item.classList.toggle('selected', item === option);
                item.setAttribute('aria-selected', item === option ? 'true' : 'false');
            });
            value.value = option.getAttribute('data-value') || '';
            input.value = option.getAttribute('data-label') || option.textContent.trim();
            input.dataset.selectedLabel = input.value;
            close();
            fire(root, value.value, option);
        }

        function clearSelection(notify) {
            var had = value.value !== '';
            value.value = '';
            delete input.dataset.selectedLabel;
            options.forEach(function (item) {
                item.classList.remove('selected');
                item.setAttribute('aria-selected', 'false');
            });
            if (notify && had) fire(root, '', null);
        }

        function filter() {
            var term = input.value.trim().toLowerCase();
            var shown = 0;
            options.forEach(function (option) {
                var haystack = ((option.getAttribute('data-search') || '') + ' ' + option.textContent).toLowerCase();
                var match = !term || haystack.indexOf(term) !== -1;
                option.hidden = !match;
                if (match) shown++;
            });
            if (empty) empty.hidden = shown !== 0;
            keyboardIndex = -1;
            open();
        }

        options.forEach(function (option) {
            option.addEventListener('click', function () { selectOption(option); });
        });

        input.addEventListener('focus', function () { filter(); });
        input.addEventListener('input', function () {
            if (input.dataset.selectedLabel && input.value !== input.dataset.selectedLabel) clearSelection(true);
            filter();
        });
        input.addEventListener('keydown', function (event) {
            var visible = visibleOptions();
            if (event.key === 'Escape') {
                close();
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                open();
                if (!visible.length) return;
                keyboardIndex += event.key === 'ArrowDown' ? 1 : -1;
                if (keyboardIndex < 0) keyboardIndex = visible.length - 1;
                if (keyboardIndex >= visible.length) keyboardIndex = 0;
                options.forEach(function (item) { item.classList.remove('keyboard-active'); });
                visible[keyboardIndex].classList.add('keyboard-active');
                visible[keyboardIndex].scrollIntoView({block: 'nearest'});
                return;
            }
            if (event.key === 'Enter' && !panel.hidden) {
                var target = keyboardIndex >= 0 ? visible[keyboardIndex] : visible[0];
                if (target) {
                    event.preventDefault();
                    selectOption(target);
                }
            }
        });

        if (toggle) {
            toggle.addEventListener('click', function () {
                if (panel.hidden) {
                    filter();
                    input.focus();
                } else {
                    close();
                }
            });
        }

        document.addEventListener('click', function (event) {
            if (!root.contains(event.target)) close();
        });
    }

    function initSmartTable(config) {
        var table = document.querySelector(config.table);
        if (!table || table.dataset.smartReady === '1') return;
        table.dataset.smartReady = '1';
        var search = document.querySelector(config.search);
        var length = document.querySelector(config.length);
        var count = document.querySelector(config.count);
        var pagination = document.querySelector(config.pagination);
        var rows = all(table.tBodies[0], 'tr').filter(function (row) {
            return !row.classList.contains('table-empty-row');
        });
        var page = 1;

        function filteredRows() {
            var term = search ? search.value.trim().toLowerCase() : '';
            return rows.filter(function (row) {
                return !term || row.textContent.toLowerCase().indexOf(term) !== -1;
            });
        }

        function render() {
            var filtered = filteredRows();
            var perPage = length ? Math.max(1, parseInt(length.value || '10', 10)) : Math.max(filtered.length, 1);
            var pages = Math.max(1, Math.ceil(filtered.length / perPage));
            if (page > pages) page = pages;
            var start = (page - 1) * perPage;
            var end = Math.min(start + perPage, filtered.length);

            rows.forEach(function (row) { row.hidden = true; });
            filtered.slice(start, end).forEach(function (row, index) {
                row.hidden = false;
                var serial = q(row, '[data-table-serial]');
                if (serial) serial.textContent = String(start + index + 1);
            });

            if (count) {
                count.textContent = filtered.length
                    ? 'Showing ' + (start + 1) + ' to ' + end + ' of ' + filtered.length + ' records'
                    : 'Showing 0 records';
            }

            if (pagination) {
                pagination.innerHTML = '';
                if (pages > 1) {
                    function add(label, target, disabled, active) {
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = label;
                        button.disabled = !!disabled;
                        if (active) button.classList.add('active');
                        button.addEventListener('click', function () { page = target; render(); });
                        pagination.appendChild(button);
                    }
                    add('‹', Math.max(1, page - 1), page === 1, false);
                    var first = Math.max(1, page - 2);
                    var last = Math.min(pages, page + 2);
                    for (var p = first; p <= last; p++) add(String(p), p, false, p === page);
                    add('›', Math.min(pages, page + 1), page === pages, false);
                }
            }
        }

        if (search) search.addEventListener('input', function () { page = 1; render(); });
        if (length) length.addEventListener('change', function () { page = 1; render(); });
        render();
    }

    function tableCsv(selector, filename) {
        var table = document.querySelector(selector);
        if (!table) return;
        var lines = [];
        all(table, 'tr').forEach(function (row) {
            if (row.hidden || row.classList.contains('table-empty-row')) return;
            var cells = all(row, 'th,td').filter(function (cell) {
                return !cell.querySelector('form') && !/action/i.test(cell.textContent.trim());
            });
            if (!cells.length) return;
            lines.push(cells.map(function (cell) {
                var text = cell.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                return '"' + text + '"';
            }).join(','));
        });
        var blob = new Blob(['\ufeff' + lines.join('\r\n')], {type: 'text/csv;charset=utf-8'});
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = filename || 'export.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 500);
    }

    function printTable(selector, title) {
        var table = document.querySelector(selector);
        if (!table) return;
        var win = window.open('', '_blank', 'width=1100,height=760');
        if (!win) return;
        var clone = table.cloneNode(true);
        all(clone, 'tr').forEach(function (row) {
            if (row.hidden) row.remove();
        });
        all(clone, 'form,button').forEach(function (item) { item.remove(); });
        win.document.write('<!doctype html><html><head><title>' + String(title || 'Print').replace(/[<>]/g, '') + '</title>');
        win.document.write('<style>body{font:12px Arial;padding:22px;color:#111}h2{font-size:18px;margin:0 0 14px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccd4dd;padding:7px;text-align:left}th{background:#f2f5f8}</style></head><body>');
        win.document.write('<h2>' + String(title || 'Report').replace(/[<>]/g, '') + '</h2>');
        win.document.body.appendChild(clone);
        win.document.write('</body></html>');
        win.document.close();
        win.focus();
        setTimeout(function () { win.print(); }, 250);
    }

    window.BiddingUI = {
        initCombo: initCombo,
        initSmartTable: initSmartTable,
        tableCsv: tableCsv,
        printTable: printTable
    };
})(window, document);

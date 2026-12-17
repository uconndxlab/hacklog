@extends('layouts.app')

@section('title', 'Reports — Inventory Editor')
@section('body_class', 'inventory-editor-body')

@push('styles')
<link href="https://unpkg.com/tabulator-tables@6.3.1/dist/css/tabulator.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="inventory-editor-page">
    @include('reports.partials.nav', [
        'title' => 'Inventory Editor',
        'subtitle' => 'Edit project details, assemble teams, and choose project leads from one spreadsheet.',
    ])

    <div class="d-flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2.5">
            <input type="search" id="inventory-editor-search" class="hl-input !py-1 !text-xs" style="min-width: 16rem;" placeholder="Search projects…">
            <span id="inventory-editor-status" class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums whitespace-nowrap">{{ $rows->count() }} project{{ $rows->count() === 1 ? '' : 's' }}</span>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex items-center rounded-md border border-zinc-200 dark:border-zinc-800 overflow-hidden" role="group" aria-label="Scroll spreadsheet">
                <button type="button" id="inventory-editor-scroll-left" class="hl-btn hl-btn-secondary hl-btn-sm !rounded-none !border-0 border-r border-zinc-200 dark:border-zinc-800" aria-label="Scroll left" title="Scroll left">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/>
                    </svg>
                </button>
                <button type="button" id="inventory-editor-scroll-right" class="hl-btn hl-btn-secondary hl-btn-sm !rounded-none !border-0" aria-label="Scroll right" title="Scroll right">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                    </svg>
                </button>
            </div>
            <button type="button" id="inventory-editor-add" class="hl-btn hl-btn-primary hl-btn-sm">Add project</button>
            <button type="button" id="inventory-editor-fs-enter" class="hl-btn hl-btn-secondary hl-btn-sm" aria-label="Full screen" title="Full screen">
                <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M1.5 1a.5.5 0 0 0-.5.5v4a.5.5 0 0 1-1 0v-4A1.5 1.5 0 0 1 1.5 0h4a.5.5 0 0 1 0 1zM10 .5a.5.5 0 0 1 .5-.5h4A1.5 1.5 0 0 1 16 1.5v4a.5.5 0 0 1-1 0v-4a.5.5 0 0 0-.5-.5h-4a.5.5 0 0 1-.5-.5M.5 10a.5.5 0 0 1 .5.5v4a.5.5 0 0 0 .5.5h4a.5.5 0 0 1 0 1h-4A1.5 1.5 0 0 1 0 14.5v-4a.5.5 0 0 1 .5-.5m15 0a.5.5 0 0 1 .5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a.5.5 0 0 1 0-1h4a.5.5 0 0 0 .5-.5v-4a.5.5 0 0 1 .5-.5"/>
                </svg>
            </button>
        </div>
    </div>

    <div id="inventory-editor-grid" class="report-inventory-grid"></div>

    <button type="button" id="inventory-editor-fs-exit" class="rounded-md border-0 bg-indigo-600 hover:bg-indigo-700 text-white shadow-md cursor-pointer inventory-editor-fs-exit" aria-label="Exit full screen" title="Exit full screen">
        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M5.5 0a.5.5 0 0 1 .5.5v4A1.5 1.5 0 0 1 4.5 6h-4a.5.5 0 0 1 0-1h4a.5.5 0 0 0 .5-.5v-4a.5.5 0 0 1 .5-.5m5 0a.5.5 0 0 1 .5.5v4a.5.5 0 0 0 .5.5h4a.5.5 0 0 1 0 1h-4A1.5 1.5 0 0 1 10 4.5v-4a.5.5 0 0 1 .5-.5M0 10.5a.5.5 0 0 1 .5-.5h4A1.5 1.5 0 0 1 6 11.5v4a.5.5 0 0 1-1 0v-4a.5.5 0 0 0-.5-.5h-4a.5.5 0 0 1-.5-.5m10 1a1.5 1.5 0 0 1 1.5-1.5h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 0-.5.5v4a.5.5 0 0 1-1 0z"/>
        </svg>
    </button>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/tabulator-tables@6.3.1/dist/js/tabulator.min.js"></script>
<script>
(function () {
    const rows = @json($rows);
    const options = @json($options);
    const updateUrl = @json(route('reports.editor.update', ['project' => '__ID__']));
    const storeUrl = @json(route('reports.editor.store'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const statusEl = document.getElementById('inventory-editor-status');
    const searchEl = document.getElementById('inventory-editor-search');

    function toMap(items, valueKey, labelKey, blank) {
        const result = { '': blank };
        (items || []).forEach(function (item) {
            result[item[valueKey]] = item[labelKey];
        });
        return result;
    }

    const STATUSES = toMap(options.statuses, 'value', 'label', '');
    const STATUS_STYLES = Object.fromEntries((options.statuses || []).map(function (status) {
        return [status.value, status];
    }));
    const TYPES = toMap(options.types, 'value', 'label', '—');
    const DEPARTMENTS = toMap(options.departments, 'id', 'name', '—');
    const OFFICES = toMap(options.offices, 'id', 'name', '—');
    const CATEGORIES = toMap(options.categories, 'value', 'label', '—');
    const AFFILIATIONS = toMap(options.affiliations, 'value', 'label', '—');
    const LANES = toMap(options.lanes, 'value', 'label', '—');
    const TEAM_USERS = options.teamUsers || [];
    const money = new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD' });
    const nestedMaps = {};

    function nestedFor(homeId) {
        const key = homeId === null || homeId === undefined ? '' : String(homeId);
        if (!nestedMaps[key]) {
            nestedMaps[key] = toMap(options.nestedByHome[key], 'id', 'name', '—');
        }
        return nestedMaps[key];
    }

    function label(values, value) {
        if (value === null || value === undefined || value === '') {
            return values[''];
        }
        return values[value] || '';
    }

    function lookup(values) {
        return function (cell) {
            return label(values, cell.getValue());
        };
    }

    function statusFormatter(cell) {
        const status = STATUS_STYLES[cell.getValue()];
        const badge = document.createElement('span');
        badge.className = 'hl-status-pill hl-status-pill-sm';
        if (status && status.color) {
            badge.style.setProperty('--status-color', status.color);
        }
        const dot = document.createElement('span');
        dot.className = 'hl-status-pill-dot';
        dot.setAttribute('aria-hidden', 'true');
        const labelEl = document.createElement('span');
        labelEl.textContent = status ? status.label : (cell.getValue() || '');
        badge.appendChild(dot);
        badge.appendChild(labelEl);
        return badge;
    }

    function nameFormatter(cell) {
        const span = document.createElement('span');
        span.className = 'inventory-editor-name-text';
        span.textContent = cell.getValue() ?? '';
        return span;
    }

    function initials(name) {
        return (name || '?').trim().split(/\s+/).slice(0, 2).map(function (part) {
            return part.charAt(0).toUpperCase();
        }).join('');
    }

    function avatar(name, small) {
        const element = document.createElement('span');
        element.className = 'inventory-person-avatar' + (small ? ' inventory-person-avatar-sm' : '');
        element.textContent = initials(name);
        element.setAttribute('aria-hidden', 'true');
        return element;
    }

    function teamFormatter(cell) {
        const wrap = document.createElement('div');
        wrap.className = 'inventory-team-cell';
        const members = cell.getRow().getData().team || [];

        if (!members.length) {
            wrap.classList.add('inventory-people-empty');
            wrap.textContent = '+ Assign people';
            return wrap;
        }

        members.slice(0, 3).forEach(function (member) {
            const chip = document.createElement('span');
            chip.className = 'inventory-person-chip' + (member.is_leader ? ' is-leader' : '');
            chip.appendChild(avatar(member.name, true));
            const name = document.createElement('span');
            name.textContent = member.name.split(/\s+/)[0];
            chip.appendChild(name);
            if (member.is_leader) {
                const crown = document.createElement('span');
                crown.className = 'inventory-lead-crown';
                crown.textContent = '★';
                crown.title = 'Project lead';
                chip.appendChild(crown);
            }
            wrap.appendChild(chip);
        });

        if (members.length > 3) {
            const more = document.createElement('span');
            more.className = 'inventory-team-more';
            more.textContent = '+' + (members.length - 3);
            wrap.appendChild(more);
        }

        return wrap;
    }

    function leaderFormatter(cell) {
        const leader = cell.getRow().getData().leader;
        const wrap = document.createElement('div');
        wrap.className = 'inventory-leader-cell' + (leader ? ' is-leader' : ' inventory-people-empty');

        if (!leader) {
            wrap.textContent = '+ Choose lead';
            return wrap;
        }

        wrap.appendChild(avatar(leader.name, true));
        const name = document.createElement('span');
        name.textContent = leader.name;
        wrap.appendChild(name);
        const crown = document.createElement('span');
        crown.className = 'inventory-lead-crown';
        crown.textContent = '★';
        wrap.appendChild(crown);
        return wrap;
    }

    function leaderSorter(a, b, aRow, bRow) {
        const an = ((aRow.getData().leader && aRow.getData().leader.name) || '').toLowerCase();
        const bn = ((bRow.getData().leader && bRow.getData().leader.name) || '').toLowerCase();
        return an.localeCompare(bn);
    }

    function filterActive(value) {
        if (Array.isArray(value)) {
            return value.length > 0;
        }
        return value !== null && value !== undefined && String(value).trim() !== '';
    }

    function containsFilter(headerValue, rowValue) {
        if (!filterActive(headerValue)) {
            return true;
        }
        return String(rowValue == null ? '' : rowValue).toLowerCase().indexOf(String(headerValue).toLowerCase()) !== -1;
    }

    function equalsFilter(headerValue, rowValue) {
        if (!filterActive(headerValue)) {
            return true;
        }
        const values = Array.isArray(headerValue) ? headerValue : [headerValue];
        return values.map(String).indexOf(String(rowValue == null ? '' : rowValue)) !== -1;
    }

    function leaderFilter(headerValue, rowValue, rowData) {
        if (!filterActive(headerValue)) {
            return true;
        }
        const name = (rowData.leader && rowData.leader.name) || '';
        return name.toLowerCase().indexOf(String(headerValue).toLowerCase()) !== -1;
    }

    function teamFilter(headerValue, rowValue, rowData) {
        if (!filterActive(headerValue)) {
            return true;
        }
        const names = (rowData.team || []).map(function (member) { return member.name; }).join(' ');
        return names.toLowerCase().indexOf(String(headerValue).toLowerCase()) !== -1;
    }

    function grantFilter(headerValue, rowValue) {
        if (!filterActive(headerValue)) {
            return true;
        }
        const values = Array.isArray(headerValue) ? headerValue : [headerValue];
        return values.map(String).indexOf(String(!!rowValue)) !== -1;
    }

    function emptyHeaderFilter() {
        return document.createElement('div');
    }

    const FILTER_ICON = '<svg class="inventory-col-filter-icon" width="12" height="12" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M1.5 1.5A.5.5 0 0 1 2 1h12a.5.5 0 0 1 .4.8L10 7.5V13a.5.5 0 0 1-.75.43l-2.5-1.5A.5.5 0 0 1 6.5 11.5V7.5L1.6 1.8A.5.5 0 0 1 1.5 1.5z"/></svg>';

    function mapEntries(map) {
        return Object.keys(map).filter(function (key) {
            return key !== '';
        }).map(function (key) {
            return { value: String(key), label: map[key] };
        });
    }

    function textFilterPopup(e, column, onRendered) {
        const wrap = document.createElement('div');
        wrap.className = 'inventory-excel-filter';

        const input = document.createElement('input');
        input.type = 'search';
        input.className = 'inventory-excel-filter-search';
        input.placeholder = 'Contains…';
        input.value = column.getHeaderFilterValue() || '';
        input.addEventListener('input', function () {
            column.setHeaderFilterValue(input.value);
            markFilterIcons();
        });

        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'inventory-excel-filter-clear';
        clear.textContent = 'Clear filter';
        clear.addEventListener('click', function () {
            input.value = '';
            column.setHeaderFilterValue('');
            markFilterIcons();
        });

        wrap.appendChild(input);
        wrap.appendChild(clear);

        onRendered(function () {
            input.focus();
            input.select();
        });

        return wrap;
    }

    function listFilterPopup(map) {
        const entries = mapEntries(map);

        return function (e, column, onRendered) {
            const wrap = document.createElement('div');
            wrap.className = 'inventory-excel-filter';

            const current = column.getHeaderFilterValue();
            const selected = new Set(
                filterActive(current)
                    ? (Array.isArray(current) ? current : [current]).map(String)
                    : entries.map(function (entry) { return entry.value; })
            );

            const search = document.createElement('input');
            search.type = 'search';
            search.className = 'inventory-excel-filter-search';
            search.placeholder = 'Search values…';

            const selectAllLabel = document.createElement('label');
            selectAllLabel.className = 'inventory-excel-filter-option is-all';
            const selectAll = document.createElement('input');
            selectAll.type = 'checkbox';
            selectAllLabel.appendChild(selectAll);
            selectAllLabel.appendChild(document.createTextNode('Select All'));

            const list = document.createElement('div');
            list.className = 'inventory-excel-filter-list';

            function apply() {
                const allOn = entries.every(function (entry) {
                    return selected.has(entry.value);
                });
                column.setHeaderFilterValue(allOn || selected.size === 0 ? [] : Array.from(selected));
                markFilterIcons();
            }

            function syncSelectAll() {
                selectAll.checked = entries.length > 0 && entries.every(function (entry) {
                    return selected.has(entry.value);
                });
                selectAll.indeterminate = !selectAll.checked && entries.some(function (entry) {
                    return selected.has(entry.value);
                });
            }

            function renderOptions() {
                const query = search.value.trim().toLowerCase();
                list.replaceChildren();
                entries.forEach(function (entry) {
                    if (query && String(entry.label).toLowerCase().indexOf(query) === -1) {
                        return;
                    }
                    const row = document.createElement('label');
                    row.className = 'inventory-excel-filter-option';
                    const box = document.createElement('input');
                    box.type = 'checkbox';
                    box.checked = selected.has(entry.value);
                    box.addEventListener('change', function () {
                        if (box.checked) {
                            selected.add(entry.value);
                        } else {
                            selected.delete(entry.value);
                        }
                        syncSelectAll();
                        apply();
                    });
                    row.appendChild(box);
                    row.appendChild(document.createTextNode(entry.label));
                    list.appendChild(row);
                });
            }

            selectAll.addEventListener('change', function () {
                selected.clear();
                if (selectAll.checked) {
                    entries.forEach(function (entry) {
                        selected.add(entry.value);
                    });
                }
                renderOptions();
                apply();
            });

            search.addEventListener('input', renderOptions);

            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'inventory-excel-filter-clear';
            clear.textContent = 'Clear filter';
            clear.addEventListener('click', function () {
                selected.clear();
                entries.forEach(function (entry) {
                    selected.add(entry.value);
                });
                search.value = '';
                syncSelectAll();
                renderOptions();
                apply();
            });

            wrap.appendChild(search);
            wrap.appendChild(selectAllLabel);
            wrap.appendChild(list);
            wrap.appendChild(clear);
            syncSelectAll();
            renderOptions();

            onRendered(function () {
                search.focus();
            });

            return wrap;
        };
    }

    const NESTED_ALL = (function () {
        const map = { '': '—' };
        Object.keys(options.nestedByHome || {}).forEach(function (homeId) {
            (options.nestedByHome[homeId] || []).forEach(function (item) {
                map[item.id] = item.name;
            });
        });
        return map;
    })();

    const GRANT_OPTIONS = { true: 'Yes', false: 'No' };

    const searchCache = new Map();

    function searchText(data) {
        let text = searchCache.get(data.id);
        if (text === undefined) {
            text = [
                data.name,
                data.client_pi,
                data.sponsor,
                data.launch_date,
                data.grant_value,
                label(STATUSES, data.status),
                label(TYPES, data.project_type),
                label(DEPARTMENTS, data.department_id),
                label(nestedFor(data.department_id), data.nested_department_id),
                label(OFFICES, data.major_office_id),
                label(CATEGORIES, data.client_category),
                label(AFFILIATIONS, data.uconn_affiliation),
                label(LANES, data.lane),
                (data.team || []).map(function (member) { return member.name; }).join(' '),
                data.leader ? data.leader.name : '',
            ].filter(Boolean).join(' ').toLowerCase();
            searchCache.set(data.id, text);
        }
        return text;
    }

    function setStatus(message, isError) {
        statusEl.textContent = message;
        statusEl.classList.toggle('text-danger', isError === true);
        statusEl.classList.toggle('text-muted', isError !== true);
    }

    function messageFor(payload) {
        const errors = payload.errors || {};
        const first = Object.keys(errors)[0];

        return (first && errors[first][0]) || payload.message || 'Could not save that change.';
    }

    function request(url, method, body) {
        return fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (payload) {
                if (!response.ok) {
                    throw new Error(messageFor(payload));
                }
                return payload;
            });
        });
    }

    const table = new Tabulator('#inventory-editor-grid', {
        data: rows,
        index: 'id',
        layout: 'fitData',
        height: '100%',
        rowHeight: 48,
        renderVerticalBuffer: 300,
        placeholder: 'No projects yet.',
        clipboard: true,
        columnDefaults: {
            editorEmptyValue: null,
            headerFilter: emptyHeaderFilter,
            headerPopupIcon: FILTER_ICON,
        },
        columns: [
            {
                title: 'Status',
                field: 'status',
                editor: 'list',
                editorParams: { values: STATUSES },
                formatter: statusFormatter,
                headerPopup: listFilterPopup(STATUSES),
                headerFilterFunc: equalsFilter,
                frozen: true,
                width: 130,
            },
            {
                title: 'Project Name',
                field: 'name',
                editor: 'input',
                formatter: nameFormatter,
                headerPopup: textFilterPopup,
                headerFilterFunc: containsFilter,
                frozen: true,
                tooltip: true,
                minWidth: 140,
                width: 220,
            },
            {
                title: 'Project Type',
                field: 'project_type',
                editor: 'list',
                editorParams: { values: TYPES },
                formatter: lookup(TYPES),
                headerPopup: listFilterPopup(TYPES),
                headerFilterFunc: equalsFilter,
                width: 150,
            },
            {
                title: 'Launch Date',
                field: 'launch_date',
                editor: 'date',
                editorParams: { format: 'yyyy-MM-dd' },
                headerPopup: textFilterPopup,
                headerFilterFunc: containsFilter,
                width: 140,
            },
            {
                title: 'Home Department',
                field: 'department_id',
                editor: 'list',
                editorParams: { values: DEPARTMENTS, autocomplete: true, filter: true },
                formatter: lookup(DEPARTMENTS),
                headerPopup: listFilterPopup(DEPARTMENTS),
                headerFilterFunc: equalsFilter,
                minWidth: 180,
            },
            {
                title: 'Nested Department',
                field: 'nested_department_id',
                editor: 'list',
                editorParams: function (cell) {
                    return {
                        values: nestedFor(cell.getRow().getData().department_id),
                        autocomplete: true,
                        filter: true,
                    };
                },
                formatter: function (cell) {
                    return label(nestedFor(cell.getRow().getData().department_id), cell.getValue());
                },
                headerPopup: listFilterPopup(NESTED_ALL),
                headerFilterFunc: equalsFilter,
                minWidth: 180,
            },
            {
                title: 'Top Level School or Major Office',
                field: 'major_office_id',
                editor: 'list',
                editorParams: { values: OFFICES, autocomplete: true, filter: true },
                formatter: lookup(OFFICES),
                headerPopup: listFilterPopup(OFFICES),
                headerFilterFunc: equalsFilter,
                minWidth: 220,
            },
            {
                title: 'Client/PI',
                field: 'client_pi',
                editor: 'input',
                headerPopup: textFilterPopup,
                headerFilterFunc: containsFilter,
                minWidth: 150,
            },
            {
                title: 'Client Category',
                field: 'client_category',
                editor: 'list',
                editorParams: { values: CATEGORIES },
                formatter: lookup(CATEGORIES),
                headerPopup: listFilterPopup(CATEGORIES),
                headerFilterFunc: equalsFilter,
                minWidth: 220,
            },
            {
                title: 'UConn Affiliation',
                field: 'uconn_affiliation',
                editor: 'list',
                editorParams: { values: AFFILIATIONS },
                formatter: lookup(AFFILIATIONS),
                headerPopup: listFilterPopup(AFFILIATIONS),
                headerFilterFunc: equalsFilter,
                width: 150,
            },
            {
                title: 'Lane',
                field: 'lane',
                editor: 'list',
                editorParams: { values: LANES },
                formatter: lookup(LANES),
                headerPopup: listFilterPopup(LANES),
                headerFilterFunc: equalsFilter,
                width: 120,
            },
            {
                title: 'Has Grant',
                field: 'has_grant',
                editor: 'list',
                editorParams: {
                    values: [
                        { label: 'Yes', value: true },
                        { label: 'No', value: false },
                    ],
                },
                formatter: function (cell) {
                    return cell.getValue() ? 'Yes' : 'No';
                },
                headerPopup: listFilterPopup(GRANT_OPTIONS),
                headerFilterFunc: grantFilter,
                width: 110,
            },
            {
                title: 'Grant Value',
                field: 'grant_value',
                editor: 'number',
                hozAlign: 'right',
                formatter: function (cell) {
                    const value = cell.getValue();

                    return value === null || value === undefined || value === '' ? '' : money.format(value);
                },
                headerPopup: textFilterPopup,
                headerFilterFunc: containsFilter,
                width: 130,
            },
            {
                title: 'Sponsor',
                field: 'sponsor',
                editor: 'input',
                headerPopup: textFilterPopup,
                headerFilterFunc: containsFilter,
                minWidth: 160,
            },
            {
                title: 'Project Lead',
                field: 'leader_user_id',
                formatter: leaderFormatter,
                sorter: leaderSorter,
                headerPopup: textFilterPopup,
                headerFilterFunc: leaderFilter,
                cellClick: function (event, cell) { openPeopleEditor(event, cell, 'leader'); },
                minWidth: 180,
                width: 220,
                tooltip: 'Click to choose the project lead',
            },
            {
                title: 'Project Team',
                field: 'team_user_ids',
                formatter: teamFormatter,
                headerPopup: textFilterPopup,
                headerFilterFunc: teamFilter,
                cellClick: function (event, cell) { openPeopleEditor(event, cell, 'team'); },
                headerSort: false,
                minWidth: 270,
                width: 320,
                tooltip: 'Click to assign people and choose a project lead',
            },
        ],
    });

    function markFilterIcons() {
        table.getColumns().forEach(function (col) {
            const el = col.getElement();
            if (!el) {
                return;
            }
            el.classList.toggle('has-column-filter', filterActive(col.getHeaderFilterValue()));
        });
    }

    let syncing = false;
    let peoplePopover = null;

    function syncRow(row, project) {
        const current = row.getData();
        const changes = {};
        let dirty = false;

        Object.keys(project).forEach(function (key) {
            if (current[key] !== project[key]) {
                changes[key] = project[key];
                dirty = true;
            }
        });

        if (!dirty) {
            return;
        }

        syncing = true;
        row.update(changes);
        syncing = false;
    }

    function closePeopleEditor() {
        if (peoplePopover) {
            peoplePopover.remove();
            peoplePopover = null;
        }
    }

    function positionPeopleEditor(popover, anchor) {
        const rect = anchor.getBoundingClientRect();
        const gap = 6;
        const width = Math.min(380, window.innerWidth - 24);
        popover.style.width = width + 'px';
        const left = Math.max(12, Math.min(rect.left, window.innerWidth - width - 12));
        let top = rect.bottom + gap;
        const height = Math.min(popover.offsetHeight, window.innerHeight - 24);

        if (top + height > window.innerHeight - 12) {
            top = Math.max(12, rect.top - height - gap);
        }

        popover.style.left = left + 'px';
        popover.style.top = top + 'px';
    }

    function openPeopleEditor(event, cell, mode) {
        event.stopPropagation();
        closePeopleEditor();

        const row = cell.getRow();
        const data = row.getData();
        const selected = new Set((data.team_user_ids || []).map(Number));
        let leaderId = data.leader_user_id === null ? null : Number(data.leader_user_id);
        const originalLeaderId = leaderId;
        const popover = document.createElement('div');
        peoplePopover = popover;
        popover.className = 'inventory-people-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', mode === 'team' ? 'Edit project team' : 'Choose project lead');

        const header = document.createElement('div');
        header.className = 'inventory-people-header';
        const heading = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = mode === 'team' ? 'Project team' : 'Project lead';
        const help = document.createElement('small');
        help.textContent = mode === 'team'
            ? 'Select people and star one as the lead.'
            : 'Choosing a lead also adds them to the project team.';
        heading.appendChild(title);
        heading.appendChild(help);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'inventory-people-close';
        close.setAttribute('aria-label', 'Close');
        close.textContent = '×';
        close.addEventListener('click', closePeopleEditor);
        header.appendChild(heading);
        header.appendChild(close);
        popover.appendChild(header);

        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'form-control form-control-sm inventory-people-search';
        search.placeholder = 'Find a person…';
        popover.appendChild(search);

        const list = document.createElement('div');
        list.className = 'inventory-people-list';
        popover.appendChild(list);

        let countNote = null;

        function renderList() {
            const query = search.value.trim().toLowerCase();
            list.replaceChildren();
            const matches = TEAM_USERS.filter(function (user) {
                return !query || (user.name + ' ' + user.email).toLowerCase().includes(query);
            });

            matches.forEach(function (user) {
                const id = Number(user.id);
                const item = document.createElement('div');
                item.className = 'inventory-person-option'
                    + (selected.has(id) ? ' is-selected' : '')
                    + (leaderId === id ? ' is-leader' : '');
                const choose = document.createElement('button');
                choose.type = 'button';
                choose.className = 'inventory-person-choice';
                choose.appendChild(avatar(user.name));
                const identity = document.createElement('span');
                identity.className = 'inventory-person-identity';
                const personName = document.createElement('strong');
                personName.textContent = user.name;
                const email = document.createElement('small');
                email.textContent = user.active ? user.email : user.email + ' · Inactive';
                identity.appendChild(personName);
                identity.appendChild(email);
                choose.appendChild(identity);
                const check = document.createElement('span');
                check.className = 'inventory-person-check';
                check.textContent = mode === 'leader'
                    ? (leaderId === id ? '●' : '○')
                    : (selected.has(id) ? '✓' : '');
                choose.appendChild(check);
                choose.disabled = !user.active && !selected.has(id);
                choose.addEventListener('click', function () {
                    if (mode === 'leader') {
                        leaderId = id;
                        selected.add(id);
                    } else if (selected.has(id)) {
                        selected.delete(id);
                        if (leaderId === id) leaderId = null;
                    } else {
                        selected.add(id);
                    }
                    renderList();
                });
                item.appendChild(choose);

                if (mode === 'team') {
                    const lead = document.createElement('button');
                    lead.type = 'button';
                    lead.className = 'inventory-person-lead' + (leaderId === id ? ' is-leader' : '');
                    lead.title = leaderId === id ? 'Remove project lead' : 'Make project lead';
                    lead.setAttribute('aria-label', lead.title + ': ' + user.name);
                    lead.textContent = '★';
                    lead.disabled = !user.active && leaderId !== id;
                    lead.addEventListener('click', function () {
                        leaderId = leaderId === id ? null : id;
                        if (leaderId !== null) selected.add(id);
                        renderList();
                    });
                    item.appendChild(lead);
                }
                list.appendChild(item);
            });

            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'inventory-people-no-results';
                empty.textContent = 'No people found';
                list.appendChild(empty);
            }

            if (countNote) {
                countNote.textContent = selected.size + ' selected';
            }
        }

        search.addEventListener('input', renderList);
        renderList();

        const footer = document.createElement('div');
        footer.className = 'inventory-people-footer';
        if (mode === 'leader') {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'btn btn-sm btn-link text-muted me-auto';
            clear.textContent = 'No lead';
            clear.addEventListener('click', function () {
                leaderId = null;
                renderList();
            });
            footer.appendChild(clear);
        } else {
            countNote = document.createElement('span');
            countNote.className = 'small text-muted me-auto';
            countNote.textContent = selected.size + ' selected';
            footer.appendChild(countNote);
        }
        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'btn btn-sm btn-outline-secondary';
        cancelButton.textContent = 'Cancel';
        cancelButton.addEventListener('click', closePeopleEditor);
        const applyButton = document.createElement('button');
        applyButton.type = 'button';
        applyButton.className = 'btn btn-sm btn-primary';
        applyButton.textContent = 'Apply';
        applyButton.addEventListener('click', function () {
            applyButton.disabled = true;
            setStatus('Saving…');
            let save;

            if (mode === 'team') {
                save = request(updateUrl.replace('__ID__', data.id), 'PATCH', {
                    field: 'team_user_ids', value: Array.from(selected),
                }).then(function (payload) {
                    syncRow(row, payload.project);
                    if (leaderId === originalLeaderId) {
                        return payload;
                    }
                    return request(updateUrl.replace('__ID__', data.id), 'PATCH', {
                        field: 'leader_user_id', value: leaderId,
                    });
                });
            } else {
                save = request(updateUrl.replace('__ID__', data.id), 'PATCH', {
                    field: 'leader_user_id', value: leaderId,
                });
            }

            save.then(function (payload) {
                syncRow(row, payload.project);
                searchCache.delete(data.id);
                setStatus('Saved');
                closePeopleEditor();
            }).catch(function (error) {
                applyButton.disabled = false;
                setStatus(error.message, true);
            });
        });
        footer.appendChild(cancelButton);
        footer.appendChild(applyButton);
        popover.appendChild(footer);
        document.body.appendChild(popover);
        positionPeopleEditor(popover, cell.getElement());
        window.requestAnimationFrame(function () { search.focus(); });
    }

    table.on('cellEdited', function (cell) {
        if (syncing) {
            return;
        }

        const row = cell.getRow();
        const id = row.getData().id;
        const value = cell.getValue();

        setStatus('Saving…');
        searchCache.delete(id);

        request(updateUrl.replace('__ID__', id), 'PATCH', {
            field: cell.getField(),
            value: value === '' ? null : value,
        }).then(function (payload) {
            syncRow(row, payload.project);
            searchCache.delete(id);
            setStatus('Saved');
        }).catch(function (error) {
            syncing = true;
            cell.restoreOldValue();
            syncing = false;
            searchCache.delete(id);
            setStatus(error.message, true);
        });
    });

    let searchTimer = null;

    function refreshCount() {
        if (statusEl.classList.contains('text-danger')) {
            return;
        }
        const visible = table.getDataCount('active');
        const total = table.getDataCount();
        statusEl.textContent = visible === total
            ? (total + ' project' + (total === 1 ? '' : 's'))
            : (visible + ' of ' + total + ' projects');
        statusEl.classList.add('text-muted');
        markFilterIcons();
    }

    table.on('dataFiltered', refreshCount);

    searchEl.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () {
            const query = searchEl.value.trim().toLowerCase();

            if (query === '') {
                table.clearFilter();
                return;
            }

            table.setFilter(function (data) {
                return searchText(data).indexOf(query) !== -1;
            });
        }, 150);
    });

    let holder = null;

    table.on('tableBuilt', function () {
        holder = table.element.querySelector('.tabulator-tableholder');
    });

    function scrollSheet(distance) {
        if (holder) {
            holder.scrollLeft += distance;
        }
    }

    document.getElementById('inventory-editor-scroll-left').addEventListener('click', function () {
        scrollSheet(-280);
    });

    document.getElementById('inventory-editor-scroll-right').addEventListener('click', function () {
        scrollSheet(280);
    });

    function setFullscreen(on) {
        document.body.classList.toggle('inventory-editor-fullscreen', on);
        window.requestAnimationFrame(function () {
            table.redraw(true);
        });
    }

    document.getElementById('inventory-editor-fs-enter').addEventListener('click', function () {
        setFullscreen(true);
    });

    document.getElementById('inventory-editor-fs-exit').addEventListener('click', function () {
        setFullscreen(false);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && peoplePopover) {
            closePeopleEditor();
            return;
        }
        if (event.key === 'Escape' && document.body.classList.contains('inventory-editor-fullscreen')) {
            setFullscreen(false);
        }
    });

    document.addEventListener('pointerdown', function (event) {
        if (peoplePopover && !peoplePopover.contains(event.target)) {
            closePeopleEditor();
        }
    });

    document.getElementById('inventory-editor-add').addEventListener('click', function () {
        request(storeUrl, 'POST', {}).then(function (payload) {
            table.addRow(payload.project, true);
            setStatus('Added untitled project');
        }).catch(function (error) {
            setStatus(error.message, true);
        });
    });
}());
</script>
@endpush

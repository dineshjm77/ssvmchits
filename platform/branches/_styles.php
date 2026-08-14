<style>
    /*
    |--------------------------------------------------------------------------
    | Branch module — project-wide dynamic theme
    |--------------------------------------------------------------------------
    | Every visual value below comes from the CSS variables created by
    | platform/includes/platform-theme.php and platform-header.php.
    */

    .branch-page-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: var(--section-gap);
        margin-bottom: var(--section-gap);
    }

    .branch-page-heading h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--font-size-heading);
        font-weight: 800;
        letter-spacing: -.02em;
    }

    .branch-page-heading p {
        margin: calc(6px * var(--density)) 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .branch-heading-actions {
        display: flex;
        align-items: center;
        gap: calc(9px * var(--density));
    }

    .branch-primary-button,
    .branch-secondary-button,
    .branch-danger-button {
        min-height: calc(38px * var(--density));
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: calc(9px * var(--density)) calc(14px * var(--density));
        border-radius: var(--button-radius);
        text-decoration: none;
        cursor: pointer;
        font-family: var(--font-family);
        font-size: var(--font-size-button);
        font-weight: 700;
        transition: transform .18s ease, filter .18s ease, background .18s ease, border-color .18s ease;
    }

    .branch-primary-button {
        color: var(--sidebar-active-text);
        background: var(--primary);
        border: 1px solid var(--primary);
        box-shadow: 0 7px 14px color-mix(in srgb, var(--primary) 22%, transparent);
    }

    .branch-primary-button:hover {
        color: var(--sidebar-active-text);
        filter: brightness(.95);
        transform: translateY(-1px);
    }

    .branch-secondary-button {
        color: var(--text);
        background: var(--card-bg);
        border: 1px solid var(--border);
    }

    .branch-secondary-button:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 5%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 32%, var(--border));
    }

    .branch-danger-button {
        color: #fff;
        background: var(--danger);
        border: 1px solid var(--danger);
    }

    .branch-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: var(--section-gap);
        padding: calc(12px * var(--density)) calc(14px * var(--density));
        border: 1px solid;
        border-radius: var(--input-radius);
        font-size: calc(var(--font-size-base) - 2px);
        font-weight: 600;
    }

    .branch-alert.success {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 9%, var(--card-bg));
        border-color: color-mix(in srgb, var(--success) 35%, var(--border));
    }

    .branch-alert.error {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 8%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 34%, var(--border));
    }

    .branch-alert button {
        margin-left: auto;
        padding: 4px;
        color: inherit;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .branch-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: var(--section-gap);
        margin-bottom: var(--section-gap);
    }

    .branch-stat-card {
        min-height: calc(112px * var(--density));
        display: flex;
        align-items: center;
        gap: calc(14px * var(--density));
        padding: var(--card-padding);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .branch-stat-icon {
        flex: 0 0 calc(46px * var(--density));
        width: calc(46px * var(--density));
        height: calc(46px * var(--density));
        display: grid;
        place-items: center;
        border-radius: 50%;
        font-size: calc(var(--font-size-base) + 6px);
    }

    .branch-stat-icon.blue {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 11%, var(--card-bg));
    }

    .branch-stat-icon.green {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 11%, var(--card-bg));
    }

    .branch-stat-icon.orange {
        color: var(--warning);
        background: color-mix(in srgb, var(--warning) 12%, var(--card-bg));
    }

    .branch-stat-icon.purple {
        color: var(--secondary);
        background: color-mix(in srgb, var(--secondary) 11%, var(--card-bg));
    }

    .branch-stat-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .branch-stat-copy span {
        color: var(--secondary-text);
        font-size: calc(var(--font-size-base) - 2px);
        font-weight: 600;
    }

    .branch-stat-copy strong {
        margin-top: calc(6px * var(--density));
        color: var(--heading);
        font-size: calc(var(--font-size-heading) + 1px);
        line-height: 1;
        font-weight: 800;
    }

    .branch-stat-copy small {
        margin-top: calc(7px * var(--density));
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-card,
    .branch-form-card,
    .branch-detail-card {
        overflow: hidden;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .branch-form-card {
        max-width: 1120px;
        margin: 0 auto;
    }

    .branch-card-header,
    .branch-form-header {
        min-height: calc(64px * var(--density));
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: calc(var(--card-padding) * .86) var(--card-padding);
        background: var(--card-bg);
        border-bottom: 1px solid var(--border);
    }

    .branch-card-header h2,
    .branch-form-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 1px);
        font-weight: 800;
    }

    .branch-card-header p,
    .branch-form-header p {
        margin: calc(4px * var(--density)) 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-filter-form {
        display: grid;
        grid-template-columns: minmax(220px, 1.5fr) minmax(170px, 1fr) minmax(130px, .7fr) auto;
        gap: calc(10px * var(--density));
        padding: calc(var(--card-padding) * .78) var(--card-padding);
        background: color-mix(in srgb, var(--page-bg) 70%, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .branch-filter-control {
        position: relative;
    }

    .branch-filter-control > i {
        position: absolute;
        top: 50%;
        left: 11px;
        color: var(--muted);
        transform: translateY(-50%);
        font-size: var(--font-size-input);
        pointer-events: none;
    }

    .branch-filter-control input,
    .branch-filter-control select,
    .branch-form-group input,
    .branch-form-group select,
    .branch-form-group textarea {
        width: 100%;
        min-height: calc(39px * var(--density));
        padding: calc(9px * var(--density)) calc(11px * var(--density));
        color: var(--input-text);
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
        outline: none;
        font-family: var(--font-family);
        font-size: var(--font-size-input);
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .branch-filter-control.has-icon input {
        padding-left: 32px;
    }

    .branch-filter-control input:focus,
    .branch-filter-control select:focus,
    .branch-form-group input:focus,
    .branch-form-group select:focus,
    .branch-form-group textarea:focus {
        border-color: var(--input-focus);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 12%, transparent);
    }

    .branch-filter-actions {
        display: flex;
        gap: calc(7px * var(--density));
    }

    .branch-table-wrap {
        overflow-x: auto;
    }

    .branch-table {
        width: 100%;
        border-collapse: collapse;
        background: var(--card-bg);
    }

    .branch-table th,
    .branch-table td {
        padding: calc(11px * var(--density)) calc(12px * var(--density));
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
        border-bottom: 1px solid var(--border);
        font-size: var(--font-size-table);
    }

    .branch-table th {
        color: var(--secondary-text);
        background: color-mix(in srgb, var(--page-bg) 72%, var(--card-bg));
        font-weight: 750;
    }

    .branch-table td {
        color: var(--text);
    }

    .branch-table tbody tr:hover {
        background: color-mix(in srgb, var(--primary) 3.5%, var(--card-bg));
    }

    .branch-name-cell {
        display: flex;
        align-items: center;
        gap: calc(9px * var(--density));
    }

    .branch-list-icon {
        flex: 0 0 calc(34px * var(--density));
        width: calc(34px * var(--density));
        height: calc(34px * var(--density));
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
        border-radius: var(--input-radius);
        font-size: calc(var(--font-size-table) + 4px);
    }

    .branch-name-cell > div:last-child {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .branch-name-cell strong {
        max-width: 220px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--font-size-table);
    }

    .branch-name-cell span {
        margin-top: 3px;
        color: var(--muted);
        font-size: calc(var(--font-size-table) - 1px);
    }

    .branch-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: calc(5px * var(--density)) calc(8px * var(--density));
        border-radius: 999px;
        font-size: calc(var(--font-size-table) - 1px);
        font-weight: 750;
    }

    .branch-status-badge.active {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 12%, var(--card-bg));
    }

    .branch-status-badge.inactive {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 11%, var(--card-bg));
    }

    .branch-action-group {
        display: flex;
        align-items: center;
        gap: calc(5px * var(--density));
    }

    .branch-action-group form {
        margin: 0;
    }

    .branch-action-button {
        width: calc(30px * var(--density));
        height: calc(30px * var(--density));
        display: inline-grid;
        place-items: center;
        padding: 0;
        color: var(--secondary-text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--input-radius);
        text-decoration: none;
        cursor: pointer;
        font-size: var(--font-size-button);
    }

    .branch-action-button:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 7%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 34%, var(--border));
    }

    .branch-action-button.danger:hover {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 34%, var(--border));
    }

    .branch-empty-state {
        padding: calc(38px * var(--density)) 15px;
        color: var(--muted);
        text-align: center;
    }

    .branch-empty-state i {
        display: block;
        margin-bottom: 8px;
        color: color-mix(in srgb, var(--muted) 65%, transparent);
        font-size: calc(var(--font-size-heading) + 7px);
    }

    .branch-empty-state strong {
        display: block;
        color: var(--secondary-text);
        font-size: var(--font-size-base);
    }

    .branch-empty-state span {
        display: block;
        margin-top: 5px;
        font-size: calc(var(--font-size-base) - 2px);
    }

    .branch-pagination-wrap {
        min-height: calc(56px * var(--density));
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: calc(12px * var(--density)) var(--card-padding);
        color: var(--muted);
        background: color-mix(in srgb, var(--page-bg) 72%, var(--card-bg));
        font-size: calc(var(--font-size-table) - 1px);
    }

    .branch-pagination {
        display: flex;
        align-items: center;
        gap: calc(5px * var(--density));
    }

    .branch-pagination a,
    .branch-pagination span {
        min-width: calc(30px * var(--density));
        height: calc(30px * var(--density));
        display: grid;
        place-items: center;
        padding: 0 7px;
        color: var(--secondary-text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--input-radius);
        text-decoration: none;
        font-size: calc(var(--font-size-table) - 1px);
        font-weight: 650;
    }

    .branch-pagination span.active {
        color: var(--sidebar-active-text);
        background: var(--primary);
        border-color: var(--primary);
    }

    .branch-form-section {
        padding: var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .branch-section-heading {
        display: flex;
        align-items: center;
        gap: calc(10px * var(--density));
        margin-bottom: calc(var(--card-padding) * .88);
    }

    .branch-section-heading > span {
        flex: 0 0 calc(37px * var(--density));
        width: calc(37px * var(--density));
        height: calc(37px * var(--density));
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
        border-radius: var(--input-radius);
        font-size: calc(var(--font-size-base) + 2px);
    }

    .branch-section-heading h3 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) - 1px);
        font-weight: 750;
    }

    .branch-section-heading p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-form-grid {
        display: grid;
        gap: calc(15px * var(--density));
    }

    .branch-form-grid.two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .branch-form-grid.three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .branch-form-group {
        min-width: 0;
    }

    .branch-form-group.full {
        grid-column: 1 / -1;
    }

    .branch-form-group label {
        display: block;
        margin-bottom: calc(7px * var(--density));
        color: var(--secondary-text);
        font-size: calc(var(--font-size-input) - 1px);
        font-weight: 650;
    }

    .branch-form-group label .required {
        color: var(--danger);
    }

    .branch-form-group textarea {
        min-height: calc(88px * var(--density));
        resize: vertical;
    }

    .branch-form-group input[readonly],
    .branch-form-group select:disabled {
        color: var(--muted);
        background: color-mix(in srgb, var(--page-bg) 75%, var(--card-bg));
        cursor: not-allowed;
    }

    .branch-field-help {
        display: block;
        margin-top: calc(6px * var(--density));
        color: var(--muted);
        line-height: 1.45;
        font-size: calc(var(--font-size-input) - 2px);
    }

    .branch-capacity-card {
        min-height: calc(78px * var(--density));
        display: flex;
        align-items: center;
        gap: calc(12px * var(--density));
        align-self: end;
        padding: calc(13px * var(--density));
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 7%, var(--card-bg));
        border: 1px solid color-mix(in srgb, var(--primary) 24%, var(--border));
        border-radius: var(--input-radius);
    }

    .branch-capacity-card.limit-reached {
        color: var(--warning);
        background: color-mix(in srgb, var(--warning) 9%, var(--card-bg));
        border-color: color-mix(in srgb, var(--warning) 36%, var(--border));
    }

    .branch-capacity-icon {
        flex: 0 0 calc(41px * var(--density));
        width: calc(41px * var(--density));
        height: calc(41px * var(--density));
        display: grid;
        place-items: center;
        color: inherit;
        background: var(--card-bg);
        border: 1px solid color-mix(in srgb, currentColor 22%, var(--border));
        border-radius: 50%;
        font-size: calc(var(--font-size-base) + 3px);
    }

    .branch-capacity-copy {
        display: flex;
        flex-direction: column;
    }

    .branch-capacity-copy strong {
        color: inherit;
        font-size: calc(var(--font-size-base) - 2px);
    }

    .branch-capacity-copy span {
        margin-top: 4px;
        color: var(--secondary-text);
        line-height: 1.45;
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: calc(9px * var(--density));
        padding: calc(var(--card-padding) * .78) var(--card-padding);
        background: color-mix(in srgb, var(--page-bg) 72%, var(--card-bg));
    }

    .branch-detail-grid {
        display: grid;
        grid-template-columns: 1.35fr .8fr;
        gap: var(--section-gap);
    }

    .branch-detail-header {
        display: flex;
        align-items: center;
        gap: calc(13px * var(--density));
        padding: var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .branch-detail-icon {
        flex: 0 0 calc(50px * var(--density));
        width: calc(50px * var(--density));
        height: calc(50px * var(--density));
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
        border-radius: var(--card-radius);
        font-size: calc(var(--font-size-base) + 7px);
    }

    .branch-detail-header > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .branch-detail-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 2px);
        font-weight: 800;
    }

    .branch-detail-header span {
        margin-top: 5px;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-detail-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1px;
        background: var(--border);
    }

    .branch-detail-item {
        min-height: calc(80px * var(--density));
        padding: calc(var(--card-padding) * .78) var(--card-padding);
        background: var(--card-bg);
    }

    .branch-detail-item.full {
        grid-column: 1 / -1;
    }

    .branch-detail-item span {
        display: block;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
        font-weight: 600;
    }

    .branch-detail-item strong {
        display: block;
        margin-top: calc(7px * var(--density));
        color: var(--text);
        line-height: 1.5;
        font-size: calc(var(--font-size-base) - 1px);
        font-weight: 650;
    }

    .branch-usage-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: calc(11px * var(--density));
        padding: var(--card-padding);
    }

    .branch-usage-box {
        min-height: calc(96px * var(--density));
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: calc(13px * var(--density));
        background: color-mix(in srgb, var(--page-bg) 70%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: var(--input-radius);
    }

    .branch-usage-box span {
        color: var(--secondary-text);
        font-size: calc(var(--font-size-base) - 3px);
        font-weight: 600;
    }

    .branch-usage-box strong {
        margin-top: calc(8px * var(--density));
        color: var(--heading);
        font-size: calc(var(--font-size-heading) - 1px);
        line-height: 1;
        font-weight: 800;
    }

    .branch-usage-box small {
        margin-top: calc(7px * var(--density));
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .branch-business-summary {
        margin-top: calc(15px * var(--density));
        padding: calc(14px * var(--density));
        color: var(--text);
        background: color-mix(in srgb, var(--primary) 7%, var(--card-bg));
        border: 1px solid color-mix(in srgb, var(--primary) 24%, var(--border));
        border-radius: var(--input-radius);
    }

    .branch-business-summary strong {
        display: block;
        color: var(--heading);
        font-size: calc(var(--font-size-base) - 1px);
    }

    .branch-business-summary span {
        display: block;
        margin-top: 5px;
        color: var(--secondary-text);
        line-height: 1.5;
        font-size: calc(var(--font-size-base) - 3px);
    }

    @media (max-width: 1150px) {
        .branch-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .branch-filter-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .branch-detail-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .branch-page-heading {
            flex-direction: column;
        }

        .branch-heading-actions {
            width: 100%;
        }

        .branch-heading-actions > * {
            flex: 1;
        }

        .branch-filter-form,
        .branch-form-grid.two,
        .branch-form-grid.three {
            grid-template-columns: 1fr;
        }

        .branch-filter-actions {
            width: 100%;
        }

        .branch-filter-actions > * {
            flex: 1;
        }

        .branch-pagination-wrap {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 520px) {
        .branch-stats-grid,
        .branch-detail-list,
        .branch-usage-grid {
            grid-template-columns: 1fr;
        }

        .branch-detail-item.full {
            grid-column: auto;
        }

        .branch-form-actions {
            flex-direction: column-reverse;
        }

        .branch-form-actions > * {
            width: 100%;
        }
    }
</style>

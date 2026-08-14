<style>
    .payment-method-page-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: var(--section-gap, 17px);
        margin-bottom: var(--section-gap, 17px);
    }

    .payment-method-page-heading h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--page-heading-size, 24px);
        font-weight: 800;
        letter-spacing: -.025em;
    }

    .payment-method-page-heading p {
        margin: 7px 0 0;
        color: var(--secondary);
        font-size: var(--paragraph-size, 11px);
        line-height: 1.55;
    }

    .payment-method-heading-actions,
    .payment-method-filter-actions,
    .payment-method-form-actions,
    .payment-method-inline-actions {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .payment-method-btn {
        min-height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 15px;
        color: var(--text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
        text-decoration: none;
        cursor: pointer;
        font-size: var(--button-text-size, 10px);
        font-weight: 700;
    }

    .payment-method-btn:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 5%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 27%, var(--border));
    }

    .payment-method-btn.primary {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
        box-shadow: 0 8px 18px color-mix(in srgb, var(--primary) 22%, transparent);
    }

    .payment-method-btn.primary:hover {
        color: #fff;
        filter: brightness(.96);
    }

    .payment-method-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: var(--section-gap, 17px);
        padding: 13px 15px;
        border: 1px solid;
        border-radius: 10px;
        font-size: var(--paragraph-size, 11px);
        line-height: 1.5;
        font-weight: 600;
    }

    .payment-method-alert.success {
        color: color-mix(in srgb, var(--success) 78%, #000);
        background: color-mix(in srgb, var(--success) 8%, var(--card-bg));
        border-color: color-mix(in srgb, var(--success) 25%, var(--border));
    }

    .payment-method-alert.error {
        color: color-mix(in srgb, var(--danger) 78%, #000);
        background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 25%, var(--border));
    }

    .payment-method-alert button {
        margin-left: auto;
        padding: 3px;
        color: inherit;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .payment-method-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: var(--summary-card-gap, 15px);
        margin-bottom: var(--section-gap, 17px);
    }

    .payment-method-stat-card {
        min-height: var(--summary-card-height, 112px);
        display: flex;
        align-items: center;
        gap: 13px;
        padding: var(--summary-card-padding-y, 16px) var(--summary-card-padding-x, 16px);
        background: var(--summary-card-bg, var(--card-bg));
        border: 1px solid var(--summary-card-border, var(--border));
        border-radius: var(--summary-card-radius, var(--card-radius));
        box-shadow: var(--card-shadow);
    }

    .payment-method-stat-icon {
        flex: 0 0 var(--summary-icon-box-size, 45px);
        width: var(--summary-icon-box-size, 45px);
        height: var(--summary-icon-box-size, 45px);
        display: grid;
        place-items: center;
        border-radius: 50%;
        font-size: var(--summary-icon-size, 18px);
    }

    .payment-method-stat-icon.blue {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
    }

    .payment-method-stat-icon.green {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
    }

    .payment-method-stat-icon.orange {
        color: var(--warning);
        background: color-mix(in srgb, var(--warning) 11%, var(--card-bg));
    }

    .payment-method-stat-icon.purple {
        color: #7a4df5;
        background: #f0ebff;
    }

    .payment-method-stat-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .payment-method-stat-copy span {
        color: var(--summary-label-color, var(--secondary));
        font-size: var(--summary-label-size, 10px);
        font-weight: 650;
    }

    .payment-method-stat-copy strong {
        margin-top: 7px;
        color: var(--summary-value-color, var(--heading));
        font-size: var(--summary-value-size, 22px);
        line-height: 1;
        font-weight: 800;
    }

    .payment-method-stat-copy small {
        margin-top: 7px;
        color: var(--summary-subtext-color, var(--muted));
        font-size: var(--summary-subtext-size, 9px);
    }

    .payment-method-card,
    .payment-method-form-card {
        overflow: hidden;
        background: var(--content-card-bg, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .payment-method-card-header {
        min-height: 68px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding:
            var(--content-card-header-padding-y, 14px)
            var(--content-card-header-padding-x, 17px);
        background: var(--content-card-header-bg, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .payment-method-card-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .payment-method-card-header p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: var(--paragraph-size, 11px);
    }

    .payment-method-filter-form {
        display: grid;
        grid-template-columns: minmax(220px, 1.5fr) repeat(2, minmax(145px, .7fr)) auto;
        gap: 10px;
        padding:
            var(--content-card-body-padding-y, 16px)
            var(--content-card-body-padding-x, 17px);
        background: color-mix(in srgb, var(--page-bg) 55%, var(--content-card-body-bg, var(--card-bg)));
        border-bottom: 1px solid var(--border);
    }

    .payment-method-filter-control {
        position: relative;
    }

    .payment-method-filter-control > i {
        position: absolute;
        top: 50%;
        left: 12px;
        color: var(--muted);
        transform: translateY(-50%);
        pointer-events: none;
    }

    .payment-method-filter-control input,
    .payment-method-filter-control select,
    .payment-method-field input,
    .payment-method-field select,
    .payment-method-field textarea {
        width: 100%;
        min-height: 42px;
        padding: 10px 12px;
        color: var(--input-text);
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
        outline: 0;
        font-size: var(--label-size, 10px);
    }

    .payment-method-filter-control.has-icon input {
        padding-left: 36px;
    }

    .payment-method-filter-control input:focus,
    .payment-method-filter-control select:focus,
    .payment-method-field input:focus,
    .payment-method-field select:focus,
    .payment-method-field textarea:focus {
        border-color: var(--input-focus);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
    }

    .payment-method-table-wrap {
        overflow-x: auto;
    }

    .payment-method-table {
        width: 100%;
        border-collapse: collapse;
    }

    .payment-method-table th,
    .payment-method-table td {
        padding: 13px 14px;
        color: var(--secondary);
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
        border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
        font-size: var(--table-text-size, 10px);
        line-height: 1.45;
    }

    .payment-method-table th {
        color: var(--secondary);
        background: color-mix(in srgb, var(--page-bg) 57%, var(--card-bg));
        font-weight: 750;
    }

    .payment-method-table tbody tr:hover {
        background: color-mix(in srgb, var(--primary) 3%, var(--card-bg));
    }

    .payment-method-name-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .payment-method-list-icon {
        flex: 0 0 39px;
        width: 39px;
        height: 39px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 10px;
        font-size: 16px;
    }

    .payment-method-name-cell > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .payment-method-name-cell strong {
        max-width: 240px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--table-text-size, 10px);
    }

    .payment-method-name-cell span {
        margin-top: 4px;
        color: var(--muted);
        font-size: max(calc(var(--table-text-size, 10px) - 1px), 9px);
    }

    .payment-method-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        font-weight: 750;
    }

    .payment-method-badge.active {
        color: color-mix(in srgb, var(--success) 78%, #000);
        background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
    }

    .payment-method-badge.inactive {
        color: color-mix(in srgb, var(--danger) 78%, #000);
        background: color-mix(in srgb, var(--danger) 9%, var(--card-bg));
    }

    .payment-method-badge.default {
        color: #7047d7;
        background: #f0ebff;
    }

    .payment-method-badge.type {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
    }

    .payment-method-action-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .payment-method-action-button {
        width: 32px;
        height: 32px;
        display: inline-grid;
        place-items: center;
        color: var(--secondary);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 8px;
        text-decoration: none;
        cursor: pointer;
        font-size: 12px;
    }

    .payment-method-action-button:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 6%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 28%, var(--border));
    }

    .payment-method-action-button.danger:hover {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 6%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 28%, var(--border));
    }

    .payment-method-empty {
        padding: 42px 20px;
        color: var(--muted);
        text-align: center;
    }

    .payment-method-empty i {
        display: block;
        margin-bottom: 10px;
        font-size: 31px;
    }

    .payment-method-empty strong {
        display: block;
        color: var(--secondary);
        font-size: var(--section-heading-size, 14px);
    }

    .payment-method-empty span {
        display: block;
        margin-top: 6px;
        font-size: var(--paragraph-size, 11px);
    }

    .payment-method-pagination-wrap {
        min-height: 58px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 13px 16px;
        color: var(--muted);
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        font-size: var(--label-size, 10px);
    }

    .payment-method-pagination {
        display: flex;
        gap: 5px;
    }

    .payment-method-pagination a,
    .payment-method-pagination span {
        min-width: 32px;
        height: 32px;
        display: grid;
        place-items: center;
        padding: 0 8px;
        color: var(--secondary);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 8px;
        text-decoration: none;
        font-size: var(--label-size, 10px);
        font-weight: 700;
    }

    .payment-method-pagination span.active {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
    }

    .payment-method-form-card {
        max-width: 1050px;
        margin: 0 auto;
    }

    .payment-method-form-section {
        padding:
            var(--content-card-body-padding-y, 18px)
            var(--content-card-body-padding-x, 20px);
        background: var(--content-card-body-bg, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .payment-method-section-heading {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 18px;
    }

    .payment-method-section-heading > span {
        flex: 0 0 39px;
        width: 39px;
        height: 39px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 10px;
        font-size: 16px;
    }

    .payment-method-section-heading h3 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .payment-method-section-heading p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: var(--paragraph-size, 11px);
    }

    .payment-method-form-grid {
        display: grid;
        gap: 16px;
    }

    .payment-method-form-grid.two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .payment-method-form-grid.three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .payment-method-field {
        min-width: 0;
    }

    .payment-method-field.full {
        grid-column: 1 / -1;
    }

    .payment-method-field label {
        display: block;
        margin-bottom: 7px;
        color: var(--secondary);
        font-size: var(--label-size, 10px);
        font-weight: 700;
        line-height: 1.45;
    }

    .payment-method-field label .required {
        color: var(--danger);
    }

    .payment-method-field textarea {
        min-height: 95px;
        resize: vertical;
    }

    .payment-method-field small {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        line-height: 1.5;
    }

    .payment-method-default-card {
        min-height: 82px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        background: color-mix(in srgb, var(--primary) 5%, var(--card-bg));
        border: 1px solid color-mix(in srgb, var(--primary) 18%, var(--border));
        border-radius: 10px;
        cursor: pointer;
    }

    .payment-method-default-card input {
        width: 18px;
        height: 18px;
        accent-color: var(--primary);
    }

    .payment-method-default-card > span {
        display: flex;
        flex-direction: column;
    }

    .payment-method-default-card strong {
        color: var(--heading);
        font-size: var(--label-size, 10px);
    }

    .payment-method-default-card small {
        margin-top: 5px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        line-height: 1.45;
    }

    .payment-method-icon-preview {
        min-height: 82px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: 10px;
    }

    .payment-method-icon-preview > span {
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 10px;
        font-size: 18px;
    }

    .payment-method-icon-preview > div {
        display: flex;
        flex-direction: column;
    }

    .payment-method-icon-preview strong {
        color: var(--heading);
        font-size: var(--label-size, 10px);
    }

    .payment-method-icon-preview small {
        margin-top: 5px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
    }

    .payment-method-form-actions {
        justify-content: flex-end;
        padding: 15px 20px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
    }

    @media (max-width: 1180px) {
        .payment-method-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .payment-method-filter-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 760px) {
        .payment-method-page-heading {
            flex-direction: column;
        }

        .payment-method-heading-actions {
            width: 100%;
        }

        .payment-method-heading-actions > * {
            flex: 1;
        }

        .payment-method-form-grid.two,
        .payment-method-form-grid.three,
        .payment-method-filter-form {
            grid-template-columns: 1fr;
        }

        .payment-method-filter-actions {
            width: 100%;
        }

        .payment-method-filter-actions > * {
            flex: 1;
        }

        .payment-method-pagination-wrap {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 540px) {
        .payment-method-stat-grid {
            grid-template-columns: 1fr;
        }

        .payment-method-form-actions {
            flex-direction: column-reverse;
        }

        .payment-method-form-actions > * {
            width: 100%;
        }
    }
</style>

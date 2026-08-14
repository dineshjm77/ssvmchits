<style>
    .customer-page-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: var(--section-gap, 17px);
        margin-bottom: var(--section-gap, 17px);
    }

    .customer-page-heading h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--page-heading-size, 24px);
        font-weight: 800;
        letter-spacing: -.025em;
    }

    .customer-page-heading p {
        margin: 7px 0 0;
        color: var(--secondary);
        font-size: var(--paragraph-size, 11px);
        line-height: 1.55;
    }

    .customer-heading-actions,
    .customer-form-actions,
    .customer-inline-actions {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .customer-btn {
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

    .customer-btn:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 5%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 27%, var(--border));
    }

    .customer-btn.primary {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
        box-shadow: 0 8px 18px color-mix(in srgb, var(--primary) 22%, transparent);
    }

    .customer-btn.primary:hover {
        color: #fff;
        filter: brightness(.96);
    }

    .customer-btn.danger {
        color: #fff;
        background: var(--danger);
        border-color: var(--danger);
    }

    .customer-alert {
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

    .customer-alert.success {
        color: color-mix(in srgb, var(--success) 78%, #000);
        background: color-mix(in srgb, var(--success) 8%, var(--card-bg));
        border-color: color-mix(in srgb, var(--success) 25%, var(--border));
    }

    .customer-alert.error {
        color: color-mix(in srgb, var(--danger) 78%, #000);
        background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 25%, var(--border));
    }

    .customer-alert button {
        margin-left: auto;
        padding: 3px;
        color: inherit;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .customer-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: var(--summary-card-gap, 15px);
        margin-bottom: var(--section-gap, 17px);
    }

    .customer-stat-card {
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

    .customer-stat-icon {
        flex: 0 0 var(--summary-icon-box-size, 45px);
        width: var(--summary-icon-box-size, 45px);
        height: var(--summary-icon-box-size, 45px);
        display: grid;
        place-items: center;
        border-radius: 50%;
        font-size: var(--summary-icon-size, 18px);
    }

    .customer-stat-icon.blue {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, var(--card-bg));
    }

    .customer-stat-icon.green {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
    }

    .customer-stat-icon.orange {
        color: var(--warning);
        background: color-mix(in srgb, var(--warning) 11%, var(--card-bg));
    }

    .customer-stat-icon.purple {
        color: #7a4df5;
        background: #f0ebff;
    }

    .customer-stat-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .customer-stat-copy span {
        color: var(--summary-label-color, var(--secondary));
        font-size: var(--summary-label-size, 10px);
        font-weight: 650;
    }

    .customer-stat-copy strong {
        margin-top: 7px;
        color: var(--summary-value-color, var(--heading));
        font-size: var(--summary-value-size, 22px);
        line-height: 1;
        font-weight: 800;
    }

    .customer-stat-copy small {
        margin-top: 7px;
        color: var(--summary-subtext-color, var(--muted));
        font-size: var(--summary-subtext-size, 9px);
    }

    .customer-card {
        overflow: hidden;
        background: var(--content-card-bg, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .customer-card-header {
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

    .customer-card-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .customer-card-header p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: var(--paragraph-size, 11px);
    }

    .customer-filter-form {
        display: grid;
        grid-template-columns: minmax(220px, 1.5fr) repeat(3, minmax(135px, .7fr)) auto;
        gap: 10px;
        padding:
            var(--content-card-body-padding-y, 16px)
            var(--content-card-body-padding-x, 17px);
        background: color-mix(in srgb, var(--page-bg) 55%, var(--content-card-body-bg, var(--card-bg)));
        border-bottom: 1px solid var(--border);
    }

    .customer-filter-control {
        position: relative;
    }

    .customer-filter-control > i {
        position: absolute;
        top: 50%;
        left: 12px;
        color: var(--muted);
        transform: translateY(-50%);
        pointer-events: none;
    }

    .customer-filter-control input,
    .customer-filter-control select,
    .customer-field input,
    .customer-field select,
    .customer-field textarea {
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

    .customer-filter-control.has-icon input {
        padding-left: 36px;
    }

    .customer-filter-control input:focus,
    .customer-filter-control select:focus,
    .customer-field input:focus,
    .customer-field select:focus,
    .customer-field textarea:focus {
        border-color: var(--input-focus);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
    }

    .customer-filter-actions {
        display: flex;
        gap: 7px;
    }

    .customer-table-wrap {
        overflow-x: auto;
    }

    .customer-table {
        width: 100%;
        border-collapse: collapse;
    }

    .customer-table th,
    .customer-table td {
        padding: 13px 14px;
        color: var(--secondary);
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
        border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
        font-size: var(--table-text-size, 10px);
        line-height: 1.45;
    }

    .customer-table th {
        color: var(--secondary);
        background: color-mix(in srgb, var(--page-bg) 57%, var(--card-bg));
        font-weight: 750;
    }

    .customer-table tbody tr:hover {
        background: color-mix(in srgb, var(--primary) 3%, var(--card-bg));
    }

    .customer-name-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .customer-list-avatar {
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 50%;
        font-size: 11px;
        font-weight: 800;
    }

    .customer-name-cell > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .customer-name-cell strong {
        max-width: 230px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--table-text-size, 10px);
    }

    .customer-name-cell span {
        margin-top: 4px;
        color: var(--muted);
        font-size: max(calc(var(--table-text-size, 10px) - 1px), 9px);
    }

    .customer-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        font-weight: 750;
    }

    .customer-badge.active {
        color: color-mix(in srgb, var(--success) 78%, #000);
        background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
    }

    .customer-badge.inactive {
        color: color-mix(in srgb, var(--danger) 78%, #000);
        background: color-mix(in srgb, var(--danger) 9%, var(--card-bg));
    }

    .customer-badge.warning {
        color: color-mix(in srgb, var(--warning) 75%, #000);
        background: color-mix(in srgb, var(--warning) 10%, var(--card-bg));
    }

    .customer-action-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .customer-action-button {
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

    .customer-action-button:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 6%, var(--card-bg));
        border-color: color-mix(in srgb, var(--primary) 28%, var(--border));
    }

    .customer-action-button.danger:hover {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 6%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 28%, var(--border));
    }

    .customer-empty {
        padding: 42px 20px;
        color: var(--muted);
        text-align: center;
    }

    .customer-empty i {
        display: block;
        margin-bottom: 10px;
        font-size: 31px;
    }

    .customer-empty strong {
        display: block;
        color: var(--secondary);
        font-size: var(--section-heading-size, 14px);
    }

    .customer-empty span {
        display: block;
        margin-top: 6px;
        font-size: var(--paragraph-size, 11px);
    }

    .customer-pagination-wrap {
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

    .customer-pagination {
        display: flex;
        gap: 5px;
    }

    .customer-pagination a,
    .customer-pagination span {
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

    .customer-pagination span.active {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
    }

    .customer-form-card {
        overflow: hidden;
        background: var(--content-card-bg, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .customer-form-section {
        padding:
            var(--content-card-body-padding-y, 18px)
            var(--content-card-body-padding-x, 20px);
        background: var(--content-card-body-bg, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .customer-section-heading {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 18px;
    }

    .customer-section-heading > span {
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

    .customer-section-heading h3 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .customer-section-heading p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: var(--paragraph-size, 11px);
    }

    .customer-form-grid {
        display: grid;
        gap: 16px;
    }

    .customer-form-grid.two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .customer-form-grid.three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .customer-field {
        min-width: 0;
    }

    .customer-field.full {
        grid-column: 1 / -1;
    }

    .customer-field label {
        display: block;
        margin-bottom: 7px;
        color: var(--secondary);
        font-size: var(--label-size, 10px);
        font-weight: 700;
        line-height: 1.45;
    }

    .customer-field label .required {
        color: var(--danger);
    }

    .customer-field textarea {
        min-height: 88px;
        resize: vertical;
    }

    .customer-field small {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        line-height: 1.5;
    }

    .customer-checkbox-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .customer-toggle-card {
        display: flex;
        align-items: center;
        gap: 11px;
        min-height: 70px;
        padding: 13px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: 10px;
        cursor: pointer;
    }

    .customer-toggle-card input {
        width: 18px;
        height: 18px;
        accent-color: var(--primary);
    }

    .customer-toggle-card > span {
        display: flex;
        flex-direction: column;
    }

    .customer-toggle-card strong {
        color: var(--heading);
        font-size: var(--label-size, 10px);
    }

    .customer-toggle-card small {
        margin-top: 4px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
    }

    .customer-existing-file {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 9px;
        padding: 9px 10px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: 8px;
    }

    .customer-existing-file a {
        min-width: 0;
        flex: 1;
        overflow: hidden;
        color: var(--primary);
        text-overflow: ellipsis;
        white-space: nowrap;
        text-decoration: none;
        font-size: var(--label-size, 10px);
    }

    .customer-existing-file label {
        display: flex;
        align-items: center;
        gap: 5px;
        margin: 0;
        color: var(--danger);
        cursor: pointer;
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
    }

    .customer-form-actions {
        justify-content: flex-end;
        padding: 15px 20px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
    }

    .customer-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(280px, .65fr);
        align-items: start;
        gap: var(--section-gap, 17px);
    }

    .customer-profile-header {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px;
        border-bottom: 1px solid var(--border);
    }

    .customer-profile-avatar {
        flex: 0 0 58px;
        width: 58px;
        height: 58px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 50%;
        font-size: 17px;
        font-weight: 800;
    }

    .customer-profile-header > div {
        min-width: 0;
        display: flex;
        flex: 1;
        flex-direction: column;
    }

    .customer-profile-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 16px);
        font-weight: 800;
    }

    .customer-profile-header span {
        margin-top: 5px;
        color: var(--muted);
        font-size: var(--paragraph-size, 11px);
    }

    .customer-detail-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1px;
        background: var(--border);
    }

    .customer-detail-item {
        min-height: 82px;
        padding: 15px 17px;
        background: var(--content-card-body-bg, var(--card-bg));
    }

    .customer-detail-item.full {
        grid-column: 1 / -1;
    }

    .customer-detail-item span {
        display: block;
        color: var(--muted);
        font-size: var(--label-size, 10px);
        font-weight: 650;
    }

    .customer-detail-item strong {
        display: block;
        margin-top: 7px;
        color: var(--heading);
        line-height: 1.55;
        font-size: var(--paragraph-size, 11px);
        font-weight: 650;
    }

    .customer-side-stack {
        display: flex;
        flex-direction: column;
        gap: var(--section-gap, 17px);
    }

    .customer-side-body {
        padding: 16px;
    }

    .customer-proof-grid {
        display: grid;
        gap: 10px;
    }

    .customer-proof-link {
        min-height: 48px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px;
        color: var(--text);
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: 9px;
        text-decoration: none;
        font-size: var(--label-size, 10px);
        font-weight: 650;
    }

    .customer-proof-link i {
        color: var(--primary);
        font-size: 16px;
    }

    .customer-family-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .customer-family-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px;
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: 9px;
        text-decoration: none;
    }

    .customer-family-item > span:first-child {
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 50%;
        font-size: 10px;
        font-weight: 800;
    }

    .customer-family-item > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .customer-family-item strong {
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--label-size, 10px);
    }

    .customer-family-item small {
        margin-top: 4px;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
    }

    @media (max-width: 1180px) {
        .customer-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .customer-filter-form {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .customer-detail-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .customer-page-heading {
            flex-direction: column;
        }

        .customer-heading-actions {
            width: 100%;
        }

        .customer-heading-actions > * {
            flex: 1;
        }

        .customer-form-grid.two,
        .customer-form-grid.three,
        .customer-filter-form {
            grid-template-columns: 1fr;
        }

        .customer-filter-actions {
            width: 100%;
        }

        .customer-filter-actions > * {
            flex: 1;
        }

        .customer-pagination-wrap {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 540px) {
        .customer-stat-grid,
        .customer-checkbox-grid,
        .customer-detail-list {
            grid-template-columns: 1fr;
        }

        .customer-detail-item.full {
            grid-column: auto;
        }

        .customer-form-actions {
            flex-direction: column-reverse;
        }

        .customer-form-actions > * {
            width: 100%;
        }
    }
</style>

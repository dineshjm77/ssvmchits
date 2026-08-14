<style>
    .business-page-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: var(--section-gap);
    }

    .business-page-heading h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--font-size-heading);
        font-weight: 800;
        letter-spacing: -.02em;
    }

    .business-page-heading p {
        margin: 6px 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 1px);
    }

    .heading-actions {
        display: flex;
        align-items: center;
        gap: 9px;
        flex-wrap: wrap;
    }

    .business-button {
        min-height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 14px;
        color: var(--text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
        text-decoration: none;
        cursor: pointer;
        font-size: var(--font-size-button);
        font-weight: 700;
        transition: transform .18s ease, background .18s ease, border-color .18s ease;
    }

    .business-button:hover {
        color: var(--primary);
        background: var(--page-bg);
        border-color: var(--input-focus);
        transform: translateY(-1px);
    }

    .business-button.primary {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
        box-shadow: 0 8px 18px rgba(23, 105, 246, .18);
    }

    .business-button.success {
        color: #fff;
        background: var(--success);
        border-color: var(--success);
    }

    .business-button.danger {
        color: #fff;
        background: var(--danger);
        border-color: var(--danger);
    }

    .business-button.small {
        min-height: 31px;
        padding: 6px 9px;
        font-size: calc(var(--font-size-button) - 1px);
    }

    .module-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: var(--section-gap);
        padding: 12px 14px;
        border: 1px solid;
        border-radius: var(--button-radius);
        font-size: calc(var(--font-size-base) - 1px);
        font-weight: 600;
    }

    .module-alert.success {
        color: #087a4d;
        background: rgba(18, 183, 106, .10);
        border-color: rgba(18, 183, 106, .28);
    }

    .module-alert.error {
        color: #b42318;
        background: rgba(240, 68, 56, .09);
        border-color: rgba(240, 68, 56, .28);
    }

    .module-alert.warning {
        color: #a15c00;
        background: rgba(247, 144, 9, .10);
        border-color: rgba(247, 144, 9, .28);
    }

    .module-alert button {
        margin-left: auto;
        padding: 2px;
        color: inherit;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .error-list {
        margin: 0;
        padding-left: 18px;
    }

    .error-list li + li {
        margin-top: 4px;
    }

    .business-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: var(--section-gap);
        margin-bottom: var(--section-gap);
    }

    .business-stat-card {
        min-height: calc(112px * var(--density));
        display: flex;
        align-items: center;
        gap: 14px;
        padding: var(--card-padding);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .business-stat-icon {
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        display: grid;
        place-items: center;
        color: #fff;
        border-radius: 50%;
        font-size: 19px;
    }

    .business-stat-icon.blue { background: var(--primary); }
    .business-stat-icon.green { background: var(--success); }
    .business-stat-icon.red { background: var(--danger); }
    .business-stat-icon.orange { background: var(--warning); }
    .business-stat-icon.purple { background: var(--secondary); }

    .business-stat-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .business-stat-copy span {
        color: var(--secondary-text);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .business-stat-copy strong {
        margin-top: 6px;
        color: var(--heading);
        font-size: calc(var(--font-size-heading) + 1px);
        line-height: 1;
        font-weight: 800;
    }

    .business-stat-copy small {
        margin-top: 8px;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 4px);
    }

    .filter-card,
    .business-form-card,
    .business-profile-card,
    .business-detail-card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .filter-card {
        margin-bottom: var(--section-gap);
        padding: var(--card-padding);
    }

    .business-filter-grid {
        display: grid;
        grid-template-columns: 1.5fr .7fr .8fr .8fr auto;
        align-items: end;
        gap: 11px;
    }

    .field-group {
        min-width: 0;
    }

    .field-group label {
        display: block;
        margin-bottom: 6px;
        color: var(--secondary-text);
        font-size: calc(var(--font-size-input) - 2px);
        font-weight: 700;
    }

    .field-group label .required {
        color: var(--danger);
    }

    .field-group input,
    .field-group select,
    .field-group textarea {
        width: 100%;
        min-height: 39px;
        padding: 9px 11px;
        color: var(--input-text);
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
        outline: 0;
        font-size: var(--font-size-input);
    }

    .field-group textarea {
        min-height: 88px;
        resize: vertical;
    }

    .field-group input:focus,
    .field-group select:focus,
    .field-group textarea:focus {
        border-color: var(--input-focus);
        box-shadow: 0 0 0 3px rgba(23, 105, 246, .10);
    }

    .field-help {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: calc(var(--font-size-input) - 3px);
    }

    .input-with-button {
        display: flex;
        gap: 7px;
    }

    .input-with-button input {
        flex: 1;
    }

    .input-addon-button {
        flex: 0 0 auto;
        min-width: 42px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: var(--page-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
        cursor: pointer;
    }

    .table-card {
        overflow: hidden;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .table-card-header {
        min-height: 58px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: calc(var(--card-padding) * .85) var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .table-card-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 1px);
        font-weight: 800;
    }

    .table-card-header span {
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .business-table-wrap {
        overflow-x: auto;
    }

    .business-table {
        width: 100%;
        border-collapse: collapse;
        font-size: var(--font-size-table);
    }

    .business-table th,
    .business-table td {
        padding: calc(12px * var(--density)) 13px;
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
        border-bottom: 1px solid var(--border);
    }

    .business-table th {
        color: var(--secondary-text);
        background: var(--page-bg);
        font-weight: 750;
    }

    .business-table td {
        color: var(--text);
    }

    .business-table tbody tr:hover {
        background: rgba(23, 105, 246, .025);
    }

    .business-name-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .business-list-logo,
    .business-avatar {
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        overflow: hidden;
        color: var(--primary);
        background: rgba(23, 105, 246, .10);
        border: 1px solid rgba(23, 105, 246, .13);
        border-radius: 10px;
        font-size: calc(var(--font-size-base) - 1px);
        font-weight: 800;
    }

    .business-list-logo img,
    .business-avatar img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
    }

    .business-name-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .business-name-copy strong {
        max-width: 240px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        font-size: var(--font-size-table);
    }

    .business-name-copy span {
        margin-top: 3px;
        color: var(--muted);
        font-size: calc(var(--font-size-table) - 2px);
    }

    .contact-stack {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .contact-stack span {
        color: var(--secondary-text);
        font-size: calc(var(--font-size-table) - 1px);
    }

    .count-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 8px;
        color: var(--secondary-text);
        background: var(--page-bg);
        border: 1px solid var(--border);
        border-radius: 999px;
        font-size: calc(var(--font-size-table) - 1px);
        font-weight: 700;
    }

    .action-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .icon-action {
        width: 31px;
        height: 31px;
        display: grid;
        place-items: center;
        color: var(--secondary-text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
        text-decoration: none;
        cursor: pointer;
    }

    .icon-action:hover {
        color: var(--primary);
        border-color: var(--input-focus);
        background: var(--page-bg);
    }

    .icon-action.danger:hover {
        color: var(--danger);
        border-color: var(--danger);
    }

    .empty-table-state {
        padding: 38px 16px;
        color: var(--muted);
        text-align: center;
    }

    .empty-table-state i {
        display: block;
        margin-bottom: 8px;
        color: var(--border);
        font-size: 34px;
    }

    .pagination-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 12px var(--card-padding);
        color: var(--muted);
        background: var(--page-bg);
        border-top: 1px solid var(--border);
        font-size: calc(var(--font-size-table) - 1px);
    }

    .pagination-links {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .pagination-links a,
    .pagination-links span {
        min-width: 31px;
        height: 31px;
        display: grid;
        place-items: center;
        padding: 0 8px;
        color: var(--secondary-text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
        text-decoration: none;
    }

    .pagination-links span.active {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
    }

    .business-form-card {
        overflow: hidden;
    }

    .form-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .form-card-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 2px);
        font-weight: 800;
    }

    .form-card-header p {
        margin: 5px 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .header-symbol {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: rgba(23, 105, 246, .10);
        border-radius: 12px;
        font-size: 19px;
    }

    .business-form-section {
        padding: calc(var(--card-padding) * 1.05) var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .form-section-heading {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 17px;
    }

    .form-section-heading > span {
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: rgba(23, 105, 246, .09);
        border-radius: 9px;
        font-size: 14px;
    }

    .form-section-heading h3 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 1px);
    }

    .form-section-heading p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .form-grid {
        display: grid;
        gap: 15px;
    }

    .form-grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .form-grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .form-grid.four { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .field-group.full { grid-column: 1 / -1; }

    .logo-upload-box {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 14px;
        background: var(--page-bg);
        border: 1px dashed var(--input-border);
        border-radius: var(--card-radius);
    }

    .logo-preview {
        flex: 0 0 88px;
        width: 88px;
        height: 88px;
        display: grid;
        place-items: center;
        overflow: hidden;
        color: var(--primary);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 14px;
        font-size: 22px;
        font-weight: 800;
    }

    .logo-preview img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .logo-upload-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .logo-upload-copy strong {
        color: var(--heading);
        font-size: var(--font-size-base);
    }

    .logo-upload-copy span {
        margin-top: 4px;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .file-picker {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-top: 10px;
        padding: 8px 11px;
        color: var(--primary);
        background: rgba(23, 105, 246, .08);
        border: 1px solid rgba(23, 105, 246, .16);
        border-radius: var(--button-radius);
        cursor: pointer;
        font-size: var(--font-size-button);
        font-weight: 700;
    }

    .file-picker input {
        display: none;
    }

    .checkbox-line,
    .admin-toggle-row {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--secondary-text);
        cursor: pointer;
        font-size: calc(var(--font-size-base) - 1px);
    }

    .checkbox-line input,
    .admin-toggle-row input {
        width: auto;
        min-height: 0;
        margin: 0;
        accent-color: var(--primary);
    }

    .admin-toggle-card {
        padding: 14px;
        background: var(--page-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
    }

    .admin-toggle-row {
        align-items: flex-start;
    }

    .admin-toggle-row > span {
        display: flex;
        flex-direction: column;
    }

    .admin-toggle-row strong {
        color: var(--heading);
        font-size: var(--font-size-base);
    }

    .admin-toggle-row small {
        margin-top: 4px;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .admin-fields {
        display: none;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid var(--border);
    }

    .admin-fields.show {
        display: block;
    }

    .form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: calc(var(--card-padding) * .8) var(--card-padding);
        background: var(--page-bg);
    }

    .business-view-header {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 18px;
        margin-bottom: var(--section-gap);
        padding: var(--card-padding);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .business-identity {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .business-avatar.large {
        flex-basis: 72px;
        width: 72px;
        height: 72px;
        border-radius: 17px;
        font-size: 20px;
    }

    .business-identity-copy h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--font-size-heading);
        font-weight: 800;
    }

    .identity-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 7px;
    }

    .identity-meta > span:not(.badge-soft) {
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .business-view-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1.05fr .95fr;
        gap: var(--section-gap);
        margin-bottom: var(--section-gap);
    }

    .business-detail-card {
        overflow: hidden;
    }

    .detail-card-header {
        min-height: 55px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: calc(var(--card-padding) * .8) var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .detail-card-header h2 {
        margin: 0;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 1px);
        font-weight: 800;
    }

    .detail-card-body {
        padding: var(--card-padding);
    }

    .information-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px 20px;
    }

    .information-item {
        min-width: 0;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .information-item > i {
        flex: 0 0 31px;
        width: 31px;
        height: 31px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: rgba(23, 105, 246, .08);
        border-radius: 8px;
    }

    .information-item > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .information-item span {
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .information-item strong {
        margin-top: 3px;
        overflow-wrap: anywhere;
        color: var(--text);
        font-size: calc(var(--font-size-base) - 1px);
        font-weight: 650;
    }

    .subscription-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .subscription-box {
        padding: 12px;
        background: var(--page-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
    }

    .subscription-box span {
        display: block;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .subscription-box strong {
        display: block;
        margin-top: 5px;
        color: var(--heading);
        font-size: var(--font-size-base);
    }

    .progress-wrap {
        margin-top: 17px;
    }

    .progress-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 7px;
        color: var(--secondary-text);
        font-size: calc(var(--font-size-base) - 2px);
    }

    .progress-bar {
        height: 8px;
        overflow: hidden;
        background: var(--page-bg);
        border-radius: 999px;
    }

    .progress-bar span {
        display: block;
        height: 100%;
        background: var(--primary);
        border-radius: inherit;
    }

    .limits-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-top: 16px;
    }

    .limit-box {
        padding: 11px;
        text-align: center;
        background: var(--page-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
    }

    .limit-box strong {
        display: block;
        color: var(--heading);
        font-size: calc(var(--font-size-base) + 2px);
    }

    .limit-box span {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: calc(var(--font-size-base) - 3px);
    }

    .compact-list {
        display: flex;
        flex-direction: column;
    }

    .compact-list-row {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 52px;
        padding: 9px var(--card-padding);
        border-bottom: 1px solid var(--border);
    }

    .compact-list-row:last-child {
        border-bottom: 0;
    }

    .compact-list-icon {
        flex: 0 0 33px;
        width: 33px;
        height: 33px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: rgba(23, 105, 246, .08);
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
    }

    .compact-list-copy {
        min-width: 0;
        display: flex;
        flex: 1;
        flex-direction: column;
    }

    .compact-list-copy strong {
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: calc(var(--font-size-base) - 1px);
    }

    .compact-list-copy span {
        margin-top: 3px;
        overflow: hidden;
        color: var(--muted);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: calc(var(--font-size-base) - 3px);
    }

    .compact-list-status {
        flex: 0 0 auto;
    }

    @media (max-width: 1200px) {
        .business-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .business-filter-grid .filter-actions {
            grid-column: 1 / -1;
        }

        .form-grid.four {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 980px) {
        .business-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .detail-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .business-page-heading,
        .business-view-header {
            grid-template-columns: 1fr;
            flex-direction: column;
        }

        .business-view-header {
            display: flex;
        }

        .business-view-actions {
            justify-content: flex-start;
        }

        .form-grid.two,
        .form-grid.three,
        .form-grid.four,
        .information-list,
        .subscription-summary,
        .limits-grid {
            grid-template-columns: 1fr;
        }

        .logo-upload-box {
            align-items: flex-start;
            flex-direction: column;
        }

        .pagination-row {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (max-width: 560px) {
        .business-stat-grid,
        .business-filter-grid {
            grid-template-columns: 1fr;
        }

        .heading-actions,
        .form-actions {
            width: 100%;
            flex-direction: column;
        }

        .heading-actions .business-button,
        .form-actions .business-button {
            width: 100%;
        }

        .business-identity {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>


<style>
    .lifetime-note {
        display: none;
        align-items: flex-start;
        gap: 11px;
        margin-top: 14px;
        padding: 12px 14px;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
        border: 1px solid color-mix(in srgb, var(--primary) 22%, var(--border));
        border-radius: var(--button-radius);
    }

    .lifetime-note.show {
        display: flex;
    }

    .lifetime-note > i {
        margin-top: 1px;
        font-size: calc(var(--font-size-base) + 5px);
    }

    .lifetime-note > div {
        display: flex;
        flex-direction: column;
    }

    .lifetime-note strong {
        color: var(--heading-color);
        font-size: var(--font-size-base);
    }

    .lifetime-note span {
        margin-top: 4px;
        color: var(--secondary-text);
        font-size: calc(var(--font-size-base) - 2px);
        line-height: 1.5;
    }

    .field-group.is-disabled {
        opacity: .58;
    }

    .field-group.is-disabled input {
        cursor: not-allowed;
        background: var(--page-bg);
    }

    .lifetime-text {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: var(--primary);
        font-weight: 700;
        white-space: nowrap;
    }
</style>

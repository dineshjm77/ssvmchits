<style>
    .settings-page-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 20px;
    }

    .settings-page-head h1 {
        margin: 0;
        color: var(--heading);
        font-size: var(--page-heading-size, 24px);
        font-weight: 800;
        letter-spacing: -.025em;
    }

    .settings-page-head p {
        margin: 6px 0 0;
        color: var(--secondary);
        font-size: var(--paragraph-size, 11px);
        line-height: 1.6;
    }

    .settings-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .settings-btn {
        min-height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 8px 13px;
        color: var(--text);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--button-radius);
        text-decoration: none;
        cursor: pointer;
        font-size: var(--button-text-size, 10px);
        font-weight: 750;
    }

    .settings-btn.primary {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
        box-shadow: 0 7px 14px color-mix(in srgb, var(--primary) 20%, transparent);
    }

    .settings-btn.danger {
        color: #fff;
        background: var(--danger);
        border-color: var(--danger);
    }

    .settings-btn:hover {
        filter: brightness(.97);
    }

    .settings-alert {
        display: flex;
        align-items: center;
        gap: 9px;
        margin-bottom: 17px;
        padding: 11px 13px;
        border: 1px solid;
        border-radius: 10px;
        font-size: var(--paragraph-size, 11px);
        font-weight: 650;
    }

    .settings-alert.success {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 8%, var(--card-bg));
        border-color: color-mix(in srgb, var(--success) 25%, var(--border));
    }

    .settings-alert.error {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 7%, var(--card-bg));
        border-color: color-mix(in srgb, var(--danger) 24%, var(--border));
    }

    .settings-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }

    .settings-module-card {
        min-height: 195px;
        display: flex;
        flex-direction: column;
        padding: 18px;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .settings-module-icon {
        width: 44px;
        height: 44px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 11px;
        font-size: 18px;
    }

    .settings-module-card h2 {
        margin: 16px 0 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .settings-module-card p {
        margin: 7px 0 0;
        color: var(--secondary);
        line-height: 1.6;
        font-size: 8px;
    }

    .settings-module-card footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: auto;
        padding-top: 16px;
    }

    .settings-module-card footer strong {
        color: var(--heading);
        font-size: 16px;
    }

    .settings-module-card footer a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: var(--primary);
        text-decoration: none;
        font-size: var(--button-text-size, 10px);
        font-weight: 750;
    }

    .settings-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(300px, .75fr);
        align-items: start;
        gap: 17px;
    }

    .settings-card {
        overflow: hidden;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
    }

    .settings-card-head {
        min-height: 63px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 14px 17px;
        border-bottom: 1px solid var(--border);
    }

    .settings-card-head h2 {
        margin: 0;
        color: var(--heading);
        font-size: var(--section-heading-size, 14px);
        font-weight: 800;
    }

    .settings-card-head p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 8px;
    }

    .settings-form-section {
        padding: 18px;
        border-bottom: 1px solid var(--border);
    }

    .settings-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .settings-form-grid.three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .settings-field.full {
        grid-column: 1 / -1;
    }

    .settings-field label {
        display: block;
        margin-bottom: 7px;
        color: var(--secondary);
        font-size: var(--label-size, 10px);
        font-weight: 700;
    }

    .settings-field label b {
        color: var(--danger);
    }

    .settings-field input,
    .settings-field select,
    .settings-field textarea {
        width: 100%;
        min-height: 38px;
        padding: 8px 10px;
        color: var(--input-text);
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
        outline: 0;
        font-size: var(--label-size, 10px);
    }

    .settings-field textarea {
        min-height: 80px;
        resize: vertical;
    }

    .settings-field input:focus,
    .settings-field select:focus,
    .settings-field textarea:focus {
        border-color: var(--input-focus);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
    }

    .settings-field small {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        line-height: 1.5;
        font-size: 7px;
    }

    .settings-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 13px 17px;
        background: color-mix(in srgb, var(--page-bg) 65%, var(--card-bg));
    }

    .settings-table-wrap {
        overflow-x: auto;
    }

    .settings-table {
        width: 100%;
        border-collapse: collapse;
    }

    .settings-table th,
    .settings-table td {
        padding: 11px 12px;
        color: var(--secondary);
        text-align: left;
        vertical-align: middle;
        white-space: nowrap;
        border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
        font-size: var(--table-text-size, 10px);
    }

    .settings-table th {
        background: color-mix(in srgb, var(--page-bg) 65%, var(--card-bg));
        font-weight: 750;
    }

    .settings-name-cell {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .settings-name-icon {
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        border-radius: 9px;
        font-size: 13px;
    }

    .settings-name-cell > div {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .settings-name-cell strong {
        max-width: 220px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 9px;
    }

    .settings-name-cell span {
        margin-top: 3px;
        color: var(--muted);
        font-size: 7px;
    }

    .settings-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: 7px;
        font-weight: 750;
    }

    .settings-badge.active {
        color: var(--success);
        background: color-mix(in srgb, var(--success) 10%, var(--card-bg));
    }

    .settings-badge.inactive {
        color: var(--danger);
        background: color-mix(in srgb, var(--danger) 9%, var(--card-bg));
    }

    .settings-badge.info {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
    }

    .settings-row-actions {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .settings-icon-btn {
        width: 29px;
        height: 29px;
        display: inline-grid;
        place-items: center;
        color: var(--secondary);
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 7px;
        text-decoration: none;
        cursor: pointer;
        font-size: 10px;
    }

    .settings-icon-btn:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 5%, var(--card-bg));
    }

    .settings-empty {
        padding: 35px 16px;
        color: var(--muted);
        text-align: center;
    }

    .settings-empty i {
        display: block;
        margin-bottom: 8px;
        font-size: 28px;
    }

    .settings-empty strong {
        display: block;
        color: var(--secondary);
        font-size: 10px;
    }

    .settings-empty span {
        display: block;
        margin-top: 5px;
        font-size: 8px;
    }

    .settings-info-box {
        margin: 17px;
        padding: 13px;
        color: var(--secondary);
        background: color-mix(in srgb, var(--primary) 6%, var(--card-bg));
        border: 1px solid color-mix(in srgb, var(--primary) 18%, var(--border));
        border-radius: 10px;
        line-height: 1.55;
        font-size: 8px;
    }

    .settings-info-box strong {
        display: block;
        margin-bottom: 5px;
        color: var(--heading);
        font-size: 9px;
    }

    .settings-checkbox-row {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 38px;
        padding: 8px 10px;
        color: var(--secondary);
        background: color-mix(in srgb, var(--page-bg) 55%, var(--card-bg));
        border: 1px solid var(--border);
        border-radius: var(--input-radius);
        font-size: 8px;
        font-weight: 650;
    }

    .settings-checkbox-row input {
        width: auto;
        min-height: 0;
        margin: 0;
    }

    .permission-module {
        overflow: hidden;
        margin-bottom: 13px;
        border: 1px solid var(--border);
        border-radius: 10px;
    }

    .permission-module-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 13px;
        background: color-mix(in srgb, var(--page-bg) 65%, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .permission-module-head strong {
        color: var(--heading);
        font-size: 9px;
    }

    .permission-module-head label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--primary);
        cursor: pointer;
        font-size: 7px;
        font-weight: 700;
    }

    .permission-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1px;
        background: var(--border);
    }

    .permission-item {
        min-height: 54px;
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 10px 12px;
        color: var(--secondary);
        background: var(--card-bg);
        cursor: pointer;
    }

    .permission-item input {
        width: auto;
        margin: 0;
    }

    .permission-item > span {
        display: flex;
        flex-direction: column;
    }

    .permission-item strong {
        color: var(--heading);
        font-size: 8px;
    }

    .permission-item small {
        margin-top: 3px;
        color: var(--muted);
        font-size: 7px;
    }

    @media (max-width: 1100px) {
        .settings-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .settings-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 700px) {
        .settings-page-head {
            flex-direction: column;
        }

        .settings-actions {
            width: 100%;
        }

        .settings-actions > * {
            flex: 1;
        }

        .settings-grid,
        .settings-form-grid,
        .settings-form-grid.three,
        .permission-list {
            grid-template-columns: 1fr;
        }

        .settings-form-actions {
            flex-direction: column-reverse;
        }

        .settings-form-actions > * {
            width: 100%;
        }
    }
</style>


<style>
    /*
    |--------------------------------------------------------------------------
    | Readable dynamic typography
    |--------------------------------------------------------------------------
    | These rules intentionally come last. All sizes come from the saved
    | Business Theme and therefore apply to every page under admin/settings/.
    */

    .settings-page-head h1 {
        font-size: var(--page-heading-size, 24px);
        line-height: 1.25;
    }

    .settings-page-head p,
    .settings-card-head p,
    .settings-module-card p,
    .settings-info-box,
    .settings-empty span {
        font-size: var(--paragraph-size, 11px);
        line-height: 1.65;
    }

    .settings-card-head h2,
    .settings-module-card h2 {
        font-size: var(--section-heading-size, 14px);
        line-height: 1.35;
    }

    .settings-btn,
    .settings-module-card footer a {
        min-height: 40px;
        padding: 9px 15px;
        font-size: var(--button-text-size, 10px);
    }

    .settings-alert {
        padding: 13px 15px;
        font-size: var(--paragraph-size, 11px);
        line-height: 1.5;
    }

    .settings-field label,
    .settings-checkbox-row {
        font-size: var(--label-size, 10px);
    }

    .settings-field input,
    .settings-field select,
    .settings-field textarea {
        min-height: 42px;
        padding: 10px 12px;
        font-size: max(var(--label-size, 10px), 10px);
    }

    .settings-field small,
    .settings-name-cell span,
    .settings-badge {
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
    }

    .settings-table th,
    .settings-table td {
        padding: 13px 14px;
        font-size: var(--table-text-size, 10px);
        line-height: 1.45;
    }

    .settings-name-cell strong {
        font-size: max(var(--table-text-size, 10px), 10px);
    }

    /*
    |--------------------------------------------------------------------------
    | Role permission matrix
    |--------------------------------------------------------------------------
    */

    .permission-module {
        margin-bottom: 16px;
        border-radius: var(--card-radius);
    }

    .permission-module-head {
        min-height: 50px;
        padding: 13px 16px;
        background: var(--content-card-header-bg, var(--card-bg));
    }

    .permission-module-head strong {
        font-size: var(--section-heading-size, 14px);
        line-height: 1.3;
    }

    .permission-module-head label {
        gap: 8px;
        font-size: var(--label-size, 10px);
    }

    .permission-module-head input,
    .permission-item input {
        width: 17px;
        height: 17px;
        accent-color: var(--primary);
        cursor: pointer;
    }

    .permission-list {
        background: var(--border);
    }

    .permission-item {
        min-height: 70px;
        gap: 12px;
        padding: 14px 16px;
        background: var(--content-card-body-bg, var(--card-bg));
    }

    .permission-item:hover {
        background: color-mix(in srgb, var(--primary) 5%, var(--content-card-body-bg, var(--card-bg)));
    }

    .permission-item > span {
        min-width: 0;
        gap: 5px;
    }

    .permission-item strong {
        color: var(--heading);
        font-size: var(--label-size, 10px);
        line-height: 1.4;
    }

    .permission-item small {
        margin-top: 0;
        color: var(--muted);
        font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        line-height: 1.4;
    }

    @media (max-width: 700px) {
        .permission-item {
            min-height: 64px;
        }
    }
</style>

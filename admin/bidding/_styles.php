<style>
    .bidding-page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:var(--section-gap,14px);margin-bottom:var(--section-gap,14px)}
    .bidding-page-heading h1{margin:0;color:var(--heading);font-size:var(--page-heading-size,23px);font-weight:800;letter-spacing:-.03em;line-height:1.2}
    .bidding-page-heading p{margin:6px 0 0;color:var(--secondary);font-size:var(--paragraph-size,11px);line-height:1.55}
    .bidding-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .bidding-btn{min-height:39px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 13px;color:var(--text);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius,9px);text-decoration:none;cursor:pointer;font-size:var(--button-text-size,10px);font-weight:750;line-height:1;transition:.18s ease}
    .bidding-btn:hover{color:var(--primary);background:color-mix(in srgb,var(--primary) 5%,var(--card-bg));border-color:color-mix(in srgb,var(--primary) 32%,var(--border));transform:translateY(-1px)}
    .bidding-btn.primary{color:#fff;background:linear-gradient(135deg,var(--primary),#7047f6);border-color:var(--primary);box-shadow:0 8px 18px color-mix(in srgb,var(--primary) 20%,transparent)}
    .bidding-btn.success{color:#fff;background:linear-gradient(135deg,var(--success),#0ca663);border-color:var(--success)}
    .bidding-btn.warning{color:#fff;background:linear-gradient(135deg,var(--warning),#ff7900);border-color:var(--warning)}
    .bidding-btn.danger{color:#fff;background:linear-gradient(135deg,var(--danger),#d92d20);border-color:var(--danger)}
    .bidding-btn.compact{min-height:32px;padding:6px 9px;border-radius:7px}
    .bidding-btn:disabled{opacity:.55;cursor:not-allowed;transform:none!important;box-shadow:none!important}
    .bidding-alert{display:flex;align-items:flex-start;gap:10px;margin-bottom:var(--section-gap,14px);padding:12px 14px;border:1px solid;border-radius:10px;font-size:var(--paragraph-size,11px);line-height:1.5;font-weight:650}
    .bidding-alert.success{color:#067647;background:#ecfdf3;border-color:#abefc6}
    .bidding-alert.error{color:#b42318;background:#fef3f2;border-color:#fecdca}

    .bidding-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:var(--summary-card-gap,12px);margin-bottom:var(--section-gap,14px)}
    .bidding-stat-card{min-width:0;min-height:100px;display:flex;align-items:center;gap:12px;padding:15px;background:var(--summary-card-bg,var(--card-bg));border:1px solid var(--summary-card-border,var(--border));border-radius:var(--summary-card-radius,14px);box-shadow:var(--card-shadow)}
    .bidding-stat-icon{flex:0 0 44px;width:44px;height:44px;display:grid;place-items:center;color:#fff;border-radius:50%;font-size:18px;box-shadow:0 8px 18px rgba(54,35,156,.14)}
    .bidding-stat-icon.blue{background:linear-gradient(135deg,#2f7cf7,#1769f6)}
    .bidding-stat-icon.green{background:linear-gradient(135deg,#17c778,#0ca660)}
    .bidding-stat-icon.orange{background:linear-gradient(135deg,#ffad28,#ff7900)}
    .bidding-stat-icon.purple{background:linear-gradient(135deg,#8665ff,#5b2df4)}
    .bidding-stat-card>div{min-width:0;display:flex;flex-direction:column}
    .bidding-stat-card small{color:var(--summary-label-color,var(--secondary));font-size:var(--summary-label-size,10px);font-weight:650;white-space:nowrap}
    .bidding-stat-card strong{margin-top:7px;overflow:hidden;color:var(--summary-value-color,var(--heading));font-size:var(--summary-value-size,20px);line-height:1.08;text-overflow:ellipsis;white-space:nowrap;font-weight:800}
    .bidding-stat-card em{margin-top:6px;color:var(--muted);font-size:var(--summary-subtext-size,8px);font-style:normal;font-weight:650}

    .bidding-card{overflow:visible;background:var(--content-card-bg,var(--card-bg));border:1px solid var(--border);border-radius:var(--card-radius,14px);box-shadow:var(--card-shadow)}
    .bidding-card+.bidding-card{margin-top:var(--section-gap,14px)}
    .bidding-card-header{min-height:60px;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:var(--content-card-header-padding-y,13px) var(--content-card-header-padding-x,15px);background:var(--content-card-header-bg,var(--card-bg));border-bottom:1px solid var(--border);border-radius:var(--card-radius,14px) var(--card-radius,14px) 0 0}
    .bidding-card-header h2{margin:0;color:var(--heading);font-size:var(--section-heading-size,14px);font-weight:800}
    .bidding-card-header p{margin:5px 0 0;color:var(--muted);font-size:var(--paragraph-size,11px)}
    .bidding-card-body{padding:var(--content-card-body-padding-y,15px) var(--content-card-body-padding-x,15px)}
    .bidding-card-body.flush{padding:0}

    .bidding-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
    .bidding-form-grid.two{grid-template-columns:repeat(2,minmax(0,1fr))}
    .bidding-field{min-width:0}
    .bidding-field.full{grid-column:1/-1}
    .bidding-field label{display:block;margin-bottom:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:700}
    .bidding-field label span{color:var(--danger)}
    .bidding-field input,.bidding-field select,.bidding-field textarea{width:100%;min-height:42px;padding:10px 12px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius,9px);outline:0;font-size:var(--label-size,10px);font-family:inherit;transition:border-color .18s ease,box-shadow .18s ease}
    .bidding-field textarea{min-height:86px;resize:vertical}
    .bidding-field input:focus,.bidding-field select:focus,.bidding-field textarea:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 11%,transparent)}
    .bidding-field input[readonly]{color:var(--secondary);background:color-mix(in srgb,var(--page-bg) 60%,var(--input-bg))}

    .bidding-combo{position:relative;z-index:20}
    .bidding-combo.open{z-index:90}
    .bidding-combo-control{position:relative}
    .bidding-combo-control>i:first-child{position:absolute;left:12px;top:50%;z-index:2;transform:translateY(-50%);color:var(--muted);font-size:14px;pointer-events:none}
    .bidding-combo-control input{padding-left:37px!important;padding-right:42px!important;cursor:text}
    .bidding-combo-toggle{position:absolute;right:3px;top:3px;width:36px;height:36px;display:grid;place-items:center;color:var(--secondary);background:transparent;border:0;border-radius:7px;cursor:pointer}
    .bidding-combo.open .bidding-combo-toggle i{transform:rotate(180deg)}
    .bidding-combo-panel{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:120;max-height:315px;overflow:auto;padding:6px;background:var(--card-bg);border:1px solid color-mix(in srgb,var(--primary) 25%,var(--border));border-radius:11px;box-shadow:0 16px 38px rgba(30,22,80,.18)}
    .bidding-combo-option{width:100%;display:flex;align-items:center;gap:10px;padding:10px;border:0;border-radius:9px;color:var(--text);background:transparent;text-align:left;cursor:pointer;font-family:inherit}
    .bidding-combo-option:hover,.bidding-combo-option.keyboard-active{background:color-mix(in srgb,var(--primary) 7%,var(--card-bg))}
    .bidding-combo-option.selected{background:color-mix(in srgb,var(--primary) 10%,var(--card-bg));box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--primary) 25%,transparent)}
    .bidding-combo-option[disabled],.bidding-combo-option[aria-disabled=true]{opacity:.55;cursor:not-allowed}
    .bidding-combo-avatar{flex:0 0 39px;width:39px;height:39px;display:grid;place-items:center;color:var(--primary);background:color-mix(in srgb,var(--primary) 10%,var(--card-bg));border-radius:10px;font-size:13px;font-weight:800}
    .bidding-combo-option>span:nth-child(2){min-width:0;flex:1;display:flex;flex-direction:column}
    .bidding-combo-option strong{overflow:hidden;color:var(--heading);font-size:var(--label-size,10px);text-overflow:ellipsis;white-space:nowrap;font-weight:750}
    .bidding-combo-option small{margin-top:4px;overflow:hidden;color:var(--muted);font-size:max(calc(var(--label-size,10px) - 1px),9px);text-overflow:ellipsis;white-space:nowrap}
    .bidding-combo-meta{flex:0 0 auto;color:var(--secondary);font-size:max(calc(var(--label-size,10px) - 1px),9px);font-weight:700;text-align:right;white-space:nowrap}
    .bidding-combo-empty{padding:24px 14px;color:var(--muted);text-align:center;font-size:var(--paragraph-size,11px);font-weight:650}

    .bidding-selection-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:13px}
    .bidding-selection-box,.bidding-detail-box,.bidding-entry-box{min-width:0;padding:11px 12px;background:color-mix(in srgb,var(--page-bg) 56%,var(--card-bg));border:1px solid var(--border);border-radius:10px}
    .bidding-selection-box span,.bidding-detail-box span,.bidding-entry-box span{display:block;color:var(--muted);font-size:9px;font-weight:700}
    .bidding-selection-box strong,.bidding-detail-box strong,.bidding-entry-box strong{display:block;margin-top:5px;overflow:hidden;color:var(--heading);font-size:12px;text-overflow:ellipsis;white-space:nowrap;font-weight:800}
    .bidding-entry-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
    .bidding-detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}

    .bidding-schedule-strip{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin-bottom:14px}
    .bidding-schedule-chip{min-width:0;padding:10px 11px;color:var(--secondary);background:color-mix(in srgb,var(--page-bg) 55%,var(--card-bg));border:1px solid var(--border);border-radius:9px}
    .bidding-schedule-chip small{display:block;color:var(--muted);font-size:9px;font-weight:700}
    .bidding-schedule-chip strong{display:block;margin-top:4px;overflow:hidden;color:var(--heading);font-size:12px;text-overflow:ellipsis;white-space:nowrap;font-weight:800}
    .bidding-schedule-chip.highlight{color:#fff;background:linear-gradient(135deg,var(--primary),#7447f6);border-color:transparent}
    .bidding-schedule-chip.highlight small,.bidding-schedule-chip.highlight strong{color:#fff}

    .bidding-entry-table-wrap{overflow-x:auto;border:1px solid var(--border);border-radius:11px}
    .bidding-entry-table{width:100%;min-width:920px;border-collapse:collapse;background:var(--card-bg)}
    .bidding-entry-table th,.bidding-entry-table td{padding:10px 11px;text-align:left;vertical-align:middle;white-space:nowrap;border-right:1px solid var(--border);border-bottom:1px solid var(--border);font-size:var(--table-text-size,10px)}
    .bidding-entry-table th:last-child,.bidding-entry-table td:last-child{border-right:0}
    .bidding-entry-table tr:last-child td{border-bottom:0}
    .bidding-entry-table th{color:var(--secondary);background:color-mix(in srgb,var(--page-bg) 60%,var(--card-bg));font-weight:750}
    .bidding-entry-table th.highlight{color:#087a43;background:#ecfdf3}
    .bidding-entry-table input{width:100%;min-width:120px;height:38px;padding:8px 10px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:8px;outline:0;font-size:var(--table-text-size,10px);font-family:inherit}
    .bidding-entry-table input:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 10%,transparent)}
    .bidding-entry-table input[readonly]{color:var(--secondary);background:color-mix(in srgb,var(--page-bg) 62%,var(--card-bg))}

    .bidding-checkbox-row{display:flex;align-items:center;justify-content:center;gap:18px;flex-wrap:wrap;margin-top:15px}
    .bidding-checkbox-row label{display:inline-flex;align-items:center;gap:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:700;cursor:pointer}
    .bidding-checkbox-row input[type=checkbox]{width:16px;height:16px;margin:0;accent-color:var(--primary)}
    .bidding-note{display:flex;align-items:flex-start;gap:9px;margin-top:14px;padding:10px 12px;color:#4f46e5;background:#f5f3ff;border:1px solid #ddd6fe;border-radius:9px;font-size:var(--paragraph-size,11px);line-height:1.5}
    .bidding-loading{display:none;margin-top:13px;padding:12px;color:var(--secondary);text-align:center;background:var(--page-bg);border-radius:9px;font-size:var(--paragraph-size,11px);font-weight:700}
    .bidding-spinner{width:16px;height:16px;display:inline-block;margin-right:7px;vertical-align:-3px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:bidding-spin .65s linear infinite}
    @keyframes bidding-spin{to{transform:rotate(360deg)}}

    .bidding-badge{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:750;white-space:nowrap}
    .bidding-badge.dynamic{color:#5b2df4;background:#f0ebff}
    .bidding-badge.fixed{color:#9a5a00;background:#fff2d8}
    .bidding-badge.completed{color:#087a43;background:#e5f8ee}
    .bidding-badge.pending{color:#9a5a00;background:#fff2d8}
    .bidding-badge.cancelled{color:#b42318;background:#fee9e7}

    .bidding-table-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;background:var(--card-bg);border-bottom:1px solid var(--border)}
    .bidding-table-length{display:flex;align-items:center;gap:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:650}
    .bidding-table-length select{min-height:36px;padding:7px 28px 7px 9px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:8px;font-size:var(--label-size,10px)}
    .bidding-table-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .bidding-table-search{position:relative;min-width:235px}
    .bidding-table-search i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none}
    .bidding-table-search input{width:100%;min-height:36px;padding:8px 10px 8px 33px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:8px;outline:0;font-size:var(--label-size,10px)}
    .bidding-table-search input:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 10%,transparent)}
    .bidding-table-wrap{overflow-x:auto}
    .bidding-table{width:100%;min-width:900px;border-collapse:collapse}
    .bidding-table th,.bidding-table td{padding:11px 12px;color:var(--secondary);text-align:left;vertical-align:middle;white-space:nowrap;border-bottom:1px solid color-mix(in srgb,var(--border) 78%,transparent);font-size:var(--table-text-size,10px)}
    .bidding-table th{color:var(--secondary);background:color-mix(in srgb,var(--page-bg) 58%,var(--card-bg));font-weight:750}
    .bidding-table tbody tr:hover td{background:color-mix(in srgb,var(--primary) 3%,var(--card-bg))}
    .bidding-table td strong{color:var(--heading);font-weight:750}
    .bidding-table td small{display:block;margin-top:4px;color:var(--muted);font-size:max(calc(var(--table-text-size,10px) - 1px),8px)}
    .bidding-customer-cell{display:flex;align-items:center;gap:9px}
    .bidding-customer-cell>span{flex:0 0 36px;width:36px;height:36px;display:grid;place-items:center;color:var(--primary);background:color-mix(in srgb,var(--primary) 9%,var(--card-bg));border-radius:9px;font-size:11px;font-weight:800}
    .bidding-customer-cell>div{min-width:0;display:flex;flex-direction:column}
    .bidding-table-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:11px 14px;color:var(--muted);background:var(--card-bg);border-top:1px solid var(--border);font-size:var(--label-size,10px);font-weight:650}
    .bidding-pagination{display:flex;align-items:center;gap:4px}
    .bidding-pagination button{min-width:31px;height:31px;display:grid;place-items:center;padding:0 8px;color:var(--secondary);background:var(--card-bg);border:1px solid var(--border);border-radius:7px;cursor:pointer;font-size:10px;font-weight:700}
    .bidding-pagination button:hover:not(:disabled),.bidding-pagination button.active{color:#fff;background:var(--primary);border-color:var(--primary)}
    .bidding-pagination button:disabled{opacity:.45;cursor:not-allowed}
    .bidding-pagination span{padding:0 4px;color:var(--muted)}

    .bidding-empty{padding:34px 18px;color:var(--muted);text-align:center}
    .bidding-empty.compact{padding:22px 14px}
    .bidding-empty i{display:block;margin-bottom:9px;font-size:27px}
    .bidding-empty strong{display:block;color:var(--secondary);font-size:var(--section-heading-size,14px)}
    .bidding-empty span{display:block;margin-top:5px;font-size:var(--paragraph-size,11px)}

    .bidding-split-grid{display:grid;grid-template-columns:minmax(0,1.12fr) minmax(300px,.65fr);gap:var(--section-gap,14px)}
    .bidding-side-list{display:flex;flex-direction:column;gap:9px}
    .bidding-side-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 11px;background:color-mix(in srgb,var(--page-bg) 55%,var(--card-bg));border:1px solid var(--border);border-radius:9px}
    .bidding-side-item span{color:var(--muted);font-size:9px;font-weight:700}
    .bidding-side-item strong{color:var(--heading);font-size:11px;font-weight:800;text-align:right}

    @media(max-width:1200px){
        .bidding-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .bidding-detail-grid,.bidding-selection-summary,.bidding-entry-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
        .bidding-schedule-strip{grid-template-columns:repeat(3,minmax(0,1fr))}
        .bidding-split-grid{grid-template-columns:1fr}
    }
    @media(max-width:780px){
        .bidding-page-heading,.bidding-card-header{align-items:flex-start;flex-direction:column}
        .bidding-actions,.bidding-actions .bidding-btn{width:100%}
        .bidding-actions .bidding-btn{flex:1}
        .bidding-form-grid,.bidding-form-grid.two,.bidding-stat-grid,.bidding-detail-grid,.bidding-selection-summary,.bidding-entry-summary,.bidding-schedule-strip{grid-template-columns:1fr}
        .bidding-table-toolbar,.bidding-table-footer{align-items:stretch;flex-direction:column}
        .bidding-table-actions,.bidding-table-search{width:100%}
        .bidding-table-actions .bidding-btn{flex:1}
        .bidding-checkbox-row{justify-content:flex-start}
    }
</style>

<style id="bidding-customer-schedule-fix">
.bidding-combo-panel[hidden]{display:none!important}
.bidding-combo.open .bidding-combo-panel{display:block!important}
.bidding-combo-panel{min-width:100%;max-height:280px}
.bidding-combo-option{min-height:58px}
.bidding-entry-table.fixed-mode{min-width:760px}
.bidding-entry-table.fixed-mode th,.bidding-entry-table.fixed-mode td{text-align:left}
</style>

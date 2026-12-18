<style>
.history-page { gap:18px !important; padding-bottom:0 !important; }
#history-table-workspace { padding:0; border:1px solid #dbe3ec !important; border-radius:9px !important; background:#fff !important; box-shadow:none; overflow:hidden; }
#history-table-workspace [hidden] { display:none !important; }
#history-table-workspace .history-workspace { display:flex; flex-direction:column; height:calc(100dvh - 220px); min-height:400px; border:0; border-radius:0; background:#fff; box-shadow:none; }
#history-table-workspace button:focus-visible, .history-heading button:focus-visible { outline:2px solid #007c9c; outline-offset:2px; }
#history-table-workspace .history-split { position:relative; display:flex; min-height:0; flex:1; }
.history-heading, .history-heading-actions, #history-table-workspace .history-tool-bar { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
.history-heading { justify-content:space-between; }
#desktop-main-content .history-heading h1 { margin:0; font-size:26px; line-height:36px; font-weight:600; color:#1c3047; letter-spacing:-.025em; }
.history-heading-actions button, #history-table-workspace .history-tool-control {
    display:inline-flex; align-items:center; justify-content:center; gap:8px; border:1px solid #cedae4; border-radius:6px;
    min-height:38px; padding:7px 13px; background:white; color:#26445e; font-size:13px; font-weight:500; cursor:pointer;
}
.history-heading-actions svg, #history-table-workspace .history-tool-bar svg { width:16px; height:16px; flex:none; }
.history-heading-actions button:hover, #history-table-workspace .history-tool-control:hover,
#history-table-workspace .history-tool-control[aria-expanded=true] { color:#006788; background:#edf9fc; border-color:#9ecedc; }
.history-heading-actions [data-history-export=pdf] { color:white; background:#007c9c; border-color:#007c9c; }
.history-heading-actions [data-history-export=pdf]:hover { color:white; background:#00637e; border-color:#00637e; }
#history-table-workspace .history-tool-bar { padding:12px 16px; border-bottom:1px solid #dce5ed; }
#history-table-workspace .history-tool-bar .history-table-search-wrap { flex:0 1 340px; min-width:0; }
#history-table-workspace .history-table-search-wrap > svg { position:absolute; top:50%; left:12px; transform:translateY(-50%); color:#637990; pointer-events:none; }
#desktop-main-content #history-table-workspace input.history-table-search { height:38px; padding:0 38px; border:1px solid #cedae4; border-radius:6px; font-size:13px; font-weight:400; }
#history-table-workspace .history-table-search::-webkit-search-cancel-button { display:none; }
#history-table-workspace #history-table-meta { color:#4b6076; margin-left:auto; font-size:13px; font-weight:500; }
#history-table-workspace #reset-history-filters { color:#007394; border-color:transparent; }
#history-table-workspace .history-active-filters { flex-basis:100%; max-height:78px; overflow-y:auto; margin:0; padding:0; border:0; }
#history-table-workspace .history-filter-badge { color:#006687; background:#e1f4fa; font-size:11px; }
#history-table-workspace .history-inline-panel { position:relative; display:flex; width:292px; flex:0 0 292px; min-height:0; flex-direction:column; border-right:1px solid #dfe6ee; background:#fff; }
#history-table-workspace .history-inline-panel-head { display:flex; flex:0 0 53px; align-items:center; justify-content:space-between; gap:10px; padding:10px 16px; border-bottom:1px solid #e3e9f0; }
#history-table-workspace .history-inline-panel-head h2 { margin:0; font-size:14px; font-weight:600; color:#1b344b; }
#history-table-workspace .history-icon-close { display:flex; width:28px; height:28px; align-items:center; justify-content:center; border:0; border-radius:6px; background:transparent; color:#7c8fa2; }
#history-table-workspace .history-icon-close:hover { background:#f0f5f9; }
#history-table-workspace .history-inline-panel-body { display:flex; min-height:0; flex:1; flex-direction:column; gap:12px; padding:12px; overflow-y:auto; }
#history-table-workspace .history-filter-section { min-height:145px; flex:1 0 175px; max-height:none; border:1px solid #e2e8ef; border-radius:8px; }
#history-table-workspace .history-filter-section-head { padding:10px; background:#fafbfd; }
#history-table-workspace .history-filter-section-head h3 { font-size:12px; }
#history-table-workspace .history-filter-section-head .history-filter-search { margin-top:8px; height:34px; font-size:12px; }
#history-table-workspace .history-filter-option { font-size:12px; min-height:34px; }
#history-table-workspace .history-filter-expand { width:22px; height:24px; }
#history-table-workspace .history-filter-display-meta { font-size:11px; }
#history-table-workspace .history-inline-panel-foot { flex:0 0 auto; padding:12px; border-top:1px solid #e3e9f0; background:#fff; }
#history-table-workspace .history-inline-panel-foot .history-filter-selection-summary { margin:0 0 9px; font-size:11px; line-height:1.5; }
#history-table-workspace .history-panel-actions { display:flex; gap:8px; }
#history-table-workspace .history-panel-action { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:36px; border:1px solid #cbd7e3; border-radius:7px; background:white; padding:6px 10px; color:#425d75; font-size:12px; font-weight:500; cursor:pointer; }
#history-table-workspace .history-panel-action.primary { flex:1; background:#087fa8; border-color:#087fa8; color:white; }
#history-table-workspace .history-panel-action:disabled { opacity:.45; cursor:default; }
#history-table-workspace .history-results-pane { display:flex; min-width:0; min-height:0; flex:1; flex-direction:column; }
#history-table-workspace .history-table-wrap { min-height:0; flex:1; overflow:auto; scrollbar-gutter:stable; }
#history-table-workspace .history-table { width:100%; min-width:580px; table-layout:fixed !important; border-collapse:separate; border-spacing:0; }
#history-table-workspace .history-table th, #history-table-workspace .history-table td { width:auto !important; min-width:0 !important; max-width:none !important; overflow:hidden; overflow-wrap:break-word; }
#history-table-workspace .history-table th { position:sticky; top:0; z-index:2; padding:11px 15px; background:#f4f7fb; border-bottom:1px solid #dce5ee; font-size:11px; white-space:nowrap; }
#history-table-workspace .history-table td { padding:13px 15px; border-bottom:1px solid #e7edf4; font-size:13px; vertical-align:top; }
#history-table-workspace .history-table th[data-history-column="name"], #history-table-workspace .history-table td[data-history-column="name"] { width:auto; }
#history-table-workspace .history-table td[data-history-column="scope"] { min-width:0; }
#history-table-workspace .history-table td[data-history-column="time"] { min-width:0; font-variant-numeric:tabular-nums; }
#history-table-workspace .history-table td[data-history-column="result"] { min-width:0; }
#history-table-workspace .history-table tr:hover td { background:#f8fbfe; }
#history-table-workspace .history-record-title { white-space:normal; overflow-wrap:break-word; font-size:13px; font-weight:500; line-height:1.55; }
#history-table-workspace .history-pattern-label { font-size:12px; }
#history-table-workspace .history-sort-btn { border-radius:4px; margin-left:-4px; padding:2px 4px; gap:4px; }
#history-table-workspace .history-sort-indicator { width:14px; height:14px; background:transparent; font-size:11px; }
#history-table-workspace .history-sort-btn.is-active .history-sort-indicator { background:transparent; color:#007eaa; }
#history-table-workspace .history-table-footer { flex:0 0 auto; min-height:52px; padding:10px 16px; background:#fafcfe; }
#history-table-workspace .history-page-btn { border-radius:6px; font-size:12px; }
#history-table-workspace .history-column-list { position:relative; list-style:none; margin:0; padding:5px 0; min-height:0; overflow-y:auto; overflow-anchor:none; scrollbar-gutter:stable; flex:1; }
#history-table-workspace .history-column-row { display:flex; align-items:center; gap:7px; min-height:48px; padding:8px 12px; border-bottom:1px solid #edf1f5; }
#history-table-workspace .history-column-row.is-dragging { background:#edf7fc; box-shadow:inset 3px 0 #1594c2; opacity:.5; }
#history-table-workspace .history-column-row.is-drag-source { position:absolute; left:0; right:0; opacity:0 !important; pointer-events:none; }
#history-table-workspace .history-column-list.is-reordering { user-select:none; cursor:grabbing; }
#history-table-workspace .history-column-list.is-scroll-up { box-shadow:inset 0 14px 16px -16px #087fa8; }
#history-table-workspace .history-column-list.is-scroll-down { box-shadow:inset 0 -14px 16px -16px #087fa8; }
#history-table-workspace .history-column-row label { display:flex; align-items:center; min-width:0; flex:1; gap:9px; color:#344f67; font-size:12px; cursor:pointer; }
#history-table-workspace .history-column-row input { width:14px; height:14px; accent-color:#087fa8; }
#history-table-workspace .history-column-drag { display:flex; width:24px; height:28px; flex:0 0 24px; align-items:center; justify-content:center; border:0; border-radius:4px; background:transparent; color:#8394a6; padding:0; cursor:grab; }
#history-table-workspace .history-column-drag svg { width:16px; height:20px; pointer-events:none; }
#history-table-workspace .history-column-drag:hover { background:#eef5fa; color:#147ba8; }
#history-table-workspace .history-column-drag[aria-pressed="true"] { cursor:grabbing; color:#087fa8; }
#history-table-workspace .history-column-note { margin:0; padding:10px 14px; font-size:11px; color:#728398; border-bottom:1px solid #e6ecf3; }
#history-table-workspace #history-columns-status { font-size:11px; color:#61788e; min-height:17px; margin:0 0 8px; }
#history-export-confirm.history-export-dialog { position:fixed !important; inset:0 !important; margin:auto !important; transform:none !important; height:fit-content; max-height:calc(100dvh - 32px); overflow-y:auto; width:min(420px,calc(100vw - 32px)); padding:0; border:1px solid #dce5ee; border-radius:16px; box-shadow:0 20px 70px #182b4430; background:#fff; color:#1c344b; }
.history-export-dialog::backdrop { background:#18293e60; }
.history-export-dialog header { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:20px 22px 10px; }
.history-export-dialog h2 { font-size:17px; font-weight:600; margin:0; }
.history-export-dialog .history-export-copy { padding:0 22px 20px; }
.history-export-dialog p { color:#657990; font-size:13px; line-height:1.6; margin:0 0 8px; }
.history-export-dialog .history-export-count { color:#29475f; font-weight:500; }
.history-export-dialog footer { display:flex; justify-content:flex-end; gap:8px; padding:15px 22px; border-top:1px solid #e3eaf1; }
.history-export-dialog button { min-height:36px; border:1px solid #cbd8e4; border-radius:7px; padding:7px 14px; background:#fff; color:#405c75; font-size:12px; cursor:pointer; }
.history-export-dialog button.primary { border-color:#087fa8; color:#fff; background:#087fa8; }
.history-export-dialog button:disabled { opacity:.45; cursor:default; }
.history-export-dialog .history-export-close { width:28px; min-height:28px; padding:0; border:0; font-size:20px; }
.history-export-dialog [role="alert"] { color:#b12b3b; }
#history-export-refine { margin-right:auto; }
#history-export-scope { overflow-wrap:anywhere; max-height:140px; overflow:auto; }
.history-export-dialog footer { flex-wrap:wrap; }
#history-table-workspace .history-table tr[data-display-id] { cursor:pointer; }
#history-table-workspace .history-table .history-scope-title { white-space:normal; overflow-wrap:anywhere; }
#history-table-workspace .history-table .history-scope-title .type-data-identifier { display:block; color:#61788e; }
#history-table-workspace .history-table td { vertical-align:middle; }
#history-table-workspace .history-table :is(th,td)[data-history-column="actions"] {
    position:sticky; right:0; border-left:1px solid #e8edf1 !important;
}
#history-table-workspace .history-table th[data-history-column="actions"] { z-index:3; }
#history-table-workspace .history-row-actions { display:flex; align-items:center; gap:10px; white-space:nowrap; }
#history-table-workspace .history-row-actions :is(a,button) {
    display:inline-flex; gap:5px; align-items:center; min-height:32px; padding:4px 0;
    color:#006a89; font-size:12px; font-weight:600; border-radius:5px; cursor:pointer;
}
#history-table-workspace .history-row-actions button { padding:4px 9px; border:1px solid #bad9e4; background:#f0f9fc; }
#history-table-workspace .history-row-actions button:hover { border-color:#73b8cd; background:#daf1fa; }
#history-table-workspace .history-row-actions a:hover { text-decoration:underline; }
#history-table-workspace .history-row-actions svg { width:14px; height:14px; }
@media(max-width:1150px) {
    #history-table-workspace .history-inline-panel { position:absolute; inset:0 auto 0 0; z-index:8; width:min(320px,100%); box-shadow:10px 0 25px #233b5520; }
}
@media(max-width:980px) {
    #history-table-workspace .history-tool-bar { padding:10px; gap:8px; }
    #history-table-workspace .history-tool-bar .history-table-search-wrap { flex:1 1 230px; }
    #history-table-workspace .history-table { min-width:0 !important; }
    #history-table-workspace .history-table :is(colgroup,thead) { display:none; }
    #history-table-workspace .history-table, #history-table-workspace .history-table tbody { display:block; }
    #history-table-workspace .history-table tr { display:grid; gap:8px 12px; padding:16px; grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr)); border-bottom:1px solid #dce5ed; }
    #history-table-workspace .history-table tr td { display:block; padding:0; border:0!important; overflow:visible; }
    #history-table-workspace .history-table tr td[data-history-column]::before { display:block; content:attr(data-heading); color:#5c7389; font-size:11px; margin-bottom:4px; }
    #history-table-workspace .history-table tr td[data-history-column=actions]::before { display:none; }
    #history-table-workspace .history-table tr td[data-history-column=actions] { position:static; border:0!important; align-self:center; }
    #history-table-workspace .history-table tr td .sync-help { display:block; color:#677789; font-size:12px; }
}
@media(max-width:700px) {
    #history-table-workspace .history-workspace { height:68dvh !important; min-height:430px; }
    #history-table-workspace .history-tool-bar .history-table-search-wrap { flex-basis:100%; }
    #history-table-workspace .history-tool-control { padding-inline:9px; gap:5px; }
    #history-table-workspace .history-table-footer { align-items:center; }
    #history-table-workspace .history-inline-panel-foot { padding:10px; }
    #history-table-workspace .history-table tr { grid-template-columns:repeat(2,minmax(0,1fr)); }
    #history-table-workspace .history-table tr td:is([data-history-column=name],[data-history-column=actions],[data-history-column=scope],[colspan]) { grid-column:1/-1; }
    .history-heading-actions { gap:8px; }
    .history-heading-actions button { padding-inline:10px; }
}

/* Align report filters and export controls with the PerfectLum type scale. */
body.theme-lum #history-table-workspace .history-inline-panel-head h2 {
    font-size:var(--type-section);
    font-weight:var(--type-weight-strong);
    line-height:var(--type-leading-heading);
}
body.theme-lum #history-table-workspace .history-filter-section-head h3 {
    font-size:var(--type-body) !important;
    font-weight:var(--type-weight-strong);
}
body.theme-lum #history-table-workspace :is(.history-filter-option,.history-column-row label) {
    font-size:var(--type-small);
    line-height:var(--type-leading-compact);
}
body.theme-lum #history-table-workspace :is(
    .history-filter-badge, .history-filter-display-meta, .history-filter-selection-summary,
    .history-column-note, #history-columns-status
),
body.theme-lum #history-table-workspace .history-table td[data-history-column]::before {
    font-size:var(--type-caption);
    line-height:var(--type-leading-compact);
}
body.theme-lum .history-heading-actions button,
body.theme-lum #history-table-workspace :is(
    .history-tool-control, .history-panel-action, .history-row-actions :is(a,button)
),
body.theme-lum .history-export-dialog footer button {
    font-size:var(--type-small);
    font-weight:var(--type-weight-medium);
    line-height:var(--type-leading-compact);
}
body.theme-lum .history-export-dialog h2 {
    font-size:var(--type-modal);
    font-weight:var(--type-weight-strong);
    line-height:var(--type-leading-heading);
}
body.theme-lum .history-export-dialog p {
    font-size:var(--type-body);
    line-height:var(--type-leading-body);
}
/* The compact desktop table stylesheet sets a fixed font on inline controls. */
body.theme-lum[data-compact-desktop] #desktop-main-content #history-table-workspace .history-inline-panel .history-panel-action {
    font-size:var(--type-small) !important;
    line-height:var(--type-leading-compact) !important;
}
</style>

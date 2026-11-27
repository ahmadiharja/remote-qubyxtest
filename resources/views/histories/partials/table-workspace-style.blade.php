<style>
.history-page { gap:18px !important; padding-bottom:0 !important; }
#history-table-workspace { padding:0; border:1px solid #dbe3ec !important; border-radius:14px !important; background:#fff !important; box-shadow:none; overflow:hidden; }
#history-table-workspace [hidden] { display:none !important; }
#history-table-workspace .history-workspace { display:flex; height:calc(100dvh - 220px); min-height:340px; border:0; border-radius:0; background:#fff; box-shadow:none; }
#history-table-workspace .history-tool-rail { display:flex; flex:0 0 46px; width:46px; flex-direction:column; align-items:stretch; padding:6px 0; border-right:1px solid #e0e7ef; background:#f8fafc; }
#history-table-workspace .history-tool-button { position:relative; display:flex; width:44px; height:44px; flex:0 0 44px; align-items:center; justify-content:center; border:0; border-radius:0; padding:0; background:transparent; color:#7a8da1; cursor:pointer; }
#history-table-workspace .history-tool-button svg { width:18px; height:18px; }
#history-table-workspace .history-tool-button:hover { color:#147ba8; background:#edf5fb; }
#history-table-workspace .history-tool-button[aria-expanded="true"] { color:#008cc7; background:#e7f4fc; box-shadow:inset 2px 0 #079cdb; }
#history-table-workspace button:focus-visible { outline:2px solid #188bc4; outline-offset:-3px; }
#history-table-workspace .history-tool-separator { margin:4px 11px; border-top:1px solid #dce4ed; }
#history-table-workspace .history-filter-badge { position:absolute; right:4px; top:3px; min-width:14px; height:14px; font-size:9px; background:#038ec7; color:#fff; }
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
#history-table-workspace .history-unified-controls { flex:0 0 auto; padding:10px 16px; background:#fafcfe; }
#history-table-workspace .history-unified-toolbar { display:flex; justify-content:space-between; gap:12px; }
#history-table-workspace .history-table-search-wrap { order:2; width:min(330px,48%); flex:0 1 330px; }
#history-table-workspace .history-table-search { height:36px; padding-left:13px; font-size:13px; font-weight:400; border-radius:8px; }
#history-table-workspace .history-toolbar-trailing { flex:1; order:1; justify-content:flex-start; height:36px; }
#history-table-workspace #reset-history-filters { height:32px; padding:0 10px; font-size:12px; border-radius:7px; }
#history-table-workspace #history-table-meta { font-weight:500; font-size:12px; text-align:left; }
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
@media(max-width:1000px){ #history-table-workspace .history-inline-panel { width:265px; flex-basis:265px; } #history-table-workspace .history-table-search-wrap { width:48%; } }
@media(max-width:700px){ #history-table-workspace .history-inline-panel { position:absolute; inset:0 auto 0 46px; z-index:8; box-shadow:10px 0 25px #233b5520; width:min(292px,calc(100% - 46px)); } #history-table-workspace .history-workspace { height:65vh !important; } }
/* Search and result controls belong to the Filter pane. */
#history-table-workspace #history-filter-modal .history-unified-controls { padding:0 0 12px; border-bottom:1px solid #e3e9f0; background:transparent; }
#history-table-workspace #history-filter-modal .history-unified-toolbar { display:flex; flex-direction:column; gap:12px; }
#history-table-workspace #history-filter-modal .history-table-search-wrap { order:0; flex:none; width:100%; max-width:none; }
#history-table-workspace #history-filter-modal .history-toolbar-trailing { order:1; flex:none; width:100%; height:auto; justify-content:space-between; }
#history-table-workspace #history-filter-modal .history-active-filters { margin-top:10px; }
#history-table-workspace #history-filter-modal #reset-history-filters { flex:0 0 auto; }
</style>

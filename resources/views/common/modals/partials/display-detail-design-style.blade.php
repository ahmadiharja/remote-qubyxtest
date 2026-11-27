<style>
body [data-hierarchy-modal-root] .hierarchy-display-detail-panel { position:fixed !important; inset:12px 12px 12px auto !important; width:min(738px,calc(100vw - 24px)) !important; max-width:none !important; height:calc(100dvh - 24px) !important; border-radius:8px !important; background:#f5fcff; border:0 !important; }
@media(min-width:1024px) { body[data-compact-desktop] .hierarchy-display-detail-panel { zoom:1.111111111; } }
body [data-hierarchy-modal-root] .hierarchy-display-detail-actions { top:12px !important; right:16px !important; gap:12px; }
body [data-hierarchy-modal-root] .hierarchy-display-detail-actions button { min-height:27px; height:27px; border-radius:7.2px; padding:5px 8px; font-size:10.8px; }
body [data-hierarchy-modal-root] .hierarchy-display-detail-actions::after { display:none; }
.dd-layout { --type-body:10.8px; --type-small:10.8px; --type-caption:9.9px; --type-card:11px; --type-section:11px; display:flex; flex-direction:column; height:100%; min-height:0; color:#19233a; background:linear-gradient(180deg,#f5fcff 0%,#dfe8ee 100%); font-family:"DM Sans Variable","DM Sans",sans-serif; font-size:10.8px; line-height:16.2px; }
.dd-layout :is(button,a,input,select):focus-visible { outline:2px solid #0084d1; outline-offset:2px; }
.dd-layout button:disabled { opacity:.45; cursor:not-allowed; }
.dd-layout :is(h2,h3,h4,p,dl,dd,ol) { margin:0; }
body [data-hierarchy-modal-root] .dd-layout h3 { color:#19233a !important; font-size:11px !important; font-weight:600 !important; line-height:16.5px !important; letter-spacing:0 !important; }
.dd-header { position:relative; height:100px; flex:none; padding:15px 15px 0; display:flex; flex-direction:column; justify-content:space-between; }
.dd-identity { display:flex; align-items:center; gap:16px; min-width:0; max-width:calc(100% - 115px); }
.dd-identity > div { width:228px; max-width:100%; min-width:0; }
.dd-symbol { display:block; flex:none; width:50.689px; height:41.215px; object-fit:contain; }
.dd-identity p { color:#6b7e9e; font-size:10.8px; font-weight:500; line-height:15.12px; letter-spacing:.65px; text-transform:uppercase; }
.dd-identity h2 { margin:0; color:#111a31; font-size:18px; font-weight:600; line-height:23.4px; letter-spacing:-.36px; overflow-wrap:anywhere; }
.dd-tabs { display:flex; gap:16px; width:100%; height:25px; flex:none; border-bottom:.5px solid #d7e2ef; }
.dd-tabs button { height:25px; padding:3px 2px 6px; border-bottom:3px solid transparent; color:#6a7282; font-size:10.8px; line-height:16.2px; font-weight:400; }
.dd-tabs button[aria-pressed=true] { border-color:#00a6f4; color:#0084d1; }
.dd-body { display:flex; flex:1; flex-direction:column; min-height:0; }
.dd-columns { display:grid; grid-template-columns:270px minmax(0,1fr); flex:1; min-height:0; overflow:hidden; }
.dd-body > .dd-columns { height:100%; }
.dd-rail { min-width:0; padding:12px 15px 24px; overflow:auto; border-right:.5px solid #e3eaf4; }
.dd-content { min-width:0; min-height:0; padding:13px 15px 24px; overflow:auto; overscroll-behavior:contain; }
.dd-overview .dd-content { display:flex; flex-direction:column; gap:12px; }
.dd-rail,.dd-content,.dd-settings { scrollbar-width:none; }
.dd-rail::-webkit-scrollbar,.dd-content::-webkit-scrollbar,.dd-settings::-webkit-scrollbar { display:none; }
.dd-quick-actions { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:10.5px; }
.dd-quick-actions button,.dd-policy-link { display:flex; align-items:center; justify-content:center; gap:8px; height:32px; min-height:32px; padding:6px; border:1px solid #d7e2ef; border-radius:5px; color:#314158; font-size:10.8px; font-weight:500; line-height:16.2px; text-decoration:none; }
.dd-quick-actions button:first-child { color:#0069a8; background:#eff9ff; border-color:#a6dcf8; }
.dd-quick-actions svg,.dd-policy-link svg { width:14px; height:14px; }
.dd-policy-link { width:100%; margin-bottom:9.5px; }
.dd-tree { padding:12px 14px; border:0; border-radius:4px; background:#d7e7f0; }
.dd-tree h3 { margin:0; }
.dd-tree ol { padding:0; list-style:none; }
.dd-tree ol ol { padding-left:22px; position:relative; }
.dd-tree ol ol>li { position:relative; }
.dd-tree ol ol>li:before { content:''; position:absolute; left:-9px; top:-6px; width:9px; height:31px; border-left:.5px solid #bfbfbf; border-bottom:.5px solid #bfbfbf; border-radius:0 0 0 5px; }
.dd-tree button { position:relative; display:flex; align-items:center; gap:8px; width:100%; min-height:49px; margin-top:6px; padding:8px 13px; border:0; border-radius:8px; background:#fff; text-align:left; }
.dd-tree button>svg:last-child { width:12px; height:12px; flex:none; color:#7891b3; }
.dd-tree button>span { flex:1; min-width:0; }
.dd-tree small { display:block; color:#6b7e9e; font-size:10.8px; line-height:15px; }
.dd-tree strong { display:block; color:#314158; font-size:11.7px; font-weight:500; line-height:18px; overflow-wrap:anywhere; }
.dd-health { display:grid; gap:6px; padding:11px; margin-top:13px; border:0; border-radius:4px; background:#e3e4e7; }
.dd-health[data-tone=success] { background:#d8e2d2; }
.dd-health[data-tone=danger] { background:#fce7ed; }
.dd-health p,.dd-connection p { margin-top:0; color:#52627e; font-size:9px; line-height:13px; }
.dd-health strong { display:flex; align-items:flex-start; gap:6px; min-width:0; font-size:12.6px; font-weight:600; line-height:18px; overflow-wrap:anywhere; }
.dd-health strong>span:first-child { flex:none; font-size:10px; }
.dd-health strong>span:first-child { color:#00bc7d; }
.dd-health[data-tone=danger] strong>span:first-child { color:#ec003f; }
.dd-connection { display:grid; gap:6px; padding:11px; margin-top:10px; background:#e3e4e7; border:0; border-radius:4px; }
.dd-connection-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.dd-connection-heading>span { flex:none; padding:2px 8px; border-radius:4px; background:#f7f9fc; color:#334155; font-size:9.9px; line-height:15px; }
.dd-connection[data-tone=success] .dd-connection-heading>span { background:#e5f6ef; color:#086444; }
.dd-connection[data-tone=warning] .dd-connection-heading>span { background:#f1f3f7; color:#475569; }
.dd-connection-help { color:#52627e; font-size:9px; line-height:14px; }
.dd-connection-help summary { cursor:pointer; }
.dd-connection-help p { margin-top:6px; }
.dd-information + .dd-information { border-top:.5px solid #e3eaf4; margin-top:12px; padding-top:12px; }
.dd-information h4 { margin-bottom:8px; color:#334155; font-size:10px; font-weight:600; line-height:15px; }
.dd-range-caption { margin:-5px 0 9px !important; color:#52627e; font-size:10px; line-height:15px; }
.dd-grouping-note { margin-top:6px !important; color:#52627e; font-size:9px; line-height:14px; }
.dd-divider-title { display:flex; align-items:center; gap:12px; margin:13px 0 12px !important; }
.dd-divider-title:after { content:''; flex:1; height:0; border-top:.5px solid #e3eaf4; }
.dd-technical>div { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.1fr); gap:10px; margin-bottom:9px; }
.dd-technical dt { color:#52627e; font-size:8.5px; line-height:15px; text-transform:uppercase; letter-spacing:.8px; }
.dd-technical dd { font-size:9px; font-weight:600; line-height:15px; text-align:right; overflow-wrap:anywhere; }
.dd-section-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px; }
.dd-section-heading>span { color:#52627e; font-size:10px; line-height:15px; }
.dd-periods { display:flex; flex:none; gap:0; padding:4px; border-radius:999px; background:#e3e4e7; }
.dd-periods button { width:48px; min-height:22px; padding:3px 6px; border-radius:999px; color:#52627e; font-size:10.8px; font-weight:500; line-height:16px; }
.dd-periods button[aria-pressed=true] { background:#087bff; color:#fff; }
.dd-chart { position:relative; height:203px; padding:8px 5px; border:0; border-radius:4px; background:#fff; }
.dd-chart-outcomes,.dd-chart-runtime { height:244px; }
.dd-outcome-summary { border:0; border-radius:5px; overflow:hidden; flex:none; }
.dd-outcome-summary .dd-chart-outcomes { border:0; border-radius:0; background:#fff; }
body [data-hierarchy-modal-root] .dd-layout .dd-chart canvas { width:100% !important; height:100% !important; font-family:inherit; font-size:12px !important; }
.dd-chart-legend { display:flex; justify-content:space-between; gap:8px; padding:4px 10px; background:#f1faff; color:#5f6f85; font-size:10px; line-height:13px; }
.dd-chart-legend span { display:flex; align-items:center; gap:5px; }
.dd-chart-legend span:before { content:''; width:6px; height:6px; border-radius:1.8px; background:#269c87; }
.dd-chart-legend span:nth-child(2):before { background:#df6981; }
.dd-chart-legend span:nth-child(3):before { background:#dfb15b; }
.dd-chart-legend span:nth-child(4):before { height:2px; width:13px; background:#387ce1; }
.dd-chart-totals { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:4px 10px; font-size:10px; line-height:17.55px; color:#64748b; background:#fefefe; }
.dd-chart-totals strong { color:#3e526b; font-size:11.7px; font-weight:600; }
.dd-chart-table { padding-top:7px; }
.dd-chart-data { width:100%; border-collapse:collapse; table-layout:fixed; background:#f2f6fc; }
body [data-hierarchy-modal-root] .dd-layout .dd-chart-data :is(th,td) { height:18px; padding:0 10px; border:0; color:#33435f !important; font-size:10px !important; line-height:17.55px !important; font-weight:500 !important; text-align:center; letter-spacing:0 !important; text-transform:none; }
body [data-hierarchy-modal-root] .dd-layout .dd-chart-data th:first-child { text-align:left; }
body [data-hierarchy-modal-root] .dd-layout .dd-chart-data thead th { height:21px; background:#d3e1fa; color:#52647a !important; letter-spacing:.29px !important; }
.dd-chart-data tbody tr:nth-child(odd) { background:#f3f6fb; }
.dd-chart-data tbody tr:nth-child(even) { background:#e5eaf4; }
.dd-chart-data button { width:100%; text-align:left; line-height:15px; }
body [data-hierarchy-modal-root] .dd-layout .dd-chart-data :is(th,td):first-child { width:39%; padding-top:3px; padding-bottom:3px; }
.dd-chart-data button { white-space:normal; text-wrap:balance; }
.dd-runtime { display:grid; gap:12px; flex:none; }
.dd-runtime>.dd-divider-title { margin:0 !important; }
.dd-runtime>div { display:grid; gap:11px; }
.dd-runtime-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
.dd-runtime-stats>div { display:flex; flex-direction:column; justify-content:center; height:53px; padding:7px 5px; border:0; border-radius:5px; background:#e3e4e7; text-align:center; }
.dd-runtime-stats strong { display:block; color:#0f172a; font-size:12px; font-weight:600; line-height:18.27px; }
.dd-runtime-stats small { display:block; margin-top:4px; color:#64748b; font-size:9px; line-height:12px; letter-spacing:.86px; text-transform:uppercase; }
.dd-chart-runtime { background:#fff; border:0; border-radius:5px; }
.dd-runtime-facts { display:grid; grid-template-columns:161fr 274fr; gap:1px; }
.dd-runtime-facts>div { display:flex; align-items:center; justify-content:space-between; gap:8px; min-height:22px; padding:4px 9px; border:0; border-radius:0; background:#e3e4e7; }
.dd-runtime-facts>div:last-child { grid-column:1/-1; }
.dd-runtime-facts dt { color:#64748b; font-size:9px; line-height:12px; text-transform:uppercase; letter-spacing:.86px; }
.dd-runtime-facts dd { color:#0f172a; font-size:9px; line-height:12px; font-weight:600; }
.dd-history { display:flex; flex:1; flex-direction:column; min-height:0; }
.dd-history-range { display:flex; flex:none; align-items:center; justify-content:space-between; gap:12px; min-height:60px; padding:12px 22px; border-bottom:.5px solid #d7e2ef; }
.dd-history-range p { margin-top:3px; color:#52627e; font-size:10.8px; line-height:16px; }
.dd-history-nav { display:flex; flex-direction:column; gap:7px; padding:18px 15px 18px 22px; }
.dd-history-nav button { min-height:34px; padding:8px 10px; border:0; border-radius:5px; background:#e3e4e7; font-size:10.8px; line-height:16.2px; text-align:left; color:#314158; }
.dd-history-nav button[aria-pressed=true] { background:#087bff; color:#fff; font-weight:600; }
.dd-history .dd-content { padding-top:18px; }
.dd-run { display:flex; align-items:center; gap:15px; width:100%; min-height:48px; padding:1px 10px 1px 1px; border:0; border-radius:4px; background:#fff; text-align:left; }
.dd-run:hover { background:#f7fcff; box-shadow:inset 0 0 0 .5px #a6dcf8; }
.dd-runs { display:grid; gap:9px; }
.dd-run-state { display:flex; align-items:center; justify-content:center; flex-direction:column; align-self:stretch; width:58px; padding:7px 2px; flex:none; border-radius:4px; color:#52627e; background:#edf1f6; font-size:10px; line-height:14px; text-transform:uppercase; }
.dd-run-state[data-tone=success] { color:#047857; background:#ecfdf5; }
.dd-run-state[data-tone=danger] { color:#b0193b; background:#fce7ed; }
.dd-run-state svg { width:16px; height:16px; }
.dd-run-copy { flex:1; min-width:0; padding:6px 0; }
.dd-run-copy strong { display:block; color:#101828; font-size:11.7px; line-height:16px; font-weight:600; }
.dd-run-copy small { display:block; margin-top:3px; color:#6b7e9e; font-size:10.8px; line-height:15px; }
.dd-run-chevron { width:14px; height:14px; flex:none; color:#6b7e9e; }
.dd-pagination { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:26px; padding-top:12px; border:0; font-size:10px; line-height:15px; color:#52627e; }
.dd-pagination>div { display:flex; align-items:center; gap:8px; }
.dd-pagination button { padding:5px 7px; border:1px solid #d7e2ef; border-radius:4px; font-size:10px; }
.dd-timeline>h3 { margin-bottom:12px; }
.dd-timeline-bucket { padding:6px 11px; margin-top:10px; border:0; border-radius:4px; background:#fff; }
.dd-timeline-bucket>div:first-child { display:flex; justify-content:space-between; color:#99a1af; font-size:10.8px; line-height:16px; }
.dd-timeline-bucket strong { font-weight:500; color:#364153; }
.dd-timeline-bar { display:flex; height:11px; margin-top:9px; overflow:hidden; border-radius:0; background:#e3eaf4; }
.dd-timeline-bar>span:nth-child(1) { background:#00bc7d; }
.dd-timeline-bar>span:nth-child(2) { background:#ec003f; }
.dd-timeline-bar>span:nth-child(3) { background:#e17100; }
.dd-timeline-bucket dl { display:flex; gap:20px; margin-top:4px; }
.dd-timeline-bucket dl>div { display:flex; gap:16px; font-size:10px; line-height:16px; color:#00865d; }
.dd-timeline-bucket dl>div:nth-child(2) { color:#c90036; }
.dd-timeline-bucket dl>div:nth-child(3) { color:#ab5600; }
.dd-metrics>.dd-section-heading { gap:8px; }
.dd-metrics>.dd-section-heading h3 { font-size:10.5px; }
.dd-metric + .dd-metric { margin-top:10px; }
.dd-metric-heading,.dd-metric-bounds { display:flex; justify-content:space-between; gap:10px; padding:6px 0; font-size:10px; line-height:15px; color:#52627e; }
.dd-metric-heading strong { color:#19233a; font-weight:600; }
.dd-bucket-clear { display:inline-flex; align-items:center; gap:5px; margin-bottom:12px; padding:4px 8px; border:1px solid #d7e2ef; border-radius:5px; color:#0069a8; font-size:10.8px; }
.dd-bucket-clear svg { width:12px; height:12px; }
.dd-message { padding:22px; font-size:11.7px; line-height:18px; color:#52627e; }
.dd-settings { flex:1; min-height:0; padding:18px 16px 18px 22px; overflow:auto; }
.dd-settings .dd-form-section,.dd-alert { padding:11px; border:0; border-radius:4px; background:#e3e4e7; margin-bottom:16px; box-shadow:none; }
.dd-settings .dd-form-heading { display:block; margin:0 0 10px; font-size:11px; line-height:16px; font-weight:600; letter-spacing:0; color:#19233a; text-transform:none; }
.dd-settings .dd-label,.dd-settings .dd-check { font-size:10.8px !important; font-weight:400; line-height:16px; color:#52627e; text-transform:none; letter-spacing:0; }
.dd-settings .dd-label { display:block; margin:0 0 4px; }
.dd-settings .dd-control,.dd-alert :is(input,select) { width:100%; min-width:0; height:30px; min-height:30px; padding:5px 10px; border:1px solid #d7e2ef; border-radius:5px; background:#fff; color:#182943; font-size:11px !important; line-height:18px; box-shadow:none; }
body [data-hierarchy-modal-root] .dd-layout .dd-settings :is(.dd-control,.enterprise-select-trigger,.dd-alert input,.dd-alert select) { height:30px !important; min-height:30px !important; padding:5px 10px !important; border-radius:5px !important; font-size:11px !important; line-height:18px !important; }
body [data-hierarchy-modal-root] .dd-layout .dd-settings .dd-label { font-size:10.8px !important; font-weight:400 !important; letter-spacing:0 !important; text-transform:none !important; line-height:16px !important; }
body [data-hierarchy-modal-root] .dd-layout .dd-settings .dd-check { min-height:0 !important; padding:0 !important; border:0 !important; background:transparent !important; box-shadow:none !important; }
.dd-settings .dd-field { display:block; min-width:0; }
.dd-settings .dd-form-grid { display:grid; gap:10px; }
body [data-hierarchy-modal-root] .dd-layout .dd-settings .enterprise-select-shell { height:30px !important; min-height:30px !important; padding:0 !important; border:0 !important; background:transparent !important; box-shadow:none !important; }
body [data-hierarchy-modal-root] .dd-layout .dd-settings .enterprise-select-trigger { height:30px !important; min-height:30px !important; padding:5px 10px !important; font-size:10.8px !important; line-height:18px !important; border:1px solid #d7e2ef !important; border-radius:5px !important; font-weight:400 !important; }
.dd-settings .dd-settings-identity { grid-template-columns:repeat(3,minmax(0,1fr)); margin-bottom:8px; }
.dd-settings .dd-specifications-grid { grid-template-columns:repeat(4,minmax(0,1fr)); }
.dd-settings .dd-resolution-pair { display:flex; align-items:center; }
.dd-settings .dd-resolution-pair label { min-width:0; }
.dd-settings .dd-resolution-divider { padding:5px 8px; background:#e2e8f0; color:#64748b; }
.dd-settings .dd-calibration-grid { display:grid; grid-template-columns:1fr 1.5fr; gap:20px; align-items:center; }
.dd-settings .dd-checks { display:grid; gap:11px; margin:0; padding:0; border:0; }
.dd-settings .dd-check { display:flex; align-items:center; gap:10px; padding:0; border:0; background:none; }
.dd-settings .dd-check input { width:15px; height:15px; border:1px solid #9baec8; border-radius:3px; }
.dd-settings .dd-calibration-fields { display:grid; gap:6px; }
.dd-settings .dd-calibration-fields .dd-field { display:grid; grid-template-columns:minmax(0,1fr) 195px; align-items:center; gap:6px; }
.dd-settings .dd-calibration-fields .dd-label { margin:0; }
.dd-settings .dd-asset-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:24px; }
.dd-settings .dd-asset-row .dd-field { display:grid; grid-template-columns:147px minmax(0,1fr); align-items:center; gap:0; }
.dd-settings .dd-asset-values { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
.dd-settings .dd-asset-section { border-top:.5px solid #cfd5da; padding-top:11px; margin-top:10px; }
.dd-settings .dd-asset-section h4 { font-size:11px; font-weight:600; line-height:16px; margin:0 0 10px; }
.dd-settings .dd-values-section { display:grid; grid-template-columns:147px minmax(0,1fr); align-items:center; }
.dd-settings .dd-values-section h4 { margin:0; }
.dd-settings-footer { display:flex; flex:none; align-items:center; justify-content:space-between; gap:12px; min-height:53px; padding:10px 22px; border-top:.5px solid #d7e2ef; color:#52627e; font-size:10.8px; background:#fff; }
.dd-settings-footer>div { display:flex; gap:8px; }
.dd-settings-footer button { padding:7px 12px; height:32px; min-height:32px; border:1px solid #d7e2ef; border-radius:5px; color:#314158; font-size:10.8px; font-weight:500; line-height:16.2px; }
.dd-settings-footer button[type=submit] { color:#fff; background:#087bff; border-color:#087bff; }
.dd-alert h3 { margin:0; }
.dd-alert-heading { display:flex; align-items:center; gap:8px; min-height:16px; margin-bottom:8px; }
.dd-alert-help { position:relative; color:#64748b; }
.dd-alert-help summary { display:grid; place-items:center; width:18px; height:18px; border:0; border-radius:4px; color:#6b7e9e; cursor:pointer; list-style:none; }
.dd-alert-help summary svg { display:block; width:14px; height:14px; stroke-width:1.5; }
.dd-alert-help summary:hover,.dd-alert-help summary:focus-visible { color:#0084d1; background:#eaf4f9; }
.dd-alert-help summary::-webkit-details-marker { display:none; }
.dd-alert-help>div { position:absolute; top:22px; left:-170px; z-index:30; width:300px; padding:12px; border:1px solid #d7e2ef; border-radius:5px; background:#fff; box-shadow:0 4px 16px #19233a12; color:#52627e; font-size:10.8px; line-height:16px; }
.dd-alert-help>div p+p { margin-top:8px; }
.dd-alert-main { display:grid; grid-template-columns:1fr 1.5fr; gap:24px; align-items:center; }
.dd-alert-main>p { color:#52627e; font-size:10.8px; line-height:15px; }
.dd-alert-main fieldset { display:grid; grid-template-columns:.9fr 1.2fr; gap:10px; min-width:0; padding:0; margin:0; border:0; }
.dd-alert-details { margin-top:8px; color:#52627e; font-size:10px; line-height:15px; }
.dd-alert-actions { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:8px; }
.dd-alert-actions>p { font-size:10px; color:#52627e; }
.dd-alert-error { color:#b0193b; font-size:11px; line-height:16px; }
@media(max-width:650px) {
 .dd-columns { grid-template-columns:220px minmax(0,1fr); }
 .dd-identity { max-width:calc(100% - 130px); }
 .dd-identity h2 { font-size:14px; }
 .dd-periods button { width:36px; }
 .dd-rail { padding-inline:10px; }
 .dd-content { padding-inline:10px; }
 .dd-settings .dd-specifications-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
@media(max-width:500px) {
 .dd-columns { display:flex; flex-direction:column; overflow:auto; }
 .dd-rail,.dd-content { overflow:visible; }
 .dd-rail { border-right:0; border-bottom:1px solid #e3eaf4; }
 .dd-history-nav { flex-direction:row; flex:none; padding:10px; gap:5px; }
 .dd-history-nav button { flex:1; font-size:10px; padding:5px; }
 .dd-history .dd-content { flex:1; overflow:auto; }
 .dd-identity { max-width:calc(100% - 65px); }
 .dd-symbol { width:32px; height:32px; }
 .dd-header { height:107px; }
 .dd-identity p { font-size:9px; }
 .dd-tabs { bottom:5px; right:14px; }
 .dd-identity h2 { font-size:13px; }
 .dd-history-range { padding:10px; flex-wrap:wrap; }
 .dd-settings .dd-calibration-grid,.dd-settings .dd-asset-row,.dd-alert-main { grid-template-columns:1fr; gap:10px; }
 .dd-settings .dd-settings-identity { grid-template-columns:1fr; }
 .dd-quick-actions { margin-top:4px; }
}

/* Shared Display pane geometry measured from the five Consistency frames. */
.dd-header,.dd-body { width:calc(100% - 2px); }
.dd-layout[data-display-tab=overview] { background:#f5fcff; }
.dd-layout :is(button,input,select,a) { font-family:inherit; }
.dd-header-top { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; min-height:41.215px; }
.dd-header-actions { display:flex; align-items:flex-start; gap:12px; flex:none; }
.dd-close,.dd-map { display:inline-flex; align-items:center; justify-content:center; flex:none; gap:6px; height:27px; padding:5px 9px; border:1px solid #d9e2eb; border-radius:7.2px; background:#fff; color:#405a73; font-size:10.8px; line-height:16.2px; font-weight:500; }
.dd-close { width:27px; padding:5.3px; }
.dd-close svg { width:14.391px; height:14.391px; flex:none; stroke-width:1.5; }
.dd-map svg { width:14px; height:14px; flex:none; }
.dd-tree-heading { display:flex; align-items:center; justify-content:space-between; gap:8px; height:16.5px; margin-bottom:12px; }
.dd-tree .dd-tree-heading .dd-map { width:65px; height:25px; min-height:25px; padding:4px 9px; margin:0; font-size:12px; font-weight:500; border:1px solid #d9e2eb; border-radius:7.2px; color:#405a73; }
.dd-tree .dd-tree-heading .dd-map svg { width:14px; height:14px; }
.dd-tree>ol>li>button { margin-top:0; }
.dd-technical dt { font-size:8.5px; }
.dd-health strong { font-size:12.6px; }
.dd-run-state { min-height:46px; }
.dd-settings .dd-control,.dd-settings .enterprise-select-trigger,.dd-alert :is(input,select) { font-size:10.8px !important; }
.dd-settings .dd-resolution { padding:0; margin:0; border:0; min-width:0; }
.dd-settings .dd-resolution legend { float:left; width:100%; }
.dd-settings .dd-resolution-pair { clear:both; }
.dd-settings .dd-resolution-divider { padding:5px 8px; background:transparent; }
@media(max-width:500px) {
 .dd-header { height:100px; }
 .dd-tabs { position:static; }
 .dd-header-top { gap:8px; }
 .dd-identity { max-width:calc(100% - 42px); gap:10px; }
 .dd-identity h2 { font-size:15px; line-height:19px; }
 .dd-identity p { font-size:9px; }
 .dd-symbol { width:43px; height:35px; }
 .dd-header-actions { gap:6px; }
 .dd-header-actions .dd-map { width:27px; padding:5px; font-size:0; gap:0; }
 .dd-layout[data-display-tab=settings] .dd-identity { max-width:calc(100% - 70px); }
}
</style>

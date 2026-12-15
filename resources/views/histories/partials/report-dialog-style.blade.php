<style>
    /* Shared result surface for History, Dashboard and the inventory hierarchy. */
    body .rr-panel,
    body.theme-lum #history-summary-modal [data-history-summary-panel].rr-panel,
    body #dashboard-history-summary-modal [data-dashboard-history-summary-panel].rr-panel,
    body .hierarchy-report-overlay > .rr-panel.hierarchy-report-panel {
        position:fixed!important;inset:0!important;margin:auto!important;width:min(1120px,calc(100vw - 48px))!important;max-width:none!important;
        height:min(900px,calc(100dvh - 56px))!important;max-height:none!important;display:flex;flex-direction:column;overflow:hidden;
        background:white;color:#17273b;border:1px solid #dce6ec;border-radius:12px!important;box-shadow:0 24px 74px rgb(15 33 56 / 22%);
        font-family:'DM Sans Variable',sans-serif;font-optical-sizing:none;font-variation-settings:'opsz' 14;
    }
    @media(min-width:1024px){body[data-compact-desktop] .rr-panel{zoom:1.111111111;}}
    body #dashboard-history-summary-modal .rr-panel.translate-x-full{transform:translateY(8px)!important;translate:none;opacity:0;}
    .rr-panel .rr-toolbar{flex:none;display:flex;align-items:center;justify-content:space-between;min-height:54px;padding:10px 24px;border:0;border-bottom:1px solid #e2e8f0;background:#fff!important;}
    .rr-panel .rr-toolbar>div>p:first-child,.rr-panel .rr-toolbar>p:first-child{margin:0;font-size:12px;font-weight:600;line-height:18px;letter-spacing:.65px;color:#53657c;text-transform:uppercase;}
    .rr-panel .rr-toolbar h2,.rr-panel .rr-toolbar h3,.rr-panel .rr-toolbar .rr-hidden-subtitle{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;padding:0;margin:-1px;}
    .rr-panel .rr-toolbar button{position:static;display:grid;place-items:center;width:32px;height:32px;min-height:32px;padding:0;margin:0;border:1px solid #d9e2eb;border-radius:6px;background:#fff;color:#52647e;}
    .rr-panel .rr-toolbar button :is(i,svg){display:none!important;}
    .rr-panel .rr-toolbar button::after{content:'';display:block;width:16px;height:16px;background:url('/images/modal-consistency/close.svg') center/contain no-repeat;}
    .rr-panel .rr-scroll{flex:1;min-height:0;padding:0!important;overflow:auto;overscroll-behavior:contain;background:white;}
    .rr-report{padding:0 24px 24px;color:#17273b;font-size:14px;line-height:1.5;}
    .rr-titlebar{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:20px 0;}
    .rr-titlebar .rr-title{margin:0;color:#0f2540;font-size:23px;font-weight:600;line-height:1.3;letter-spacing:-.4px;overflow-wrap:anywhere;}
    .rr-titlebar p,.rr-context{margin:5px 0 0;color:#51647a;font-size:13px;overflow-wrap:anywhere;}
    .rr-result{display:inline-flex;justify-content:center;padding:7px 16px;border-radius:6px;font-size:15px;font-weight:600;line-height:1.4;}
    .rr-layout{display:grid;grid-template-columns:minmax(230px,31%) minmax(0,1fr);align-items:start;gap:28px;}
    .rr-summary{min-width:0;padding:18px;border:1px solid #e0eaf0;border-radius:8px;background:#f5f9fc;}
    .rr-display-heading{display:flex;align-items:center;gap:10px;min-width:0;color:#192f48;font-size:16px;overflow-wrap:anywhere;}
    .rr-display-heading img{display:block;width:34px;height:28px;flex:none;}
    .rr-summary .rr-context{margin-top:10px;}
    .rr-summary .rr-open-display{display:inline-flex;align-items:center;gap:8px;color:#006c89;font-size:14px;font-weight:600;margin-top:10px;}
    .rr-summary .rr-open-display:hover{text-decoration:underline;}
    .rr-facts{margin:14px 0 0;padding-top:10px;border-top:1px solid #d8e4ec;}
    .rr-facts>div{display:grid;grid-template-columns:1fr 1.1fr;gap:12px;padding:5px 0;font-size:13px;line-height:1.4;overflow-wrap:anywhere;}
    .rr-facts dt{color:#52647c;font-weight:400;}
    .rr-facts dd{margin:0;color:#16273c;font-weight:500;}
    .rr-sections{min-width:0;}
    .rr-checks{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 16px;color:#475e75;font-size:13px;line-height:1.5;}
    .rr-checks label{display:flex;align-items:center;gap:7px;white-space:nowrap;}
    .rr-checks input{width:16px;height:16px;accent-color:#007c9c;}
    .rr-panel [hidden]{display:none!important;}
    .rr-section+.rr-section{margin-top:26px;}
    .rr-panel .rr-section>h4{margin:0 0 10px;color:#172c43;font-size:16px;font-weight:600;line-height:1.4;}
    .rr-panel .rr-table{width:100%;table-layout:fixed;border-collapse:collapse;text-align:left;font-variant-numeric:tabular-nums;}
    .rr-panel .rr-table :is(th,td){padding:10px;color:#15253a!important;font-size:13px!important;font-weight:400!important;line-height:1.45!important;letter-spacing:0!important;background:transparent;border:0;border-bottom:1px solid #e2e8f0;overflow-wrap:anywhere;text-align:left;}
    .rr-panel .rr-table thead th{background:#f1f5f9;color:#52657b!important;font-weight:600!important;text-transform:none;}
    .rr-table th:first-child{width:32%;}.rr-table th:nth-child(2){width:19%;}.rr-table th:nth-child(3){width:30%;}.rr-table th:nth-child(4){width:19%;}
    .rr-badge{display:inline-flex;align-items:center;justify-content:center;padding:3px 8px;border-radius:5px;font-size:12px;font-weight:600;line-height:1.35;overflow-wrap:anywhere;}
    .rr-tone-success{background:#dcf9ed;color:#056445;}.rr-tone-danger{background:#fce7ed;color:#ac1839;}.rr-tone-warning{background:#fff3d7;color:#824108;}.rr-tone-neutral{background:#eff4f8;color:#455971;}
    .rr-graph{margin:16px 0 0;min-width:0;border:1px solid #dce6ee;border-radius:6px;overflow:hidden;background:#fff;}
    .rr-graph>img,.rr-graph>svg{display:block;width:100%;max-width:100%;height:auto;}
    .rr-questions{display:grid;gap:8px;margin-top:14px;}.rr-question{display:flex;align-items:start;justify-content:space-between;gap:14px;padding:10px;border-bottom:1px solid #e2e8f0;}.rr-question p{margin:0;}
    .rr-comment,.rr-resolution{margin-top:14px;padding:12px;border:1px solid #e2e8f0;border-radius:5px;font-size:13px;white-space:pre-wrap;overflow-wrap:anywhere;}
    .rr-comment p{margin:4px 0 0;}.rr-resolution{margin:0 0 16px;background:#fffbeb;border-color:#fde68a;color:#92400e;}
    .rr-panel .rr-footer{display:flex;align-items:center;justify-content:flex-end;flex:none;min-height:64px;padding:12px 24px;border-top:1px solid #dce6ee;background:#fff;}
    .rr-panel .rr-footer .report-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end;}
    .rr-panel .rr-footer :is(a,button){display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:38px;padding:8px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;color:#364b64;font-size:14px;font-weight:500;line-height:1.4;text-transform:none;letter-spacing:0;box-shadow:none;}
    .rr-panel .rr-footer svg{width:16px;height:16px;}
    .rr-panel .rr-footer :is(a,button):hover,.rr-panel .rr-toolbar button:hover{background:#eff6fa;}
    .rr-panel .rr-footer [data-report-download]{background:#007793;border-color:#007793;color:white;}
    .rr-panel .rr-footer [data-report-download]:hover{background:#00637a;}
    .rr-panel .rr-footer [aria-disabled=true],.rr-panel .report-actions:has([data-report-preview][aria-disabled=true]) [data-report-customize]{opacity:.5;pointer-events:none;}
    .rr-panel :is(button,a,input):focus-visible{outline:2px solid #159bd5;outline-offset:3px;}
    @media(max-width:760px){
        body .rr-panel,body.theme-lum #history-summary-modal [data-history-summary-panel].rr-panel,
        body #dashboard-history-summary-modal [data-dashboard-history-summary-panel].rr-panel,
        body .hierarchy-report-overlay > .rr-panel.hierarchy-report-panel{width:calc(100vw - 16px)!important;height:calc(100dvh - 16px)!important;}
        .rr-report{padding:0 14px 18px;}.rr-titlebar{padding:14px 0;}.rr-titlebar .rr-title{font-size:18px;}.rr-result{font-size:13px;padding:5px 9px;}
        .rr-layout{grid-template-columns:1fr;gap:18px;}.rr-summary{padding:14px;}
        .rr-panel .rr-toolbar,.rr-panel .rr-footer{padding:10px 14px;}
        .rr-panel .rr-footer .report-actions{gap:6px;}.rr-panel .rr-footer :is(a,button){padding:8px;font-size:12px;}
        .rr-panel .rr-table :is(th,td){font-size:12px!important;padding:8px 4px;}
        .rr-table th:nth-child(3){width:25%;}.rr-table th:nth-child(4){width:24%;}
        .rr-badge{font-size:11px;padding:3px 4px;}
    }
    @media(max-width:490px){.rr-panel .rr-footer svg{display:none;}}
</style>

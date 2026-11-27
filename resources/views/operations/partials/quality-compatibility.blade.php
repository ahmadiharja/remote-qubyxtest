<dialog id="quality-compatibility" data-feedback-surface data-feedback-tone="warning" data-feedback-size="wide" aria-labelledby="quality-compatibility-title" data-account="{{ (int)session('id') }}">
    <header data-feedback-header><div><span class="quality-experimental">Experimental</span><h2 id="quality-compatibility-title">Policies &amp; Regulation</h2></div><button type="button" data-feedback-close data-quality-close aria-label="Close">&times;</button></header>
    <div class="quality-compatibility-body" data-feedback-body>
        <p>Policies use the settings and tasks supported by your PerfectLum PC client. Compatibility is still being validated as the client develops.</p>
        <ul>
            <li><strong>Shared settings.</strong> Regulation and calibration targets apply to the workstation. Task schedules and results are recorded per display.</li>
            <li><strong>QA previews may be out of date.</strong> In tests with 4.0 build 2267 and 4.1.27, Show Tests and Show Thresholds could retain the previous regulation while the running QA workflow selected the new one. Check the actual test and its report; a preview alone is not conclusive.</li>
            <li><strong>Received is not completed.</strong> Settings receipt does not confirm a full Acceptance or Constancy suite. Some tests require an operator, and not every regulation has been validated end to end.</li>
        </ul>
        <aside><strong>Scheduler and Calibrate Display work as usual.</strong> Add Schedule and Add Calibrate remain available for tasks supported by the selected PC client. You do not need to use policies.</aside>
    </div>
    <footer data-feedback-actions><label><input type="checkbox" data-quality-dismiss> Don’t show this again <small>On this browser for your account</small></label><button type="button" class="quality-continue" data-feedback-action="primary" data-quality-continue>Continue</button></footer>
</dialog>
<style>
#quality-compatibility{box-sizing:border-box;position:fixed;inset:0;margin:auto;width:min(620px,calc(100vw - 40px));max-height:calc(100dvh - 40px);padding:0;border:1px solid #dbe4ee;border-radius:16px;color:#172b40;background:#fff;box-shadow:0 24px 64px #10233b30;overflow:auto;font-size:14px;line-height:1.55}
#quality-compatibility::backdrop{background:#10213770;backdrop-filter:blur(2px)}
#quality-compatibility header{display:flex;align-items:flex-start;justify-content:space-between;padding:24px 26px 18px;border-bottom:1px solid #e4ebf2}
#quality-compatibility h2{font-size:21px;font-weight:600;margin:8px 0 0}
#quality-compatibility header button{width:32px;height:32px;border:1px solid #dbe4ee;border-radius:8px;background:#fff;font-size:23px;line-height:1}
.quality-experimental{display:inline-block;color:#805700;background:#fff3d8;border:1px solid #f2ddb2;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:600}
.quality-compatibility-body{padding:20px 26px}.quality-compatibility-body p{margin:0 0 18px;color:#53677b}.quality-compatibility-body ul{list-style:disc;padding-left:20px;margin:0}.quality-compatibility-body li{padding-left:3px;margin:0 0 14px}.quality-compatibility-body aside{padding:15px 16px;background:#edf7fb;border-left:3px solid #0785ac;border-radius:6px;margin-top:20px}.quality-compatibility-body aside strong{display:block;margin-bottom:4px}
#quality-compatibility footer{display:flex;justify-content:space-between;gap:20px;align-items:center;padding:18px 26px;border-top:1px solid #e4ebf2}#quality-compatibility label{font-size:12px}#quality-compatibility label small{display:block;color:#6b7f91;margin-left:18px}#quality-compatibility input{vertical-align:middle}#quality-compatibility .quality-continue{height:38px;padding:0 18px;border:0;background:#087d9b;color:white;border-radius:7px;font-weight:600}#quality-compatibility button:focus-visible{outline:3px solid #72cae8;outline-offset:2px}
</style>

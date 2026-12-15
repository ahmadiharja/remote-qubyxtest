<dialog id="qa-policy-guide" class="qaw-guide" aria-labelledby="qaw-guide-title" data-account="{{ session('id') ?? auth()->id() }}" data-auto="{{ request()->routeIs('operations.overview') || $errors->any() ? 'false' : 'true' }}">
    <header class="qaw-guide-header"><div><span class="qaw-eyebrow">PerfectLum · Getting started</span><h2 id="qaw-guide-title">From policy to recorded results</h2></div><button class="op-btn" type="button" data-guide-close aria-label="Close policy guide"><i data-lucide="x" aria-hidden="true"></i></button></header>
    <div class="qaw-guide-layout">
        <nav class="qaw-guide-steps" aria-label="Guide chapters">
            @foreach(['The workflow','Policy assignment','Two schedule lists','On the PC','Results & reports'] as $chapter)
            <button type="button" data-guide-step><span>{{ $loop->iteration }}</span>{{ $chapter }}</button>
            @endforeach
        </nav>
        <div class="qaw-guide-body">
            <section data-guide-page>
                <span class="qaw-eyebrow">01 · Understand the workspace</span><h3>A policy defines what you want to maintain.</h3>
                <p>QA Policies choose the regulation and category already supported by PerfectLum. Calibration Policies choose calibration targets. Assign them to workstations through your organization hierarchy.</p>
                <ol class="qaw-guide-flow"><li><strong>Choose a policy</strong><span>Select a regulation and category, or calibration targets.</span></li><li><strong>Assign it</strong><span>Drag onto a facility, workgroup or workstation and review the affected devices.</span></li><li><strong>Follow the work</strong><span>Check settings receipt, PC-generated schedules, and recorded results separately.</span></li></ol>
                <aside class="qaw-guide-note"><strong>One workspace</strong><p>Scheduler and Calibrate Display remain available alongside policies. No mode switch is needed. Regulation and calibration targets are shared by displays on a workstation; task schedules and results are recorded per display.</p></aside>
            </section>
            <section data-guide-page hidden>
                <span class="qaw-eyebrow">02 · Settings presets</span><h3>Create once. Apply on the organization map.</h3>
                <p>Choose <strong>QA</strong> or <strong>Calibration</strong>, create a preset, and review its values. Drag the preset onto a facility, workgroup or workstation. The <strong>Attach</strong> action provides the same preview without dragging.</p>
                <ol class="qaw-guide-flow"><li><strong>Review the impact</strong><span>A facility or workgroup assignment flows to its workstations. A closer assignment takes priority.</span></li><li><strong>Confirm the assignment</strong><span>Review any blocked devices before applying. Check that the client reports matching settings after sync.</span></li></ol>
                <aside class="qaw-guide-note"><strong>How this relates to the PC Quality Assurance page</strong><p>Regulation, room class and the daily-test option correspond to PerfectLum’s QA settings. Acceptance and Constancy test suites are defined by the PC application. A web test plan does not replace or certify the complete regulation suite.</p></aside>
                <p class="qaw-muted">For additional work, create a task in Scheduler or request a calibration in Calibrate Display. Existing policy schedules retain their source and ownership. Avoid scheduling the same routine task twice.</p>
                <p class="qaw-muted">Calibration targets are also shared at workstation level. Optional luminance alert limits remain separate, in each display’s settings.</p>
            </section>
            <section data-guide-page hidden>
                <span class="qaw-eyebrow">03 · Scheduler</span><h3>Two task lists, one schedule centre.</h3>
                <ol class="qaw-guide-flow"><li><strong>Calibration &amp; Other Tasks</strong><span>Create conformance, luminance and other supported tasks. Use Calibrate Display for a new calibration. Existing policy-owned tasks remain identified.</span></li><li><strong>Regulation QA</strong><span>Review Acceptance/Constancy-related schedules reported by the PC regulation workflow. Their tests and frequencies depend on the selected regulation and client state.</span></li><li><strong>Additional calibration</strong><span>Use Calibrate Display when another calibration is needed. This does not replace the regulation QA suite.</span></li></ol>
                <aside class="qaw-guide-note"><strong>QA may need an operator</strong><p>Acceptance and visual checks can require information and confirmation on the PC. Applying a policy is not proof that those checks have run. Existing history is retained when settings change.</p></aside>
            </section>
            <section data-guide-page hidden>
                <span class="qaw-eyebrow">04 · PerfectLum 4.1.27</span><h3>Recognize the tasks on the PC.</h3>
                <p>Keep Remote Management connected to your server. After sync, calibration and additional tasks appear in the upper Scheduler list. Native regulation QA appears in its separate Constancy section. Confirm the display and date before running.</p>
                <figure><img src="{{ asset('assets/policy-guide/client-scheduler.png') }}" width="1023" height="827" loading="lazy" alt="PerfectLum 4.1.27 Scheduler with calibration, conformance and luminance tasks for an AOC display"><figcaption>Example from the two-display staging test. The upper list contains calibration and verification tasks; the separate Constancy list belongs to the PC regulation workflow.</figcaption></figure>
                <details><summary>What happens when a task is due?</summary><p>PerfectLum may show a reminder. Choose Perform Scheduled Tasks, follow the sensor or visual-test instructions, and finish the result dialog before another task starts. If postponed, the schedule remains pending until execution is reported.</p><img src="{{ asset('assets/policy-guide/client-reminder.png') }}" width="1023" height="827" loading="lazy" alt="PerfectLum task-due reminder with Perform Scheduled Tasks and Remind Me In controls"></details>
                <details><summary>Experimental policy compatibility</summary><p>In the tested PerfectLum 4.0 build 2267 and 4.1.27, Show Tests and Show Thresholds could retain the previous regulation after sync. In the same running process, the Acceptance workflow selected the newly assigned regulation; the tested 4.1.27 Constancy flow also selected its new tasks. A stale preview alone does not mean that execution still uses the old regulation.</p><p>Confirm the actual test and its report. These checks do not validate every regulation or the complete Acceptance/Constancy suite. Settings receipt is not proof of completion. Do not delete history or regenerate schedules just to refresh a preview.</p></details>
                <details><summary>If PerfectLum shows “Please Wait”</summary><p>A short wait during sensor detection is normal. Check for a separate PerfectLum Notification or result window before starting another task. Finish the previous result, or use Remind Me In on a pending reminder. Use one measurement at a time with an external sensor.</p><p>If the wait persists with no dialog requiring input, stop starting additional tasks. A full application restart may recover the session; it does not establish that the underlying client issue is fixed. Do not delete history or run a completed scheduled task again to recover the interface.</p></details>
            </section>
            <section data-guide-page hidden>
                <span class="qaw-eyebrow">05 · QA Overview</span><h3>Received, completed and passed are different.</h3>
                <p>Open <strong>Show tests</strong> on a display in QA Overview to inspect each assigned task, delivery and linked report. A received task can still be waiting to run. A completed task can have a failed result.</p>
                <figure><img class="qaw-result-example" src="{{ asset('assets/policy-guide/client-result.png') }}" width="500" height="250" loading="lazy" alt="PerfectLum completed conformance test with Show Detailed Report and Finish buttons"><figcaption>On the PC, Show Detailed Report opens the measurement report. Finish closes the result. Synced results are available in web History &amp; Reports.</figcaption></figure>
                <aside class="qaw-guide-note"><strong>Read the result in context</strong><p>“2/2 tests recorded” covers those two configured checks. It does not mean the full Acceptance or Constancy suite passed. Test patterns can be unscored. Review the linked report for the actual measurements.</p></aside>
                <p class="qaw-muted">Offline results remain in PC history and upload after reconnect. Keep the history. Recent contact shows when the client last synced, not a guarantee that it is online now.</p>
            </section>
        </div>
    </div>
    <footer class="qaw-guide-footer"><label><input type="checkbox" data-guide-dismiss> Don’t show automatically again <small>For this account in this browser</small></label><div><span data-guide-progress aria-live="polite"></span><button class="op-btn" type="button" data-guide-previous>Back</button><button class="op-btn op-btn-primary" type="button" data-guide-next>Next</button></div></footer>
</dialog>
<script src="{{ asset('assets/qa-workspace.js') }}?v=20261104.1" defer></script>

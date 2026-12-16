<div class="dd-layout" :class="{'dd-settings-only': displaySettingsOnly}" :data-display-tab="activeDisplayTab">
    <header class="dd-header">
        <div class="dd-header-top">
        <div class="dd-identity"><img class="dd-symbol" src="{{ asset('images/display-details/display-monitor-glass.webp') }}" width="50.689" height="41.215" alt=""><div>
            <p>{{ __('Display Settings') }}</p>
            <h2 :title="displayDetail?.name || ''" x-text="[displayDetail?.manufacturer,displayDetail?.model].filter(v=>v && v!=='-').join(' ') || displayDetail?.name || @js(__('Loading display…'))"></h2>
        </div></div>
        <div class="dd-header-actions">
            <template x-if="!displaySettingsOnly">
                <button x-show="activeDisplayTab==='settings'" type="button" class="dd-map" @click="openDisplayStructureMap()" title="{{ __('Open structure map') }}"><i data-lucide="workflow" aria-hidden="true"></i>{{ __('Map') }}</button>
            </template>
            <button type="button" class="dd-close" @click="close()" aria-label="{{ __('Close') }}"><i data-lucide="x" aria-hidden="true"></i></button>
        </div>
        </div>
        <template x-if="!displaySettingsOnly">
            <nav class="dd-tabs" aria-label="{{ __('Display detail sections') }}">
                <button type="button" @click="setDisplayTab('overview')" :aria-pressed="activeDisplayTab==='overview'">{{ __('Overview') }}</button>
                <button type="button" @click="setDisplayTab('history')" :aria-pressed="activeDisplayTab==='history'">{{ __('History') }}</button>
                <button type="button" @click="setDisplayTab('settings')" :aria-pressed="activeDisplayTab==='settings'">{{ __('Settings') }}</button>
            </nav>
        </template>
    </header>
    <div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading display…') }}" x-show="displayLoading" x-cloak class="dd-message">{{ __('Loading display…') }}</div>
    <div x-show="!displayLoading && displayError" class="dd-message" role="alert" x-text="displayError"></div>
    <template x-if="!displayLoading && !displayError && displayDetail">
        <div class="dd-body">
            {{-- A direct settings request should never mount the old detail charts or navigation. --}}
            <template x-if="!displaySettingsOnly">
            <div x-show="activeDisplayTab==='overview'" class="dd-columns dd-overview">
                <aside class="dd-rail">
                    <p x-show="displayDetail.exclude" class="dd-message">{{ __('Excluded from testing and calibration') }}</p>
                    <div x-show="displayDetail.permissions.edit && !displayDetail.exclude" class="dd-quick-actions">
                        <button type="button" :disabled="quickCalibratingDisplay" @click="quickCalibrateDisplay()"><i data-lucide="monitor-play"></i><span x-text="quickCalibratingDisplay ? 'Calibrating...' : 'Calibrate'"></span></button>
                        <button type="button" @click="openDisplaySchedulerEditor()"><i data-lucide="calendar-clock"></i>{{ __('Scheduler') }}</button>
                    </div>
                    <a x-show="displayDetail.links.policies" :href="displayDetail.links.policies" class="dd-policy-link"><i data-lucide="list-checks"></i>{{ __('Policies & programs') }}</a>
                    <section class="dd-tree"><div class="dd-tree-heading"><h3>{{ __('Display Hierarchy') }}</h3><button type="button" class="dd-map" @click="openDisplayStructureMap()" title="{{ __('Open structure map') }}"><i data-lucide="workflow" aria-hidden="true"></i>{{ __('Map') }}</button></div><ol>
                        <li><button type="button" @click="pushView('facility',displayDetail.hierarchy.facility.id)"><span><small>{{ __('Facility') }}</small><strong x-text="displayDetail.hierarchy.facility.name"></strong></span><i data-lucide="chevron-right"></i></button>
                            <ol><li><button type="button" @click="pushView('workgroup',displayDetail.hierarchy.workgroup.id)"><span><small>{{ __('Workgroup') }}</small><strong x-text="displayDetail.hierarchy.workgroup.name"></strong></span><i data-lucide="chevron-right"></i></button>
                                <ol><li><button type="button" @click="pushView('workstation',displayDetail.hierarchy.workstation.id)"><span><small>{{ __('Workstation') }}</small><strong x-text="displayDetail.hierarchy.workstation.name"></strong></span><i data-lucide="chevron-right"></i></button></li></ol>
                            </li></ol>
                        </li>
                    </ol></section>
                    <section class="dd-health" :data-tone="displayDetail.statusTone"><h3>{{ __('Current Device Health') }}</h3><strong><span aria-hidden="true">●</span><span x-text="displayDetail.statusLabel"></span></strong><p x-text="displayDetail.statusSummary"></p></section>
                    <section class="dd-connection" :data-tone="displayDetail.connectedTone"><div class="dd-connection-heading"><h3>{{ __('Connection') }}</h3><span x-text="displayDetail.connectedLabel"></span></div><p>{{ __('Last server contact') }}: <span x-text="displayDetail.lastSync"></span></p><p x-show="displayDetail.connection?.intervalMinutes"><span>{{ __('Sync interval') }}: </span><span x-text="displayDetail.connection?.intervalMinutes ? `${displayDetail.connection.intervalMinutes} min` : ''"></span></p><details class="dd-connection-help"><summary>{{ __('How status is determined') }}</summary><p x-text="displayDetail.connection?.explanation"></p></details></section>
                    <h3 class="dd-divider-title">{{ __('Display information') }}</h3>
                    <template x-for="section in displayOverviewSections()" :key="section.title"><section class="dd-information"><h4 x-text="section.title"></h4><dl class="dd-technical"><template x-for="item in section.items" :key="item.label"><div><dt x-text="item.label"></dt><dd x-text="item.value ?? '-'" :title="String(item.value ?? '-')"></dd></div></template></dl></section></template>
                </aside>
                <div class="dd-content" :aria-busy="historyLoading">
                    <section class="dd-outcomes">
                        <div class="dd-section-heading"><h3>{{ __('Calibration and QA history') }}</h3>@include('common.modals.partials.display-detail-periods')</div>
                        <p class="dd-range-caption" role="status" x-text="historyLoading ? 'Updating results…' : displayDetail.history.range?.label"></p>
                        <template x-if="displayDetail.history.timeline.length"><div class="dd-outcome-summary">
                            <div class="dd-chart dd-chart-outcomes"><canvas x-display-chart="{kind:'outcomes',points:displayDetail.history.timeline,active:activeDisplayTab==='overview',selected:selectedPerformanceTrendBucket?.key,select:bucket=>togglePerformanceTrendBucket(bucket)}" role="img" aria-label="{{ __('Calibration and QA history') }}"></canvas><p data-chart-error hidden>{{ __('Chart could not load. The data is available below.') }}</p></div>
                            <div class="dd-chart-legend"><span>{{ __('Passed') }}</span><span>{{ __('Failed') }}</span><span>{{ __('Skipped / cancelled') }}</span><span>{{ __('Pass rate') }}</span></div>
                            <div class="dd-chart-totals"><span x-text="displayDetail.history.timelineTitle"></span><span><strong x-text="displayDetail.history.total"></strong> {{ __('runs') }} &nbsp; <strong x-text="`${displayDetail.history.passRate}%`"></strong> {{ __('passed') }}</span></div>
                            <div class="dd-chart-table"><table class="dd-chart-data" aria-label="{{ __('Chart data') }}"><thead><tr><th scope="col">{{ __('Period') }}</th><th scope="col">{{ __('Passed') }}</th><th scope="col">{{ __('Failed') }}</th><th scope="col">{{ __('Other') }}</th><th scope="col">{{ __('Pass rate') }}</th></tr></thead><tbody><template x-for="bucket in displayDetail.history.timeline" :key="bucket.key"><tr><th scope="row"><button type="button" @click="togglePerformanceTrendBucket(bucket)" :aria-pressed="selectedPerformanceTrendBucket?.key===bucket.key" x-text="bucket.rangeLabel"></button></th><td x-text="bucket.passed"></td><td x-text="bucket.failed"></td><td x-text="bucket.other"></td><td x-text="`${bucket.passRate}%`"></td></tr></template></tbody></table></div>
                        </div></template>
                        <p class="dd-grouping-note" x-show="displayDetail.history.timeline.length" x-text="displayHistoryGroupingNote()"></p>
                        <p x-show="!displayDetail.history.timeline.length" class="dd-message">{{ __('No history records match the selected time period.') }}</p>
                    </section>
                    <section class="dd-runtime"><h3 class="dd-divider-title">{{ __('Daily display usage') }}</h3>
                        <template x-if="displayDetail.runningHours.available"><div>
                            <div class="dd-runtime-stats"><div><strong x-text="displayDetail.runningHours.latestReported"></strong><small>{{ __('Latest daily usage') }}</small></div><div><strong x-text="displayDetail.runningHours.lastReportedAt"></strong><small>{{ __('Usage date') }}</small></div><div><strong x-text="displayDetail.runningHours.peakReported"></strong><small>{{ __('Highest daily usage') }}</small></div></div>
                            <template x-if="displayDetail.runningHours.trend.length>=1"><div class="dd-chart dd-chart-runtime"><canvas x-display-chart="{kind:'runtime',points:displayDetail.runningHours.trend,active:activeDisplayTab==='overview'}" role="img" aria-label="{{ __('Daily display usage') }}"></canvas><p data-chart-error hidden>{{ __('Chart could not load.') }}</p></div></template>
                            <dl class="dd-runtime-facts"><div><dt>{{ __('Log entries') }}</dt><dd x-text="displayDetail.runningHours.recordCount"></dd></div><div><dt>{{ __('Received by server') }}</dt><dd x-text="displayDetail.runningHours.lastSyncUpdate"></dd></div><div><dt>{{ __('Tracking window') }}</dt><dd x-text="displayDetail.runningHours.trackingWindow"></dd></div></dl>
                        </div></template>
                        <p x-show="!displayDetail.runningHours.available" class="dd-message">{{ __('No runtime records match the selected time period.') }}</p>
                    </section>
                </div>
            </div>
            </template>
            <template x-if="!displaySettingsOnly">
            <div x-show="activeDisplayTab==='history'" class="dd-history">
                <div class="dd-history-range"><div><h3>{{ __('History Range') }}</h3><p>{{ __('Applies to results, recent runs, measurement trends and daily display usage.') }}</p></div>@include('common.modals.partials.display-detail-periods')</div>
                <div class="dd-columns">
                    <nav class="dd-rail dd-history-nav" aria-label="{{ __('History views') }}">
                        <button type="button" @click="setDisplayHistoryView('recent')" :aria-pressed="displayHistoryView==='recent'">{{ __('Recent Run') }}</button>
                        <button type="button" @click="setDisplayHistoryView('timeline')" :aria-pressed="displayHistoryView==='timeline'">{{ __('Timeline Mix') }}</button>
                        <button type="button" @click="setDisplayHistoryView('metrics')" :aria-pressed="displayHistoryView==='metrics'">{{ __('Measurement Trends') }}</button>
                    </nav>
                    <div class="dd-content" :aria-busy="historyLoading">
                        <section x-show="displayHistoryView==='recent'" class="dd-recent">
                            <button x-show="selectedPerformanceTrendBucket" type="button" class="dd-bucket-clear" @click="clearPerformanceTrendBucket()"><span x-text="selectedPerformanceTrendBucket?.rangeLabel"></span><i data-lucide="x"></i></button>
                            <div class="dd-runs">
                                <template x-for="item in filteredRecentHistory()" :key="item.id"><button type="button" class="dd-run" @click="openHistoryReport(item)">
                                    <span class="dd-run-state" :data-tone="item.resultTone"><i :data-lucide="item.resultTone==='success' ? 'circle-check' : item.resultTone==='danger' ? 'circle-x' : 'circle-help'"></i><span x-text="item.resultTone==='success' ? 'Passed' : item.resultTone==='danger' ? 'Failed' : item.resultLabel"></span></span>
                                    <span class="dd-run-copy"><strong x-text="item.name"></strong><small x-text="item.performedAt"></small></span><i class="dd-run-chevron" data-lucide="chevron-right"></i>
                                </button></template>
                            </div>
                            <p x-show="!filteredRecentHistory().length" class="dd-message">{{ __('No history records match the selected time period.') }}</p>
                            <nav class="dd-pagination" aria-label="{{ __('Recent runs pagination') }}">
                                <span x-text="displayHistoryPageLabel()" role="status"></span><div>
                                    <button type="button" :disabled="historyLoading || displayRecentPage<=1" @click="changeDisplayRecentPage(displayRecentPage-1)">{{ __('Previous') }}</button>
                                    <span x-text="`${displayRecentPage} / ${displayRecentPages()}`"></span>
                                    <button type="button" :disabled="historyLoading || displayRecentPage>=displayRecentPages()" @click="changeDisplayRecentPage(displayRecentPage+1)">{{ __('Next') }}</button>
                                </div>
                            </nav>
                        </section>
                        <section x-show="displayHistoryView==='timeline'" class="dd-timeline"><h3>{{ __('Pass / fail distribution by period') }}</h3>
                            <template x-for="bucket in displayDetail.history.timeline" :key="bucket.key"><div class="dd-timeline-bucket"><div><strong x-text="bucket.rangeLabel || bucket.label"></strong><span x-text="`${bucket.total} runs`"></span></div><div class="dd-timeline-bar" role="img" :aria-label="`${bucket.passed} passed, ${bucket.failed} failed, ${bucket.other} other`"><span :style="`width:${bucket.passedPct}%`"></span><span :style="`width:${bucket.failedPct}%`"></span><span :style="`width:${bucket.otherPct}%`"></span></div><dl><div><dt>{{ __('Passed') }}</dt><dd x-text="bucket.passed"></dd></div><div><dt>{{ __('Failed') }}</dt><dd x-text="bucket.failed"></dd></div><div><dt>{{ __('Other') }}</dt><dd x-text="bucket.other"></dd></div></dl></div></template>
                            <p x-show="!displayDetail.history.timeline.length" class="dd-message">{{ __('No timeline data available for the selected period.') }}</p>
                        </section>
                        <section x-show="displayHistoryView==='metrics'" class="dd-metrics"><div class="dd-section-heading"><h3>{{ __('Key calibration metrics over time') }}</h3><span>{{ __('Extracted from Target & Results') }}</span></div>
                            <template x-for="metric in displayDetail.history.metrics" :key="metric.key"><section class="dd-metric"><div class="dd-metric-heading"><strong x-text="metric.label"></strong><small>{{ __('Latest') }}: <span x-text="formatMetricValue(metric.latest,metric.unit)"></span></small></div><div class="dd-chart"><canvas x-display-chart="{kind:'metric',points:metric.points,label:metric.label,unit:metric.unit,active:activeDisplayTab==='history' && displayHistoryView==='metrics'}" role="img" :aria-label="metric.label"></canvas><p data-chart-error hidden>{{ __('Chart could not load.') }}</p></div><div class="dd-metric-bounds"><span>{{ __('Min') }} <span x-text="formatMetricValue(metric.min,metric.unit)"></span></span><span>{{ __('Max') }} <span x-text="formatMetricValue(metric.max,metric.unit)"></span></span></div></section></template>
                            <p x-show="!displayDetail.history.metrics.length" class="dd-message">{{ __('No measurements available for the selected period.') }}</p>
                        </section>
                    </div>
                </div>
            </div>
            </template>
            <div x-show="activeDisplayTab==='settings'" class="dd-settings hierarchy-display-scroll">
                @include('common.modals.partials.display-detail-settings')
            </div>
            <footer x-show="activeDisplayTab==='settings' && displayDetail.permissions.edit" class="dd-settings-footer">
                <span role="status" x-text="savingDisplaySettings ? @js(__('Saving...')) : hasUnsavedDisplaySettings() ? @js(__('Unsaved changes')) : @js(__('All changes saved'))"></span><div><button type="button" :disabled="!hasUnsavedDisplaySettings() || savingDisplaySettings" @click="discardDisplaySettings()">{{ __('Discard') }}</button><button type="submit" form="display-settings-form" :disabled="!hasUnsavedDisplaySettings() || savingDisplaySettings">{{ __('Save Changes') }}</button></div>
            </footer>
        </div>
    </template>
</div>

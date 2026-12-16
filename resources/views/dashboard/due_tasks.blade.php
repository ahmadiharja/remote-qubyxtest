@include('common.navigations.header')

<div class="flex flex-col gap-6 pb-8">
    <x-page-header
        title="Schedule Tasks"
        description="Review calibration and QA tasks that are due or awaiting results."
        icon="calendar-clock"
    />

    <section class="tw-section">
        <div class="space-y-4">
            <div class="tw-section-heading">
                <h2 class="text-lg font-semibold text-slate-900">Due Tasks</h2>
                <p class="text-sm text-slate-500">Schedules follow the selected facility timezone.</p>
            </div>

            <div id="due-tasks-grid">
                <div id="due-table-toolbar" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"><span id="due-table-count" class="text-xs text-slate-500" role="status"></span><input id="due-table-search" type="search" placeholder="Search due tasks…" aria-label="Search due tasks" class="h-9 rounded-lg border border-slate-200 px-3 text-sm"></div>
                <form id="due-filter-controls" class="space-y-3"><label>Due date<input name="due_date" type="date" value="{{ request('due_date') }}"></label><label>Frequency<select name="task_type"><option value="">All frequencies</option>@foreach(['start-up','once','daily','weekly','monthly','quarterly','semiannually','annually'] as $frequency)<option value="{{ $frequency }}" @selected(request('task_type')===$frequency)>{{ ucfirst($frequency) }}</option>@endforeach</select></label><button type="submit" class="tw-button primary">Apply filters</button></form>
                <div><table class="due-tasks-table"><thead><tr><th>Display</th><th>Workstation</th><th>Workgroup</th><th>Task</th><th>Schedule</th><th>Due</th><th>Status</th><th>Actions</th></tr></thead><tbody id="due-table-body"></tbody></table></div>
                <div class="due-table-footer flex items-center justify-between"><span id="due-table-page" class="text-xs text-slate-500"></span><div class="flex gap-2"><button class="tw-button" type="button" id="due-table-prev">Previous</button><button class="tw-button" type="button" id="due-table-next">Next</button></div></div>
            </div>
        </div>
    </section>
</div>

{{-- PerfectLum keeps a single editor in the persistent shell footer. --}}
@includeUnless(session('platform', 'perfectlum') === 'perfectlum', 'tasks.schedule_task_modal')


<script>
    (function () {
        const canManageTasks = {{ in_array(($role ?? session('role')), ['super', 'admin'], true) ? 'true' : 'false' }};

        function renderBadge(label, tone) {
            return Perfectlum.badge(label, tone);
        }

        function renderTaskActions(row) {
            if (!canManageTasks || row.type !== 'task') {
                return '<span class="text-xs text-slate-400">No actions</span>';
            }

            return `
                <div class="flex items-center gap-2">
                    <button aria-label="Edit task" onclick="edit_task(this, ${row.id})" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 transition hover:bg-sky-100">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M8 2V5"/>
                            <path d="M16 2V5"/>
                            <path d="M3.5 9.09H20.5"/>
                            <path d="M21 8.5V17C21 20 19.5 22 16 22H8C4.5 22 3 20 3 17V8.5C3 5.5 4.5 3.5 8 3.5H16C19.5 3.5 21 5.5 21 8.5Z"/>
                        </svg>
                    </button>
                    <button aria-label="Delete task" onclick="deleteDueTask(${row.id})" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18"/>
                            <path d="M8 6V4h8v2"/>
                            <path d="m19 6-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                            <path d="M10 11v6"/>
                            <path d="M14 11v6"/>
                        </svg>
                    </button>
                </div>
            `;
        }

        async function deleteDueTask(id) {
            if (!(await (window.PerfectlumConfirm ? window.PerfectlumConfirm.open({ title: 'Delete this task?', message: 'Delete this task?', confirmLabel: 'Delete Task', tone: 'rose' }) : confirm('Delete this task?')))) {
                return;
            }

            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', id);

            try {
                const payload = await Perfectlum.postForm(@json(url('delete-task')), formData);
                if (!payload.success) {
                    notify('failed', payload.msg || 'Failed to delete task.');
                    return;
                }

                notify('success', payload.msg || 'Task deleted successfully.');
                reloadDueTasksGrid();
            } catch (error) {
                notify('failed', 'Failed to delete task.');
            }
        }

        let duePage=1, dueTotal=0, dueSeq=0, dueTimer=null;
        const dueLimit=25;
        let dueCommitted={due_date:@json(request('due_date','')),task_type:@json(request('task_type',''))};
        async function loadDueTasks(silent = false) {
            const seq=++dueSeq, body=document.getElementById('due-table-body');
            if(!body)return;
            const url=new URL(@json(url('api/due-tasks')),location.origin);
            const query={...@json(request()->only('facility_id','display_id')), ...dueCommitted, search:document.getElementById('due-table-search').value.trim(),page:duePage,limit:dueLimit};
            Object.entries(query).forEach(([key,value])=>{if(value!==null&&value!=='')url.searchParams.set(key,value);});
            if(!silent) body.innerHTML='<tr><td colspan="8"><div data-pl-skeleton="table" role="status" aria-label="Loading due tasks…">Loading due tasks…</div></td></tr>';
            try {
                const payload=await Perfectlum.request(url.pathname+url.search);if(seq!==dueSeq)return;
                window.TableWorkspace?.record('due-tasks',url.pathname+url.search,payload);
                dueTotal=Number(payload.total||0);const rows=payload.data||[];
                body.innerHTML=rows.map(item=>`<tr><td><a href="{{ url('displays') }}/${Number(item.displayId)}">${Perfectlum.displayIdentity(item.displayName)}</a></td><td>${escapeHtml(item.wsName)}</td><td>${escapeHtml(item.wgName)}</td><td><button type="button" class="op-link" data-task-information="${Number(item.id)}" data-task-kind="${item.type==='qa_task'?'qa_task':'task'}">${escapeHtml(item.taskName)}</button></td><td>${escapeHtml(item.scheduleName)}</td><td>${renderBadge(item.dueAt,item.dueColor||'neutral')}</td><td>${renderBadge(item.status,item.statusColor||'neutral')}</td><td>${renderTaskActions(item)}</td></tr>`).join('')||'<tr><td colspan="8">No due tasks match these filters.</td></tr>';
                document.getElementById('due-table-count').textContent=`${dueTotal} matching tasks`;
                document.getElementById('due-table-page').textContent=`Page ${duePage} / ${Math.max(1,Math.ceil(dueTotal/dueLimit))}`;
                document.getElementById('due-table-prev').disabled=duePage<=1;
                document.getElementById('due-table-next').disabled=duePage*dueLimit>=dueTotal;
                window.lucide?.createIcons();
            }catch(error){if(silent)throw error;if(seq===dueSeq)body.innerHTML=`<tr><td colspan="8">${escapeHtml(error.message||'Unable to load tasks.')}</td></tr>`;}
        }
        const unregisterDueTasks = window.RemoteRefresh?.register('due-tasks',{root:'#due-table-body',clock:true,refresh:()=>loadDueTasks(true)});

        function initDueTasksGrid() {
            if(!document.getElementById('due-table-body'))return;
            document.getElementById('due-table-search').addEventListener('input',()=>{clearTimeout(dueTimer);dueTimer=setTimeout(()=>{duePage=1;loadDueTasks();},250);});
            document.getElementById('due-filter-controls').addEventListener('submit',event=>{event.preventDefault();dueCommitted=Object.fromEntries(new FormData(event.target));duePage=1;loadDueTasks();});
            document.getElementById('due-table-prev').addEventListener('click',()=>{if(duePage>1){duePage--;loadDueTasks();}});
            document.getElementById('due-table-next').addEventListener('click',()=>{if(duePage*dueLimit<dueTotal){duePage++;loadDueTasks();}});
            loadDueTasks();
        }
        function reloadDueTasksGrid(){duePage=1;loadDueTasks();}

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        window.deleteDueTask = deleteDueTask;
        window.addEventListener('task-saved', reloadDueTasksGrid);
        window.dashboardPageCleanup = () => {
            ++dueSeq;
            clearTimeout(dueTimer);
            unregisterDueTasks?.();
            window.removeEventListener('task-saved', reloadDueTasksGrid);
            delete window.deleteDueTask;
        };
        document.readyState === 'loading'
            ? document.addEventListener('DOMContentLoaded', initDueTasksGrid)
            : initDueTasksGrid();
    })();
</script>

@include('common.navigations.footer')

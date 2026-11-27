@once
<style>
.pref-review{margin:0 0 18px;border:1px solid #e2c78c;border-radius:14px;background:#fffcf5;color:#243347;font-size:14px}.pref-review summary{cursor:pointer;padding:13px 16px;font-weight:600}.pref-review-body{padding:0 16px 16px}.pref-review-body>p{margin:0 0 14px;color:#687789}.pref-review-card{padding:14px;background:#fff;border:1px solid #dce3ea;border-radius:10px;margin:10px 0}.pref-review-card h4{font-size:14px;margin:0 0 10px}.pref-review-card table{width:100%;table-layout:fixed;border-collapse:collapse}.pref-review-card th,.pref-review-card td{text-align:left;padding:8px;border-bottom:1px solid #edf0f4;overflow-wrap:anywhere;vertical-align:top}.pref-review-card th{font-size:12px;color:#627389;font-weight:500}.pref-review-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.pref-review-actions button{border:1px solid #bccbd8;border-radius:8px;padding:7px 12px;background:#fff;font-weight:600;color:#145a7a}.pref-review-actions button:disabled{opacity:.5;cursor:not-allowed}.pref-review-error{color:#a32828;margin:8px 0}.pref-review-note{font-size:12px;color:#687789}
</style>
<script>
window.PreferenceConflictReview = (() => {
    const tokens = new WeakMap();
    const node = (tag,text,cls) => {const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;};
    const labels={WhiteLevel:'Maximum luminance',BlackLevel:'Minimum luminance',SetWhiteLevel:'Maximum target enabled',SetBlackLevel:'Minimum target enabled',AdjustColorTemperature:'White point enabled',ColorTemperature:'White point (K)',ColorTemperatureAdjustment:'White point mode',ColorX:'White x',ColorY:'White y',CalibrationPresents:'Calibration preset',CalibrationType:'Response',UsedRegulation:'Regulation',UsedClassification:'Display category',ResponsiblePersonName:'Responsible person',ResponsiblePersonAddress:'Address',ResponsiblePersonCity:'City',ResponsiblePersonEmail:'Email',ResponsiblePersonPhoneNumber:'Phone'};
    const display = value => value===undefined ? 'Not reported' : value==='' ? '(empty)' : String(value);
    const clear = host => {if(!host)return;tokens.set(host,{});host.replaceChildren();};
    async function mountIndex(host, open) {
        if(!host)return;
        try {
            const response=await fetch('/app-settings/conflicts',{headers:{Accept:'application/json'}});
            if(!response.ok)throw new Error('Unable to check pending sync changes. Reload to retry.');
            const payload=await response.json();host.replaceChildren();host.hidden=!payload.total;
            if(!payload.total)return;
            const details=node('details',undefined,'pref-review');details.open=payload.total<=3;
            details.append(node('summary',`Sync review · ${payload.total} workstation${payload.total===1?'':'s'}`));
            const body=node('div',undefined,'pref-review-body');const actions=node('div',undefined,'pref-review-actions');
            for(const item of payload.items){const button=node('button',`${item.name} (${item.conflicts})`);button.type='button';button.addEventListener('click',()=>open(Number(item.id)));actions.append(button);}
            body.append(actions);if(payload.total>payload.items.length)body.append(node('p','More workstations have pending reviews. Open their settings to review them.','pref-review-note'));
            details.append(body);host.append(details);
        }catch(e){host.hidden=false;host.replaceChildren(node('p',e.message,'pref-review-error'));}
    }
    async function mount(host, workstationId, options={}) {
        if(!host)return;
        const token={};tokens.set(host,token);host.replaceChildren();
        try {
            const response=await fetch(`/app-settings/conflicts/ws-${Number(workstationId)}`,{headers:{Accept:'application/json'}});
            if(!response.ok)throw new Error('Unable to load sync review. Reopen these settings before editing.');
            const payload=await response.json();if(tokens.get(host)!==token)return;
            if(!payload.conflicts?.length)return;
            const details=node('details',undefined,'pref-review');details.open=true;
            details.append(node('summary',`Sync changes need review · ${payload.conflicts.length}`));
            const body=node('div',undefined,'pref-review-body');body.append(node('p','Both versions are saved. Choose which values to use.'));
            for(const conflict of payload.conflicts){
                const card=node('section',undefined,'pref-review-card');card.append(node('h4',conflict.label));
                const table=node('table');const head=node('tr');for(const label of ['Setting','Web','PC'])head.append(node('th',label));const thead=node('thead');thead.append(head);table.append(thead);
                const tbody=node('tbody');const names=[...new Set([...Object.keys(conflict.web),...Object.keys(conflict.client)])];
                for(const name of names){const row=node('tr');row.append(node('td',labels[name]||name.replace(/([a-z])([A-Z])/g,'$1 $2')),node('td',display(conflict.web[name])),node('td',display(conflict.client[name])));tbody.append(row);}table.append(tbody);card.append(table);
                const note=node('p',conflict.policy_managed?'Managed by a policy. Review its assignment.':'The PC edit time is unavailable.', 'pref-review-note');note.title='The server records when the values arrive, not when they were edited offline.';card.append(note);
                const error=node('p','', 'pref-review-error');error.setAttribute('role','status');error.setAttribute('aria-live','polite');
                const actions=node('div',undefined,'pref-review-actions');
                for(const [choice,label]of [['web','Use web values'],['client','Use PC values']]){
                    const button=node('button',label);button.type='button';button.disabled=conflict.policy_managed||(choice==='client'&&!conflict.client_complete);
                    button.addEventListener('click',async()=>{
                        if(options.hasUnsaved?.()){error.textContent='Save or discard your form edits before resolving this conflict.';return;}
                        const buttons=[...actions.querySelectorAll('button')];buttons.forEach(b=>b.disabled=true);error.textContent='';
                        try{
                            const result=await fetch(`/app-settings/conflicts/ws-${Number(workstationId)}/${conflict.id}`,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},body:JSON.stringify({choice,web_revision:conflict.web_revision,web_hash:conflict.web_hash})});
                            const data=await result.json();if(!result.ok)throw new Error(data.message||'The review changed. Reopen it before choosing.');
                            if(tokens.get(host)!==token)return;
                            if(options.resolved)await options.resolved();else await mount(host,workstationId,options);
                        }catch(e){error.textContent=e.message;buttons.forEach(b=>b.disabled=conflict.policy_managed||(b.textContent==='Use PC values'&&!conflict.client_complete));}
                    });actions.append(button);
                }
                card.append(actions,error);body.append(card);
            }
            details.append(body);host.append(details);
        }catch(e){if(tokens.get(host)===token){const message=node('p',e.message,'pref-review-error');message.setAttribute('role','alert');host.append(message);}}
    }
    return {mount,clear,mountIndex};
})();
</script>
@endonce

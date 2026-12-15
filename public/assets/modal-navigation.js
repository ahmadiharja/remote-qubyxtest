(() => {
    'use strict';
    if (window.PerfectlumModalNavigation) return;
    const paths={facility:'facilities-management',workgroup:'workgroups-management',workstation:'workstations-management',display:'displays-management',history:'history-reports'};
    const legacy=/^\/(display-settings|facility-info|workgroups-info|workstations-info|application-settings|histories)\/(\d+)\/?$/;
    const types={'display-settings':'display','facility-info':'facility','workgroups-info':'workgroup','workstations-info':'workstation','application-settings':'workstation','histories':'history'};
    let opener=null,autoKey='',queued=false;
    function target(href) {
        let u;try{u=new URL(href,location.href);}catch{return null;}
        if(u.origin!==location.origin)return null;
        const old=u.pathname.match(legacy);
        if(old)return {type:types[old[1]],id:Number(old[2]),tab:old[1]==='display-settings'?'settings':old[1]==='application-settings'?'edit':undefined};
        const mobile=u.pathname.match(/^\/m\/(facilities|workgroups|workstations|displays)\/(\d+)\/?$/);
        if(mobile)return {type:({facilities:'facility',workgroups:'workgroup',workstations:'workstation',displays:'display'})[mobile[1]],id:Number(mobile[2])};
        const type=u.searchParams.get('modal_type'),id=Number(u.searchParams.get('modal_id'));
        if(!Object.hasOwn(paths,type)||!Number.isSafeInteger(id)||id<=0)return null;
        const expected='/'+paths[type];
        if(u.pathname!==expected && !/^\/m\/(facilities|workgroups|workstations|displays)$/.test(u.pathname))return null;
        return {type,id,tab:u.searchParams.get('modal_tab')||undefined};
    }
    function url(detail) {
        const u=new URL('/'+paths[detail.type],location.origin);
        u.searchParams.set('modal_type',detail.type);u.searchParams.set('modal_id',detail.id);
        if(detail.tab)u.searchParams.set('modal_tab',detail.tab);
        return u.toString();
    }
    async function open(detail) {
        if(!detail||!Object.hasOwn(paths,detail.type)||!Number.isSafeInteger(Number(detail.id))||Number(detail.id)<=0)return;
        if(document.querySelector('#asset-pane[open]') && window.PerfectlumAssetPane) {
            window.PerfectlumAssetPane.navigate(()=>open(detail));return;
        }
        opener=document.activeElement;
        try {
            if(location.pathname.startsWith('/m/') && detail.type!=='history') {
                const method={facility:'MobileFacilityModal',workgroup:'MobileWorkgroupModal',workstation:'MobileWorkstationModal',display:'MobileDisplayModal'}[detail.type];
                if(window[method]?.open){window[method].open(detail.id);return;}
            }
            const source = location.href;
            const loader = window.PerfectlumHierarchyModalLoader;
            const lum = document.body.classList.contains('theme-lum');
            if(lum && loader && detail.type==='workstation' && detail.tab==='edit' && document.querySelector('.pl-entity-detail')) {
                await loader.load({quiet:true});
                await loader.editorReady;
                if(location.href!==source)return;
                if(!window.PerfectlumWorkstationEditor)throw new Error('Unable to load workstation settings. Reload and try again.');
                window.PerfectlumWorkstationEditor.open(Number(detail.id));
                return;
            }
            if(detail.type==='history') {
                if(loader){
                    await loader.load({quiet:lum});
                    if(location.href!==source)return;
                    window.dispatchEvent(new CustomEvent('open-hierarchy-report',{detail:{id:Number(detail.id),title:'Report summary'}}));return;
                }
                // Mobile reports keep their own workspace and authorization flow.
                const u=new URL('/history-reports',location.origin);u.searchParams.set('history_id',detail.id);location.assign(u);return;
            }
            await window.PerfectlumHierarchyModalLoader?.load();
            if(!document.querySelector('[data-hierarchy-modal-root]'))throw new Error('Unable to load detail panel.');
            window.dispatchEvent(new CustomEvent('open-hierarchy',{detail:{...detail,id:Number(detail.id)}}));
        }catch(error){if(error?.name!=='AbortError')window.notify?.('failed',error.message||'Unable to open details.');}
    }
    function openUrl(href) {const detail=target(href);if(!detail)return false;void open(detail);return true;}
    window.PerfectlumModalNavigation={open,openUrl,target,url};
    if(window.PerfectlumHistoryModal)window.PerfectlumHistoryModal.open=(id,title)=>open({type:'history',id:Number(id),title});
    document.addEventListener('click',event=>{
        const link=event.target.closest?.('a[href]');
        if(!link||event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||link.hasAttribute('download')||link.target==='_blank')return;
        const detail=target(link.href);if(!detail)return;
        event.preventDefault();event.stopImmediatePropagation();void open(detail);
    },true);
    function autoOpen() {
        queued=false;
        const detail=target(location.href),key=location.pathname+location.search;
        if(!detail||key===autoKey)return;
        // Wait for the shared desktop shell or the existing mobile modal API.
        if(!window.PerfectlumHierarchyModalLoader&&!location.pathname.startsWith('/m/'))return;
        autoKey=key;void open(detail);
    }
    const schedule=()=>{if(!queued){queued=true;setTimeout(autoOpen,80);}};
    new MutationObserver(schedule).observe(document.body,{childList:true,subtree:true});
    window.addEventListener('popstate',()=>{autoKey='';schedule();});
    window.addEventListener('hierarchy-closed',event=>{
        opener?.isConnected&&opener.focus({preventScroll:true});
        const u=new URL(location.href);
        const active=target(u);
        if(active && (!event.detail?.type || active.type===event.detail.type)){['modal_type','modal_id','modal_tab'].forEach(k=>u.searchParams.delete(k));history.replaceState(history.state,'',u);autoKey=location.pathname+location.search;}
    });
    schedule();
})();

import React, { createContext, useContext, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ReactFlow, ReactFlowProvider, Handle, Position, Background, BackgroundVariant, useReactFlow } from '@xyflow/react';
import { Building2, Layers3, Monitor, ChevronRight, ChevronDown, Plus, MoreHorizontal, Trash2, ArrowDownToLine } from 'lucide-react';
import '@xyflow/react/dist/style.css';

const WIDTH = 232;
const HEIGHT = 112;
const X_STEP = 268;
const Y_GAP = 20;
const ICONS = { facility: Building2, workgroup: Layers3, workstation: Monitor };
const TYPE = { facility: 'Facility', workgroup: 'Workgroup', workstation: 'Workstation' };
const PolicyMapInteraction = createContext(null);

function initialExpansion(items) {
    const groups = items.filter((item) => item.type === 'workgroup');
    const expanded = new Set();
    // Small organizations open at a useful level without flooding large canvases.
    if (groups.length <= 4) {
        for (const item of items.filter((item) => item.type === 'facility')) expanded.add(`facility-${item.id}`);
        if (items.length <= 6) for (const group of groups) expanded.add(`workgroup-${group.id}`);
    }
    return expanded;
}

function PolicyTarget({ data: spec }) {
    const interaction = useContext(PolicyMapInteraction);
    const data = { ...interaction, ...spec };
    const [menuOpen, setMenuOpen] = useState(false);
    const menuRef = useRef(null);
    const menuButton = useRef(null);
    useEffect(() => {
        if (!menuOpen) return;
        const close = (event) => { if (!menuRef.current?.contains(event.target)) setMenuOpen(false); };
        document.addEventListener('pointerdown', close);
        menuRef.current?.querySelector('[role="menuitem"]')?.focus({ preventScroll: true });
        return () => document.removeEventListener('pointerdown', close);
    }, [menuOpen]);
    const item = data.item;
    const Icon = ICONS[item.type];
    const key = `${item.type}-${item.id}`;
    const eligible = data.dragPolicy && data.canDrop(item);
    const isDrop = data.dropKey === key;
    const status = item.status || null;
    const tone = status?.state === 'blocked' || status?.state === 'conflict' ? 'danger' : 'normal';
    return <div className={`np-map-node np-map-node--${item.type}${eligible ? ' is-eligible' : ''}${data.dragPolicy && !eligible ? ' is-ineligible' : ''}${isDrop ? ' is-drop' : ''}${data.highlightKey === key ? ' is-saved' : ''}`}
        data-policy-target data-policy-target-key={key}
        onDragOver={(event) => { if (!eligible) return; event.preventDefault(); event.dataTransfer.dropEffect = 'copy'; data.setDropKey(key); }}
        onDragLeave={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) data.setDropKey((current) => current === key ? '' : current); }}
        onDrop={(event) => { event.preventDefault(); event.stopPropagation(); data.setDropKey(''); data.onDrop(event, item); }}>
        <Handle id="target" type="target" position={Position.Left} className="np-map-handle" isConnectable={false} />
        <div className="np-map-node-head">
            <span className={`np-map-icon np-map-icon--${item.type}`}><Icon size={15} strokeWidth={1.9}/></span>
            <span className="np-map-type">{TYPE[item.type]}</span>
            {data.childCount > 0 && <button type="button" className="np-map-expand nodrag nopan" aria-label={`${data.expanded ? 'Collapse' : 'Expand'} ${item.name}`} aria-expanded={data.expanded} onClick={(event) => { event.stopPropagation(); data.toggle(key); }}>
                {data.expanded ? <ChevronDown size={16}/> : <ChevronRight size={16}/>}<span className="np-map-count">{data.childCount}</span>
            </button>}
        </div>
        <strong className="np-map-name" title={item.name}>{item.name}</strong>
        <div className="np-map-node-foot">
            {item.source ? <span className={`np-map-policy np-map-policy--${item.source.managedDefault ? 'managed' : item.source.inherited ? 'inherited' : 'direct'}`} title={`${item.source.policy_name} · v${item.source.policy_version}`}>
                <span className="np-map-policy-dot"/>{item.source.managedDefault ? 'Qubyx default' : item.source.inherited ? 'Inherited' : 'Direct'}<span className="np-map-policy-name">{item.source.policy_name}</span>
            </span> : <span className="np-map-unassigned">No policy</span>}
            {item.type === 'workstation' && status && <span className={`np-map-state np-map-state--${tone}`} title={status.reason || data.stateText(status)}>{data.stateText(status)}</span>}
        </div>
        <div className="np-map-actions nodrag nopan">
            {data.canWrite && item.source && !item.source.inherited && !item.source.managedDefault && <div ref={menuRef} className="np-map-menu-wrap" onKeyDown={(event) => {
                if (event.key === 'Escape') { event.stopPropagation(); setMenuOpen(false); menuButton.current?.focus(); }
                if (event.key === 'Tab') setMenuOpen(false);
            }}>
                <button ref={menuButton} type="button" className="np-map-menu-toggle" aria-label={`Policy actions for ${item.name}`} aria-haspopup="menu" aria-expanded={menuOpen} onClick={() => setMenuOpen((open) => !open)}><MoreHorizontal size={16}/></button>
                {menuOpen && <div className="np-map-menu" role="menu" aria-label={`Policy actions for ${item.name}`}><button type="button" role="menuitem" className="np-map-action--remove" onClick={() => { setMenuOpen(false); menuButton.current?.focus(); data.onRemove(item.source); }}><Trash2 size={14}/> Remove override</button></div>}
            </div>}
            {data.canWrite && item.type === 'workstation' && status?.state === 'conflict' && <button type="button" className="np-map-action" onClick={() => data.onReapply(item)} aria-label={`Reapply settings to ${item.name}`}>Reapply</button>}
            {data.canWrite && data.canAttach(item) && <button type="button" className="np-map-action np-map-action--attach" onClick={() => data.onAttach(item)} aria-label={`Attach selected policy to ${item.name}`} title="Attach selected policy"><Plus size={13}/> Attach</button>}
        </div>
        {isDrop && <div className="np-map-drop-prompt"><ArrowDownToLine size={14}/><span>Release to attach</span></div>}
        <Handle id="source" type="source" position={Position.Right} className="np-map-handle" isConnectable={false} />
    </div>;
}

const NODE_TYPES = { target: React.memo(PolicyTarget) };

function layout(items, expanded, query) {
    const byKey = new Map(items.map((item) => [`${item.type}-${item.id}`, item]));
    const children = new Map();
    for (const item of items) {
        const parentKey = item.type === 'workgroup' ? `facility-${item.facilityId}` : item.type === 'workstation' ? `workgroup-${item.workgroupId}` : null;
        if (parentKey) children.set(parentKey, [...(children.get(parentKey) || []), item]);
    }
    const search = query.trim().toLocaleLowerCase();
    const matched = new Set();
    if (search) for (const item of items) if (item.name.toLocaleLowerCase().includes(search)) {
        matched.add(`${item.type}-${item.id}`);
        if (item.type === 'workstation') matched.add(`workgroup-${item.workgroupId}`);
        if (item.type !== 'facility') matched.add(`facility-${item.facilityId}`);
    }
    const isVisible = (item) => !search || matched.has(`${item.type}-${item.id}`);
    const canExpand = (key) => search ? [...(children.get(key) || [])].some(isVisible) : expanded.has(key);
    const subtreeHeight = (item) => {
        const key = `${item.type}-${item.id}`;
        const descendants = canExpand(key) ? (children.get(key) || []).filter(isVisible) : [];
        if (!descendants.length) return HEIGHT;
        return Math.max(HEIGHT, descendants.reduce((sum, child) => sum + subtreeHeight(child), 0) + Y_GAP * (descendants.length - 1));
    };
    const specs = [];
    const edges = [];
    const place = (item, top, depth, parent = null) => {
        const key = `${item.type}-${item.id}`;
        const height = subtreeHeight(item);
        // Keep the parent anchored when a branch opens; its descendants grow downward.
        specs.push({ key, item, depth, x: depth * X_STEP, y: top, expanded: canExpand(key), childCount: (children.get(key) || []).length });
        if (parent) edges.push({ id: `${parent}-${key}`, source: parent, target: key, type: 'smoothstep', sourceHandle: 'source', targetHandle: 'target', className: 'np-map-edge' });
        if (canExpand(key)) {
            let cursor = top;
            for (const child of (children.get(key) || []).filter(isVisible)) {
                place(child, cursor, depth + 1, key);
                cursor += subtreeHeight(child) + Y_GAP;
            }
        }
        return height;
    };
    let cursor = 0;
    for (const facility of items.filter((item) => item.type === 'facility' && isVisible(item))) {
        cursor += place(facility, cursor, 0) + Y_GAP;
    }
    return { specs, edges, byKey };
}

function MapContent({ controller, data }) {
    const flow = useReactFlow();
    const [expanded, setExpanded] = useState(() => initialExpansion(data.items));
    const [dropKey, setDropKey] = useState('');
    useEffect(() => { if (!data.dragPolicy) setDropKey(''); }, [data.dragPolicy]);
    const firstLayout = useRef(true);
    const centeredHighlight = useRef('');
    const reducedMotion = useMemo(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches, []);
    // Alpine supplies fresh item objects for interaction updates. Keep the graph
    // objects stable until organization/source data actually changes: React Flow
    // otherwise discards measured dimensions and handles on every drag update.
    const itemsKey = useMemo(() => JSON.stringify(data.items), [data.items]);
    const layoutData = useMemo(() => layout(data.items, expanded, data.search), [itemsKey, expanded, data.search]);
    const topologyKey = layoutData.specs.map((entry) => entry.key).join('|');
    const nodes = useMemo(() => layoutData.specs.map((spec) => ({
        id: spec.key, type: 'target', position: { x: spec.x, y: spec.y }, draggable: false, selectable: false,
        width: WIDTH, height: HEIGHT,
        style: { width: WIDTH, height: HEIGHT, pointerEvents: 'all' },
        data: spec,
    })), [layoutData]);
    const interaction = useMemo(() => ({
        ...data, dropKey, setDropKey,
        toggle: (key) => setExpanded((current) => { const next = new Set(current); if (next.has(key)) next.delete(key); else next.add(key); return next; }),
    }), [data, dropKey]);
    useEffect(() => {
        if (!data.highlightKey) return;
        const highlighted = layoutData.byKey.get(data.highlightKey);
        if (!highlighted) return;
        setExpanded((current) => {
            const next = new Set(current);
            if (highlighted.type === 'workstation') next.add(`workgroup-${highlighted.workgroupId}`);
            if (highlighted.type !== 'facility') next.add(`facility-${highlighted.facilityId}`);
            return next.size === current.size ? current : next;
        });
    }, [data.highlightKey, layoutData.byKey]);
    useEffect(() => {
        if (!data.highlightKey || centeredHighlight.current === data.highlightKey) return;
        const spec = layoutData.specs.find((entry) => entry.key === data.highlightKey);
        if (!spec) return;
        centeredHighlight.current = data.highlightKey;
        flow.setCenter(spec.x + WIDTH / 2, spec.y + HEIGHT / 2, { zoom: 0.9, duration: reducedMotion ? 0 : 320 });
    }, [data.highlightKey, layoutData.specs, flow, reducedMotion]);
    useEffect(() => {
        controller.api = {
            fit: () => flow.fitView({ padding: 0.18, minZoom: 0.38, maxZoom: 1, duration: reducedMotion ? 0 : 280 }),
            zoomIn: () => flow.zoomIn({ duration: reducedMotion ? 0 : 180 }), zoomOut: () => flow.zoomOut({ duration: reducedMotion ? 0 : 180 }),
            reset: () => { setExpanded(new Set()); flow.setViewport({ x: 30, y: 30, zoom: 1 }, { duration: reducedMotion ? 0 : 220 }); },
        };
        return () => { controller.api = null; };
    }, [flow, controller, reducedMotion]);
    useEffect(() => {
        if (!layoutData.specs.length) return;
        const timer = window.setTimeout(() => {
            if (firstLayout.current) {
                const mapWidth = controller.container.clientWidth;
                // Fit the initial compact tree, while keeping large scopes readable.
                if (layoutData.specs.length <= 8 && mapWidth >= 600) flow.fitView({ padding: 0.12, minZoom: 0.65, maxZoom: 1, duration: 0 });
                else flow.setViewport({ x: 24, y: 24, zoom: 1 }, { duration: 0 });
                firstLayout.current = false;
            } else if (data.search.trim() && layoutData.specs.length <= 8) flow.fitView({ padding: 0.16, minZoom: 0.38, maxZoom: 1, duration: reducedMotion ? 0 : 220 });
        }, 60);
        return () => window.clearTimeout(timer);
    }, [topologyKey, data.search, flow, reducedMotion]);
    return <PolicyMapInteraction.Provider value={interaction}><ReactFlow nodes={nodes} edges={layoutData.edges} nodeTypes={NODE_TYPES} className="np-map-flow"
        nodesConnectable={false} edgesReconnectable={false} elementsSelectable={false}
        panOnDrag={!data.dragPolicy} zoomOnScroll={!data.dragPolicy} zoomOnPinch={!data.dragPolicy} zoomOnDoubleClick={false}
        autoPanOnNodeDrag={false} autoPanOnConnect={false}
        minZoom={0.25} maxZoom={1.55} proOptions={{ hideAttribution: true }}>
        <Background variant={BackgroundVariant.Dots} gap={22} size={1} className="np-map-background" />
    </ReactFlow>{!layoutData.specs.length && <div className="np-map-no-results" role="status"><strong>No matching targets</strong><span>Try another Facility, Workgroup, or Workstation name.</span></div>}</PolicyMapInteraction.Provider>;
}

export function createNativePolicyMap(container, data) {
    const root = createRoot(container);
    const controller = { api: null, container };
    let destroyed = false;
    const render = (next) => { if (!destroyed) root.render(<ReactFlowProvider><MapContent controller={controller} data={next}/></ReactFlowProvider>); };
    render(data);
    return {
        update: render,
        fit: () => controller.api?.fit(), zoomIn: () => controller.api?.zoomIn(), zoomOut: () => controller.api?.zoomOut(),
        reset: () => controller.api?.reset(),
        destroy() { if (!destroyed) { destroyed = true; root.unmount(); container.replaceChildren(); } },
    };
}

import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ReactFlow, ReactFlowProvider, Handle, Position, useReactFlow, Background, BackgroundVariant } from '@xyflow/react';
import { Building2, Layers3, Server, Monitor, ChevronDown, ChevronRight, ArrowUpRight, ListTree } from 'lucide-react';
import '@xyflow/react/dist/style.css';

const CARD_WIDTH = 218;
const CARD_HEIGHT = 102;
const COLUMN_GAP = 94;
const ROW_GAP = 34;
const COLUMN_STEP = CARD_WIDTH + COLUMN_GAP;
const ROW_STEP = CARD_HEIGHT + ROW_GAP;
const ICONS = { facility: Building2, workgroup: Layers3, workstation: Server, display: Monitor, summary: ListTree };
const LABELS = { facility: 'FACILITY', workgroup: 'WORKGROUP', workstation: 'WORKSTATION', display: 'DISPLAY', summary: 'MORE TO EXPLORE' };
const NODE_TYPES = { entity: React.memo(EntityCard) };

function sameId(a, b) {
    return a !== null && a !== undefined && b !== null && b !== undefined && String(a) === String(b);
}

function countDetail(count, singular, plural = `${singular}s`) {
    return `${count} ${count === 1 ? singular : plural}`;
}

function describeStructure(structure, expandedGroupId, expandedStationId, focusGroupId, focusStationId) {
    const specs = [];
    const links = [];
    const add = (spec, parentId = null) => {
        specs.push({ ...spec, parentId });
        if (parentId) links.push({ id: `${parentId}--${spec.id}`, source: parentId, target: spec.id, active: !!spec.active, danger: !!spec.danger });
    };
    const facility = { id: 'facility', kind: 'facility', name: structure?.facility?.name || 'Facility', detail: 'Structure root', x: 0, y: 0 };
    add(facility);
    const groupSpec = (group, y) => ({
        id: `workgroup-${group.id}`, kind: 'workgroup', entityId: group.id, name: group.name || 'Workgroup',
        x: COLUMN_STEP, y, active: !!group.active, current: !!group.active,
        danger: Number(group.currentIssueCount || group.attentionCount || 0) > 0,
        detail: countDetail(group.workstationCount ?? group.workstations?.length ?? 0, 'workstation'),
        action: 'expand', expanded: sameId(group.id, expandedGroupId),
    });
    const stationSpec = (station, y) => ({
        id: `workstation-${station.id}`, kind: 'workstation', entityId: station.id, name: station.name || 'Workstation',
        x: COLUMN_STEP * 2, y, active: !!station.active, current: !!station.active,
        danger: Number(station.currentIssueCount || station.attentionCount || 0) > 0,
        detail: countDetail(station.displayCount ?? station.displays?.length ?? 0, 'display'),
        action: 'expand', expanded: sameId(station.id, expandedStationId),
    });
    const summary = (kind, count, parentId, x, y) => add({
        id: `summary-${kind}`, kind: 'summary', summaryFor: kind,
        name: `${count} other ${count === 1 ? kind : `${kind}s`}`,
        detail: 'Click to browse', action: 'restore', x, y,
    }, parentId);
    const displays = (items, parentId, baseY) => items.forEach((display, index) => add({
        id: `display-${display.id}`, kind: 'display', entityId: display.id,
        name: display.name || 'Display', x: COLUMN_STEP * 3, y: baseY + index * ROW_STEP,
        active: !!display.active, current: !!display.active,
        danger: display.statusTone === 'danger',
        detail: display.statusLabel || (display.statusTone === 'danger' ? 'Needs attention' : 'Healthy'),
        context: display.connectedLabel || '', action: !display.active ? 'open' : null,
    }, parentId));

    const groups = Array.isArray(structure?.workgroups) ? structure.workgroups : null;
    if (groups) {
        const selectedGroup = groups.find((group) => sameId(group.id, expandedGroupId));
        if (!selectedGroup) {
            const anchorIndex = Math.max(0, groups.findIndex((group) => sameId(group.id, focusGroupId)));
            groups.forEach((group, index) => add(groupSpec(group, (index - anchorIndex) * ROW_STEP), facility.id));
            return { specs, links, focusKind: 'groups', focusY: 0 };
        }
        const selectedGroupId = `workgroup-${selectedGroup.id}`;
        add(groupSpec(selectedGroup, 0), facility.id);
        if (groups.length > 1) summary('workgroup', groups.length - 1, facility.id, COLUMN_STEP, -ROW_STEP);
        const stations = selectedGroup.workstations || [];
        const selectedStation = stations.find((station) => sameId(station.id, expandedStationId));
        if (selectedStation) {
            const selectedStationId = `workstation-${selectedStation.id}`;
            add(stationSpec(selectedStation, 0), selectedGroupId);
            if (stations.length > 1) summary('workstation', stations.length - 1, selectedGroupId, COLUMN_STEP * 2, -ROW_STEP);
            displays(selectedStation.displays || [], selectedStationId, 0);
            return { specs, links, focusKind: 'station', focusY: 0 };
        }
        const anchorIndex = Math.max(0, stations.findIndex((station) => sameId(station.id, focusStationId)));
        stations.forEach((station, index) => add(stationSpec(station, (index - anchorIndex) * ROW_STEP), selectedGroupId));
        return { specs, links, focusKind: 'stations', focusY: 0 };
    }

    const workgroup = { id: 'workgroup', kind: 'workgroup', name: structure?.workgroup?.name || 'Workgroup',
        x: COLUMN_STEP, y: 0, active: true, detail: 'Selected workgroup' };
    add(workgroup, facility.id);
    const stations = Array.isArray(structure?.workstations) ? structure.workstations : null;
    if (stations) {
        const selectedStation = stations.find((station) => sameId(station.id, expandedStationId));
        if (selectedStation) {
            const selectedStationId = `workstation-${selectedStation.id}`;
            add(stationSpec(selectedStation, 0), workgroup.id);
            if (stations.length > 1) summary('workstation', stations.length - 1, workgroup.id, COLUMN_STEP * 2, -ROW_STEP);
            displays(selectedStation.displays || [], selectedStationId, 0);
            return { specs, links, focusKind: 'station', focusY: 0 };
        }
        const anchorIndex = Math.max(0, stations.findIndex((station) => sameId(station.id, focusStationId)));
        stations.forEach((station, index) => add(stationSpec(station, (index - anchorIndex) * ROW_STEP), workgroup.id));
        return { specs, links, focusKind: 'stations', focusY: 0 };
    }
    const workstation = { id: 'workstation', kind: 'workstation', name: structure?.workstation?.name || 'Workstation',
        x: COLUMN_STEP * 2, y: 0, active: true, detail: 'Selected workstation' };
    add(workstation, workgroup.id);
    displays(structure?.displays || [], workstation.id, 0);
    return { specs, links, focusKind: 'station', focusY: 0 };
}

function EntityCard({ id, data }) {
    const Icon = ICONS[data.kind] || Monitor;
    return <div className={`structure-entity structure-entity--${data.kind}${data.action ? ' has-action' : ''}${data.active ? ' is-active' : ''}${data.current ? ' is-current' : ''}${data.expanded ? ' is-expanded' : ''}${data.danger ? ' is-danger' : ''}`}
        title={`${LABELS[data.kind]}: ${data.name}${data.context ? ` · ${data.context}` : ''}`}>
        <Handle id="target" type="target" position={Position.Left} className="structure-entity-handle" isConnectable={false} />
        <div className="structure-entity-top">
            <span className="structure-entity-icon"><Icon size={17} strokeWidth={1.75} /></span>
            <span className="structure-entity-kind">{LABELS[data.kind]}</span>
            {data.kind !== 'summary' && <span className={`structure-entity-status${data.danger ? ' is-danger' : ''}`} aria-label={data.danger ? 'Needs attention' : 'Healthy'} />}
        </div>
        <div className="structure-entity-name">{data.name}</div>
        <div className="structure-entity-bottom">
            <span className="structure-entity-detail">{data.detail}</span>
            {data.current && <span className="structure-entity-current">Current</span>}
            {data.action && <button type="button" className="structure-entity-action nodrag nopan"
                aria-label={`${data.action === 'open' ? 'Open' : data.action === 'restore' ? 'Browse' : data.expanded ? 'Collapse' : 'Expand'} ${data.name}`}
                title={data.action === 'open' ? 'Open details' : data.action === 'restore' ? 'Browse other items' : data.expanded ? 'Collapse' : 'Explore'}
                onClick={(event) => { event.stopPropagation(); data.onAction?.(id); }}>
                {data.action === 'open' ? <ArrowUpRight size={15} /> : data.expanded ? <ChevronDown size={16} /> : <ChevronRight size={16} />}
            </button>}
        </div>
        <Handle id="source" type="source" position={Position.Right} className="structure-entity-handle" isConnectable={false} />
    </div>;
}

function StructureMap({ controller, structure, expandedWorkgroupId, expandedWorkstationId }) {
    const instance = useReactFlow();
    const [nodes, setNodes] = useState([]);
    const [edges, setEdges] = useState([]);
    const nodesRef = useRef([]);
    const visibleRef = useRef([]);
    const frameRef = useRef(null);
    const viewportTimerRef = useRef(null);
    const initialViewRef = useRef(false);
    const focusGroupRef = useRef(null);
    const focusStationRef = useRef(null);
    const callbacksRef = useRef(controller.callbacks);
    callbacksRef.current = controller.callbacks;
    nodesRef.current = nodes;
    const reducedMotion = useMemo(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches, []);

    const action = useCallback((id) => {
        const spec = visibleRef.current.find((item) => item.id === id);
        if (!spec?.action) return;
        if (spec.action === 'open') {
            callbacksRef.current.onOpenDisplay?.(spec.entityId);
        } else if (spec.summaryFor === 'workgroup' || spec.kind === 'workgroup') {
            const next = spec.summaryFor === 'workgroup' || spec.expanded ? null : spec.entityId;
            if (spec.kind === 'workgroup') focusGroupRef.current = spec.entityId;
            controller.setExpandedGroup(next);
            callbacksRef.current.onExpandedWorkgroupChange?.(next);
            callbacksRef.current.onExpandedWorkstationChange?.(null);
        } else if (spec.summaryFor === 'workstation' || spec.kind === 'workstation') {
            const next = spec.summaryFor === 'workstation' || spec.expanded ? null : spec.entityId;
            if (spec.kind === 'workstation') focusStationRef.current = spec.entityId;
            controller.setExpandedStation(next);
            callbacksRef.current.onExpandedWorkstationChange?.(next);
        }
    }, [controller]);

    const focus = useCallback((layout, duration = 440) => {
        const width = controller.container.clientWidth;
        const height = controller.container.clientHeight;
        if (!width || !height || !layout.specs.length) return;
        const maxColumn = layout.focusKind === 'station' && layout.specs.some((spec) => spec.kind === 'display') ? 3
            : layout.focusKind === 'groups' ? 1 : 2;
        const contentWidth = maxColumn * COLUMN_STEP + CARD_WIDTH;
        const zoom = Math.min(1, Math.max(0.78, (width - 110) / contentWidth));
        const x = Math.max(40, (width - contentWidth * zoom) / 2);
        const hasEarlierRows = layout.specs.some((spec) => spec.y < 0);
        // The toolbar occupies the upper right of the canvas; summaries sit one row above the selected path.
        const top = hasEarlierRows
            ? Math.min(225, Math.max(120, height - (CARD_HEIGHT + ROW_STEP) * zoom - 28))
            : Math.min(100, Math.max(56, height * 0.16));
        const y = top - layout.focusY * zoom;
        instance.setViewport({ x, y, zoom }, { duration: reducedMotion ? 0 : duration });
    }, [controller, instance, reducedMotion]);

    useEffect(() => {
        controller.api = {
            fit: () => instance.fitView({ padding: 0.16, duration: reducedMotion ? 0 : 480, minZoom: 0.05, maxZoom: 1.1 }),
            getViewport: () => instance.getViewport(),
            setViewport: (viewport) => instance.setViewport(viewport, { duration: 0 }),
            zoomIn: () => instance.zoomIn({ duration: reducedMotion ? 0 : 220 }),
            zoomOut: () => instance.zoomOut({ duration: reducedMotion ? 0 : 220 }),
            autoLayout: () => focus(describeStructure(controller.structure, controller.expandedWorkgroupId,
                controller.expandedWorkstationId, focusGroupRef.current, focusStationRef.current)),
        };
        return () => { controller.api = null; };
    }, [controller, instance, reducedMotion, focus]);

    useEffect(() => {
        if (!focusGroupRef.current) focusGroupRef.current = expandedWorkgroupId || structure?.workgroups?.find((item) => item.active)?.id || structure?.workgroups?.[0]?.id || null;
        if (!focusStationRef.current) focusStationRef.current = expandedWorkstationId || structure?.workstations?.find((item) => item.active)?.id || structure?.workstations?.[0]?.id || null;
        if (expandedWorkgroupId) focusGroupRef.current = expandedWorkgroupId;
        if (expandedWorkstationId) focusStationRef.current = expandedWorkstationId;
        const layout = describeStructure(structure, expandedWorkgroupId, expandedWorkstationId,
            focusGroupRef.current, focusStationRef.current);
        visibleRef.current = layout.specs;
        cancelAnimationFrame(frameRef.current);
        clearTimeout(viewportTimerRef.current);
        const oldNodes = new Map(nodesRef.current.map((node) => [node.id, node]));
        const targets = layout.specs.map((spec) => {
            const parent = oldNodes.get(spec.parentId);
            const old = oldNodes.get(spec.id);
            return {
                id: spec.id, type: 'entity',
                position: old?.position || (parent ? { x: parent.position.x + COLUMN_STEP * 0.45, y: parent.position.y } : { x: spec.x, y: spec.y }),
                data: { ...spec, onAction: action }, draggable: false, selectable: false,
                style: { width: CARD_WIDTH, height: CARD_HEIGHT },
            };
        });
        setNodes(targets);
        setEdges(layout.links.map((link) => ({
            ...link, type: 'default', pathOptions: { curvature: 0.28 },
            sourceHandle: 'source', targetHandle: 'target', selectable: false, animated: false,
            className: `structure-link${link.active ? ' is-active' : ''}${link.danger ? ' is-danger' : ''}`,
            style: { stroke: link.danger ? '#d98595' : link.active ? '#5c9eee' : '#aab9c9', strokeWidth: link.active ? 1.7 : 1.25 },
        })));
        const changed = targets.some((node) => Math.abs(node.position.x - node.data.x) > 1 || Math.abs(node.position.y - node.data.y) > 1);
        if (changed && !reducedMotion) {
            const started = performance.now();
            const animate = (now) => {
                const progress = Math.min(1, (now - started) / 420);
                const eased = 1 - Math.pow(1 - progress, 3);
                setNodes(targets.map((node) => ({ ...node, position: {
                    x: node.position.x + (node.data.x - node.position.x) * eased,
                    y: node.position.y + (node.data.y - node.position.y) * eased,
                } })));
                if (progress < 1) frameRef.current = requestAnimationFrame(animate);
            };
            frameRef.current = requestAnimationFrame(animate);
        } else {
            setNodes(targets.map((node) => ({ ...node, position: { x: node.data.x, y: node.data.y } })));
        }
        viewportTimerRef.current = setTimeout(() => {
            focus(layout, initialViewRef.current ? 440 : 0);
            initialViewRef.current = true;
        }, initialViewRef.current ? 60 : 160);
        return () => { cancelAnimationFrame(frameRef.current); clearTimeout(viewportTimerRef.current); };
    }, [structure, expandedWorkgroupId, expandedWorkstationId, action, focus, reducedMotion]);

    const onMove = useCallback((event, viewport) => callbacksRef.current.onZoomChange?.(viewport.zoom), []);
    return <ReactFlow className="structure-react-flow" nodes={nodes} edges={edges} nodeTypes={NODE_TYPES}
        onMove={onMove} onNodeClick={(event, node) => action(node.id)}
        nodesConnectable={false} edgesReconnectable={false} elementsSelectable={false}
        panOnDrag={true} zoomOnScroll={true} zoomOnPinch={true} zoomOnDoubleClick={false}
        minZoom={0.05} maxZoom={2.2} proOptions={{ hideAttribution: true }}>
        <Background variant={BackgroundVariant.Dots} gap={25} size={1} color="#cdd9e5" />
    </ReactFlow>;
}

export function createStructureMapGraph({ container, structure, onOpenDisplay, onZoomChange,
    expandedWorkstationId = null, expandedWorkgroupId = null,
    onExpandedWorkstationChange, onExpandedWorkgroupChange }) {
    container.replaceChildren();
    const root = createRoot(container);
    const controller = {
        api: null, container, structure,
        callbacks: { onOpenDisplay, onZoomChange, onExpandedWorkstationChange, onExpandedWorkgroupChange },
        expandedWorkstationId: expandedWorkstationId ?? (Array.isArray(structure?.workstations)
            ? structure.workstations.find((item) => item.active)?.id ?? structure.workstations[0]?.id ?? null : null),
        expandedWorkgroupId,
        setExpandedGroup(value) { controller.expandedWorkgroupId = value; controller.expandedWorkstationId = null; render(); },
        setExpandedStation(value) { controller.expandedWorkstationId = value; render(); },
    };
    let destroyed = false;
    const render = () => {
        if (destroyed) return;
        root.render(<ReactFlowProvider><StructureMap controller={controller} structure={controller.structure}
            expandedWorkgroupId={controller.expandedWorkgroupId}
            expandedWorkstationId={controller.expandedWorkstationId} /></ReactFlowProvider>);
    };
    render();
    return {
        graph: null,
        updateStructure(nextStructure, { expandedWorkstationId: stationId, expandedWorkgroupId: groupId } = {}) {
            controller.structure = nextStructure;
            if (stationId !== undefined) controller.expandedWorkstationId = stationId;
            if (groupId !== undefined) controller.expandedWorkgroupId = groupId;
            render();
        },
        fit: () => controller.api?.fit(),
        getViewport: () => controller.api?.getViewport() || null,
        setViewport: (viewport) => controller.api?.setViewport(viewport),
        zoomIn: () => controller.api?.zoomIn(),
        zoomOut: () => controller.api?.zoomOut(),
        autoLayout: () => controller.api?.autoLayout(),
        destroy() { if (destroyed) return; destroyed = true; root.unmount(); container.replaceChildren(); },
    };
}

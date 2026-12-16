import { test } from 'node:test';
import assert from 'node:assert/strict';
import { build, ddlPlot, headlineMetrics, readingRows } from '../../resources/js/lib/lum-report-preview.js';

const line = (name, pairs) => ({name, points:pairs.map(([x,y]) => ({x,y}))});
const luminance = {
    name:'luminance', type:'line',
    lines:[line('Target',[[0,0.953012],[15,1.67365],[255,119.58]]),
        line('After',[[255,119.587],[0,0.952898],[15,1.67969]])],
};
const temperature = {
    name:'temperature', type:'line', horizontals:[{level:6502}],
    lines:[line('after',[[45,6537.626],[255,6514.359]])],
};
const delta = {
    name:'ΔE 2000 ab',type:'hist',horizontals:[{level:5},{level:7}],
    lines:[line('',[[45,.57318],[255,.11537]])],
};
const sections = [{
    name:'Target & Results',
    scores:[
        {name:'Color Temperature', measured:'6514K', limit:'6502K'},
        {name:'Result Max Luminance', measured:'119.59 cd/m2 (34.90 fL)'},
        {name:'DeltaE ab 2000 (average)', measured:'0.48'},
        {name:'DeltaE ab 2000 (max)',measured:'1.31'},
        {name:'AAPM GSDF Deviation', measured:'3.51%'},
    ]
}, {name:'luminance', graphs:[luminance,temperature,delta]}];
const render = (source=sections) => build(source, g => '<figure>'+g.name+'</figure>', String, 'AOC');

test('Report metrics use recorded values, units and client rounding, not limits or settings', () => {
    assert.deepEqual(headlineMetrics(sections).map(m=>[m.value,m.unit]), [['0.48',''],['1.31',''],['6514','K'],['119.6','cd/m²']]);
    assert.deepEqual(headlineMetrics([{name:'Target & Results',scores:[
        {name:'Color Temperature',measured:'-',limit:'6502K'},
        {name:'Result Max Luminance',measured:'34 fL'},
        {name:'DeltaE ab 2000 (max)',measured:'0,00',statusTone:'danger'},
    ]}]), [{label:'Maximum ΔE', value:'0.00',unit:'',failed:true}]);
});

test('Measurements align sparse readings by DDL, keep Before and omit unrelated axes', () => {
    const before = line('Before',[[0,1],[9,1.8]]);
    const rows=readingRows([{...luminance,lines:[before,...luminance.lines]},temperature,delta,
        {name:'dicom',lines:[line('Target',[[82.2,.02]])]}]);
    assert.deepEqual(rows.map(r=>r.ddl),[0,9,15,45,255]);
    assert.equal(rows[1].before,1.8);
    assert.equal(rows[1].measured,undefined);
    assert.equal(rows[2].delta,undefined);
    assert.equal(rows[3].temperature,6537.626);
    assert.equal(rows[4].delta,.11537);
    assert.equal(rows[4].measured,119.587);
    assert.equal(rows[2].deviation.toFixed(1),'0.4');
});

test('The preview marks actual DDLs instead of category indices, includes client limits and exact values', () => {
    const svg=ddlPlot(delta);
    assert.match(svg,/>45<\/text>/);
    assert.match(svg,/>255<\/text>/);
    assert.match(svg,/DDL 45 · ΔE 0.57/);
    assert.equal((svg.match(/stroke-dasharray/g)||[]).length,2);
    const kelvin=ddlPlot(temperature);
    assert.match(kelvin,/DDL 255 · 6514 K/);
    assert.match(kelvin,/<polyline /);
    assert.equal(ddlPlot(luminance),'');
    assert.equal(ddlPlot({...delta,lines:[line('',[[45,1],[45,2]])]}),'');
});

test('Zero, missing and inconsistent samples never create artificial comparisons', () => {
    const readings={name:'luminance',lines:[line('target',[[0,0],[1,5],[2,15]]),line('Measured',[[0,1],[1,0],[2,null]])]};
    const rows=readingRows([readings]);
    assert.equal(rows[0].deviation,undefined);
    assert.equal(rows[1].deviation,-100);
    assert.equal(rows[2].deviation,undefined);
    assert.deepEqual(readingRows([luminance,luminance]),[]);
    assert.deepEqual(readingRows([{name:'Luminance',lines:[line('After',[[1,1],[1,2]])]}]),[]);
});

test('Chart views retain the original PDF series and list delta and temperature first', () => {
    const snapshot=JSON.stringify(sections);
    const result=render();
    assert.equal(JSON.stringify(sections),snapshot);
    assert.equal((result.header.match(/role="tab"/g)||[]).length,3);
    assert.match(result.panels,/Target 6502 K/);
    assert.match(result.panels,/Limits 5 \/ 7/);
    assert.match(result.panels,/<td>\+0.4<\/td>/);
    assert.ok(result.panels.indexOf('ΔE 2000 by DDL') < result.panels.indexOf('Luminance</figure>'));
    assert.notEqual(result.overviewAttributes,render().overviewAttributes);
});

test('No empty chart or measurement tabs for text, ICC, or incomplete reports', () => {
    assert.equal(render([sections[0]]),null);
    assert.equal(render([{graphs:[{name:'empty', lines:[line('After',[])]}]}]),null);
    const result=render([{graphs:[{name:'Profile Conformance',type:'chhist',lines:[line('',[[0,1]])]}]}]);
    assert.match(result.header,/data-rr-tab="charts"/);
    assert.doesNotMatch(result.header,/data-rr-tab="measurements"/);
});

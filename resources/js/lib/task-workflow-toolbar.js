import '../../css/task-workflow-toolbar.css';

const targets = [
    '.location-picker-row > button[data-location-action="select"]',
    '.location-picker-trigger',
    '.task-display-control > button:first-child',
    '.scheduler-table-filter-trigger',
    '#calibrate-displays-options label',
    '#schedule-displays-options label',
].join(',');
const animations = new WeakMap();
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function textTarget(node) {
    const control = node instanceof Element ? node.closest(targets) : null;
    if (!control?.closest('.task-workflow-compact')) return null;
    return control.querySelector('.location-picker-row-label, .location-picker-trigger-text, #calibrate-displays-label, #schedule_displays_label, .scheduler-table-filter-trigger-label') || control;
}

function stop(text) {
    animations.get(text)?.cancel();
    animations.delete(text);
    text.classList.remove('workflow-text-moving');
}

function reveal(text) {
    stop(text);
    text.title = text.textContent.trim();
    if (reducedMotion.matches) return;
    let track = text.querySelector(':scope > .workflow-text-track');
    if (!track) {
        track = document.createElement('span');
        track.className = 'workflow-text-track';
        track.append(...text.childNodes);
        text.append(track);
        text.classList.add('workflow-text-window');
    }
    const available = text.clientWidth - parseFloat(getComputedStyle(text).paddingLeft || 0) - parseFloat(getComputedStyle(text).paddingRight || 0);
    const overflow = track.getBoundingClientRect().width - available;
    if (overflow <= 1) return;
    text.classList.add('workflow-text-moving');
    const animation = track.animate([
        { transform: 'translateX(0)' },
        { transform: `translateX(-${Math.ceil(overflow)}px)` },
    ], { duration: Math.max(1600, overflow / 32 * 1000), delay: 400, easing: 'linear', fill: 'forwards' });
    animations.set(text, animation);
}

document.addEventListener('pointerover', (event) => {
    const text = textTarget(event.target);
    if (text && !text.contains(event.relatedTarget)) reveal(text);
});
document.addEventListener('pointerout', (event) => {
    const text = textTarget(event.target);
    if (text && !text.contains(event.relatedTarget)) stop(text);
});
document.addEventListener('focusin', (event) => {
    const text = textTarget(event.target);
    if (text) reveal(text);
});
document.addEventListener('focusout', (event) => {
    const text = textTarget(event.target);
    if (text) stop(text);
});

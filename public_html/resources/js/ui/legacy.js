/**
 * Retoques del contenido legacy en el layout moderno (solo presentación: no cambia textos, ids, clases ni
 * campos que lean el servidor o los JS del legacy).
 *
 * - Títulos «■…» (.h2Title, .h3Title…): el ■/□/● inicial se envuelve en <span class="crm-mark"> (puente.css lo
 *   oculta y pinta una barra de acento). El texto sigue en el HTML y en el DOM.
 */
const MARK = /^\s*([■□●◆◇▼▶]+)\s*/;

function markTitle(el) {
    const node = el.firstChild;
    if (!node || node.nodeType !== Node.TEXT_NODE) return;
    const match = node.nodeValue.match(MARK);
    if (!match) return;
    const span = document.createElement('span');
    span.className = 'crm-mark';
    span.setAttribute('aria-hidden', 'true');
    span.textContent = match[0];
    node.nodeValue = node.nodeValue.slice(match[0].length);
    el.insertBefore(span, node);
}

export function enhanceLegacy() {
    document
        .querySelectorAll('.crm-legacy :is(.h2Title, .h2TitleLeft, .h3Title, .h4Title)')
        .forEach(markTitle);
}

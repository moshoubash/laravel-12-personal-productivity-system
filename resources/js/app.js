import './bootstrap';
import Sortable from 'sortablejs';

window.Sortable = Sortable;

document.addEventListener('alpine:init', () => {
    Alpine.directive('sortable', (el, { expression }, { evaluate }) => {
        new Sortable(el, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            dragClass: 'sortable-drag',
            handle: el.dataset.sortableHandle || null,
            onEnd(evt) {
                if (evt.oldIndex === evt.newIndex) return;
                const ids = Array.from(el.children)
                    .filter((c) => c.dataset.sortableId)
                    .map((c) => c.dataset.sortableId);
                if (expression) {
                    Alpine.evaluate(el, expression)(ids);
                }
            },
        });
    });
});

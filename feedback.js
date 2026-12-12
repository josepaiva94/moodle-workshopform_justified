// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
// Hints only. The PHP criterion validator remains authoritative without JavaScript.
(() => {
    const start = () => {
        document.querySelectorAll('.wj-meta[data-index]').forEach(hint => {
            const form = hint.closest('form');
            const fields = hint.dataset;
            const suffix = '__idx_' + fields.index;
            const comment = form?.elements.namedItem('peercomment' + suffix);
            const grade = form?.elements.namedItem('grade' + suffix);
            if (!comment) {
                return;
            }
            hint.id = 'wj-rule-' + fields.index;
            const descriptions = [comment.getAttribute('aria-describedby'), hint.id];
            comment.setAttribute('aria-describedby', descriptions.filter(Boolean).join(' '));
            if (Number(fields.minimum)) {
                const count = document.createElement('span');
                count.className = 'wj-count';
                hint.append(count);
                const words = () => {
                    const tokens = comment.value.match(/[\p{L}\p{N}]+(?:[-’'][\p{L}\p{N}]+)*/gu) || [];
                    count.textContent = tokens.length + ' / ' + fields.minimum + ' ' + fields.words;
                    count.classList.toggle('wj-met', tokens.length >= Number(fields.minimum));
                };
                comment.addEventListener('input', words);
                words();
            }
            if (grade && fields.condition !== 'never') {
                const notice = document.createElement('strong');
                notice.setAttribute('role', 'status');
                hint.append(notice);
                const check = () => {
                    const value = Number(grade.value);
                    const threshold = Number(fields.threshold);
                    const required = value >= 0 && (fields.condition === 'below' ? value < threshold : value > threshold);
                    comment.setAttribute('aria-required', String(required));
                    notice.textContent = required ? fields.required : '';
                };
                grade.addEventListener('change', check);
                check();
            }
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, {once: true});
    } else {
        start();
    }
})();

// Live totals for My Investments. The server re-checks every rule on save.
const form = document.querySelector('#plan');
if (form) {
    const text = JSON.parse(form.dataset.text);
    const capital = +form.dataset.capital;
    const eur = (pct) => Math.round(capital * pct / 100).toLocaleString('de-DE') + ' €';
    const fill = (line, data) => line.replace(/:(percent|amount|assigned|total)/g, (_, key) => data[key]);
    const clamp = (value) => Math.min(100, Math.max(0, Math.round((+value || 0) / 5) * 5));
    const cards = [...form.querySelectorAll('.cat')];
    const submit = form.querySelector('#submit');
    const dialog = form.querySelector('#confirm');
    const check = document.querySelector('#check');
    const summary = form.querySelector('.summary');

    function set(card, value) {
        card.querySelector('.controls .num').value = value;
        const range = card.querySelector('input[type=range]');
        range.value = value;
        range.style.setProperty('--v', value);
        const projects = card.querySelectorAll('.proj .num');
        if (projects.length === 1) projects[0].value = value;
    }

    function update() {
        let total = 0;
        let offset = 0;
        let mismatch = false;
        for (const card of cards) {
            const id = card.dataset.cat;
            const value = +card.querySelector('.controls .num').value || 0;
            const picked = card.querySelector('.pick').checked;
            total += value;
            card.classList.toggle('on', picked || value > 0);
            card.querySelector('.controls [data-eur]').textContent = eur(value);

            const row = summary.querySelector(`[data-row="${id}"]`);
            row.hidden = value === 0;
            row.querySelector('[data-pct]').textContent = value + '%';
            row.querySelector('[data-eur]').textContent = eur(value);

            const projects = card.querySelectorAll('.proj');
            let assigned = 0;
            for (const project of projects) {
                const own = +project.querySelector('.num').value || 0;
                assigned += own;
                project.querySelector('[data-eur]').textContent = eur(own);
                const sub = row.querySelector(`[data-sub="${project.dataset.project}"]`);
                sub.hidden = own === 0;
                for (const [cell, label] of [[sub.querySelector('[data-pct]'), own + '%'], [sub.querySelector('[data-eur]'), eur(own)]]) {
                    cell.textContent = label;
                    cell.classList.toggle('same', own === value);
                }
            }
            const off = projects.length > 0 && assigned !== value;
            mismatch ||= off;
            const note = card.querySelector('.assigned');
            if (note) {
                note.hidden = !off;
                note.textContent = fill(text.assigned, { assigned, total: value });
            }

            const length = Math.max(0, Math.min(value, 100 - offset));
            const arc = summary.querySelector(`[data-arc="${id}"]`);
            arc.setAttribute('stroke-dasharray', `${Math.max(0, length - .6)} 100`);
            arc.setAttribute('stroke-dashoffset', -offset);
            offset += length;
        }

        const rest = Math.abs(100 - total);
        const data = { percent: rest, amount: eur(rest) };
        summary.querySelectorAll('[data-total]').forEach((el) => { el.textContent = total + '%'; });
        summary.querySelector('[data-total-eur]').textContent = eur(total);
        summary.querySelector('tfoot').hidden = total === 0;
        summary.querySelector('.empty').hidden = total > 0;
        form.querySelector('#allocated').textContent = fill(text.bar.allocated, { percent: total, amount: eur(total) });
        const remaining = form.querySelector('#remaining');
        remaining.textContent = fill(total > 100 ? text.bar.over : text.bar.remaining, data);
        remaining.className = total === 100 ? 'ok' : total > 0 ? 'bad' : '';

        const kind = total > 100 ? 'over' : total < 100 ? 'under' : 'mismatch';
        check.hidden = total === 0 || (total === 100 && !mismatch);
        check.querySelector('[data-title]').textContent = fill(text[kind][0], data);
        check.querySelector('[data-text]').textContent = fill(text[kind][1], data);
        submit.disabled = total !== 100 || mismatch;
        dialog.querySelector('.dialog-total').textContent = fill(text.dialog, { percent: total, amount: eur(total) });
    }

    form.addEventListener('input', (event) => {
        const el = event.target;
        const card = el.closest('.cat');
        if (!card) return;
        if (el.matches('.pick')) {
            if (!el.checked) {
                set(card, 0);
                card.querySelectorAll('.proj .num').forEach((input) => { input.value = 0; });
            }
        } else {
            const projects = card.querySelectorAll('.proj .num');
            if (el.type === 'range' || el.closest('.controls').parentElement === card || projects.length === 1) {
                // Category control, or the only project of a category: both move together.
                set(card, el.value === '' ? 0 : Math.min(100, +el.value));
                if (el.type === 'number' && el.value === '') el.value = '';
            }
            card.querySelector('.pick').checked = +card.querySelector('.controls .num').value > 0 || card.querySelector('.pick').checked;
        }
        update();
    });
    // Snap typed values to the 5% grid once the investor leaves the field.
    form.addEventListener('change', (event) => {
        const el = event.target;
        if (!el.matches('.num')) return;
        el.value = clamp(el.value);
        const card = el.closest('.cat');
        if (el.closest('.controls').parentElement === card || card.querySelectorAll('.proj').length === 1) set(card, +el.value);
        update();
    });
    form.addEventListener('click', (event) => {
        const fold = event.target.closest('.fold');
        if (fold) fold.setAttribute('aria-expanded', String(fold.closest('.cat').classList.toggle('folded') === false));
        if (event.target.closest('[data-close]')) dialog.close();
    });
    form.addEventListener('submit', (event) => {
        const button = event.submitter;
        // Submitting locks the plan once REM confirms, so ask first.
        if (button === submit) {
            event.preventDefault();
            dialog.showModal();
            return;
        }
        if (form.dataset.busy) return event.preventDefault();
        form.dataset.busy = '1';
        // Disable after the browser has read the clicked button's name and value.
        setTimeout(() => {
            form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; });
            if (button) button.textContent = text.saving;
        });
    });
    addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
    update();
}

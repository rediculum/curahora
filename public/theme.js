// Gewähltes Design vor dem ersten Zeichnen anwenden und im Browser merken
let theme = '';
try { theme = localStorage.getItem('theme') || ''; } catch (e) {}
function apply(t) {
    if (t) document.documentElement.dataset.theme = t;
    else delete document.documentElement.dataset.theme;
}
apply(theme);
// Ein Knopf wechselt zwischen Automatisch, Hell und Dunkel
document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('theme');
    const modes = ['', 'light', 'dark'];
    const names = ['Automatisch', 'Hell', 'Dunkel'];
    const mark = () => {
        const i = Math.max(modes.indexOf(theme), 0);
        button.dataset.value = modes[i] || 'auto';
        button.title = `Design: ${names[i]} (Klick für ${names[(i + 1) % 3]})`;
        button.setAttribute('aria-label', button.title);
    };
    mark();
    button.addEventListener('click', () => {
        theme = modes[(modes.indexOf(theme) + 1) % 3];
        apply(theme);
        mark();
        try { localStorage.setItem('theme', theme); } catch (e) {}
    });
});

// Hamburger-Menü
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.querySelector('nav');
    const toggle = document.getElementById('menu-toggle');
    const open = state => {
        nav.classList.toggle('open', state);
        toggle.setAttribute('aria-expanded', String(state));
    };
    toggle.addEventListener('click', () => open(!nav.classList.contains('open')));
    document.addEventListener('click', e => { if (!e.target.closest('#menu, #menu-toggle')) open(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') open(false); });
});

// Popup-Fenster (Dialog) öffnen und schliessen
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('dialog').forEach(dialog => {
        const form = dialog.querySelector('form');
        document.querySelectorAll(`[data-open="${dialog.id}"]`).forEach(b => b.addEventListener('click', () => dialog.showModal()));
        dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        // Beim Bearbeiten führt Schliessen zurück zur Liste; sonst werden die Eingaben verworfen
        dialog.addEventListener('close', () => {
            if (dialog.dataset.back) location.href = dialog.dataset.back;
            else {
                form.querySelectorAll('input:not([type=hidden])').forEach(i => {
                // Bei Häkchen und Auswahlpunkten ist der Wert fest, nur die Wahl wird zurückgesetzt
                if (i.type === 'checkbox' || i.type === 'radio') i.checked = i.defaultChecked;
                else i.value = '';
            });
                // Nicht gespeicherte Änderungen an der Vorlage verwerfen
                form.querySelectorAll('textarea').forEach(t => { t.value = t.defaultValue; });
                dialog.querySelector('[role=alert]')?.remove();
            }
        });
        if (dialog.hasAttribute('data-show')) dialog.showModal();
    });
});

// Prüfziffer der AHV-Nummer schon im Browser kontrollieren
document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('input[name=ahv]');
    if (!input) return;
    const check = () => {
        const n = input.value.replace(/[\s.]/g, '');
        const sum = [...n.slice(0, 12)].reduce((s, d, i) => s + Number(d) * (i % 2 ? 3 : 1), 0);
        const wrong = /^756\d{10}$/.test(n) && (10 - sum % 10) % 10 !== Number(n[12]);
        input.setCustomValidity(wrong ? 'Die Prüfziffer stimmt nicht. Bitte die AHV-Nummer kontrollieren.' : '');
    };
    input.addEventListener('input', check);
    // Beim Öffnen und nach dem Zurücksetzen erneut prüfen
    input.form.addEventListener('focusin', check);
    check();
});

// Statistik: beim gewählten Monat beginnen und angetippte Tage beschriften
document.addEventListener('DOMContentLoaded', () => {
    const heat = document.querySelector('.heat');
    if (!heat) return;
    const svg = heat.querySelector('svg');
    const scale = svg.getBoundingClientRect().width / svg.viewBox.baseVal.width;
    heat.scrollLeft = heat.dataset.scroll * scale - heat.clientWidth / 2;
    const tip = heat.parentNode.querySelector('.tip');
    svg.addEventListener('click', e => { if (e.target.dataset.tip) tip.textContent = e.target.dataset.tip; });
});

// Lohnabrechnung: Antippen des Monats öffnet die Auswahl
document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('.paynav input[type=month]');
    input?.addEventListener('click', () => { try { input.showPicker(); } catch (e) {} });
});

// Wochenplan drucken: Einträge sind im PDF keine Links
addEventListener('beforeprint', () => document.querySelectorAll('.plan a[href]').forEach(a => { a.dataset.href = a.getAttribute('href'); a.removeAttribute('href'); }));
addEventListener('afterprint', () => document.querySelectorAll('.plan a[data-href]').forEach(a => { a.setAttribute('href', a.dataset.href); delete a.dataset.href; }));

// Wochenplan als Bild, immer in hellen Farben: auf dem Telefon teilen (z. B. mit WhatsApp), am Computer speichern
function planImage(plan) {
    const root = document.documentElement, theme = root.dataset.theme, css = (el, name) => getComputedStyle(el).getPropertyValue(name).trim();
    const text = selector => document.querySelector(selector)?.textContent.trim() ?? '';
    // Farben des hellen Designs lesen, auch wenn gerade das dunkle gilt
    root.dataset.theme = 'light';
    const fill = (parseFloat(css(root, '--fill')) || 20) / 100;
    const days = [...plan.children].slice(1).map(day => ({
        name: day.querySelector('.plan-head b').textContent, date: day.querySelector('.plan-head small').textContent,
        shifts: [...day.querySelectorAll('.shift')].map(a => ({
            title: a.querySelector('b').textContent, time: a.querySelector('small').textContent, full: a.classList.contains('private'),
            color: css(a, '--c'), ink: getComputedStyle(a).color, ...Object.fromEntries(['from', 'length', 'lane', 'lanes'].map(k => [k, Number(css(a, '--' + k))])),
        })),
    }));
    if (theme) root.dataset.theme = theme; else delete root.dataset.theme;

    const times = [...plan.querySelectorAll('.plan-times span')].map(s => s.textContent);
    const hour = Math.max(52, Math.min(72, 1000 / times.length)), left = 110, width = 1200, column = (width - 30 - left) / 7, top = 190, bottom = top + times.length * hour;
    const canvas = document.createElement('canvas'), scale = 1.3, c = canvas.getContext('2d'), family = getComputedStyle(document.body).fontFamily;
    canvas.width = width * scale; canvas.height = (bottom + 60) * scale; c.scale(scale, scale);
    const write = (value, x, y, size, { weight = 400, align = 'left', color = '#171a26', max } = {}) => {
        c.font = `${weight} ${size}px ${family}`; c.textAlign = align; c.fillStyle = color; c.fillText(value, x, y, max);
    };
    const box = (color, ...area) => { c.fillStyle = color; c.fillRect(...area); };

    box('#fff', 0, 0, width, bottom + 60);
    write(text('.plan-title span'), 30, 68, 24, { max: 330 });
    write(text('.plan-title h2'), width / 2, 70, 44, { weight: 700, align: 'center' });
    write(text('.plan-title span:last-child'), width - 30, 68, 24, { align: 'right' });
    times.forEach((time, i) => {
        if (i % 2 === 0) box('#f1f4f9', 30, top + i * hour, width - 60, hour);
        box('#d5d8e0', 30, top + i * hour, width - 60, 1);
        write(time, 30 + (left - 30) / 2, top + i * hour + 28, 22, { align: 'center', color: '#666' });
    });
    days.forEach((day, i) => {
        const x = left + i * column;
        box('#a9b0c0', x, top - 75, 1.5, bottom - top + 75);
        write(day.name, x + column / 2, top - 42, 23, { weight: 700, align: 'center', max: column - 10 });
        write(day.date, x + column / 2, top - 15, 20, { align: 'center', color: '#666', max: column - 10 });
        for (const s of day.shifts) {
            const lane = column / s.lanes, sx = x + s.lane * lane + 4, sy = top + s.from * hour + 3, sw = lane - 7, sh = s.length * hour - 6;
            c.save(); c.beginPath(); c.roundRect(sx, sy, sw, sh, 9); c.clip();
            box('#fff', sx, sy, sw, sh); c.globalAlpha = s.full ? 1 : fill; box(s.color, sx, sy, sw, sh); c.globalAlpha = 1;
            if (!s.full) box(s.color, sx, sy, 6, sh);
            const tx = sx + (s.full ? 9 : 13) - (s.lanes > 1 ? 3 : 0), space = sx + sw - tx - 4, color = s.full ? s.ink : '#171a26';
            const measure = (value, size, weight = 400) => { c.font = `${weight} ${size}px ${family}`; return c.measureText(value).width; };
            // Titel in Zeilen teilen; zu lange Wörter werden getrennt
            const words = s.title.split(/\s+/), wrap = size => {
                const lines = [];
                for (let word of words) {
                    if (lines.length && measure(lines.at(-1) + ' ' + word, size, 700) <= space) { lines.push(lines.pop() + ' ' + word); continue; }
                    while (measure(word, size, 700) > space && word.length > 3) {
                        let n = word.length - 1;
                        while (n > 2 && measure(word.slice(0, n) + '-', size, 700) > space) n--;
                        lines.push(word.slice(0, n) + '-'); word = word.slice(n);
                    }
                    lines.push(word);
                }
                return lines;
            };
            // Schrift so gross, dass das längste Wort und alle Zeilen samt Zeit Platz haben, aber nicht unlesbar klein
            let size = Math.min(Math.max(11, sh - 9), Math.max(15, Math.min(24, 24 * space / Math.max(...words.map(w => measure(w, 24, 700))))));
            while (size > 15 && words.length > 1 && (wrap(size).length + 1) * size * 1.13 > sh - 6) size--;
            const line = size * 1.13, lines = wrap(size);
            // Zeit auf einer Zeile, sonst auf zwei; in sehr schmalen Einträgen ohne Zeit
            const small = Math.min(21, size), half = Math.min(small, small * space / measure('00:00–', small));
            const time = measure(s.time, small) <= space ? [s.time] : half >= 14 ? [s.time.slice(0, 6), s.time.slice(6)] : [], step = time.length > 1 ? half : small;
            const shown = lines.slice(0, Math.max(1, Math.floor((sh - 6 - time.length * step * 1.15) / line)));
            shown.forEach((value, n) => write(value, tx, sy + 2 + size + n * line, size, { weight: 700, color }));
            if (sh >= shown.length * line + time.length * step * 1.15) time.forEach((value, n) => write(value, tx, sy + 1 + shown.length * line + (n + 1) * step * 1.15, step, { color }));
            else {
                // Kurzer Eintrag: die Zeit steht neben dem Titel, sofern sie Platz hat
                const used = measure(shown[0], size, 700) + 8, beside = [s.time, s.time.slice(0, 5)].find(value => used + measure(value, small) <= space);
                if (beside) write(beside, tx + used, sy + 2 + size, small, { color });
            }
            c.restore();
        }
    });
    box('#d5d8e0', 30, bottom, width - 60, 1);
    write(text('.plan-foot'), width / 2, bottom + 38, 18, { align: 'center', color: '#666' });
    return canvas;
}
document.addEventListener('DOMContentLoaded', () => document.getElementById('plan-image')?.addEventListener('click', () => {
    planImage(document.querySelector('.plan')).toBlob(async blob => {
        const file = new File([blob], document.title + '.png', { type: 'image/png' });
        if (matchMedia('(pointer:coarse)').matches && navigator.canShare?.({ files: [file] })) {
            try { return await navigator.share({ files: [file] }); } catch (e) { if (e.name === 'AbortError') return; }
        }
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob); link.download = file.name; link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    }, 'image/png');
}));

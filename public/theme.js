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

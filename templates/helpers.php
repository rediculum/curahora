<?php
function form(string $a, string $class = ''): string { global $token; return "<form method=post class='$class'><input type=hidden name=t value=$token><input type=hidden name=a value=$a>"; }
function options(?int $selected = null, bool $former = false): string { global $employees, $emp; $o = ''; $selected ??= (int)($emp['id'] ?? 0);
    $withHours = $former ? array_column(q('SELECT DISTINCT employee_id FROM hours'), 'employee_id') : [];
    foreach ($employees as $x) {
        if (!$x['active'] && $selected != $x['id'] && !in_array($x['id'], $withHours)) continue;
        $o .= "<option value={$x['id']}" . ($selected == $x['id'] ? ' selected' : '') . '>' . e($x['name']) . ($x['active'] ? '' : ' (ehemalig)') . '</option>';
    }
    return $o; }
// Zwei Auswahllisten: Stunde (06-22) und Viertelstunde (00, 15, 30, 45);
// eine bereits gespeicherte Stunde ausserhalb bleibt wählbar, damit Bearbeiten sie nicht verändert
function time_select(string $name, string $label, string $time): string {
    [$hour, $minute] = explode(':', $time);
    $hours = ''; $minutes = '';
    for ($i = 0; $i < 24; $i++) if (($i >= 6 && $i <= 22) || $i === (int)$hour) $hours .= '<option' . ($i === (int)$hour ? ' selected' : '') . '>' . sprintf('%02d', $i) . '</option>';
    foreach (['00', '15', '30', '45'] as $m) $minutes .= '<option' . ($m === $minute ? ' selected' : '') . ">$m</option>";
    return "<fieldset class=time><legend>$label</legend><select name={$name}_h aria-label=\"$label Stunde\">$hours</select>"
        . "<span>:</span><select name={$name}_m aria-label=\"$label Minute\">$minutes</select></fieldset>";
}
// Farbe als CSS-Wert, je Person für Wochenplan und Statistik
function color_var(int $c): string { return 'var(--s' . shown_color($c) . ')'; }
function person_colors(): array { global $employees; return array_map(fn($c) => color_var((int)$c), array_column($employees, 'color', 'id')); }
// Farbauswahl: ein Punkt je wählbare Farbe. Der gewählte behält die gespeicherte Nummer,
// damit Speichern in der einen Palette die Farbe der anderen nicht verändert
function swatches(int $selected): string {
    $out = '<fieldset class="swatches"><legend>Farbe</legend>';
    foreach (color_names() as $i => $name) {
        $on = $i === shown_color($selected);
        $out .= '<input type=radio name=color value=' . ($on ? $selected : $i) . ' style="--c:' . color_var($i) . "\" title=\"$name\" aria-label=\"$name\"" . ($on ? ' checked' : '') . '>';
    }
    return $out . '</fieldset>';
}
// Montag der gewünschten Woche, bei ungültiger Angabe der aktuellen
function week_monday(mixed $day): DateTimeImmutable {
    $valid = is_string($day) && preg_match('/^20\d\d-\d\d-\d\d$/D', $day) && strtotime($day);
    return (new DateTimeImmutable($valid ? $day : date('Y-m-d')))->modify('monday this week');
}
// Seitentitel, der beim Speichern als PDF zum Dateinamen wird, z. B. «Wochenplan_Erika_Beispiel_KW43»
function file_title(string ...$parts): string { return preg_replace('/\s+/u', '_', implode('_', array_filter(array_map('trim', $parts), 'strlen'))); }

// Jahr der Jahresübersicht: das gewünschte, sonst das laufende, im Januar noch das Vorjahr
function overview_year(mixed $year): string {
    return is_string($year) && preg_match('/^\d{4}$/D', $year) ? $year : (string)(date('Y') - (date('n') === '1' ? 1 : 0));
}

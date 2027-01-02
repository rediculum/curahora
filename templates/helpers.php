<?php
function form(string $a, string $class = ''): string { global $token; return "<form method=post class='$class'><input type=hidden name=t value=$token><input type=hidden name=a value=$a>"; }
function options(?int $selected = null, bool $former = false): string { global $employees, $emp; $o = ''; $selected ??= (int)($emp['id'] ?? 0);
    $withHours = $former ? array_column(q('SELECT DISTINCT employee_id FROM hours'), 'employee_id') : [];
    foreach ($employees as $x) {
        if (!$x['active'] && $selected != $x['id'] && !in_array($x['id'], $withHours)) continue;
        $o .= "<option value={$x['id']}" . ($selected == $x['id'] ? ' selected' : '') . '>' . e($x['name']) . ($x['active'] ? '' : ' (ehemalig)') . '</option>';
    }
    return $o; }
// Zwei Auswahllisten: Stunde (00-23) und Viertelstunde (00, 15, 30, 45)
function time_select(string $name, string $label, string $time): string {
    [$hour, $minute] = explode(':', $time);
    $hours = ''; $minutes = '';
    for ($i = 0; $i < 24; $i++) $hours .= '<option' . ($i === (int)$hour ? ' selected' : '') . '>' . sprintf('%02d', $i) . '</option>';
    foreach (['00', '15', '30', '45'] as $m) $minutes .= '<option' . ($m === $minute ? ' selected' : '') . ">$m</option>";
    return "<fieldset class=time><legend>$label</legend><select name={$name}_h aria-label=\"$label Stunde\">$hours</select>"
        . "<span>:</span><select name={$name}_m aria-label=\"$label Minute\">$minutes</select></fieldset>";
}
// Farbe je Person für Wochenplan und Statistik
function person_colors(): array { global $employees; return array_map(fn($c) => "var(--s$c)", array_column($employees, 'color', 'id')); }
// Farbauswahl: ein Punkt je Farbe, in der Reihenfolge von --s0 bis --s9 im Stylesheet
function swatches(int $selected): string {
    global $colorblind;
    $out = '<fieldset class="swatches"><legend>Farbe</legend>';
    foreach (['Blau', 'Orange', 'Türkis', 'Gelb', 'Rosa', 'Grün', 'Violett', $colorblind ? 'Braun' : 'Rot', 'Hellgrau', 'Dunkelgrau'] as $i => $name)
        $out .= "<input type=radio name=color value=$i style=\"--c:var(--s$i)\" title=\"$name\" aria-label=\"$name\"" . ($i === $selected ? ' checked' : '') . '>';
    return $out . '</fieldset>';
}

<?php
// Statistik: nur für den Bildschirm, Diagramme aus HTML und SVG ohne Bibliothek.
// Frankenbeträge stammen aus derselben Berechnung wie die Abrechnungen (Rappen).
$today = date('Y-m-d');
$years = array_column(q('SELECT DISTINCT substr(day,1,4) y FROM hours'), 'y');
$year = preg_match('/^\d{4}$/D', $_GET['year'] ?? '') ? $_GET['year'] : date('Y');
$years = array_unique([...$years, date('Y'), $year]); rsort($years);
$range = preg_match('/^(0[1-9]|1[0-2])$/D', $_GET['range'] ?? '') ? $_GET['range'] : '';
$person = (int)($_GET['person'] ?? 0);

$from = $range ? "$year-$range-01" : "$year-01-01";
$to = $range ? date('Y-m-t', strtotime($from)) : "$year-12-31";
$yearRows = q('SELECT employee_id id, day, hours FROM hours WHERE substr(day,1,4)=? ORDER BY day', [$year]);
$rows = array_values(array_filter($yearRows, fn($r) => $r['day'] >= $from && $r['day'] <= $to));

// Durchschnitte zählen den ganzen Zeitraum, beim laufenden nur bis heute (bzw. bis zum letzten Eintrag)
$end = min($to, max($today, $rows ? end($rows)['day'] : $from));
$days = (new DateTime($from))->diff(new DateTime($end))->days + 1;
$weeks = max(1, $days / 7);
$months = (int)substr($end, 5, 2) - (int)substr($from, 5, 2) + 1;

// Feste Farbe je Person, unabhängig von Filter und Reihenfolge
$ids = array_column($employees, 'id'); sort($ids);
$color = array_map(fn($i) => 'var(--s' . ($i % 8) . ')', array_flip($ids));
$names = array_column($employees, 'name', 'id');

// Je Person: Einsätze, Stunden, Bruttolohn
$count = []; $sumHours = [];
foreach ($rows as $r) {
    $count[$r['id']] = ($count[$r['id']] ?? 0) + 1;
    $sumHours[$r['id']] = ($sumHours[$r['id']] ?? 0) + $r['hours'];
}
$people = array_values(array_filter($employees, fn($x) => isset($count[$x['id']])));
$gross = []; $parts = [0, 0, 0, 0, 0, 0];
foreach ($people as $x) foreach (array_unique(array_map(fn($r) => substr($r['day'], 0, 7), array_filter($rows, fn($r) => $r['id'] == $x['id']))) as $m) {
    $values = array_column(payroll($x, $m), 1);
    $gross[$x['id']] = ($gross[$x['id']] ?? 0) + $values[0];
    foreach ($values as $i => $v) $parts[$i] += abs($v);
}
$entries = count($rows); $hoursTotal = array_sum($sumHours); $grossTotal = array_sum($gross);

$num = fn(float $v, int $d = 1): string => number_format($v, $d, '.', "'");
$short = fn(float $v): string => rtrim(rtrim(number_format($v, 2, '.', "'"), '0'), '.');
$francs = fn(int|float $rappen): string => number_format($rappen / 100, 0, '.', "'");
$tile = fn(string $label, string $value, array $notes = []): string => '<div class="card tile"><span>' . $label . '</span><strong>' . $value . '</strong>'
    . implode('', array_map(fn($n) => "<small>$n</small>", $notes)) . '</div>';

// Kreisdiagramm mit Legende; $week ergänzt den Schnitt pro Woche
$donut = function (array $values, string $unit, callable $format, bool $week = false) use ($people, $color, $weeks, $num): string {
    $total = array_sum($values) ?: 1; $length = 2 * M_PI * 54; $gap = count($values) > 1 ? 2 : 0; $at = 0; $ring = ''; $legend = '';
    foreach ($people as $x) {
        $v = $values[$x['id']] ?? 0; $part = $v / $total * $length;
        $ring .= sprintf('<circle cx="70" cy="70" r="54" fill="none" stroke="%s" stroke-width="24" stroke-dasharray="%.2F %.2F" stroke-dashoffset="%.2F" transform="rotate(-90 70 70)"/>',
            $color[$x['id']], max(0, $part - $gap), $length - max(0, $part - $gap), -$at);
        $at += $part;
        $legend .= '<tr><td><i style="background:' . $color[$x['id']] . '"></i>' . e($x['name']) . '<td><b>' . round($v / $total * 100) . ' %</b><td>' . $format($v)
            . ($week ? '<td>' . $num($v / $weeks) . '/Wo.' : '');
    }
    return '<div class="donut"><svg width="140" height="140" viewBox="0 0 140 140" role="img" aria-label="Anteile je Person">' . $ring
        . '<text x="70" y="72" class="big">' . $format(array_sum($values)) . '</text><text x="70" y="90">' . $unit . '</text></svg><table class="legend">' . $legend . '</table></div>';
};
// Waagrechte Balken: [Beschriftung, Länge, Text rechts, Farbe]
$bars = function (array $items): string {
    $max = max(array_column($items, 1)) ?: 1; $out = '<div class="hbars">';
    foreach ($items as [$label, $value, $text, $fill])
        $out .= '<span>' . e($label) . '</span><span><i style="width:' . sprintf('%.1F', $value / $max * 100) . '%;background:' . $fill . '"></i></span><span>' . $text . '</span>';
    return $out . '</div>';
};
?>
<h1><span class="badge"><?= icon('chart-box-outline') ?></span>Statistik</h1>
<form class="statsfilter"><input type=hidden name=p value=stats><input type=hidden name=person value="<?= $person ?>"><label>Jahr <select name=year onchange="this.form.submit()"><?php foreach ($years as $y): ?><option<?= $y == $year ? ' selected' : '' ?>><?= e($y) ?></option><?php endforeach ?></select></label>
<label>Zeitraum <select name=range onchange="this.form.submit()"><option value="">Ganzes Jahr</option><?php for ($m = 1; $m <= 12; $m++): $v = sprintf('%02d', $m); ?><option value="<?= $v ?>"<?= $v === $range ? ' selected' : '' ?>><?= month_name("$year-$v") ?></option><?php endfor ?></select></label>
<?php if ($yearRows): ?><button type="button" class="printbtn" onclick="window.print()" title="Drucken / als PDF speichern" aria-label="Drucken / als PDF speichern"><?= icon('printer') ?></button><?php endif ?></form>
<?php if (!$yearRows): ?><p>Für <?= e($year) ?> sind keine Stunden erfasst.</p><?php return; endif ?>
<?php // Kopf und Seitenformat gelten nur für den Ausdruck
$period = $range ? month_name("$year-$range") . ' ' . $year : "Jahr $year"; ?>
<style>@media print{@page{size:A4;margin:10mm 12mm}}</style>
<div class="stats">
<div class="printhead"><h2>Statistik – <?= e($period) ?></h2><span><?= trim($set['employer_name']) !== '' ? 'Betreuung ' . e(trim($set['employer_name'])) . ' · ' : '' ?>Stand <?= date('d.m.Y') ?></span></div>
<?php if (!$rows): ?><p>In diesem Zeitraum sind keine Stunden erfasst.</p><?php else: ?>
<div class="tiles"><?php
    echo $tile('Einsätze', (string)$entries, [...($range ? [] : ['Ø ' . $num($entries / $months) . ' pro Monat']), 'Ø ' . $num($entries / $weeks) . ' pro Woche']);
    echo $tile('Stunden', $short($hoursTotal), ['Ø ' . $num($hoursTotal / $entries) . ' h pro Einsatz', 'Ø ' . $num($hoursTotal / $weeks) . ' h pro Woche']);
    echo $tile('Bruttolohn', 'CHF ' . $francs($grossTotal), ['Netto CHF ' . $francs($parts[5])]);
    // Hochrechnung nur für das laufende Jahr
    if (!$range && $year === date('Y')) {
        $sofar = 0;
        foreach (q('SELECT SUM(hours * rate) a FROM hours WHERE substr(day,1,4)=? AND day<=?', [$year, $today]) as $r) $sofar = (float)$r['a'];
        $limits = q('SELECT * FROM limits ORDER BY year'); $used = $limits[0];
        foreach ($limits as $l) if ($l['year'] <= (int)$year) $used = $l;
        echo $tile('Hochrechnung', 'CHF ' . $francs($sofar / (date('z') + 1) * (365 + date('L'))), ['bis Jahresende', 'Grenze ' . $francs($used['total'])]);
    } else echo $tile('Abzüge', 'CHF ' . $francs($grossTotal - $parts[5]), [$num($grossTotal ? ($grossTotal - $parts[5]) / $grossTotal * 100 : 0) . ' % vom Bruttolohn']);
?></div>
<div class="pair">
<div class="card"><h2>Anteil Einsätze</h2><?= $donut($count, 'Einsätze', fn($v) => (string)$v, true) ?></div>
<div class="card"><h2>Anteil Lohnsumme</h2><?= $donut($gross, 'CHF', $francs) ?></div>
</div>
<?php endif ?>
<?php // Stunden pro Monat, gestapelt je Person, mit dem Vorjahr als grauem Balken
$perMonth = []; foreach ($yearRows as $r) { $m = (int)substr($r['day'], 5, 2); $perMonth[$m][$r['id']] = ($perMonth[$m][$r['id']] ?? 0) + $r['hours']; }
$before = array_column(q('SELECT CAST(substr(day,6,2) AS INTEGER) m, SUM(hours) h FROM hours WHERE substr(day,1,4)=? GROUP BY m', [(string)($year - 1)]), 'h', 'm');
$top = max([1, ...array_map('array_sum', $perMonth), ...array_values($before)]); ?>
<div class="card"><h2>Stunden pro Monat</h2>
<p class="keys"><?php foreach ($employees as $x) if (in_array($x['id'], array_column($yearRows, 'id'))): ?><span><i style="background:<?= $color[$x['id']] ?>"></i><?= e($x['name']) ?></span><?php endif ?><?php if ($before): ?><span><i class="prev"></i>Vorjahr gesamt</span><?php endif ?></p>
<div class="columns-chart"><?php for ($m = 1; $m <= 12; $m++): $total = array_sum($perMonth[$m] ?? []); $title = month_name(sprintf('%s-%02d', $year, $m)); ?>
<div class="<?= $range && (int)$range !== $m ? 'dim' : '' ?>" title="<?= $title . ': ' . $short($total) . ' h' . (isset($before[$m]) ? ', Vorjahr ' . $short($before[$m]) . ' h' : '') ?>">
<div class="plot"><?php if ($before): ?><i class="prev" style="height:<?= sprintf('%.1F', ($before[$m] ?? 0) / $top * 90) ?>%"></i><?php endif ?><div class="stack" style="height:<?= sprintf('%.1F', $total / $top * 90) ?>%"><?php if ($total): ?><b><?= $short($total) ?></b><?php endif ?><?php foreach ($ids as $id) if (isset($perMonth[$m][$id])): ?><i style="flex:<?= sprintf('%.2F', $perMonth[$m][$id]) ?>;background:<?= $color[$id] ?>"></i><?php endif ?></div></div>
<span><?= mb_substr($title, 0, 3) ?></span></div><?php endfor ?></div></div>
<?php // Heatmap: ein Kästchen pro Tag, Spalten sind Wochen
$perDay = []; foreach ($yearRows as $r) if (!$person || $r['id'] == $person) { $perDay[$r['day']]['h'] = ($perDay[$r['day']]['h'] ?? 0) + $r['hours']; $perDay[$r['day']]['n'][$r['id']] = $names[$r['id']]; }
$first = new DateTimeImmutable("$year-01-01"); $offset = (int)$first->format('N') - 1; $cells = ''; $labels = ''; $scrollTo = 0;
for ($i = 0, $d = $first; $d->format('Y') === $year; $i++, $d = $d->modify('+1 day')) {
    $key = $d->format('Y-m-d'); $x = 26 + intdiv($i + $offset, 7) * 16; $y = 18 + (($i + $offset) % 7) * 16; $hit = $perDay[$key] ?? null;
    $tip = full_date($key) . ': ' . ($hit ? $short($hit['h']) . ' h, ' . implode(', ', $hit['n']) : 'kein Einsatz');
    $class = $hit ? 'h' . ($hit['h'] <= 2 ? 1 : ($hit['h'] <= 4 ? 2 : ($hit['h'] <= 6 ? 3 : 4))) : ($key > $today ? 'later' : 'none');
    if ($range && substr($key, 5, 2) !== $range) $class .= ' dim';
    $cells .= "<rect class=\"$class\" x=\"$x\" y=\"$y\" width=\"13\" height=\"13\" rx=\"3\" data-tip=\"" . e($tip) . '"><title>' . e($tip) . '</title></rect>';
    if ($d->format('d') === '01') $labels .= '<text x="' . ($x + ($y > 18 ? 16 : 0)) . '" y="11">' . mb_substr(month_name($key), 0, 3) . '</text>';
    if (substr($key, 5) === ($range ?: date('m')) . '-01') $scrollTo = $x;
}
foreach (['Mo' => 0, 'Mi' => 2, 'Fr' => 4, 'So' => 6] as $label => $row) $labels .= '<text x="0" y="' . (29 + $row * 16) . '">' . $label . '</text>';
$width = 26 + intdiv($i + $offset + 6, 7) * 16; ?>
<div class="card"><div class="cardhead"><h2>Betreuung im Jahresverlauf<?php if ($person && isset($names[$person])): ?><span class="printonly"> – <?= e($names[$person]) ?></span><?php endif ?></h2>
<form><input type=hidden name=p value=stats><input type=hidden name=year value="<?= e($year) ?>"><input type=hidden name=range value="<?= e($range) ?>"><select name=person aria-label="Person in der Jahresansicht" onchange="this.form.submit()"><option value=0>Alle Mitarbeitenden</option><?= options($person, true) ?></select></form></div>
<div class="heat" data-scroll="<?= $scrollTo ?>"><svg viewBox="0 0 <?= $width ?> 130" role="img" aria-label="Stunden pro Tag im Jahr <?= e($year) ?>"><?= $labels . $cells ?></svg></div>
<p class="keys end"><span class="tip" aria-live="polite"></span><?php foreach (['none' => 'kein Einsatz', 'h1' => 'bis 2 h', 'h2' => 'bis 4 h', 'h3' => 'bis 6 h', 'h4' => 'über 6 h'] as $class => $label): ?><span><i class="<?= $class ?>"></i><?= $label ?></span><?php endforeach ?></p></div>
<?php if ($rows):
    $net = $grossTotal ?: 1;
    $pay = [['Netto', $parts[5]]]; foreach (array_keys(PCT_COLUMNS) as $i => $r) if ($r !== 'NBU' || $parts[$i + 1]) $pay[] = [$r, $parts[$i + 1]]; ?>
<div class="pair">
<div class="card"><h2>Lohnaufteilung</h2><?= $bars(array_map(fn($p) => [$p[0], $p[1], 'CHF ' . $francs($p[1]) . ' <small>· ' . $num($p[1] / $net * 100) . ' %</small>', 'var(--s0)'], $pay)) ?></div>
<?php // Betreute Tage je Wochentag im Verhältnis zu allen Tagen dieses Wochentags im Zeitraum (laufender: bis heute).
    // Mehrere Einsätze am selben Tag zählen einmal
    $possible = array_fill(0, 7, 0); $covered = array_fill(0, 7, 0);
    for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $end; $d = $d->modify('+1 day')) $possible[$d->format('N') - 1]++;
    foreach (array_unique(array_column($rows, 'day')) as $day) $covered[date('N', strtotime($day)) - 1]++; ?>
<div class="card"><h2>Betreute Wochentage</h2><div class="hbars days">
<?php foreach (['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'] as $i => $label):
    $share = $possible[$i] ? $covered[$i] / $possible[$i] * 100 : 0; ?>
<span><?= $label ?></span><span><i style="width:<?= sprintf('%.1F', $share) ?>%;background:color-mix(in srgb,var(--h4) <?= (int)round($share) ?>%,var(--h1))"></i></span><span><?= $covered[$i] ?> <small>von <?= $possible[$i] ?> · <?= (int)round($share) ?> %</small></span>
<?php endforeach ?></div></div>
</div>
<?php endif ?>
</div>

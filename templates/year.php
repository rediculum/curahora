<?php
// Jahresübersicht für die Lohndeklaration: nur Frankenbeträge, je Person alle zwölf Monate.
// Die Monatswerte stammen aus derselben Berechnung wie die Abrechnungen.
$years = array_column(q('SELECT DISTINCT substr(day,1,4) y FROM hours'), 'y');
$default = date('n') === '1' ? (string)(date('Y') - 1) : date('Y');
$year = preg_match('/^\d{4}$/', $_GET['year'] ?? '') ? $_GET['year'] : $default;
$years = array_unique([...$years, $default, $year]); rsort($years);

// Spalten: Bruttolohn, AHV/IV/EO, ALV, Quellensteuer, NBU, Nettolohn (NBU nur, wenn im Jahr abgezogen)
$data = [];
foreach (q('SELECT DISTINCT employee_id id, substr(day,6,2) m FROM hours WHERE substr(day,1,4)=? ORDER BY m', [$year]) as $r) {
    foreach ($employees as $x) if ($x['id'] == $r['id']) $data[$x['id']][(int)$r['m']] = array_column(payroll($x, "$year-{$r['m']}"), 1);
}
$sum = function (array $rows): array {
    $total = [0, 0, 0, 0, 0, 0];
    foreach ($rows as $row) foreach ($row as $i => $v) $total[$i] += $v;
    return $total;
};
$withNbu = $sum(array_map($sum, $data))[4] != 0;
$cells = function (?array $row) use ($withNbu): string {
    $row ??= array_fill(0, 6, null);
    if (!$withNbu) unset($row[4]);
    return implode('', array_map(fn($v) => $v === null ? '<td>–' : '<td>' . chf((int)$v), $row));
};
$head = '<th>Brutto<th>AHV/IV/EO<th>ALV<th title="Quellensteuer">QSt' . ($withNbu ? '<th title="Nichtberufsunfallversicherung">NBU' : '') . '<th>Netto';
// Lohngrenzen des vereinfachten Abrechnungsverfahrens, verglichen mit dem Bruttolohn (Beträge in Rappen)
// Es gelten die Werte des gewählten Jahres, sonst die des letzten erfassten Jahres davor (bzw. des ersten)
$limits = q('SELECT * FROM limits ORDER BY year');
$used = $limits[0];
foreach ($limits as $l) if ($l['year'] <= (int)$year) $used = $l;
// Anzeige «Noch verfügbar» (nur am Bildschirm). $rate = Stundensatz in Rappen, 0 = ohne Stunden
// $free begrenzt die Reststunden, wenn die Gesamtsumme weniger zulässt als die Grenze pro Person
$meter = function (string $name, int $gross, int $max, int $rate = 0, ?int $free = null): string {
    $over = $gross - $max;
    $ratio = $max > 0 ? $gross / $max : ($gross > 0 ? 2 : 0);
    $level = $over > 0 ? 'over' : ($ratio >= 0.85 ? 'near' : 'ok');
    $amount = $over > 0 ? '⚠ überschritten um CHF ' . chf($over) : 'CHF ' . chf(-$over);
    // Abgerundet, damit 100 % erst bei erreichter Grenze erscheinen; bei Überschreitung leer
    $percent = $over > 0 ? '' : floor($ratio * 100) . ' %';
    $hours = '';
    if ($rate > 0) {
        $format = fn(float $h): string => rtrim(rtrim(number_format($h, 2, '.', "'"), '0'), '.');
        // Überschreitung genau, Restzeit auf ganze Viertelstunden abgerundet
        $hours = ' <span>· ' . ($over > 0 ? $format($over / $rate)
            : 'ca. ' . $format(floor(max(0, min(-$over, $free ?? -$over)) * 4 / $rate) / 4)) . ' Std.</span>';
    }
    return '<li class="' . $level . '"><span class="name">' . e($name) . '</span>'
        . '<span class="level"><span class="bar" aria-hidden="true"><i style="width:' . round(min($ratio, 1) * 100, 1) . '%"></i></span><span class="pct">' . $percent . '</span></span>'
        . '<span class="rest"><b>' . $amount . '</b>' . $hours . '<small>' . chf($gross) . ' von ' . chf($max)
        . ($rate > 0 ? ' · Ansatz ' . chf($rate) : '') . '</small></span>';
};
$employer = implode(', ', array_filter([$set['employer_name'], $set['employer_address']], 'strlen'));
?>
<style>@media print{@page{size:A4;margin:8mm 15mm}}</style>
<h1><span class="badge"><?= icon('calendar-month') ?></span>Jahresübersicht</h1>
<form class="statsfilter"><input type=hidden name=p value=year><label>Jahr <select name=year onchange="this.form.submit()"><?php foreach ($years as $y): ?><option<?= $y == $year ? ' selected' : '' ?>><?= e($y) ?></option><?php endforeach ?></select></label>
<?php if ($data): ?><button type="button" class="printbtn" onclick="window.print()" title="Drucken / als PDF speichern" aria-label="Drucken / als PDF speichern"><?= icon('printer') ?></button><?php endif ?></form>
<?php if (!$data): ?><p>Für <?= e($year) ?> sind keine Stunden erfasst.</p><?php else: ?>
<?php if ((int)$year > (int)$used['year']): ?><p class="limit-hint" role="status">⚠ Für <?= e($year) ?> sind keine Lohngrenzen erfasst, es gelten die von <?= $used['year'] ?>. <a href="?p=admin">In der Verwaltung nachtragen</a></p><?php endif ?>
<?php $yearTotal = $sum(array_map($sum, $data))[0]; $free = (int)$used['total'] - $yearTotal; ?>
<div class="available">
<h2>Noch verfügbar <?= e($year) ?></h2>
<ul>
<?php foreach ($employees as $x): if (!isset($data[$x['id']]) && !$x['active']) continue;
    echo $meter($x['name'] . ($x['active'] ? '' : ' (ehemalig)'), $sum($data[$x['id']] ?? [])[0], (int)$used['person'], $x['active'] ? (int)$x['rate'] : 0, $free);
endforeach;
echo str_replace('<li class="', '<li class="all ', $meter('Alle zusammen', $yearTotal, (int)$used['total'])) ?>
</ul>
</div>
<div class="sheet year<?= $withNbu ? ' nbu' : '' ?>">
<div class="year-title"><h2>Jahresübersicht – Lohndeklaration für vereinfachtes Abrechnungsverfahren</h2><span><?= e($year) ?></span></div>
<p class="year-sub"><span><?php if ($employer !== ''): ?>Arbeitgeber: <?= e($employer) ?><?php endif ?></span><span class="rates">Beträge in CHF<?php foreach ($rates as $r): if ($r === 'NBU' && !$withNbu) continue; ?> · <?= e($r) ?> <?= e(percent($r, $year)) ?> %<?php endforeach ?></span></p>
<?php foreach ($employees as $x): if (!isset($data[$x['id']])) continue; ?>
<section>
<div class="year-person"><h3><?= e($x['name']) ?><?= $x['active'] ? '' : ' (ehemalig)' ?> <small><?= e(implode(', ', array_filter([$x['street'], trim("{$x['zip']} {$x['city']}")], 'strlen'))) ?></small></h3><span>AHV <?= e($x['ahv'] ?: '–') ?> · geb. <?= $x['birthday'] ? e(date('d.m.Y', strtotime($x['birthday']))) : '–' ?></span></div>
<table><thead><tr><th>Monat<?= $head ?></thead><tbody>
<?php for ($m = 1; $m <= 12; $m++): ?><tr><td><?= month_name(sprintf('%04d-%02d', $year, $m)) ?><?= $cells($data[$x['id']][$m] ?? null) ?>
<?php endfor ?><tr class="total"><td>Total<?= $cells($sum($data[$x['id']])) ?>
</tbody></table>
</section>
<?php endforeach ?>
<table class="all"><thead><tr><th>Total alle Mitarbeitenden<?= $head ?></thead><tbody><tr class="total"><td>Jahr <?= e($year) ?><?= $cells($sum(array_map($sum, $data))) ?></tbody></table>
</div>
<p><small>Stundensätze und Abzüge wie bei der Erfassung.</small></p>
<?php endif ?>

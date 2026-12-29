<?php // Ohne Auswahl gilt die erste Person der Liste, damit die Abrechnung sofort erscheint
if (!$emp && preg_match('/value=(\d+)/', options(0, true), $first)) foreach ($employees as $x) if ($x['id'] == $first[1]) $emp = $x; ?>
<h1><span class="badge"><?= icon('cash-multiple') ?></span>Lohnabrechnung erstellen</h1>
<form><input type=hidden name=p value=payroll><select name=employee aria-label="Person" onchange="this.form.submit()"><?= options(null, true) ?></select><input type=month name=month value="<?= $month ?>" aria-label="Monat" onchange="this.form.submit()"></form>
<?php if ($emp): ?>
<div class="printrow"><button type="button" class="printbtn" onclick="window.print()" title="Drucken / als PDF speichern" aria-label="Drucken / als PDF speichern"><?= icon('printer') ?></button></div>
<div class="sheet"><?= render($set['template'], $emp, $month) ?></div>
<?php endif ?>

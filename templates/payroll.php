<?php // Ohne Auswahl gilt die erste Person der Liste, damit die Abrechnung sofort erscheint
if (!$emp && preg_match('/value=(\d+)/', options(0, true), $first)) foreach ($employees as $x) if ($x['id'] == $first[1]) $emp = $x; ?>
<h1><span class="badge"><?= icon('cash-multiple') ?></span>Lohnabrechnung erstellen</h1>
<form><input type=hidden name=p value=payroll><select name=employee aria-label="Person" onchange="this.form.submit()"><?= options(null, true) ?></select><input type=month name=month value="<?= $month ?>" aria-label="Monat" onchange="this.form.submit()"></form>
<?php if ($emp): ?>
<div class="printrow"><button type="button" data-open="qr-dialog">QR zum Bezahlen</button><button type="button" class="printbtn" onclick="window.print()" title="Drucken / als PDF speichern" aria-label="Drucken / als PDF speichern"><?= icon('printer') ?></button></div>
<div class="sheet"><?= render($set['template'], $emp, $month) ?></div>
<?php // Fenster mit dem QR-Code für das E-Banking
$pay = payment($emp, $month); ?>
<dialog id="qr-dialog" aria-labelledby="qr-title">
<form method=dialog class="dialog-form">
<h2 id="qr-title" tabindex="-1" autofocus><?= icon('cash-multiple') ?>Lohn bezahlen</h2>
<?php if (isset($pay['error'])): ?><p><?= e($pay['error']) ?></p>
<?php else: ?><?= swiss_qr_svg($pay['payload']) ?>
<dl class="details"><dt>Empfänger<dd><?= e($pay['name']) ?><dt>IBAN<dd><?= e($pay['iban']) ?><dt>Betrag<dd><b>CHF <?= chf($pay['amount']) ?></b><dt>Mitteilung<dd><?= e($pay['message']) ?></dl>
<small>Mit der Banking-App scannen, Angaben prüfen und freigeben.</small>
<?php endif ?>
<div class="buttons"><button type="button" data-close>Schliessen</button></div>
</form>
</dialog>
<?php endif ?>

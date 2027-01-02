<?php
// Mitarbeiter, der gerade bearbeitet wird
$edit = null;
foreach ($employees as $x) if ($x['active'] && $x['id'] == ($_GET['edit'] ?? 0)) $edit = $x;
$list = array_filter($employees, fn($x) => $x['active']);
// Nach einem Fehler die Eingaben wieder anzeigen
$old = $_SESSION['old'] ?? null; unset($_SESSION['old']);
$val = fn(string $k) => $old[$k] ?? ($k === 'rate' ? ($edit ? $edit['rate'] / 100 : '') : ($edit[$k] ?? ''));
?>
<h1><span class="badge"><?= icon('account-group') ?></span>Mitarbeitende verwalten</h1>
<table class="entries staff"><?php if ($list): ?>
<tr class="columns"><th>Name<th>Strasse<th>PLZ<th>Ort<th><span class="sr-only">Aktionen</span><?php endif ?><?php foreach ($list as $x): ?>
<tr><td><i class="dot" style="--c:<?= color_var((int)$x['color']) ?>"></i><?= e($x['name']) ?><td data-label="Strasse"><?= e($x['street']) ?><td data-label="PLZ"><?= e($x['zip']) ?><td data-label="Ort"><?= e($x['city']) ?><td><div class=actions><button type="button" class="info" data-open="info-<?= $x['id'] ?>" title="Details" aria-label="Details zu <?= e($x['name']) ?>"><?= icon('information-outline') ?></button><a class=edit href="?p=admin&amp;edit=<?= $x['id'] ?>" title="Bearbeiten" aria-label="Bearbeiten"><?= icon('pencil-outline') ?></a><?= form('delete_employee') ?><input type=hidden name=id value=<?= $x['id'] ?>><button onclick="return confirm('Wirklich löschen? Erfasste Stunden bleiben erhalten.')" class=del title="Löschen" aria-label="Löschen"><?= icon('trash-can-outline') ?></button></form></div>
<?php endforeach ?>
<?php if (!$list): ?><tr><td>Noch keine Mitarbeitenden erfasst.<?php endif ?></table>
<?php // Ein Infofenster je Person mit allen Angaben
foreach ($list as $x): ?>
<dialog id="info-<?= $x['id'] ?>" aria-labelledby="info-title-<?= $x['id'] ?>">
<form method=dialog class="dialog-form">
<h2 id="info-title-<?= $x['id'] ?>"><?= icon('information-outline') ?><?= e($x['name']) ?></h2>
<dl class="details"><?php foreach ([
    'Strasse' => $x['street'], 'PLZ / Ort' => trim("{$x['zip']} {$x['city']}"), 'IBAN' => $x['iban'],
    'Stundensatz' => 'CHF ' . chf((int)$x['rate']) . '/h', 'AHV-Nummer' => $x['ahv'],
    'Geburtsdatum' => $x['birthday'] ? date('d.m.Y', strtotime($x['birthday'])) : '',
    'NBU-Abzug' => $x['nbu'] ? 'ja' : 'nein',
] as $label => $value): ?><dt><?= $label ?><dd><?= $value === '' ? '–' : e($value) ?><?php endforeach ?></dl>
<div class="buttons"><button data-close>Schliessen</button></div>
</form>
</dialog>
<?php endforeach ?>
<p><button type="button" data-open="employee-dialog">+ Person hinzufügen</button></p>

<dialog id="employee-dialog" aria-labelledby="employee-title"<?= $edit || $old ? ' data-show' : '' ?><?= $edit ? ' data-back="?p=admin"' : '' ?>>
<?= form('employee', 'dialog-form') ?><input type=hidden name=id value="<?= $edit['id'] ?? '' ?>">
<h2 id="employee-title"><?= icon($edit ? 'account-edit' : 'account-group') ?><?= $edit ? 'Person bearbeiten' : 'Neue Person' ?></h2>
<?php if (isset($_SESSION['error'])): ?><p role="alert"><?= e($_SESSION['error']) ?></p><?php unset($_SESSION['error']); endif ?>
<label>Name <input name=name value="<?= e($val('name')) ?>" required></label>
<label>Strasse <input name=street value="<?= e($val('street')) ?>"></label>
<div class="pair"><label>PLZ <input type=tel name=zip inputmode=numeric pattern="[0-9]*" maxlength=10 title="Nur Ziffern" value="<?= e($val('zip')) ?>"></label><label>Ort <input name=city value="<?= e($val('city')) ?>"></label></div>
<label>IBAN <input name=iban placeholder="CH.. .... .... .... .... ." pattern="\s*[Cc][Hh](?:\s*[0-9]){7}(?:\s*[0-9A-Za-z]){12}\s*" title="CH, 7 Ziffern, dann 12 Ziffern oder Buchstaben; Leerzeichen sind erlaubt" value="<?= e($val('iban')) ?>"></label>
<label>AHV-Nummer <input type=tel name=ahv inputmode=numeric placeholder="756.XXXX.XXXX.XX" pattern="\s*756[. ]?[0-9]{4}[. ]?[0-9]{4}[. ]?[0-9]{2}\s*" title="756 und weitere 10 Ziffern" value="<?= e($val('ahv')) ?>"></label>
<label>Geburtsdatum <input type=date name=birthday min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= e($val('birthday')) ?>"></label>
<label>Stundensatz <input type=tel name=rate inputmode=decimal pattern="[0-9]+([.,][0-9]{1,2})?" title="Zahl mit höchstens 2 Nachkommastellen" value="<?= e($val('rate')) ?>" required></label>
<?= swatches($old ? color_value($old['color'] ?? null) : (int)($edit['color'] ?? next_color())) ?>
<label class="check"><input type=checkbox name=nbu value=1<?= ($old ? !empty($old['nbu']) : !empty($edit['nbu'])) ? ' checked' : '' ?>> NBU vom Lohn abziehen</label>
<?php if ($edit && ($status = nbu_status((int)$edit['id']))['periods']): ?><small class="nbu-info"><?php foreach ($status['periods'] as $months => $p): ?>Letzte <?= $months ?> Monate: Ø <?= number_format($p['average'], 1) ?> h/Woche, <?= $p['long'] ?> von <?= $p['weeks'] ?> Wochen ab 8 h<br><?php endforeach ?><b><?= $status['liable'] ? 'NBU-pflichtig' : 'Unter der NBU-Schwelle' ?></b></small><?php endif ?>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><button><?= $edit ? 'Änderungen speichern' : 'Hinzufügen' ?></button></div>
</form>
</dialog>
<h1><span class="badge"><?= icon('percent') ?></span>Abzüge</h1>
<?php if (isset($_SESSION['settings_error'])): ?><p role="alert"><?= e($_SESSION['settings_error']) ?></p><?php unset($_SESSION['settings_error']); endif ?>
<?= form('settings', 'row deductions') ?><?php foreach (['AHV/IV/EO'=>'AHV/IV/EO %','ALV'=>'ALV %','Quellensteuer'=>'<abbr title="Quellensteuer">QSt</abbr> %','NBU'=>'<abbr title="Nichtberufsunfallversicherung">NBU</abbr> %'] as $k => $l): ?>
<p><label><?= $l ?> <input name="s[<?= $k ?>]" value="<?= e($set[$k]) ?>" type=tel inputmode=decimal pattern="(100([.,]0{1,3})?|[0-9]{1,2}([.,][0-9]{1,3})?)" title="Prozentsatz von 0 bis 100" required></label></p>
<?php endforeach ?><button class="right">Speichern</button></form>
<p><small>Änderungen an den Abzügen gelten nur für neu erfasste Einsätze. NBU wird nur bei Personen abgezogen, bei denen es eingeschaltet ist; den Satz nennt die Unfallversicherung.</small></p>
<?php // Personen über der NBU-Schwelle, bei denen nichts abgezogen wird
$over = array_filter($list, fn($x) => !$x['nbu'] && nbu_status((int)$x['id'])['liable']);
if ($over): ?><div class="nbu-hint" role="status"><strong>⚠ NBU-Schwelle erreicht:</strong> <?= e(implode(', ', array_column($over, 'name'))) ?> – der NBU-Abzug ist ausgeschaltet. Die Versicherung ist trotzdem nötig; trägt der Arbeitgeber die Prämie selbst, ist hier nichts zu tun.</div><?php endif ?>
<?php // Lohngrenzen je Jahr
$limits = q('SELECT * FROM limits ORDER BY year DESC');
$limitEdit = q('SELECT * FROM limits WHERE year=?', [(int)($_GET['limit'] ?? 0)])[0] ?? null;
$limitOld = $_SESSION['limit_old'] ?? null; unset($_SESSION['limit_old']);
$limitError = $_SESSION['limit_error'] ?? null; unset($_SESSION['limit_error']);
$limitVal = fn(string $k) => $limitOld[$k] ?? ($limitEdit ? ($k === 'year' ? $limitEdit['year'] : $limitEdit[$k] / 100) : '');
?>
<h1><span class="badge"><?= icon('cash-lock') ?></span>Lohngrenzen pro Jahr</h1>
<table class="entries limits">
<tr class="columns"><th>Jahr<th>Pro Person<th>Total<th><span class="sr-only">Aktionen</span>
<?php foreach ($limits as $l): ?>
<tr><td><?= $l['year'] ?><td data-label="Person">CHF <?= chf((int)$l['person']) ?><td data-label="Total">CHF <?= chf((int)$l['total']) ?><td><div class=actions><a class=edit href="?p=admin&amp;limit=<?= $l['year'] ?>" title="Bearbeiten" aria-label="Lohngrenzen <?= $l['year'] ?> bearbeiten"><?= icon('pencil-outline') ?></a><?php if (count($limits) > 1): ?><?= form('delete_limit') ?><input type=hidden name=year value=<?= $l['year'] ?>><button onclick="return confirm('Lohngrenzen <?= $l['year'] ?> wirklich löschen?')" class=del title="Löschen" aria-label="Lohngrenzen <?= $l['year'] ?> löschen"><?= icon('trash-can-outline') ?></button></form><?php endif ?></div>
<?php endforeach ?></table>
<p><button type="button" data-open="limit-dialog">+ Jahr hinzufügen</button></p>
<p><small>Höchstbeträge des vereinfachten Abrechnungsverfahrens für die Jahresübersicht. Fehlt ein Jahr, gelten die Werte des Jahres davor.</small></p>

<dialog id="limit-dialog" aria-labelledby="limit-title"<?= $limitEdit || $limitOld ? ' data-show' : '' ?><?= $limitEdit ? ' data-back="?p=admin"' : '' ?>>
<?= form('limit', 'dialog-form') ?><input type=hidden name=existing value="<?= $limitEdit ? '1' : '' ?>">
<h2 id="limit-title"><?= icon('cash-lock') ?><?= $limitEdit ? 'Lohngrenzen ' . $limitEdit['year'] : 'Neues Jahr' ?></h2>
<?php if ($limitError): ?><p role="alert"><?= e($limitError) ?></p><?php endif ?>
<label>Jahr <input type=tel name=year inputmode=numeric pattern="20[0-9]{2}" maxlength=4 title="Vierstellige Jahreszahl" value="<?= e($limitVal('year')) ?>"<?= $limitEdit ? ' readonly' : '' ?> required></label>
<label>Lohngrenze pro Person <input type=tel name=person inputmode=decimal pattern="[0-9' ’]+([.,][0-9]{1,2})?" title="Frankenbetrag" value="<?= e($limitVal('person')) ?>" required></label>
<label>Lohngrenze total <input type=tel name=total inputmode=decimal pattern="[0-9' ’]+([.,][0-9]{1,2})?" title="Frankenbetrag" value="<?= e($limitVal('total')) ?>" required></label>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><button><?= $limitEdit ? 'Änderungen speichern' : 'Hinzufügen' ?></button></div>
</form>
</dialog>
<h1><span class="badge"><?= icon('domain') ?></span>Arbeitgeber</h1>
<?= form('settings', 'employer') ?><label>Name <input name="s[employer_name]" value="<?= e($set['employer_name']) ?>" maxlength=100></label><label>Adresse <input name="s[employer_address]" value="<?= e($set['employer_address']) ?>" maxlength=200></label><button class="right">Speichern</button></form>
<h1><span class="badge"><?= icon('palette') ?></span>Farben</h1>
<?= form('palette', 'palette') ?><div><label class="switch"><input type=checkbox role=switch name=colorblind value=1<?= $colorblind ? ' checked' : '' ?> onchange="this.form.submit()"> Farben für Rot-Grün-Blinde</label>
<span class="preview" aria-hidden="true"><?php foreach (array_keys(color_names()) as $i): ?><i class="dot" style="--c:<?= color_var($i) ?>"></i><?php endforeach ?></span></div>
<div><label class="switch"><input type=checkbox role=switch name=filled value=1<?= $filled ? ' checked' : '' ?> onchange="this.form.submit()"> Private Termine ausgefüllt</label></div></form>
<p><small>Die Farben gelten für den Wochenplan, die Statistik und die Farbauswahl. Private Termine sind ausgefüllt oder haben einen gestrichelten Rand.</small></p>
<?php require __DIR__ . '/import.php'; ?>
<h1><span class="badge"><?= icon('file-document-edit') ?></span>Vorlage der Lohnabrechnung</h1>
<p><button type="button" data-open="template-dialog">Vorlage bearbeiten</button></p>

<dialog id="template-dialog" aria-labelledby="template-title">
<?= form('template', 'dialog-form') ?>
<h2 id="template-title"><?= icon('file-document-edit') ?>Vorlage der Lohnabrechnung</h2>
<textarea name=template aria-label="Vorlage" rows=12 spellcheck=false required><?= "\n" . e($set['template']) ?></textarea><table><tbody>
<?php foreach ([
    'Kopf' => '{{zeitraum}} {{angaben}}',
    'Tabellen' => '{{tage}} {{positionen}}',
    'Text-Tags' => '<h1> <h2> <h3> <b> <strong> <i> <em> <u> <s> <p> <br> <hr> <ul> <ol> <li>',
] as $k => $v): ?><tr><td><?= $k ?><td><?= e($v) ?><?php endforeach ?></tbody></table>
<p>Tags ohne Attribute verwenden und wieder schliessen.</p>
<div class="buttons"><button type="button" class="cancel" data-close>Abbrechen</button><button>Vorlage speichern</button></div>
</form>
</dialog>

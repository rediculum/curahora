# Changelog

Alle nennenswerten Änderungen an Curahora. Die Versionsnummern folgen Semantic Versioning.

## 1.12.0 – 02.01.2027

### Neu

- Der Wochenplan lässt sich als Bild teilen, zum Beispiel mit WhatsApp: Knopf neben dem Druckknopf. Am Computer wird das Bild gespeichert.

### Geändert

- Auf dem Telefon stehen die Pfeile zum Blättern neben dem Wochentitel.
- Bei privaten Terminen stehen Titel und Datum auf einer Zeile, auf dem Telefon und im Fenster zum Bearbeiten.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.11.0 – 02.01.2027

### Neu

- Curahora hat ein eigenes Logo. Es steht in der Kopfzeile und im README, auch die Symbole für Browser-Tab und Startbildschirm sind neu.
- Auf dem Startbildschirm des Telefons heisst die App «Curahora», unabhängig von der geöffneten Seite.

### Geändert

- Der Seitentitel steht neu in der Kopfzeile neben dem Menü, auf dem Telefon in der Mitte, und heisst gleich wie im Menü. Darunter bleibt mehr Platz für den Inhalt.
- Beim Erfassen eines Einsatzes ist die Person des zuletzt erfassten Einsatzes vorgewählt, am selben Tag auch dessen Datum. Am nächsten Tag steht wieder das heutige Datum.
- Im gedruckten Wochenplan sind die Tage durch kräftigere Linien getrennt.
- Die PDFs haben einheitliche Dateinamen: «Wochenplan_Erika_Beispiel_KW43», «Jahresübersicht_Erika_Beispiel_2026», «Lohnabrechnung_Anna_Beispiel_202612» und «Statistik_2026_Curahora».
- Das Hellblau der Farben für Rot-Grün-Blinde ist in der hellen Ansicht und im Druck etwas heller.

### Entfernt

- Schalter «Private Termine ausgefüllt»: Private Termine sind jetzt immer ausgefüllt, der gestrichelte Rand entfällt.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen. Neu dabei ist `templates/logo.svg`.
- Eine bestehende Verknüpfung auf dem Startbildschirm behält Namen und Symbol, bis sie gelöscht und neu angelegt wird.
- Installation und Konfiguration stehen neu in `docs/installation.md` statt im README.

## 1.10.0 – 02.01.2027

### Neu

- Beim Titel eines privaten Termins werden die bisher verwendeten Titel vorgeschlagen.

### Geändert

- Die Stundenauswahl geht bei Einsätzen und privaten Terminen von 6 bis 22 Uhr. Bereits erfasste Zeiten ausserhalb bleiben erhalten und bearbeitbar.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.9.0 – 02.01.2027

### Neu

- Statusseite `/?p=health` für die Überwachung, zum Beispiel mit Uptime Kuma: 200 und «OK», wenn PHP und Datenbank funktionieren, sonst 503. Das nginx-Beispiel im README gibt sie unter `/health` ohne Passwort frei.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen. Neu dabei ist `src/health.php`.
- Für `/health` den neuen Abschnitt aus dem nginx-Beispiel übernehmen und nginx neu laden.

## 1.8.0 – 02.01.2027

### Neu

- Hellgrau und Dunkelgrau in der Farbauswahl für Personen und private Termine
- Schalter «Private Termine ausgefüllt» in der Verwaltung: farbige Fläche statt gestrichelter Rand
- Druckknopf neben «Heute»: der Wochenplan als A4-Seite im Querformat, zum Drucken oder als PDF

### Geändert

- Der Wochenplan nutzt am Computer die Breite des Bildschirms. Stehen mehrere Einträge nebeneinander, läuft der Titel über mehrere Zeilen; in ganz schmalen entfällt die Zeitangabe.
- Die Farben für Rot-Grün-Blinde sind auf sechs gut unterscheidbare beschränkt: Hellblau, Dunkelblau, Gelb, Braun, Hellgrau und Dunkelgrau. Andere gespeicherte Farben werden mit einer davon angezeigt und bleiben für die normale Palette erhalten.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.7.0 – 02.01.2027

### Neu

- **Private Termine** im Wochenplan, mit Titel und wählbarer Farbe. Sie erscheinen gestrichelt und zählen nicht zu Stunden, Lohn und Statistik.
- Farbe pro Person, wählbar in der Verwaltung; bestehende Personen behalten ihre bisherige Farbe.
- Schalter «Farben für Rot-Grün-Blinde» in der Verwaltung

### Behoben

- «NBU vom Lohn abziehen» ging verloren, wenn das Fenster «Neue Person» vorher abgebrochen wurde.

### Hinweise zum Update

- Die Datenbank wird beim ersten Aufruf automatisch ergänzt; erfasste Einsätze bleiben unverändert. Vorher sichern.

## 1.6.1 – 02.01.2027

### Behoben

- Beim Speichern eines Einsatzes wird das Datum auch auf dem Server geprüft; ungültige Angaben werden mit einer Meldung abgelehnt.

### Sicherheit

- Andere Websites können die App nicht mehr einbetten.
- Das Session-Cookie ist für JavaScript gesperrt, wird bei Anfragen fremder Seiten nicht mitgeschickt und bei HTTPS nur verschlüsselt übertragen.
- Fehlerdetails erscheinen nur noch im Protokoll des Servers.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.6.0 – 29.12.2026

### Neu

- «Noch verfügbar» in der Jahresübersicht zeigt neben jedem Balken, wie viel Prozent der Lohngrenze erreicht sind; bei einer Überschreitung entfällt die Angabe.

### Geändert

- Der Druckknopf der Jahresübersicht steht rechts im Filterfeld neben dem Jahr.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.5.0 – 29.12.2026

### Lizenz

- Ab dieser Version gilt die [PolyForm Noncommercial License 1.0.0](LICENSE) statt MIT: Curahora darf für nicht kommerzielle Zwecke frei genutzt, geändert und weitergegeben, aber nicht verkauft oder geschäftlich genutzt werden. Die Versionen bis 1.4.0 bleiben unter MIT.

### Neu

- Pfeile zum Blättern durch die Monate in der Lohnabrechnung
- Knopf «Heute» in der Wochenübersicht, der zur aktuellen Woche zurückführt

### Geändert

- Person und Monat stehen in der Lohnabrechnung auch auf dem Telefon in einer Zeile; die Namensauswahl ist schmaler.
- «QR zum Bezahlen» und Drucken stehen im Filterfeld der Lohnabrechnung.
- «Stunden erfassen» und die Statistik erscheinen ohne Einblendeffekt.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen.

## 1.4.0 – 29.12.2026

### Neu

- **QR zum Bezahlen** in der Lohnabrechnung: ein Swiss QR Code mit IBAN, Nettolohn und der Mitteilung «Betreuung [Arbeitgeber] [Monat] [Jahr]», zum Scannen mit der Banking-App
- Hinweis statt Code, wenn IBAN, PLZ oder Ort fehlen, die Prüfziffer nicht stimmt oder eine QR-IBAN erfasst ist
- Der Code entsteht in der App selbst, ohne externe Bibliothek oder Dienst.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen. Neu dabei ist `src/qr.php`.

## 1.3.0 – 29.12.2026

### Neu

- **Wochenplan** unter der Stundenerfassung: die erfassten Einsätze pro Tag, je Person eine Farbe, auf dem Telefon als Liste. Ein Klick auf einen Einsatz öffnet ihn zum Bearbeiten oder Löschen.
- Totale für die gezeigte Woche und ihren Monat

### Geändert

- Der Wochenplan ersetzt die Monatsliste der erfassten Stunden samt Monatswahl und Filter pro Person.
- Das Fenster «Eintrag bearbeiten» ist kompakter und hat einen Knopf «Löschen».
- Auf dem Telefon stehen bei der Stundenerfassung Person und Datum sowie Von und Bis je auf einer Zeile.
- Die Warnung «Mehr als 8 Stunden pro Woche» ist entfernt. Der NBU-Hinweis in der Verwaltung bleibt.

### Hinweise zum Update

- Die Datenbank bleibt unverändert; es genügt, die Programmdateien zu ersetzen. Neu dabei ist `templates/plan.php`.

## 1.1.0 – 29.12.2026

### Neu

- **NBU-Abzug** (Nichtberufsunfallversicherung), pro Person ein- und ausschaltbar; der Satz wird bei den Abzügen eingetragen
- Hinweis in der Verwaltung, wenn jemand die NBU-Schwelle erreicht und der Abzug ausgeschaltet ist, mit den Wochenschnitten der letzten 3 und 12 Monate
- Eigene Zeile bzw. Spalte für NBU in Lohnabrechnung, Jahresübersicht und Statistik, nur wenn etwas abgezogen wurde
- Optionale Spalte `NBU` im CSV-Import

### Hinweise zum Update

- Vor dem Update die Datenbank sichern. Sie wird beim ersten Aufruf automatisch ergänzt.
- Bereits erfasste Einsätze bleiben ohne NBU-Abzug. Der Abzug gilt für Einsätze, die nach dem Einschalten erfasst werden.
- Der vorbelegte Satz von 1.432 % ist ein Beispiel. Massgebend ist der Satz der eigenen Unfallversicherung.

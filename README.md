<h1 align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="docs/logo-dunkel.svg"><img src="docs/logo.svg" alt="Curahora" width="420"></picture></h1>

<p align="center">
<a href="https://github.com/rediculum/curahora/releases/latest"><img src="https://img.shields.io/github/v/release/rediculum/curahora?label=Version&color=2563eb" alt="Neueste Version"></a>
<a href="#voraussetzungen"><img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php&logoColor=white" alt="PHP 8.1 oder neuer"></a>
<a href="docs/installation.md#datenbank"><img src="https://img.shields.io/badge/Datenbank-SQLite-0f80cc?logo=sqlite&logoColor=white" alt="Datenbank: SQLite"></a>
<a href="LICENSE"><img src="https://img.shields.io/badge/Lizenz-PolyForm%20Noncommercial-f2647c" alt="Lizenz: PolyForm Noncommercial"></a>
</p>

*Curahora* (lat. *cura* = Fürsorge, *hora* = Stunde): Zeiterfassung und Lohnabrechnung für die private Betreuung.

Kleine Web-App für private Arbeitgeber in der Schweiz, die Haushalts- oder Betreuungspersonal beschäftigen und über das **vereinfachte Abrechnungsverfahren** abrechnen: Stunden erfassen, Lohnabrechnungen drucken, Jahresübersicht für die Lohndeklaration erstellen.

Plain PHP und SQLite, ohne Framework und ohne Build-Schritt. Oberfläche in Deutsch.

![Zeiterfassung mit Wochenplan](docs/zeiterfassung.png)

> Alle Personen und Angaben in den Bildschirmfotos sind erfunden.

## Funktionen

- **Zeiterfassung** in Viertelstunden, darunter die Woche als Plan (auf dem Telefon als Liste) mit den Totalen für Woche und Monat; ein Klick auf einen Einsatz öffnet ihn zum Bearbeiten oder Löschen; Druck oder PDF der Woche auf einer A4-Seite im Querformat
- **Private Termine** mit Titel (bisherige werden vorgeschlagen) und Farbe im selben Wochenplan, als ausgefüllte Farbfläche; sie zählen nicht zu Stunden, Lohn und Statistik
- **Farbe pro Person** wählbar, auf Wunsch mit einer Farbpalette für Rot-Grün-Blinde
- **Lohnabrechnung** auf einer A4-Seite, Druck oder PDF über den Browser, mit Pfeilen zum Monatsblättern
- **QR zum Bezahlen**: Swiss QR Code mit IBAN, Nettolohn und Mitteilung zum Scannen mit der Banking-App (braucht IBAN, PLZ und Ort der Person)
- **NBU-Abzug** (Nichtberufsunfallversicherung) pro Person ein- und ausschaltbar, mit Hinweis, sobald die Schwelle von 8 Wochenstunden erreicht ist (Durchschnitt oder Mehrheit der Wochen der letzten 3 bzw. 12 Monate). Der Prämiensatz wird in der Verwaltung eingetragen
- **Jahresübersicht** je Person und total; am Bildschirm zusätzlich «Noch verfügbar» bis zu den Lohngrenzen (Franken, Prozent und Stunden), im Ausdruck ohne Grenzen
- **Statistik** mit Anteilen je Person, Stunden pro Monat samt Vorjahr, Heatmap über das Jahr und betreuten Wochentagen; Druck oder PDF über den Browser
- **Verwaltung** von Mitarbeitenden, Abzugssätzen, Lohngrenzen, Arbeitgeber, Farben und Abrechnungsvorlage
- **CSV-Import** mit Vorschau und Erkennung bereits vorhandener Einsätze
- Stundensatz und Abzugssätze werden **pro Einsatz gespeichert**: Spätere Änderungen verändern alte Abrechnungen nicht
- Titel mit dem Namen des Arbeitgebers, der in der Regel die betreute Person ist
- Design automatisch, hell oder dunkel; auch für Mobiltelefone
- Beträge in Franken (CHF)

## Bildschirmfotos

### Lohnabrechnung

![Lohnabrechnung](docs/lohnabrechnung.png)

### Jahresübersicht

![Jahresübersicht für die Lohndeklaration](docs/jahresuebersicht.png)

### Mobil, dunkles Design

<img src="docs/mobile-dunkel.png" alt="Zeiterfassung auf dem Mobiltelefon" width="320">

Weitere Bilder: [alle Bildschirmfotos](docs/bildschirmfotos.md)

## Voraussetzungen

- PHP 8.1 oder neuer mit `pdo_sqlite` und `iconv`
- Webserver, z. B. nginx mit PHP-FPM
- ein beschreibbarer Ordner für die Datenbank

## Ausprobieren

Im Projektordner:

```sh
ABRECHNUNG_DB=/tmp/curahora-demo.db php -S 127.0.0.1:8080 -t public
```

Danach <http://127.0.0.1:8080> öffnen. Der eingebaute PHP-Server ist nur zum Testen gedacht.

## Installation

Die Programmdateien auf den Webserver kopieren, nur den Ordner `public/` freigeben und die Datenbank an einen beschreibbaren Ort legen. Die [Anleitung](docs/installation.md) beschreibt nginx, Passwortschutz, Überwachung, erste Schritte, CSV-Import, Sicherung und Updates.

**Die App hat keine eigene Anmeldung.** Sie speichert IBAN, AHV-Nummern und Löhne und darf deshalb nie ungeschützt erreichbar sein. Vorgesehen ist ein [Passwortschutz im Webserver](docs/installation.md#passwortschutz), nur zusammen mit HTTPS.

## Grenzen und Haftung

- Für **einen** Benutzer gedacht, keine Benutzerverwaltung
- Keine Berechnung von Ferienzuschlag; die Prämie der Berufsunfallversicherung (Sache des Arbeitgebers) wird nicht berechnet
- Mindestlöhne werden nicht geprüft
- Vorbelegt sind die Lohngrenzen 2026 und 2027; weitere Jahre werden in der Verwaltung nachgetragen (sonst gelten die Werte des Vorjahres)

Die App ersetzt keine Beratung. Massgebend sind die Angaben der zuständigen Ausgleichskasse; alle Sätze und Beträge vor der Verwendung prüfen.

## Lizenz

[PolyForm Noncommercial 1.0.0](LICENSE): Curahora ist kostenlos für nicht kommerzielle Zwecke. Nutzen, ändern und weitergeben ist dafür erlaubt; verkaufen oder geschäftlich nutzen nicht. Massgebend ist der Lizenztext.

Die Versionen bis 1.4.0 wurden unter der MIT-Lizenz veröffentlicht und bleiben es.

## Verwendete Fremdinhalte

- Icons: [Material Design Icons](https://pictogrammers.com/library/mdi/) (Apache-Lizenz 2.0)
- Schrift: Roboto, wird im Browser von Google Fonts geladen
- Schriftzug im Logo: auf Grundlage von [Nunito](https://github.com/googlefonts/nunito) (SIL Open Font License 1.1)

# Changelog

Alle nennenswerten Änderungen an Curahora. Die Versionsnummern folgen Semantic Versioning.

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

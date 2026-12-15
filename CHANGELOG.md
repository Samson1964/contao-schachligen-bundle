# Schachligen-Bundle – Changelog

## Version 0.2.0 (2026-12-15)

* Add: Modulfeld „Wertungszahlen“: DWZ und Elo, nur DWZ, nur Elo oder DWZ ersatzweise Elo; gilt für Einzelergebnisse, Meldelisten, Fortschrittstabelle und Spielerstatistik (#4)
* Add: Einzelergebnisse zeigen den FIDE-Titel vor dem Namen (#4)
* Add: Bei „nur Elo“ rechnet die Spielerstatistik Gegnerschnitt, Erwartung und Leistung mit der Elo (#4)
* Change: Einzelergebnisse zeigen ohne Einstellung DWZ und Elo statt nur der DWZ (#4)
* Fix: Die Saison erscheint nicht mehr doppelt, wenn sie schon im Titel des Wettbewerbs steht (#5)

## Version 0.1.0 (2026-12-13)

* Add: Ligenbaum mit Wettbewerben als Wurzel und frei verschachtelbaren Ligen, Gliederungsknoten und Staffeln
* Add: Mannschaften mit Losnummer, Verein, Mannschaftsnummer, Mannschaftsführer, Spiellokal und Rückzug
* Add: Meldelisten je Mannschaft; Ersatzspieler aus tieferen Mannschaften desselben Vereins im selben Wettbewerb
* Add: Paarungen mit bis zu 12 Brettern, kampflosen Brettern und festgesetzten Ergebnissen
* Add: Spielplan nach Berger-Tabellen (FIDE C.05) mit Rundenterminen, einfach oder mit Rückrunde
* Add: Auswertung mit einstellbaren Mannschaftspunkten und Feinwertungen (Brettpunkte, direkter Vergleich, Berliner Wertung, Siege)
* Add: Frontend-Modul „Schachligen: Wettbewerb“ mit Tabelle, Kreuztabelle, Spielplan, Einzelergebnissen, Fortschrittstabelle, Spielerstatistik und Meldelisten
* Add: Unterstützung für Contao 4.13 und 5.x

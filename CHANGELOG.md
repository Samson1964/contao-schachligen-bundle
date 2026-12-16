# Schachligen-Bundle – Changelog

## Version 0.4.0 (2026-12-16)

* Add: Spieler haben ein Feld für den akademischen Titel; er steht in allen Ausgaben vor dem Vornamen, im Backend hinter ihm (#1)
* Add: Migration übernimmt „Dr.“ und „Prof. Dr.“ samt Zusätzen vom Anfang des Vornamens in das neue Feld (#1)
* Add: Spieler haben ein Feld für die Föderation (FIDE-Ländercode, wird groß geschrieben); der Modulschalter „Föderation anzeigen“ zeigt sie in Meldelisten und Einzelergebnissen (#1)
* Add: Prüfungen beim Speichern einer Paarung – Fehler verhindern das Speichern (gleiche Mannschaft, doppelte Ansetzung, Spieler doppelt oder zweimal in einer Runde), Warnungen weisen auf fehlende Ergebnisse oder Spieler, abweichende Brettreihenfolge und mögliche Doppeleinsätze ohne Datum hin (#1)
* Add: Feld „Ausgang der Saison“ je Mannschaft (Aufsteiger, Absteiger, Verzicht auf Aufstieg, Rückzug); hat Vorrang vor der Platzregel und erscheint in der Tabelle hinter dem Namen (#1)
* Add: Tabelle je Staffel im Backend, mit unveröffentlichten Mannschaften und Paarungen (Template `be_schachligen_tabelle`) (#1)
* Add: CSV-Import der Meldelisten in der Mannschaftsliste einer Staffel; unbekannte Mannschaften werden angelegt, vorhandene Spieler (gleiche Rangnummer) aktualisiert (#1)
* Add: CSV-Import der Paarungen samt Brettern und Ergebnissen in der Paarungsliste; Spieler über die Rangnummer, Ersatzspieler aus tieferen Mannschaften, dieselben Prüfungen wie in der Maske (#1)
* Add: Beide Importe lassen sich erst prüfen, ohne etwas zu speichern (Template `be_schachligen_import`) (#1)
* Add: Partien (PGN) je Paarung; sie werden den Brettern zugeordnet und lassen sich aus den Einzelergebnissen einzeln oder gesammelt herunterladen (#1)
* Change: Der Termin einer Runde kommt aus den Rundenterminen der Staffel, sonst aus dem häufigsten Datum ihrer Paarungen statt aus der ersten Paarung (#1)

Nach dem Update die Datenbank aktualisieren (`contao:migrate` oder Contao Manager): neue Spalten `tl_schachligen_spieler.akadTitel`, `tl_schachligen_spieler.land`, `tl_schachligen_mannschaft.ausgang`, `tl_schachligen_paarung.pgn` und `tl_module.schachligen_land`; danach läuft die Titel-Migration.

Der im Ticket vorgeschlagene Abgleich mit DeWIS ist nicht enthalten.

## Version 0.3.0 (2026-12-16)

* Add: Eine Staffel je Seite mit Liganavigation (Kurztitel in Baumreihenfolge, Gliederungsknoten als Beschriftung, eigenes Template `schachligen_ligennavigation`) (#2)
* Add: Eigene Adressen je Staffel und Ansicht nach dem Muster `/<seite>/<liga>/<anzeige>/<wert>.html`, mit Navigation der Ansichten (Template `schachligen_ansichtsnavigation`) (#3)
* Add: Rundenseite mit Paarungen und Brettern und Blättern zur vorigen und nächsten Runde (#3)
* Add: Terminansicht mit Spiellokal der Heimmannschaft (#3)
* Add: Mannschaftsseite mit Meldeliste, Einzelbilanzen und allen Kämpfen der Mannschaft (#3)
* Add: Querverweise von Mannschaftsnamen zur Mannschaftsseite und von Rundentiteln und Kreuztabellenzellen zur Runde (#3)
* Add: Seitentitel „Staffel · Ansicht · Wettbewerb“ und Brotkrumen mit Staffel und Ansicht (#3)
* Add: Unbekannte Ligen, Ansichten, Runden und Mannschaften ergeben 404 (#3)
* Add: Mannschaften haben ein Alias-Feld, eindeutig je Staffel (#3)
* Add: Modulschalter „Alle Ligen auf einer Seite“ für das bisherige Verhalten (#2)
* Change: Das Modul zeigt ohne den neuen Schalter nur noch eine Staffel je Aufruf; wer alles auf einer Seite behalten will, setzt den Schalter (#2)
* Change: Neue Liga-Aliase enthalten die Saison des Wettbewerbs und sind damit über alle Saisons eindeutig; bestehende Aliase bleiben unverändert; wer sie neu bilden lassen will, leert das Feld und speichert (#3)
* Change: Die Ausgabe „Übersicht“ heißt jetzt „Liganavigation“

Nach dem Update die Datenbank aktualisieren (`contao:migrate` oder Installtool): neue Spalten `tl_module.schachligen_alleLigen` und `tl_schachligen_mannschaft.alias`.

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

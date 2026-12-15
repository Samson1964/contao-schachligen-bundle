# Schachligen für Contao

Verwaltung und Ausgabe von Schach-Mannschaftsmeisterschaften: Wettbewerbe
(Saisons) mit beliebig gegliederten Ligen und Staffeln, Mannschaften mit
Meldelisten, Paarungen mit Brettergebnissen und ein Frontend-Modul, das mit der
Auswahl eines Wettbewerbs alle Staffeln auf einmal ausgibt — Tabelle,
Kreuztabelle, Spielplan, Einzelergebnisse, Fortschrittstabelle,
Spielerstatistik und Meldelisten.

Läuft unter **Contao 4.13** und **Contao 5.x** mit PHP 7.4 bis 8.4.

## Installation

```bash
composer require schachbulle/contao-schachligen-bundle
```

Danach die Datenbank aktualisieren (Contao Manager oder
`vendor/bin/contao-console contao:migrate`).

## Aufbau

```text
Wettbewerb (z. B. „Berliner Mannschaftsmeisterschaft“, Saison „2026/27“)
├── Landesliga                       ← Staffel
├── Stadtliga                        ← Gliederungsknoten
│   ├── Stadtliga A                  ← mehrere Staffeln auf einer Ebene
│   └── Stadtliga B
└── Kreisklasse
    ├── Mannschaften                 ← je Staffel
    │   └── Meldeliste (Spieler)
    └── Paarungen                    ← je Staffel, mit Brettergebnissen
```

Im Backend unter **Inhalte → Schachligen**:

* **Wettbewerbe** sind die Wurzelknoten des Baums. Sie tragen Saison, Hinweis
  und die Grundeinstellungen (Bretter, Mannschaftspunkte, Feinwertung).
* **Ligen und Staffeln** werden beliebig tief darunter angelegt. Ein Knoten mit
  Mannschaften ist eine Staffel; ein Knoten ohne Mannschaften dient nur der
  Gliederung. Neue Knoten übernehmen Bretterzahl, Rückrunde, Mannschaftspunkte
  und Feinwertung vom Elternknoten.
* **Mannschaften** haben eine Losnummer (für den Spielplan), einen Verein und
  eine Mannschaftsnummer. Verein und Nummer verbinden Mannschaften für die
  Ersatzspielerregel. Eine zurückgezogene Mannschaft wird markiert, nicht
  gelöscht.
* **Spieler** stehen in der Meldeliste ihrer Mannschaft, mit Ranglistennummer
  (etwa 101, 102 … für die erste Mannschaft), Titel, DWZ, Elo, FIDE-ID und ZPS.
* **Paarungen** gehören zur Staffel. Die Maske zeigt so viele Bretter, wie für
  die Staffel eingestellt sind (höchstens 12).

### Ersatzspieler

Für ein Brett stehen die Spieler der eigenen Mannschaft zur Wahl und dahinter —
je Mannschaft als eigene Gruppe — die Spieler aller **tieferen Mannschaften
desselben Vereins im selben Wettbewerb** (gleicher Eintrag im Feld „Verein“,
höhere Mannschaftsnummer). In den Ausgaben erscheinen Ersatzspieler kursiv in
der Bilanz der Mannschaft, für die sie gespielt haben.

### Spielplan erzeugen

In der Paarungsliste einer Staffel legt **Spielplan erzeugen** alle Runden nach
den Berger-Tabellen (FIDE-Handbuch C.05) an:

* Reihenfolge nach Losnummer, zurückgezogene Mannschaften bleiben außen vor.
* Bei ungerader Mannschaftszahl hat in jeder Runde eine Mannschaft spielfrei.
* Mit „Hin- und Rückrunde“ folgt die Rückrunde mit getauschtem Heimrecht.
* Termine aus dem Feld „Rundentermine“ (ein Datum je Zeile, `TT.MM.JJJJ`)
  werden den Runden der Reihe nach zugeordnet.

Der Knopf arbeitet nur bei leerer Paarungsliste; ein bestehender Spielplan wird
nie überschrieben.

### Ergebnisse

Je Brett: `1:0`, `½:½`, `0:1`, kampflos `+:-` bzw. `-:+` und beidseitig
kampflos `-:-`. Ein Mannschaftskampf zählt als gespielt, sobald mindestens ein
Brettergebnis eingetragen ist.

Unter **Festgesetztes Ergebnis** lässt sich ein Mannschaftsergebnis direkt
eintragen (etwa 6:0 bei Nichtantritt, mit Begründung). Es hat Vorrang vor den
Brettergebnissen.

## Wertung

* **Mannschaftspunkte** für Sieg, Unentschieden und Niederlage sind je Knoten
  einstellbar (Vorgabe 2/1/0).
* **Feinwertung** bei Gleichstand, in der eingestellten Reihenfolge:
  * Brettpunkte
  * Direkter Vergleich nach Mannschaftspunkten
  * Direkter Vergleich nach Brettpunkten
  * Berliner Wertung: Brett 1 zählt bei *n* Brettern *n*-fach, das letzte Brett
    einfach
  * Anzahl der Mannschaftssiege

  Der direkte Vergleich wird nur unter den noch gleichstehenden Mannschaften
  gerechnet. Wer nach allen Kriterien gleich steht, teilt sich den Rang.
* **Zurückgezogene Mannschaften**: Alle ihre Kämpfe werden gestrichen; sie
  stehen ohne Rang am Tabellenende.
* **Auf- und Abstieg**: Die Anzahl der Plätze wird je Staffel eingetragen und in
  der Tabelle farbig markiert.
* **Spielerstatistik**: Punkte, Partien und Prozent zählen kampflose Partien
  mit; der Gegnerschnitt, die Erwartung nach der Elo-Formel und die
  Turnierleistung rechnen nur gespielte Partien gegen Gegner mit DWZ – bei der
  Moduleinstellung „nur Elo“ gegen Gegner mit Elo. Bei 0 % oder 100 % wird
  keine Leistung angegeben.

## Frontend-Modul „Schachligen: Wettbewerb“

| Einstellung | Wirkung |
| --- | --- |
| Wettbewerbe | Zur Auswahl stehende Wettbewerbe; leer = alle veröffentlichten |
| Auswahl anzeigen | Auswahlfeld für den Wettbewerb (erscheint erst ab zwei Wettbewerben) |
| Ausgaben | Welche Ausgaben je Staffel erscheinen, in dieser Reihenfolge |
| Aufgeklappt | Welche Ausgaben beim Laden geöffnet sind; die übrigen sind zugeklappt |
| Wertungszahlen | DWZ und Elo (Vorgabe), nur DWZ, nur Elo oder DWZ ersatzweise Elo – gilt für Einzelergebnisse, Meldelisten, Fortschrittstabelle und Spielerstatistik. Eine Elo, die nur mangels DWZ in der Spalte steht, ist kursiv. |

Ausgaben:

* **Übersicht** — Sprungmarken zu allen Ligen und Staffeln
* **Tabelle** — mit Feinwertungsspalten und Auf-/Abstiegsmarkierung
* **Kreuztabelle** — bei Hin- und Rückrunde beide Ergebnisse je Zelle
* **Spielplan und Ergebnisse** je Runde, mit Termin und Spielfrei
* **Einzelergebnisse** aller Bretter je Mannschaftskampf, mit FIDE-Titel
* **Fortschrittstabelle** — die Ergebnisse jedes Spielers Runde für Runde
* **Spielerstatistik** — Punkte, Prozent, Gegnerschnitt, Erwartung, Leistung
* **Meldelisten** mit Mannschaftsführer und Spiellokal

Die Saison erscheint hinter dem Titel des Wettbewerbs, sofern der Titel sie
nicht schon enthält („2025/26“, „2025-26“ und „2025/2026“ gelten als gleich).

Der gewählte Wettbewerb steht im Parameter `?wettbewerb=<alias>` und lässt sich
direkt verlinken. Überschriften folgen der Tiefe im Baum (unter der
Modulüberschrift `h2` für die oberste Ebene, `h3` darunter usw.).

### Templates und Gestaltung

| Template | Inhalt |
| --- | --- |
| `mod_schachligen` | Rahmen, Auswahl, Navigation, Staffeln |
| `schachligen_tabelle` | Tabelle |
| `schachligen_kreuztabelle` | Kreuztabelle |
| `schachligen_runden` | Spielplan und Ergebnisse |
| `schachligen_einzel` | Einzelergebnisse |
| `schachligen_fortschritt` | Fortschrittstabelle |
| `schachligen_statistik` | Spielerstatistik |
| `schachligen_meldelisten` | Meldelisten |

Das mitgelieferte Stylesheet `bundles/contaoschachligen/schachligen.css` setzt
nur Abstände, Ausrichtung und Markierungen; Schriften und Farben kommen vom
Seitenlayout. Alle Klassen beginnen mit `sl-`, der Rahmen trägt
`mod_schachligen_wettbewerb`.

## Hinweise

* Unter **Contao 5** brauchen Redakteure ohne Administratorrechte neben dem
  Modulzugriff auch die Rechte zum Anlegen, Bearbeiten und Löschen der Tabellen
  `tl_schachligen`, `tl_schachligen_mannschaft`, `tl_schachligen_spieler` und
  `tl_schachligen_paarung` (Benutzergruppe → Datensatzrechte).
* Es gibt nur deutsche Sprachdateien.
* Eine Staffel hat höchstens 12 Bretter.

## Entwicklung

```bash
composer install
vendor/bin/phpunit
```

Der Ordner `pruefstand/` enthält ein Skript, das in einer Contao-Testinstallation
einen vollständigen Testwettbewerb samt Seite, Modul und Backend-Konto anlegt
(`php pruefstand/testdaten.php <contao-verzeichnis> <kennung>`), und einen
Router für den eingebauten PHP-Server. Die Zugangsdaten landen in
`pruefstand/zugang-<kennung>.local.md`, das Git ignoriert.

## Lizenz

LGPL-3.0-or-later, siehe [LICENSE](LICENSE).

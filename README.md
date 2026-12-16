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

Ab 0.4.0 läuft dabei die Migration „akademische Titel aus dem Vornamen
übernehmen“: Steht bei einem Spieler ohne akademischen Titel „Dr.“ oder
„Prof. Dr.“ am Anfang des Vornamens, wandert dieser Teil in das neue Feld.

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
  (etwa 101, 102 … für die erste Mannschaft), FIDE-Titel, akademischem Titel,
  Föderation, DWZ, Elo, FIDE-ID und ZPS. Der akademische Titel („Dr.“,
  „Prof. Dr.“) steht in einem eigenen Feld und erscheint vor dem Vornamen
  („Prof. Dr. Otto Roth“); die Föderation ist der dreistellige FIDE-Ländercode
  (`GER`, `NED` …) und wird beim Speichern groß geschrieben.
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

### Prüfungen beim Speichern einer Paarung

**Fehler** stehen am betroffenen Feld; die Paarung wird nicht gespeichert:

* Heim- und Gastmannschaft sind dieselbe.
* Eine Mannschaft hat in derselben Runde derselben Staffel schon eine Paarung.
* Die Begegnung ist schon angesetzt – ohne Rückrunde in beliebiger Richtung,
  mit Rückrunde mit demselben Heimrecht.
* Ein Spieler steht an zwei Brettern derselben Paarung.
* Ein Spieler hat in derselben Runde schon eine Partie: in derselben Staffel
  immer, in einer anderen Staffel des Wettbewerbs dann, wenn beide Kämpfe am
  selben Tag stattfinden.

**Warnungen** erscheinen nach dem Speichern über der Maske, mit Runde und
Begegnung:

* Ein Brett hat noch kein Ergebnis, obwohl der Kampf schon Ergebnisse hat.
* Ein Brett hat ein Ergebnis, aber keinen Spieler (die kampflos unterlegene
  Seite darf fehlen).
* Die Aufstellung weicht von der Reihenfolge der Meldeliste ab – auch
  Ersatzspieler aus tieferen Mannschaften müssen hinter den Stammspielern
  stehen.
* Ein Spieler hat in derselben Runde einer anderen Staffel schon gespielt, und
  mindestens ein Kampf hat kein Datum, sodass sich nicht entscheiden lässt, ob
  es ein Fehler ist.

### CSV-Import

Für ganze Spielzeiten gibt es in der Mannschaftsliste einer Staffel
**Meldelisten importieren** und in der Paarungsliste **Paarungen
importieren**. Die Seite nimmt eine Datei oder eingefügten Text an.
**Prüfen** zeigt, was geschähe, ohne zu speichern; **Importieren** schreibt
alle fehlerfreien Zeilen und meldet die übrigen mit ihrer Zeilennummer.

Die erste Zeile enthält die Spaltennamen, die Reihenfolge ist frei.
Groß- und Kleinschreibung, Leerzeichen, Punkte und Bindestriche zählen
nicht („FIDE-ID“ = „fideid“). Trennzeichen ist Semikolon, Komma oder
Tabulator; Dateien in Windows-1252, wie Excel sie speichert, werden
umgewandelt.

**Meldelisten** – eine Zeile je Spieler:

| Spalte | Inhalt |
| --- | --- |
| `Mannschaft` | Name oder Losnummer; ein unbekannter Name legt die Mannschaft an (Pflicht) |
| `Rang` | Rangnummer in der Meldeliste (Pflicht) |
| `Nachname` | (Pflicht) |
| `Vorname`, `Titel`, `Akad. Titel`, `DWZ`, `Index`, `Elo`, `FIDE-ID`, `ZPS`, `Land` | wahlweise |

Ein Spieler mit derselben Rangnummer in derselben Mannschaft wird
aktualisiert, sonst angelegt. Geschrieben werden nur Felder, deren Spalte in
der Datei steht. Ohne akademischen Titel wird „Dr.“ bzw. „Prof. Dr.“ vom
Vornamen abgetrennt.

**Paarungen** – eine Zeile je Mannschaftskampf:

| Spalte | Inhalt |
| --- | --- |
| `Runde`, `Heim`, `Gast` | Rundennummer, Mannschaften als Name oder Losnummer (Pflicht) |
| `Datum`, `Uhrzeit` | `TT.MM.JJJJ` bzw. `JJJJ-MM-TT`, `HH:MM` |
| `H1`, `E1`, `G1`, `H2` … | je Brett Rangnummer des Heimspielers, Ergebnis, Rangnummer des Gastspielers (auch `Heim1`, `Ergebnis1`, `Gast1` oder `Brett 1 Heim`) |

Spieler werden über ihre Rangnummer in der eigenen Mannschaft gesucht,
danach in den tieferen Mannschaften desselben Vereins (Ersatzspieler).
Ergebnisse dürfen als `1-0`, `½-½`, `0,5:0,5`, `1/2-1/2`, `+-`, `-+` oder
`--` geschrieben sein. Eine Paarung mit gleicher Runde, Heim- und
Gastmannschaft wird aktualisiert, sonst angelegt; so lässt sich ein
erzeugter Spielplan mit Ergebnissen füllen. Es gelten die Prüfungen der
Paarungsmaske: Zeilen mit Fehlern werden übersprungen, Warnungen nur
gemeldet. Ein Import löscht nie etwas.

Beispieldateien mit absichtlichen Fehlern liegen in `pruefstand/import/`.

### Partien (PGN)

Unter **Partien (PGN)** nimmt die Paarungsmaske die Partien des Kampfes im
PGN-Format auf, beliebig viele hintereinander. Die Zuordnung zu den Brettern
geschieht beim Anzeigen, in dieser Reihenfolge:

1. Kopfzeile `[Board "3"]`,
2. Kopfzeile `[Round "5.3"]` (Runde.Brett),
3. die Nachnamen der Spieler des Bretts in `White` und `Black`,
4. die übrigen Partien der Reihe nach an die freien Bretter.

In den Einzelergebnissen wird dann jedes Brettergebnis zum Download der
Partie, und hinter der Begegnung steht „PGN“ für alle Partien des Kampfes.
Heruntergeladen werden kann nur, was das Modul auch anzeigt
(veröffentlichte Paarung, Staffel und Wettbewerb). Gibt es mehr Partien als
Bretter, weist die Maske nach dem Speichern darauf hin.

### Tabelle im Backend

Im Ligenbaum zeigt das Symbol **Tabelle** die Tabelle einer Staffel so, wie das
Frontend sie rechnet – nur mit unveröffentlichten Mannschaften und Paarungen,
damit sie sich vor der Freigabe prüfen lässt. Darüber steht, wie viele
Paarungen schon ein Ergebnis haben. Template: `be_schachligen_tabelle`.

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
* **Ausgang der Saison**: Steht das Ergebnis fest, wird es je Mannschaft
  eingetragen (Aufsteiger, Absteiger, Verzicht auf Aufstieg, Rückzug nach der
  Saison). Der Eintrag hat Vorrang vor der Platzregel und erscheint hinter dem
  Mannschaftsnamen: Ein Verzicht nimmt die Aufstiegsmarkierung weg, ein
  Absteiger außerhalb der Abstiegsplätze wird als solcher markiert. Klassen:
  `sl-ausgang-auf`, `-ab`, `-verzicht`, `-rueckzug`.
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
| Alle Ligen auf einer Seite | Das Verhalten bis 0.2: alle Staffeln untereinander, Ausgaben zum Aufklappen |
| Ausgaben | Welche Ausgaben je Staffel erscheinen, in dieser Reihenfolge |
| Aufgeklappt | Nur bei „Alle Ligen auf einer Seite“: welche Ausgaben beim Laden geöffnet sind |
| Wertungszahlen | DWZ und Elo (Vorgabe), nur DWZ, nur Elo oder DWZ ersatzweise Elo – gilt für Einzelergebnisse, Meldelisten, Fortschrittstabelle und Spielerstatistik. Eine Elo, die nur mangels DWZ in der Spalte steht, ist kursiv. |
| Föderation anzeigen | Zeigt den Ländercode der Spieler in den Meldelisten (eigene Spalte) und hinter dem Namen in den Einzelergebnissen |

Ausgaben:

* **Liganavigation** — Kurztitel aller Ligen in Baumreihenfolge (bei „Alle
  Ligen auf einer Seite“: Sprungmarken)
* **Tabelle** — mit Feinwertungsspalten und Auf-/Abstiegsmarkierung
* **Kreuztabelle** — bei Hin- und Rückrunde beide Ergebnisse je Zelle
* **Spielplan und Ergebnisse** je Runde, mit Termin und Spielfrei. Der Termin
  einer Runde kommt aus dem Feld „Rundentermine“ der Staffel; fehlt er dort,
  gilt das häufigste Datum ihrer Paarungen (bei Gleichstand das frühere), so
  dass ein einzelner verlegter Kampf den Rundentermin nicht verschiebt.
* **Einzelergebnisse** aller Bretter je Mannschaftskampf, mit FIDE-Titel und
  hinterlegten Partien zum Herunterladen
* **Fortschrittstabelle** — die Ergebnisse jedes Spielers Runde für Runde
* **Spielerstatistik** — Punkte, Prozent, Gegnerschnitt, Erwartung, Leistung
* **Meldelisten** mit Mannschaftsführer und Spiellokal

Die Saison erscheint hinter dem Titel des Wettbewerbs, sofern der Titel sie
nicht schon enthält („2025/26“, „2025-26“ und „2025/2026“ gelten als gleich).

### Eine Staffel je Seite (Vorgabe)

Das Modul zeigt je Aufruf eine Staffel und darin eine Ansicht. Oben stehen die
Liganavigation (Gliederungsknoten nur als Beschriftung, die aktive Staffel
hervorgehoben) und die Navigation der Ansichten. Ohne Angabe in der Adresse
erscheint die erste Staffel.

| Adresse | Ansicht | entsteht aus der Ausgabe |
| --- | --- | --- |
| `/<seite>/<liga>.html` | Startansicht (die erste der Ausgaben) | – |
| `/<seite>/<liga>/ansicht/tabelle.html` | Tabelle | Tabelle |
| `/<seite>/<liga>/ansicht/kreuztabelle.html` | Kreuztabelle | Kreuztabelle |
| `/<seite>/<liga>/ansicht/termine.html` | alle Runden mit Terminen und Spiellokal | Spielplan und Ergebnisse |
| `/<seite>/<liga>/runde/3.html` | eine Runde: Paarungen und Bretter, mit Blättern | Spielplan, Einzelergebnisse |
| `/<seite>/<liga>/ansicht/aufstellung.html` | Meldelisten aller Mannschaften | Meldelisten |
| `/<seite>/<liga>/aufstellung/<mannschaft>.html` | Meldeliste einer Mannschaft | Meldelisten |
| `/<seite>/<liga>/mannschaft/<mannschaft>.html` | Mannschaftsseite: Meldeliste, Einzelbilanzen, alle Kämpfe | Meldelisten, Fortschritt, Spielplan |
| `/<seite>/<liga>/ansicht/fortschritt.html` | Fortschrittstabelle | Fortschrittstabelle |
| `/<seite>/<liga>/ansicht/statistik.html` | Spielerstatistik | Spielerstatistik |

Die Startansicht hat nur die kurze Adresse, damit es keine zwei Adressen für
dieselbe Seite gibt. Unbekannte Ligen, Ansichten, Runden oder Mannschaften und
nicht eingestellte Ausgaben ergeben **404**.

* `<liga>` ist der Alias der Staffel. Er wird beim Speichern aus dem Titel und
  der Saison des Wettbewerbs gebildet (`landesliga-2026-27`) und ist damit über
  alle Saisons eindeutig. Staffeln ohne Alias erscheinen mit ihrer ID.
* `<mannschaft>` ist der Alias der Mannschaft, eindeutig innerhalb der Staffel
  (`sc-rochade-1`). Fehlt er, wird er aus dem Namen gebildet.
* **Querverweise**: Mannschaftsnamen in Tabelle, Kreuztabelle, Spielplan,
  Einzelergebnissen und Bilanzen führen zur Mannschaftsseite, Rundentitel und
  Kreuztabellenzellen zur Runde.
* **Seitentitel**: „Staffel · Ansicht · Wettbewerb“.
* **Brotkrumen**: Steht auf der Seite ein Brotkrumen-Modul, hängt das Bundle
  Staffel und Ansicht an („Start › Ligen › Landesliga › 3. Runde“). Das klappt,
  wenn das Schachligen-Modul in einem Artikel der Seite steht.
* Ohne Auswahl in der Adresse wählt `?wettbewerb=<alias>` den Wettbewerb.

### Alle Ligen auf einer Seite

Mit dem Schalter stehen wie bis 0.2 alle Ligen und Staffeln untereinander, die
Ausgaben zum Auf- und Zuklappen. Der gewählte Wettbewerb steht im Parameter
`?wettbewerb=<alias>`. Überschriften folgen der Tiefe im Baum (unter der
Modulüberschrift `h2` für die oberste Ebene, `h3` darunter usw.). Querverweise
und eigene Adressen gibt es in diesem Modus nicht.

### Templates und Gestaltung

| Template | Inhalt |
| --- | --- |
| `mod_schachligen` | Rahmen, Auswahl, Staffel bzw. alle Staffeln |
| `schachligen_ligennavigation` | Liganavigation (eine Staffel je Seite) |
| `schachligen_ansichtsnavigation` | Navigation der Ansichten mit den Runden |
| `schachligen_tabelle` | Tabelle |
| `schachligen_kreuztabelle` | Kreuztabelle |
| `schachligen_runden` | Spielplan und Ergebnisse |
| `schachligen_einzel` | Einzelergebnisse |
| `schachligen_fortschritt` | Fortschrittstabelle |
| `schachligen_statistik` | Spielerstatistik |
| `schachligen_meldelisten` | Meldelisten |
| `be_schachligen_tabelle` | Tabelle im Backend |
| `be_schachligen_import` | CSV-Import im Backend |

In den Ausgabe-Templates stehen die Querverweise in `$this->mannschaftUrl`
(Mannschafts-ID → Adresse) und `$this->rundeUrl` (Runde → Adresse);
`Schachligen::verweis($text, $url)` schreibt ohne Adresse nur den Text.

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
`pruefstand/zugang-<kennung>.local.md`, das Git ignoriert. In
`pruefstand/import/` liegen eine Meldeliste (Windows-1252, Semikolon) und
Paarungen (UTF-8, Komma) für den CSV-Import; beide enthalten absichtlich
fehlerhafte Zeilen. Die Paarungen setzen die Meldeliste voraus und, für den
Ersatzspieler 201, denselben Eintrag im Feld „Verein“ bei SK Probe 1 und 2
(dort Mannschaftsnummer 2).

## Lizenz

LGPL-3.0-or-later, siehe [LICENSE](LICENSE).

<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_schachligen']['title'] = array('Titel', 'Name des Wettbewerbs, am besten ohne Saison (z. B. „Berliner Mannschaftsmeisterschaft“; die Saison steht im eigenen Feld) bzw. der Liga oder Staffel (z. B. „Klasse 1.2“). Steht die Saison doch im Titel, wird sie nicht noch einmal angehängt.');
$GLOBALS['TL_LANG']['tl_schachligen']['alias'] = array('Alias', 'Kennung für Adressen (z. B. „/spielwiese/bundesliga-2025-26.html“) und Sprungmarken. Bleibt das Feld leer, wird sie aus dem Titel gebildet, bei Ligen und Staffeln samt der Saison des Wettbewerbs.');
$GLOBALS['TL_LANG']['tl_schachligen']['kurztitel'] = array('Kurztitel', 'Optionaler kurzer Name für die Navigation, z. B. „LL“ für Landesliga.');
$GLOBALS['TL_LANG']['tl_schachligen']['saison'] = array('Saison', 'Zum Beispiel „2026/27“. Erscheint hinter dem Titel des Wettbewerbs und in der Wettbewerbsauswahl.');
$GLOBALS['TL_LANG']['tl_schachligen']['bretter'] = array('Bretter', 'Zahl der Bretter je Mannschaftskampf (höchstens 12). Beim Wettbewerb ist es die Vorgabe für neue Ligen.');
$GLOBALS['TL_LANG']['tl_schachligen']['doppelrunde'] = array('Hin- und Rückrunde', 'Der Spielplangenerator hängt eine Rückrunde mit getauschtem Heimrecht an.');
$GLOBALS['TL_LANG']['tl_schachligen']['mpSieg'] = array('Mannschaftspunkte für einen Sieg', 'Üblich sind 2.');
$GLOBALS['TL_LANG']['tl_schachligen']['mpRemis'] = array('Mannschaftspunkte für ein Unentschieden', 'Üblich ist 1.');
$GLOBALS['TL_LANG']['tl_schachligen']['mpNiederlage'] = array('Mannschaftspunkte für eine Niederlage', 'Üblich ist 0.');
$GLOBALS['TL_LANG']['tl_schachligen']['feinwertung'] = array('Feinwertung', 'Kriterien bei Gleichstand nach Mannschaftspunkten. Nur die angehakten zählen, und zwar in der hier eingestellten Reihenfolge (per Ziehen ändern). Wer danach noch gleich steht, teilt sich den Rang.');
$GLOBALS['TL_LANG']['tl_schachligen']['aufsteiger'] = array('Aufsteiger', 'Zahl der Aufstiegsplätze; sie werden in der Tabelle hervorgehoben.');
$GLOBALS['TL_LANG']['tl_schachligen']['absteiger'] = array('Absteiger', 'Zahl der Abstiegsplätze; sie werden in der Tabelle hervorgehoben.');
$GLOBALS['TL_LANG']['tl_schachligen']['rundentermine'] = array('Rundentermine', 'Je Zeile ein Datum im Format TT.MM.JJJJ, Zeile 1 für Runde 1. Wird vom Spielplangenerator übernommen; dahinter darf ein Kommentar stehen.');
$GLOBALS['TL_LANG']['tl_schachligen']['hinweis'] = array('Hinweis', 'Freier Text, der im Frontend über den Ausgaben dieses Knotens erscheint.');
$GLOBALS['TL_LANG']['tl_schachligen']['published'] = array('Veröffentlicht', 'Nur veröffentlichte Wettbewerbe und Ligen erscheinen im Frontend. Eine unveröffentlichte Liga blendet auch alle Ligen unter ihr aus.');

$GLOBALS['TL_LANG']['tl_schachligen']['title_legend'] = 'Bezeichnung';
$GLOBALS['TL_LANG']['tl_schachligen']['modus_legend'] = 'Spielmodus';
$GLOBALS['TL_LANG']['tl_schachligen']['wertung_legend'] = 'Wertung';
$GLOBALS['TL_LANG']['tl_schachligen']['tabelle_legend'] = 'Auf- und Abstieg';
$GLOBALS['TL_LANG']['tl_schachligen']['termine_legend'] = 'Termine';
$GLOBALS['TL_LANG']['tl_schachligen']['hinweis_legend'] = 'Hinweis';
$GLOBALS['TL_LANG']['tl_schachligen']['publish_legend'] = 'Veröffentlichung';

$GLOBALS['TL_LANG']['tl_schachligen']['feinwertungen'] = array
(
	'bp'    => 'Brettpunkte',
	'dvmp'  => 'Direkter Vergleich (Mannschaftspunkte)',
	'dvbp'  => 'Direkter Vergleich (Brettpunkte)',
	'bw'    => 'Berliner Wertung (Brett 1 zählt am meisten)',
	'siege' => 'Anzahl der Mannschaftssiege',
);

$GLOBALS['TL_LANG']['tl_schachligen']['anzahlMannschaften'] = '%d Mannschaften';
$GLOBALS['TL_LANG']['tl_schachligen']['anzahlPaarungen'] = '%d Paarungen';

$GLOBALS['TL_LANG']['tl_schachligen']['new'] = array('Neuer Knoten', 'Wettbewerb oder Liga anlegen');
$GLOBALS['TL_LANG']['tl_schachligen']['edit'] = array('Bearbeiten', 'Datensatz ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen']['mannschaften'] = array('Mannschaften', 'Mannschaften der Liga ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen']['paarungen'] = array('Paarungen', 'Paarungen und Ergebnisse der Liga ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen']['tabelle'] = array('Tabelle', 'Tabelle der Liga ID %s ansehen');
$GLOBALS['TL_LANG']['tl_schachligen']['tabelleHinweis'] = 'Berechnet wie im Frontend, aber mit unveröffentlichten Mannschaften und Paarungen.';
$GLOBALS['TL_LANG']['tl_schachligen']['tabelleStand'] = '%d von %d Paarungen mit Ergebnis.';
$GLOBALS['TL_LANG']['tl_schachligen']['tabelleKeineStaffel'] = 'Eine Tabelle gibt es nur für Ligen und Staffeln mit Mannschaften.';
$GLOBALS['TL_LANG']['tl_schachligen']['copy'] = array('Duplizieren', 'Datensatz ID %s duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen']['copyChilds'] = array('Mit Unterligen duplizieren', 'Datensatz ID %s samt Unterligen, Mannschaften, Spielern und Paarungen duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen']['cut'] = array('Verschieben', 'Datensatz ID %s verschieben');
$GLOBALS['TL_LANG']['tl_schachligen']['delete'] = array('Löschen', 'Datensatz ID %s löschen');
$GLOBALS['TL_LANG']['tl_schachligen']['toggle'] = array('Veröffentlichen', 'Datensatz ID %s veröffentlichen/verstecken');
$GLOBALS['TL_LANG']['tl_schachligen']['show'] = array('Details', 'Details des Datensatzes ID %s anzeigen');
$GLOBALS['TL_LANG']['tl_schachligen']['pasteafter'] = array('Einfügen nach', 'Nach dem Datensatz ID %s einfügen');
$GLOBALS['TL_LANG']['tl_schachligen']['pasteinto'] = array('Einfügen in', 'In den Datensatz ID %s einfügen');

/*
 * CSV-Import (Backend\Import)
 */
$GLOBALS['TL_LANG']['tl_schachligen']['import'] = array
(
	'titel' => array
	(
		'meldeliste' => 'Meldelisten importieren: %s',
		'paarungen'  => 'Paarungen importieren: %s',
	),
	'hilfe' => array
	(
		'meldeliste' => 'Eine Zeile je Spieler, erste Zeile mit den Spaltennamen. Pflicht: <code>Mannschaft</code> (Name oder Losnummer), <code>Rang</code>, <code>Nachname</code>. Weitere Spalten: <code>Titel</code> (FIDE-Titel), <code>Akad. Titel</code>, <code>Vorname</code>, <code>DWZ</code>, <code>Index</code>, <code>Elo</code>, <code>FIDE-ID</code>, <code>ZPS</code>, <code>Land</code>.<br>Ein unbekannter Mannschaftsname legt die Mannschaft an. Ein Spieler mit derselben Rangnummer in derselben Mannschaft wird aktualisiert, sonst angelegt; nur Spalten, die in der Datei stehen, werden geschrieben. Ist kein akademischer Titel angegeben, wird „Dr.“ bzw. „Prof. Dr.“ vom Vornamen abgetrennt.',
		'paarungen'  => 'Eine Zeile je Paarung, erste Zeile mit den Spaltennamen. Pflicht: <code>Runde</code>, <code>Heim</code>, <code>Gast</code> (jeweils Name oder Losnummer). Weitere Spalten: <code>Datum</code> (TT.MM.JJJJ), <code>Uhrzeit</code> und je Brett <code>H1</code>, <code>E1</code>, <code>G1</code> (Rangnummer des Heimspielers, Ergebnis, Rangnummer des Gastspielers), <code>H2</code> … usw.<br>Spieler werden über die Rangnummer in ihrer Mannschaft gesucht, danach in tieferen Mannschaften desselben Vereins (Ersatzspieler). Ergebnisse wie <code>1-0</code>, <code>½-½</code>, <code>0,5:0,5</code>, <code>+-</code>. Eine Paarung mit gleicher Runde, Heim- und Gastmannschaft wird aktualisiert, sonst angelegt. Es gelten dieselben Prüfungen wie in der Paarungsmaske.',
	),
	'datei'          => 'CSV-Datei',
	'dateiHilfe'     => 'Trennzeichen Semikolon, Komma oder Tabulator; UTF-8 oder Windows-1252 (Excel). Ohne Datei zählt der Text darunter.',
	'text'           => 'Oder CSV-Text einfügen',
	'pruefen'        => 'Prüfen',
	'importieren'    => 'Importieren',
	'ergebnisProbe'  => 'Ergebnis der Prüfung (nichts gespeichert)',
	'ergebnisImport' => 'Ergebnis des Imports',
	'zahlenProbe'    => 'Würden angelegt: %d, aktualisiert: %d, übersprungen: %d.',
	'zahlenImport'   => 'Angelegt: %d, aktualisiert: %d, übersprungen: %d.',
	'zeile'          => 'Zeile %d',
	'warnung'        => 'Warnung:',
	'keineStaffel'   => 'Ein Import ist nur in eine Liga oder Staffel möglich.',
	'meldungen'      => array
	(
		'leer'                => 'Die Datei enthält keine Datenzeilen.',
		'spaltenFehlen'       => 'Es fehlen Spalten: %s. Die erste Zeile muss die Spaltennamen enthalten.',
		'spaltenIgnoriert'    => 'Diese Spalten sind unbekannt und werden übergangen: %s.',
		'keineZahl'           => 'In der Spalte „%s“ steht keine Zahl: „%s“.',
		'titelUnbekannt'      => 'Unbekannter FIDE-Titel „%s“ (erlaubt: GM, IM, FM, CM, WGM, WIM, WFM, WCM).',
		'landUngueltig'       => 'Die Föderation „%s“ ist kein dreistelliger Ländercode.',
		'rangFehlt'           => 'Die Rangnummer fehlt.',
		'nachnameFehlt'       => 'Der Nachname fehlt.',
		'mannschaftUnbekannt' => 'Keine eindeutige Mannschaft „%s“ in dieser Staffel.',
		'mannschaftNeu'       => 'Mannschaft „%s“ wird mit Losnummer %d angelegt.',
		'rangDoppelt'         => 'Rangnummer %d der Mannschaft „%s“ stand schon in Zeile %d.',
		'rundeUngueltig'      => 'Ungültige Runde „%s“.',
		'datumUngueltig'      => 'Ungültiges Datum „%s“.',
		'uhrzeitUngueltig'    => 'Ungültige Uhrzeit „%s“.',
		'mannschaftFehlt'     => 'Die Spalte „%s“ ist leer.',
		'brettZuViel'         => 'Brett %d gibt es nicht; die Staffel hat %d Bretter.',
		'ergebnisUnbekannt'   => 'Brett %d: unbekanntes Ergebnis „%s“.',
		'rangUngueltig'       => 'Brett %d: „%s“ ist keine Rangnummer.',
		'spielerUnbekannt'    => 'Brett %d: Rangnummer %d gibt es weder bei „%s“ noch bei den Mannschaften für Ersatzspieler.',
	),
);

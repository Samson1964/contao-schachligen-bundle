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
$GLOBALS['TL_LANG']['tl_schachligen']['copy'] = array('Duplizieren', 'Datensatz ID %s duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen']['copyChilds'] = array('Mit Unterligen duplizieren', 'Datensatz ID %s samt Unterligen, Mannschaften, Spielern und Paarungen duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen']['cut'] = array('Verschieben', 'Datensatz ID %s verschieben');
$GLOBALS['TL_LANG']['tl_schachligen']['delete'] = array('Löschen', 'Datensatz ID %s löschen');
$GLOBALS['TL_LANG']['tl_schachligen']['toggle'] = array('Veröffentlichen', 'Datensatz ID %s veröffentlichen/verstecken');
$GLOBALS['TL_LANG']['tl_schachligen']['show'] = array('Details', 'Details des Datensatzes ID %s anzeigen');
$GLOBALS['TL_LANG']['tl_schachligen']['pasteafter'] = array('Einfügen nach', 'Nach dem Datensatz ID %s einfügen');
$GLOBALS['TL_LANG']['tl_schachligen']['pasteinto'] = array('Einfügen in', 'In den Datensatz ID %s einfügen');

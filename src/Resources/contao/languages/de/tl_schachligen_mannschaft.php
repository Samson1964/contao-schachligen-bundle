<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['title'] = array('Mannschaft', 'Name wie in der Tabelle, z. B. „SF Berlin 1903 4“.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['alias'] = array('Alias', 'Kennung der Mannschaft in den Adressen des Frontend-Moduls, z. B. „/spielwiese/bundesliga-2025-26/mannschaft/sc-viernheim-1.html“. Bleibt das Feld leer, wird sie aus dem Namen gebildet.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['losnummer'] = array('Losnummer', 'Startplatz für den Spielplangenerator (Berger-Tabelle) und Reihenfolge in der Liste.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['verein'] = array('Verein', 'Vereinsname ohne Mannschaftsnummer, überall gleich geschrieben. Darüber werden Ersatzspieler aus tieferen Mannschaften desselben Vereins zugeordnet.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['nummer'] = array('Mannschaftsnummer', '1 für die erste Mannschaft des Vereins, 2 für die zweite usw. Spieler aus Mannschaften mit höherer Nummer dürfen hier aushelfen.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['kapitaen'] = array('Mannschaftsführer', 'Name des Mannschaftsführers.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['kapitaenEmail'] = array('E-Mail', 'E-Mail-Adresse des Mannschaftsführers (wird im Frontend nicht ausgegeben).');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['kapitaenTelefon'] = array('Telefon', 'Telefonnummer des Mannschaftsführers (wird im Frontend nicht ausgegeben).');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['spiellokal'] = array('Spiellokal', 'Anschrift des Spiellokals; erscheint bei der Meldeliste.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['zurueckgezogen'] = array('Zurückgezogen', 'Die Mannschaft hat zurückgezogen: Alle ihre Kämpfe werden gestrichen, sie steht ohne Rang am Tabellenende.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['ausgang'] = array('Ausgang der Saison', 'Überstimmt die Auf- und Abstiegsplätze der Staffel für diese Mannschaft, etwa wenn ein Dritter absteigt oder ein Erster auf den Aufstieg verzichtet. Leer: Es zählt der Tabellenplatz.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['ausgaenge'] = array('auf' => 'Aufsteiger', 'ab' => 'Absteiger', 'verzicht' => 'Verzicht auf Aufstieg', 'rueckzug' => 'Rückzug nach der Saison');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['hinweis'] = array('Hinweis', 'Freier Text zur Mannschaft; erscheint bei der Meldeliste.');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['published'] = array('Veröffentlicht', 'Nur veröffentlichte Mannschaften erscheinen im Frontend.');

$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['title_legend'] = 'Mannschaft';
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['verein_legend'] = 'Verein und Ersatzspieler';
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['kontakt_legend'] = 'Mannschaftsführer und Spiellokal';
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['status_legend'] = 'Status';
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['publish_legend'] = 'Veröffentlichung';

$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['anzahlSpieler'] = '%d Spieler';

$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['new'] = array('Neue Mannschaft', 'Mannschaft anlegen');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['edit'] = array('Bearbeiten', 'Mannschaft ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['spieler'] = array('Meldeliste', 'Spieler der Mannschaft ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['copy'] = array('Duplizieren', 'Mannschaft ID %s duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['cut'] = array('Verschieben', 'Mannschaft ID %s verschieben');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['delete'] = array('Löschen', 'Mannschaft ID %s löschen');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['toggle'] = array('Veröffentlichen', 'Mannschaft ID %s veröffentlichen/verstecken');
$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['show'] = array('Details', 'Details der Mannschaft ID %s anzeigen');

$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['importMeldeliste'] = array('Meldelisten importieren', 'Spieler aller Mannschaften aus einer CSV-Datei übernehmen');

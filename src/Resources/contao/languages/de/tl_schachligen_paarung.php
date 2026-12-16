<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

use Schachbulle\ContaoSchachligenBundle\Dca\Baum;

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['runde'] = array('Runde', 'Nummer der Runde.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['datum'] = array('Datum', 'Spieltag des Kampfes.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['uhrzeit'] = array('Uhrzeit', 'Beginn, z. B. „10:00“.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['heim'] = array('Heimmannschaft', 'Nach einem Wechsel wird die Spielerauswahl der Bretter sofort neu geladen.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['gast'] = array('Gastmannschaft', 'Nach einem Wechsel wird die Spielerauswahl der Bretter sofort neu geladen.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['manuell'] = array('Ergebnis festsetzen', 'Das Mannschaftsergebnis nicht aus den Brettern errechnen, sondern festsetzen (kampflos, Schiedsgerichtsentscheid).');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['manuellHeim'] = array('Brettpunkte Heim', 'Zum Beispiel „8“ oder „4,5“.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['manuellGast'] = array('Brettpunkte Gast', 'Zum Beispiel „0“ oder „3,5“.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['manuellGrund'] = array('Begründung', 'Erscheint im Frontend beim Ergebnis, z. B. „kampflos“ oder „Entscheid des Schiedsgerichts vom 3.12.“.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['bemerkung'] = array('Bemerkung', 'Freier Text, erscheint im Frontend unter dem Kampf.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['pgn'] = array('Partien', 'Die Partien dieser Paarung im PGN-Format, beliebig viele hintereinander. Zugeordnet werden sie über die Kopfzeile „Board“, „Round“ in der Form „Runde.Brett“ oder die Nachnamen in „White“ und „Black“, sonst der Reihe nach. Im Frontend lassen sie sich aus den Einzelergebnissen herunterladen.');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['published'] = array('Veröffentlicht', 'Nur veröffentlichte Paarungen erscheinen im Frontend und zählen für die Tabelle.');

for ($i = 1; $i <= Baum::MAX_BRETTER; ++$i)
{
	$GLOBALS['TL_LANG']['tl_schachligen_paarung']['heimSpieler'.$i] = array('Brett '.$i.': Heim', 'Spieler der Heimmannschaft an Brett '.$i.'.');
	$GLOBALS['TL_LANG']['tl_schachligen_paarung']['ergebnis'.$i] = array('Brett '.$i.': Ergebnis', 'Ergebnis aus Sicht Heim : Gast.');
	$GLOBALS['TL_LANG']['tl_schachligen_paarung']['gastSpieler'.$i] = array('Brett '.$i.': Gast', 'Spieler der Gastmannschaft an Brett '.$i.'.');
}

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['ergebnisse'] = array
(
	'1:0' => '1 : 0',
	'½:½' => '½ : ½',
	'0:1' => '0 : 1',
	'+:-' => '+ : − (kampflos)',
	'-:+' => '− : + (kampflos)',
	'-:-' => '− : − (beide kampflos)',
);

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['paarung_legend'] = 'Paarung';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['bretter_legend'] = 'Bretter';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['wertung_legend'] = 'Festgesetztes Ergebnis';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['bemerkung_legend'] = 'Bemerkung';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['pgn_legend'] = 'Partien (PGN)';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['publish_legend'] = 'Veröffentlichung';

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['keinePunktzahl'] = 'Bitte eine Punktzahl wie 4,5 oder 4½ eingeben.';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanFrage'] = 'Den kompletten Spielplan dieser Staffel nach den Berger-Tabellen anlegen?';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanKeineStaffel'] = 'Der Spielplan lässt sich nur für eine Liga oder Staffel anlegen, nicht für einen Wettbewerb.';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanVorhanden'] = 'Diese Staffel hat bereits Paarungen. Der Spielplangenerator arbeitet nur bei einer leeren Paarungsliste, damit nichts doppelt angelegt oder überschrieben wird.';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanZuWenige'] = 'Für einen Spielplan braucht die Staffel mindestens zwei Mannschaften, die nicht zurückgezogen haben.';
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanFertig'] = 'Spielplan angelegt: %d Paarungen.';

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplan'] = array('Spielplan erzeugen', 'Alle Runden nach den Berger-Tabellen anlegen (nur bei leerer Paarungsliste)');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['new'] = array('Neue Paarung', 'Paarung anlegen');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['edit'] = array('Bearbeiten', 'Paarung ID %s bearbeiten');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['copy'] = array('Duplizieren', 'Paarung ID %s duplizieren');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['delete'] = array('Löschen', 'Paarung ID %s löschen');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['toggle'] = array('Veröffentlichen', 'Paarung ID %s veröffentlichen/verstecken');
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['show'] = array('Details', 'Details der Paarung ID %s anzeigen');

// Prüfungen beim Speichern (Classes\Pruefung): Fehler verhindern das Speichern, Warnungen nicht
$GLOBALS['TL_LANG']['tl_schachligen_paarung']['pruefung'] = array
(
	'gleicheMannschaft'       => 'Heim- und Gastmannschaft sind dieselbe Mannschaft.',
	'mannschaftDoppelt'       => '%s spielt in Runde %d schon in einer anderen Paarung.',
	'begegnungDoppelt'        => 'Diese Begegnung ist in dieser Staffel schon angesetzt (Runde %d).',
	'spielerDoppelt'          => '%s steht schon an Brett %d dieser Paarung.',
	'spielerZweimal'          => '%s spielt in Runde %d schon in der Paarung %s.',
	'spielerZweimalOhneDatum' => '%s spielt in Runde %d auch in der Paarung %s einer anderen Staffel; mindestens einer der Kämpfe hat kein Datum.',
	'brettOhneErgebnis'       => 'Brett %d hat Spieler, aber kein Ergebnis.',
	'ergebnisOhneSpieler'     => 'Brett %d hat das Ergebnis %s, aber ein dafür nötiger Spieler fehlt.',
	'reihenfolge'             => 'Brett %1$d: %2$s steht in der Meldeliste vor %4$s an Brett %3$d.',
	'pgnZuViele'              => '%1$d Partien hinterlegt, aber nur %2$d Bretter – die überzähligen sind keinem Brett zugeordnet.',
);

$GLOBALS['TL_LANG']['tl_schachligen_paarung']['importPaarungen'] = array('Paarungen importieren', 'Paarungen mit Brettern und Ergebnissen aus einer CSV-Datei übernehmen');

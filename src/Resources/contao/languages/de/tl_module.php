<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

$GLOBALS['TL_LANG']['tl_module']['schachligen_legend'] = 'Schachligen';

$GLOBALS['TL_LANG']['tl_module']['schachligen_wettbewerbe'] = array('Wettbewerbe', 'Diese Wettbewerbe darf das Modul zeigen. Ohne Auswahl sind es alle veröffentlichten. Angezeigt wird der erste in der Reihenfolge des Backend-Baums, solange der Besucher nichts anderes wählt.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_auswahl'] = array('Wettbewerbsauswahl anzeigen', 'Über den Ausgaben eine Auswahlliste der Wettbewerbe ausgeben (z. B. für frühere Saisons).');
$GLOBALS['TL_LANG']['tl_module']['schachligen_alleLigen'] = array('Alle Ligen auf einer Seite', 'Alle Ligen und Staffeln untereinander mit aufklappbaren Ausgaben zeigen, wie bis Version 0.2. Ohne diese Einstellung zeigt das Modul je Aufruf eine Staffel und darin eine Ansicht, jeweils unter eigener Adresse – besser für große Wettbewerbe.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_ausgaben'] = array('Ausgaben', 'Welche Ausgaben je Liga bzw. Staffel erscheinen, in der hier eingestellten Reihenfolge. Bei einer Staffel je Aufruf bestimmt die Reihenfolge die Navigation der Ansichten, die erste Übersicht ist die Startansicht; „Spielplan und Ergebnisse“ ergibt die Termine und die Rundenseiten, „Einzelergebnisse“ die Bretter auf den Rundenseiten.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_offen'] = array('Aufgeklappt', 'Nur bei „Alle Ligen auf einer Seite“: Diese Ausgaben sind beim Laden der Seite aufgeklappt, alle anderen zugeklappt.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_wertung'] = array('Wertungszahlen', 'Welche Wertungszahlen Einzelergebnisse, Meldelisten, Fortschrittstabelle und Spielerstatistik zeigen. Gegnerschnitt, Erwartung und Leistung der Spielerstatistik rechnen nur bei „nur Elo“ mit der Elo, sonst mit der DWZ.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_land'] = array('Föderation anzeigen', 'Das FIDE-Kürzel der Spieler (GER, NED …) in Meldelisten und Einzelergebnissen zeigen.');
$GLOBALS['TL_LANG']['tl_module']['schachligen_wertungsliste'] = array
(
	'beide'  => 'DWZ und Elo (zwei Spalten)',
	'dwz'    => 'nur DWZ',
	'elo'    => 'nur Elo',
	'dwzElo' => 'DWZ, ersatzweise Elo (kursiv)',
);
$GLOBALS['TL_LANG']['tl_module']['schachligen_unveroeffentlicht'] = 'unveröffentlicht';

$GLOBALS['TL_LANG']['tl_module']['schachligen_ausgabenliste'] = array
(
	'navigation'   => 'Liganavigation (bei „Alle Ligen auf einer Seite“: Sprungmarken)',
	'tabelle'      => 'Tabelle',
	'kreuztabelle' => 'Kreuztabelle',
	'runden'       => 'Spielplan und Ergebnisse je Runde',
	'einzel'       => 'Einzelergebnisse aller Bretter',
	'fortschritt'  => 'Fortschrittstabelle der Spieler',
	'statistik'    => 'Spielerstatistik (Leistung nach DWZ bzw. Elo)',
	'meldelisten'  => 'Meldelisten der Mannschaften',
);

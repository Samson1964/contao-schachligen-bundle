<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

use Schachbulle\ContaoSchachligenBundle\Backend\Spielplan;
use Schachbulle\ContaoSchachligenBundle\EventListener\Brotkrumen;
use Schachbulle\ContaoSchachligenBundle\Module\Schachligen;

/*
 * Backend-Modul
 *
 * Der Baum tl_schachligen trägt Wettbewerbe (oberste Ebene) und Ligen bzw.
 * Staffeln (beliebig tief darunter). An jeder Liga hängen Mannschaften (mit
 * Meldelisten) und Paarungen. Der Schlüssel "spielplan" ist ein
 * key-Rückruf, aufgerufen über &key=spielplan aus der Paarungsliste.
 */
$GLOBALS['BE_MOD']['content']['schachligen'] = array
(
	'tables'    => array
	(
		'tl_schachligen',
		'tl_schachligen_mannschaft',
		'tl_schachligen_spieler',
		'tl_schachligen_paarung',
	),
	'spielplan' => array(Spielplan::class, 'erzeugen'),
);

/*
 * Frontend-Modul
 *
 * Klassische Module-Klasse; $GLOBALS['FE_MOD'] funktioniert in Contao 4.13
 * und 5.7 gleichermaßen (Module::findClass()).
 */
$GLOBALS['FE_MOD']['schachligen']['schachligen_wettbewerb'] = Schachligen::class;

/*
 * Brotkrumen um Staffel und Ansicht ergänzen (eine Staffel je Aufruf)
 */
$GLOBALS['TL_HOOKS']['generateBreadcrumb'][] = array(Brotkrumen::class, 'ergaenzen');

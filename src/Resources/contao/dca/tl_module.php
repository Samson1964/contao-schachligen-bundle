<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

use Schachbulle\ContaoSchachligenBundle\Classes\Wertung;
use Schachbulle\ContaoSchachligenBundle\Dca\Modul;
use Schachbulle\ContaoSchachligenBundle\Module\Schachligen;

/*
 * Palette des Frontend-Moduls "Schachligen: Wettbewerb"
 *
 * Das Feld "guests" gibt es unter Contao 5 nicht mehr; eine Palette mit einem
 * fehlenden Feld lässt den Data Container abbrechen, deshalb die Weiche.
 */
$GLOBALS['TL_DCA']['tl_module']['palettes']['schachligen_wettbewerb'] =
	'{title_legend},name,headline,type;'
	.'{schachligen_legend},schachligen_wettbewerbe,schachligen_auswahl,schachligen_alleLigen,schachligen_ausgaben,schachligen_offen,schachligen_wertung,schachligen_land;'
	.'{template_legend:hide},customTpl;'
	.'{protected_legend:hide},protected;'
	.'{expert_legend:hide},'.(isset($GLOBALS['TL_DCA']['tl_module']['fields']['guests']) ? 'guests,' : '').'cssID';

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_wettbewerbe'] = array
(
	'exclude'                 => true,
	'inputType'               => 'checkbox',
	'options_callback'        => array(Modul::class, 'wettbewerbe'),
	'eval'                    => array('multiple'=>true, 'tl_class'=>'clr'),
	'sql'                     => "blob NULL"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_auswahl'] = array
(
	'exclude'                 => true,
	'inputType'               => 'checkbox',
	'eval'                    => array('tl_class'=>'clr'),
	'sql'                     => "char(1) NOT NULL default ''"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_alleLigen'] = array
(
	'exclude'                 => true,
	'inputType'               => 'checkbox',
	'eval'                    => array('tl_class'=>'clr'),
	'sql'                     => "char(1) NOT NULL default ''"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_ausgaben'] = array
(
	'exclude'                 => true,
	'default'                 => array('navigation', 'tabelle', 'kreuztabelle', 'runden', 'einzel', 'fortschritt', 'statistik', 'meldelisten'),
	'inputType'               => 'checkboxWizard',
	'options'                 => Schachligen::AUSGABEN,
	'reference'               => &$GLOBALS['TL_LANG']['tl_module']['schachligen_ausgabenliste'],
	'eval'                    => array('multiple'=>true, 'tl_class'=>'w50 clr'),
	'sql'                     => "blob NULL"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_offen'] = array
(
	'exclude'                 => true,
	'default'                 => array('tabelle'),
	'inputType'               => 'checkbox',
	'options'                 => Schachligen::AUSGABEN,
	'reference'               => &$GLOBALS['TL_LANG']['tl_module']['schachligen_ausgabenliste'],
	'eval'                    => array('multiple'=>true, 'tl_class'=>'w50'),
	'sql'                     => "blob NULL"
);

/*
 * Leer bei Modulen aus 0.1.0; Wertung::modus() setzt dann die Vorgabe ein
 */
$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_wertung'] = array
(
	'exclude'                 => true,
	'default'                 => Wertung::VORGABE,
	'inputType'               => 'select',
	'options'                 => Wertung::MODI,
	'reference'               => &$GLOBALS['TL_LANG']['tl_module']['schachligen_wertungsliste'],
	'eval'                    => array('tl_class'=>'w50 clr'),
	'sql'                     => "varchar(8) NOT NULL default ''"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['schachligen_land'] = array
(
	'exclude'                 => true,
	'inputType'               => 'checkbox',
	'eval'                    => array('tl_class'=>'w50 m12'),
	'sql'                     => "char(1) NOT NULL default ''"
);

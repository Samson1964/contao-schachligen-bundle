<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

use Contao\DataContainer;
use Contao\DC_Table;
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;
use Schachbulle\ContaoSchachligenBundle\Dca\Baum;
use Schachbulle\ContaoSchachligenBundle\Dca\Paarung;

/*
 * Datenbereich tl_schachligen_paarung
 *
 * Ein Mannschaftskampf mit seinen Brettern. Jedes Brett besteht aus drei
 * Feldern (Heimspieler, Ergebnis, Gastspieler); angelegt sind so viele, wie
 * eine Staffel höchstens haben kann (Baum::MAX_BRETTER). In der Maske
 * erscheinen nur so viele, wie die Staffel Bretter hat — das stellt
 * Paarung::maskeEinrichten() ein. Feste Felder statt einer Kindtabelle, damit
 * ein Mannschaftskampf in einer einzigen Maske erfasst wird.
 */
$GLOBALS['TL_DCA']['tl_schachligen_paarung'] = array
(
	// Grundeinstellungen
	'config' => array
	(
		'dataContainer'               => DC_Table::class,
		'ptable'                      => 'tl_schachligen',
		'enableVersioning'            => true,
		'onload_callback'             => array
		(
			array(Paarung::class, 'maskeEinrichten'),
		),
		'oncreate_callback'           => array
		(
			array(Paarung::class, 'rundeVorschlagen'),
		),
		'onsubmit_callback'           => array
		(
			array(Paarung::class, 'warnungenZeigen'),
		),
		'sql' => array
		(
			'keys' => array
			(
				'id'        => 'primary',
				'pid,runde' => 'index',
			)
		)
	),

	// Listenansicht
	'list' => array
	(
		'sorting' => array
		(
			'mode'                    => DataContainer::MODE_PARENT,
			'fields'                  => array('runde', 'id'),
			'headerFields'            => array('title', 'bretter', 'doppelrunde'),
			'panelLayout'             => 'filter;limit',
			'disableGrouping'         => true,
		),
		'label' => array
		(
			'fields'                  => array('runde', 'heim', 'gast'),
			'format'                  => '%s %s %s',
			'label_callback'          => array(Paarung::class, 'beschriftung'),
		),
		'global_operations' => array
		(
			// Legt alle Runden nach den Berger-Tabellen an, siehe Backend\Spielplan
			'spielplan' => array
			(
				'href'                => 'key=spielplan',
				'class'               => 'header_new',
				'icon'                => 'bundles/contaoschachligen/images/spielplan.svg',
				'attributes'          => 'onclick="if(!confirm(\''.($GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanFrage'] ?? null).'\'))return false;Backend.getScrollOffset()"',
			),
			// CSV-Import, siehe Backend\Import
			'importPaarungen' => array
			(
				'href'                => 'key=importPaarungen',
				'class'               => 'header_new',
				'icon'                => 'bundles/contaoschachligen/images/import.svg',
				'attributes'          => 'onclick="Backend.getScrollOffset()"',
			),
			'all' => array
			(
				'href'                => 'act=select',
				'class'               => 'header_edit_all',
				'attributes'          => 'onclick="Backend.getScrollOffset()" accesskey="e"',
			),
		),
		'operations' => array
		(
			'edit' => array
			(
				'href'                => 'act=edit',
				'icon'                => 'edit.svg',
				'primary'             => true,
			),
			'copy' => array
			(
				'href'                => 'act=paste&amp;mode=copy',
				'icon'                => 'copy.svg',
				'primary'             => true,
			),
			'delete' => array
			(
				'href'                => 'act=delete',
				'icon'                => 'delete.svg',
				'attributes'          => 'onclick="if(!confirm(\''.($GLOBALS['TL_LANG']['MSC']['deleteConfirm'] ?? null).'\'))return false;Backend.getScrollOffset()"',
				'primary'             => true,
			),
			'toggle' => array
			(
				'href'                => 'act=toggle&amp;field=published',
				'icon'                => 'visible.svg',
				'primary'             => true,
			),
			'show' => array
			(
				'href'                => 'act=show',
				'icon'                => 'show.svg',
				'primary'             => true,
			),
		)
	),

	// Paletten; die Brettfelder setzt Paarung::palette() ein
	'palettes' => array
	(
		'__selector__'                => array('manuell'),
		'default'                     => Paarung::palette(Baum::MAX_BRETTER),
	),

	'subpalettes' => array
	(
		'manuell'                     => 'manuellHeim,manuellGast,manuellGrund',
	),

	// Felder
	'fields' => array
	(
		'id' => array
		(
			'sql'                     => "int(10) unsigned NOT NULL auto_increment"
		),
		'pid' => array
		(
			'foreignKey'              => 'tl_schachligen.title',
			'sql'                     => "int(10) unsigned NOT NULL default '0'",
			'relation'                => array('type'=>'belongsTo', 'load'=>'lazy')
		),
		'tstamp' => array
		(
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'runde' => array
		(
			'exclude'                 => false,
			'filter'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'rgxp'=>'natural', 'minval'=>1, 'maxlength'=>3, 'tl_class'=>'w50'),
			'sql'                     => "smallint(3) unsigned NOT NULL default '1'"
		),
		'datum' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'date', 'datepicker'=>true, 'tl_class'=>'w50 wizard'),
			'sql'                     => "varchar(11) NOT NULL default ''"
		),
		'uhrzeit' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>5, 'tl_class'=>'w50'),
			'sql'                     => "varchar(5) NOT NULL default ''"
		),
		'heim' => array
		(
			'exclude'                 => false,
			'inputType'               => 'select',
			'options_callback'        => array(Paarung::class, 'mannschaften'),
			'eval'                    => array('mandatory'=>true, 'includeBlankOption'=>true, 'chosen'=>true, 'submitOnChange'=>true, 'tl_class'=>'w50 clr'),
			'save_callback'           => array
			(
				array(Paarung::class, 'fehlerPruefen'),
			),
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'gast' => array
		(
			'exclude'                 => false,
			'inputType'               => 'select',
			'options_callback'        => array(Paarung::class, 'mannschaften'),
			'eval'                    => array('mandatory'=>true, 'includeBlankOption'=>true, 'chosen'=>true, 'submitOnChange'=>true, 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Paarung::class, 'fehlerPruefen'),
			),
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'manuell' => array
		(
			'exclude'                 => true,
			'inputType'               => 'checkbox',
			'eval'                    => array('submitOnChange'=>true, 'tl_class'=>'clr'),
			'sql'                     => "char(1) NOT NULL default ''"
		),
		'manuellHeim' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'maxlength'=>6, 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Paarung::class, 'punktzahlPruefen'),
			),
			'sql'                     => "varchar(6) NOT NULL default ''"
		),
		'manuellGast' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'maxlength'=>6, 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Paarung::class, 'punktzahlPruefen'),
			),
			'sql'                     => "varchar(6) NOT NULL default ''"
		),
		'manuellGrund' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>255, 'tl_class'=>'long clr'),
			'sql'                     => "varchar(255) NOT NULL default ''"
		),
		'bemerkung' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('style'=>'height:60px', 'tl_class'=>'clr'),
			'sql'                     => "text NULL"
		),
		// Partien der Paarung als PGN; die Zuordnung zu den Brettern rechnet Classes\Pgn
		'pgn' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('preserveTags'=>true, 'decodeEntities'=>true, 'class'=>'monospace', 'style'=>'height:240px', 'tl_class'=>'clr'),
			'sql'                     => "mediumtext NULL"
		),
		'published' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'default'                 => 1,
			'inputType'               => 'checkbox',
			'toggle'                  => true,
			'sql'                     => "char(1) NOT NULL default ''"
		),
	)
);

/*
 * Brettfelder 1 bis MAX_BRETTER: heimSpielerN, ergebnisN, gastSpielerN.
 * Die Beschriftungen ("Brett 3: Heim") erzeugt die Sprachdatei in derselben Schleife.
 */
for ($i = 1; $i <= Baum::MAX_BRETTER; ++$i)
{
	$GLOBALS['TL_DCA']['tl_schachligen_paarung']['fields']['heimSpieler'.$i] = array
	(
		'exclude'                 => false,
		'inputType'               => 'select',
		'options_callback'        => array(Paarung::class, 'heimSpieler'),
		'eval'                    => array('includeBlankOption'=>true, 'chosen'=>true, 'tl_class'=>'w33 clr sl-brett'),
		'save_callback'           => array
		(
			array(Paarung::class, 'fehlerPruefen'),
		),
		'sql'                     => "int(10) unsigned NOT NULL default '0'"
	);

	$GLOBALS['TL_DCA']['tl_schachligen_paarung']['fields']['ergebnis'.$i] = array
	(
		'exclude'                 => false,
		'inputType'               => 'select',
		'options'                 => array_keys(Auswertung::ERGEBNISSE),
		'reference'               => &$GLOBALS['TL_LANG']['tl_schachligen_paarung']['ergebnisse'],
		'eval'                    => array('includeBlankOption'=>true, 'tl_class'=>'w33 sl-brett'),
		'sql'                     => "varchar(8) NOT NULL default ''"
	);

	$GLOBALS['TL_DCA']['tl_schachligen_paarung']['fields']['gastSpieler'.$i] = array
	(
		'exclude'                 => false,
		'inputType'               => 'select',
		'options_callback'        => array(Paarung::class, 'gastSpieler'),
		'eval'                    => array('includeBlankOption'=>true, 'chosen'=>true, 'tl_class'=>'w33 sl-brett'),
		'save_callback'           => array
		(
			array(Paarung::class, 'fehlerPruefen'),
		),
		'sql'                     => "int(10) unsigned NOT NULL default '0'"
	);
}

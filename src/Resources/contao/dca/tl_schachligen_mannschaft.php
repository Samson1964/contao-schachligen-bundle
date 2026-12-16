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
use Schachbulle\ContaoSchachligenBundle\Dca\Mannschaft;

/*
 * Datenbereich tl_schachligen_mannschaft
 *
 * Die Mannschaften einer Liga bzw. Staffel. Verein und Mannschaftsnummer
 * legen fest, welche Spieler aus anderen Mannschaften desselben Vereins als
 * Ersatz einspringen dürfen (immer nur aus tieferen Mannschaften, also mit
 * höherer Nummer).
 */
$GLOBALS['TL_DCA']['tl_schachligen_mannschaft'] = array
(
	// Grundeinstellungen
	'config' => array
	(
		'dataContainer'               => DC_Table::class,
		'ptable'                      => 'tl_schachligen',
		'ctable'                      => array('tl_schachligen_spieler'),
		'enableVersioning'            => true,
		'oncreate_callback'           => array
		(
			array(Mannschaft::class, 'losnummerVorschlagen'),
		),
		'sql' => array
		(
			'keys' => array
			(
				'id'  => 'primary',
				'pid' => 'index',
			)
		)
	),

	// Listenansicht
	'list' => array
	(
		'sorting' => array
		(
			'mode'                    => DataContainer::MODE_PARENT,
			'fields'                  => array('losnummer'),
			'headerFields'            => array('title', 'bretter', 'aufsteiger', 'absteiger'),
			'panelLayout'             => 'filter;search,limit',
			'disableGrouping'         => true,
		),
		'label' => array
		(
			'fields'                  => array('losnummer', 'title'),
			'format'                  => '%s %s',
			'label_callback'          => array(Mannschaft::class, 'beschriftung'),
		),
		'global_operations' => array
		(
			// CSV-Import der Meldelisten, siehe Backend\Import
			'importMeldeliste' => array
			(
				'href'                => 'key=importMeldeliste',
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
			'spieler' => array
			(
				'href'                => 'table=tl_schachligen_spieler',
				'icon'                => 'bundles/contaoschachligen/images/spieler.svg',
				'primary'             => true,
			),
			'copy' => array
			(
				'href'                => 'act=paste&amp;mode=copy',
				'icon'                => 'copy.svg',
				'primary'             => true,
			),
			'cut' => array
			(
				'href'                => 'act=paste&amp;mode=cut',
				'icon'                => 'cut.svg',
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

	// Paletten
	'palettes' => array
	(
		'default'                     => '{title_legend},title,alias,losnummer;{verein_legend},verein,nummer;{kontakt_legend},kapitaen,kapitaenEmail,kapitaenTelefon,spiellokal;{status_legend:hide},zurueckgezogen,ausgang,hinweis;{publish_legend},published',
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
		'title' => array
		(
			'exclude'                 => false,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'maxlength'=>255, 'tl_class'=>'w50'),
			'sql'                     => "varchar(255) NOT NULL default ''"
		),
		'alias' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'alias', 'doNotCopy'=>true, 'maxlength'=>128, 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Mannschaft::class, 'aliasErzeugen'),
			),
			'sql'                     => "varchar(128) BINARY NOT NULL default ''"
		),
		'losnummer' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>3, 'tl_class'=>'w50'),
			'sql'                     => "smallint(3) unsigned NOT NULL default '0'"
		),
		'verein' => array
		(
			'exclude'                 => true,
			'search'                  => true,
			'filter'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>255, 'tl_class'=>'w50'),
			'sql'                     => "varchar(255) NOT NULL default ''"
		),
		'nummer' => array
		(
			'exclude'                 => true,
			'default'                 => 1,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '1'"
		),
		'kapitaen' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>128, 'tl_class'=>'w50'),
			'sql'                     => "varchar(128) NOT NULL default ''"
		),
		'kapitaenEmail' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'email', 'maxlength'=>255, 'decodeEntities'=>true, 'tl_class'=>'w50'),
			'sql'                     => "varchar(255) NOT NULL default ''"
		),
		'kapitaenTelefon' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'phone', 'maxlength'=>64, 'tl_class'=>'w50'),
			'sql'                     => "varchar(64) NOT NULL default ''"
		),
		'spiellokal' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('style'=>'height:60px', 'tl_class'=>'clr'),
			'sql'                     => "text NULL"
		),
		'zurueckgezogen' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'inputType'               => 'checkbox',
			'eval'                    => array('tl_class'=>'w50'),
			'sql'                     => "char(1) NOT NULL default ''"
		),
		'ausgang' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'inputType'               => 'select',
			'options'                 => array_keys(Auswertung::AUSGAENGE),
			'reference'               => &$GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['ausgaenge'],
			'eval'                    => array('includeBlankOption'=>true, 'tl_class'=>'w50'),
			'sql'                     => "varchar(16) NOT NULL default ''"
		),
		'hinweis' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('style'=>'height:60px', 'tl_class'=>'clr'),
			'sql'                     => "text NULL"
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

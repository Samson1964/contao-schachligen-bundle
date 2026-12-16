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
use Schachbulle\ContaoSchachligenBundle\Dca\Spieler;

/*
 * Datenbereich tl_schachligen_spieler
 *
 * Die Meldeliste einer Mannschaft. Die Rangnummer ist frei wählbar — ob
 * fortlaufend (1, 2, 3 …) oder nach Mannschaft gestaffelt (101, 102 … für die
 * erste, 201 … für die zweite Mannschaft), entscheidet die Ausschreibung.
 */
$GLOBALS['TL_DCA']['tl_schachligen_spieler'] = array
(
	// Grundeinstellungen
	'config' => array
	(
		'dataContainer'               => DC_Table::class,
		'ptable'                      => 'tl_schachligen_mannschaft',
		'enableVersioning'            => true,
		'oncreate_callback'           => array
		(
			array(Spieler::class, 'rangVorschlagen'),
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
			'fields'                  => array('rang'),
			'headerFields'            => array('title', 'verein', 'nummer', 'kapitaen'),
			'panelLayout'             => 'search,limit',
			'disableGrouping'         => true,
		),
		'label' => array
		(
			'fields'                  => array('rang', 'nachname', 'vorname'),
			'format'                  => '%s %s, %s',
			'label_callback'          => array(Spieler::class, 'beschriftung'),
		),
		'global_operations' => array
		(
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
		'default'                     => '{name_legend},rang,titel,akadTitel,land,nachname,vorname;{wertung_legend},dwz,dwzIndex,elo,fideId,zps;{publish_legend},published',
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
			'foreignKey'              => 'tl_schachligen_mannschaft.title',
			'sql'                     => "int(10) unsigned NOT NULL default '0'",
			'relation'                => array('type'=>'belongsTo', 'load'=>'lazy')
		),
		'tstamp' => array
		(
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'rang' => array
		(
			'exclude'                 => false,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'rgxp'=>'natural', 'maxlength'=>4, 'tl_class'=>'w50'),
			'sql'                     => "smallint(4) unsigned NOT NULL default '0'"
		),
		'titel' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'inputType'               => 'select',
			'options'                 => array('GM', 'IM', 'FM', 'CM', 'WGM', 'WIM', 'WFM', 'WCM'),
			'eval'                    => array('includeBlankOption'=>true, 'tl_class'=>'w50'),
			'sql'                     => "varchar(4) NOT NULL default ''"
		),
		'akadTitel' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>32, 'tl_class'=>'w50'),
			'sql'                     => "varchar(32) NOT NULL default ''"
		),
		// FIDE-Föderation, drei Großbuchstaben (GER, NED, UKR …)
		'land' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>3, 'minlength'=>3, 'rgxp'=>'alpha', 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Spieler::class, 'landGross'),
			),
			'sql'                     => "char(3) NOT NULL default ''"
		),
		'nachname' => array
		(
			'exclude'                 => false,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'maxlength'=>128, 'tl_class'=>'w50'),
			'sql'                     => "varchar(128) NOT NULL default ''"
		),
		'vorname' => array
		(
			'exclude'                 => false,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>128, 'tl_class'=>'w50'),
			'sql'                     => "varchar(128) NOT NULL default ''"
		),
		'dwz' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>4, 'tl_class'=>'w50'),
			'sql'                     => "smallint(4) unsigned NOT NULL default '0'"
		),
		'dwzIndex' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>4, 'tl_class'=>'w50'),
			'sql'                     => "smallint(4) unsigned NOT NULL default '0'"
		),
		'elo' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>4, 'tl_class'=>'w50'),
			'sql'                     => "smallint(4) unsigned NOT NULL default '0'"
		),
		'fideId' => array
		(
			'exclude'                 => true,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>12, 'tl_class'=>'w50'),
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'zps' => array
		(
			'exclude'                 => true,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>16, 'tl_class'=>'w50'),
			'sql'                     => "varchar(16) NOT NULL default ''"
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

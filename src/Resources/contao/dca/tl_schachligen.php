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

/*
 * Datenbereich tl_schachligen
 *
 * Ein Baum (wie die Seitenstruktur): Datensätze auf der obersten Ebene sind
 * Wettbewerbe bzw. Saisons, alle tieferen sind Ligen oder Staffeln. Mehrere
 * Staffeln einer Ebene sind Geschwister unter demselben Elternknoten
 * (z. B. "Klasse 1" mit den Staffeln 1.1 bis 1.4). Ob ein Datensatz
 * Wettbewerb oder Liga ist, ergibt sich allein aus seiner Lage im Baum —
 * ein eigenes Typfeld gibt es nicht, damit Verschieben keinen Widerspruch
 * erzeugen kann.
 */
$GLOBALS['TL_DCA']['tl_schachligen'] = array
(
	// Grundeinstellungen
	'config' => array
	(
		'dataContainer'               => DC_Table::class,
		'ctable'                      => array('tl_schachligen_mannschaft', 'tl_schachligen_paarung'),
		'enableVersioning'            => true,
		'markAsCopy'                  => 'title',
		'onload_callback'             => array
		(
			array(Baum::class, 'paletteWaehlen'),
		),
		'oncreate_callback'           => array
		(
			array(Baum::class, 'vomElternknotenErben'),
		),
		'sql' => array
		(
			'keys' => array
			(
				'id'    => 'primary',
				'pid'   => 'index',
				'alias' => 'index',
			)
		)
	),

	// Listenansicht
	'list' => array
	(
		'sorting' => array
		(
			'mode'                    => DataContainer::MODE_TREE,
			'rootPaste'               => true,
			'icon'                    => 'bundles/contaoschachligen/images/schachligen.svg',
			'panelLayout'             => 'filter;search',
		),
		'label' => array
		(
			'fields'                  => array('title'),
			'format'                  => '%s',
			'label_callback'          => array(Baum::class, 'beschriftung'),
		),
		'global_operations' => array
		(
			'toggleNodes' => array
			(
				'href'                => 'ptg=all',
				'class'               => 'header_toggle',
				'showOnSelect'        => true,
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
			'mannschaften' => array
			(
				'href'                => 'table=tl_schachligen_mannschaft',
				'icon'                => 'bundles/contaoschachligen/images/mannschaft.svg',
				'primary'             => true,
				// Wettbewerbe haben keine Mannschaften, nur Ligen
				'button_callback'     => array(Baum::class, 'nurBeiLigen'),
			),
			'paarungen' => array
			(
				'href'                => 'table=tl_schachligen_paarung',
				'icon'                => 'bundles/contaoschachligen/images/paarung.svg',
				'primary'             => true,
				'button_callback'     => array(Baum::class, 'nurBeiLigen'),
			),
			// Tabelle der Staffel, um Eingaben ohne Frontend-Seite zu prüfen
			'tabelle' => array
			(
				'href'                => 'key=tabelle',
				'icon'                => 'bundles/contaoschachligen/images/tabelle.svg',
				'button_callback'     => array(Baum::class, 'nurBeiLigen'),
			),
			'copy' => array
			(
				'href'                => 'act=paste&amp;mode=copy',
				'icon'                => 'copy.svg',
				'attributes'          => 'onclick="Backend.getScrollOffset()"',
				'primary'             => true,
			),
			'copyChilds' => array
			(
				'href'                => 'act=paste&amp;mode=copy&amp;childs=1',
				'icon'                => 'copychilds.svg',
				'attributes'          => 'onclick="Backend.getScrollOffset()"',
				'primary'             => true,
			),
			'cut' => array
			(
				'href'                => 'act=paste&amp;mode=cut',
				'icon'                => 'cut.svg',
				'attributes'          => 'onclick="Backend.getScrollOffset()"',
				'primary'             => true,
			),
			'delete' => array
			(
				'href'                => 'act=delete',
				'icon'                => 'delete.svg',
				// Der DcaLoader lädt die Sprachdateien noch nicht, deshalb der
				// abgesicherte Lesezugriff
				'attributes'          => 'onclick="if(!confirm(\''.($GLOBALS['TL_LANG']['MSC']['deleteConfirm'] ?? null).'\'))return false;Backend.getScrollOffset()"',
				'primary'             => true,
			),
			// Eingebauter Ajax-Umschalter, siehe 'toggle' am Feld published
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

	// Paletten: default gilt für Ligen, "wettbewerb" setzt paletteWaehlen()
	// für Datensätze auf der obersten Ebene ein
	'palettes' => array
	(
		'default'                     => '{title_legend},title,alias,kurztitel;{modus_legend},bretter,doppelrunde;{wertung_legend},mpSieg,mpRemis,mpNiederlage,feinwertung;{tabelle_legend},aufsteiger,absteiger;{termine_legend:hide},rundentermine;{hinweis_legend:hide},hinweis;{publish_legend},published',
		'wettbewerb'                  => '{title_legend},title,alias,saison;{modus_legend},bretter,doppelrunde;{wertung_legend},mpSieg,mpRemis,mpNiederlage,feinwertung;{hinweis_legend:hide},hinweis;{publish_legend},published',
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
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
		),
		'sorting' => array
		(
			'sql'                     => "int(10) unsigned NOT NULL default '0'"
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
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'alias', 'doNotCopy'=>true, 'maxlength'=>128, 'tl_class'=>'w50'),
			'save_callback'           => array
			(
				array(Baum::class, 'aliasErzeugen'),
			),
			'sql'                     => "varchar(128) BINARY NOT NULL default ''"
		),
		'kurztitel' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>64, 'tl_class'=>'w50'),
			'sql'                     => "varchar(64) NOT NULL default ''"
		),
		'saison' => array
		(
			'exclude'                 => true,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>32, 'tl_class'=>'w50'),
			'sql'                     => "varchar(32) NOT NULL default ''"
		),
		'bretter' => array
		(
			'exclude'                 => true,
			'default'                 => 8,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'rgxp'=>'natural', 'minval'=>1, 'maxval'=>Baum::MAX_BRETTER, 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '8'"
		),
		'doppelrunde' => array
		(
			'exclude'                 => true,
			'inputType'               => 'checkbox',
			'eval'                    => array('tl_class'=>'w50 m12'),
			'sql'                     => "char(1) NOT NULL default ''"
		),
		'mpSieg' => array
		(
			'exclude'                 => true,
			'default'                 => 2,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '2'"
		),
		'mpRemis' => array
		(
			'exclude'                 => true,
			'default'                 => 1,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '1'"
		),
		'mpNiederlage' => array
		(
			'exclude'                 => true,
			'default'                 => 0,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '0'"
		),
		'feinwertung' => array
		(
			'exclude'                 => true,
			'default'                 => array('bp', 'dvmp', 'bw'),
			'inputType'               => 'checkboxWizard',
			'options'                 => Auswertung::FEINWERTUNGEN,
			'reference'               => &$GLOBALS['TL_LANG']['tl_schachligen']['feinwertungen'],
			'eval'                    => array('multiple'=>true, 'tl_class'=>'clr'),
			'sql'                     => "blob NULL"
		),
		'aufsteiger' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '0'"
		),
		'absteiger' => array
		(
			'exclude'                 => true,
			'inputType'               => 'text',
			'eval'                    => array('rgxp'=>'natural', 'maxlength'=>2, 'tl_class'=>'w50'),
			'sql'                     => "smallint(2) unsigned NOT NULL default '0'"
		),
		'rundentermine' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('style'=>'height:120px', 'tl_class'=>'clr'),
			'sql'                     => "text NULL"
		),
		'hinweis' => array
		(
			'exclude'                 => true,
			'inputType'               => 'textarea',
			'eval'                    => array('rte'=>'tinyMCE', 'helpwizard'=>false, 'tl_class'=>'clr'),
			'sql'                     => "text NULL"
		),
		'published' => array
		(
			'exclude'                 => true,
			'filter'                  => true,
			'default'                 => 1,
			'inputType'               => 'checkbox',
			// Schaltet den Ajax-Umschalter in der Listenansicht frei
			'toggle'                  => true,
			'eval'                    => array('doNotCopy'=>false),
			'sql'                     => "char(1) NOT NULL default ''"
		),
	)
);

<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Dca;

use Contao\Backend;
use Contao\Database;
use Contao\DataContainer;
use Contao\Image;
use Contao\Input;
use Contao\StringUtil;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;

/**
 * Rückrufe für den Ligenbaum tl_schachligen.
 *
 * Die Klasse erbt bewusst von keiner Contao-Klasse: System::importStatic()
 * erzeugt sie mit "new", und ohne Elternklasse entfällt der in 4.13 nur
 * geschützte Konstruktor von Backend.
 */
class Baum
{
	/**
	 * Höchste Brettzahl einer Staffel; so viele Brettfelder hat tl_schachligen_paarung.
	 */
	public const MAX_BRETTER = 12;

	/**
	 * Felder, die eine neue Liga von ihrem Elternknoten übernimmt.
	 */
	private const ERBFELDER = array('bretter', 'doppelrunde', 'mpSieg', 'mpRemis', 'mpNiederlage', 'feinwertung');

	/**
	 * Stellt beim Bearbeiten eines Wettbewerbs die passende Palette ein.
	 *
	 * Wettbewerbe stehen auf der obersten Ebene (pid 0). Der Rückruf läuft im
	 * Konstruktor von DC_Table, also bevor der aktive Datensatz geladen ist —
	 * deshalb wird die Lage direkt in der Datenbank nachgesehen. Beim
	 * Bearbeiten mehrerer Datensätze bleibt die Liga-Palette stehen.
	 *
	 * @param DataContainer|null $dc Der Data Container; ohne Datensatz-ID passiert nichts
	 */
	public function paletteWaehlen(?DataContainer $dc = null): void
	{
		if (null === $dc || 'edit' !== Input::get('act') || (int) $dc->id <= 0)
		{
			return;
		}

		$knoten = Database::getInstance()
			->prepare('SELECT pid FROM tl_schachligen WHERE id=?')
			->limit(1)
			->execute((int) $dc->id);

		if ($knoten->numRows && 0 === (int) $knoten->pid)
		{
			$GLOBALS['TL_DCA']['tl_schachligen']['palettes']['default'] = $GLOBALS['TL_DCA']['tl_schachligen']['palettes']['wettbewerb'];
		}
	}

	/**
	 * Übernimmt beim Anlegen die Spielregeln des Elternknotens.
	 *
	 * Wer unter "Klasse 1" vier Staffeln anlegt, soll Brettzahl,
	 * Mannschaftspunkte und Feinwertung nicht viermal eintragen müssen. Der
	 * Elternknoten kann ein Wettbewerb oder eine Liga sein; auf der obersten
	 * Ebene (pid 0) gibt es nichts zu erben und die DCA-Vorgaben bleiben.
	 *
	 * @param string             $table    Name der Tabelle, hier immer tl_schachligen
	 * @param int|string         $insertId ID des frisch angelegten Datensatzes
	 * @param array<string,mixed> $set     Die beim Anlegen geschriebenen Werte, mit pid
	 * @param DataContainer|null $dc       Der Data Container, ungenutzt
	 */
	public function vomElternknotenErben(string $table, $insertId, array $set, ?DataContainer $dc = null): void
	{
		$pid = (int) ($set['pid'] ?? 0);

		if ($pid <= 0)
		{
			return;
		}

		$db = Database::getInstance();
		$eltern = $db->prepare('SELECT '.implode(', ', self::ERBFELDER).' FROM tl_schachligen WHERE id=?')
			->limit(1)
			->execute($pid);

		if (!$eltern->numRows)
		{
			return;
		}

		$werte = array();

		foreach (self::ERBFELDER as $feld)
		{
			$werte[$feld] = $eltern->$feld;
		}

		$db->prepare('UPDATE tl_schachligen %s WHERE id=?')
			->set($werte)
			->execute((int) $insertId);
	}

	/**
	 * Beschriftet einen Knoten im Baum.
	 *
	 * Wettbewerbe erscheinen fett mit Saison, Ligen mit Zahl der Mannschaften
	 * und Paarungen — so sieht man schon im Baum, wo noch etwas fehlt. Das
	 * Symbol muss der Rückruf selbst liefern, weil Contao es bei vorhandenem
	 * label_callback nicht mehr ergänzt.
	 *
	 * Die Signatur ist offen gehalten: Contao 4.13 und 5.7 übergeben im Baum
	 * unterschiedlich viele Zusatzargumente.
	 *
	 * @param array<string,mixed> $row   Der Datensatz
	 * @param string              $label Die vorformatierte Beschriftung (Titel)
	 * @param mixed               ...$weitere Weitere Argumente von Contao, ungenutzt
	 *
	 * @return string HTML der Beschriftung
	 */
	public function beschriftung(array $row, string $label, ...$weitere): string
	{
		$unsichtbar = empty($row['published']) ? '_' : '';

		if (0 === (int) $row['pid'])
		{
			$symbol = Image::getHtml('bundles/contaoschachligen/images/schachligen'.$unsichtbar.'.svg', '', 'style="vertical-align:-3px"');
			$saison = '' !== (string) ($row['saison'] ?? '') ? ' <span style="color:#999">['.$row['saison'].']</span>' : '';

			return $symbol.' <strong>'.$label.'</strong>'.$saison;
		}

		$db = Database::getInstance();
		$mannschaften = (int) $db->prepare('SELECT COUNT(*) AS anzahl FROM tl_schachligen_mannschaft WHERE pid=?')->execute((int) $row['id'])->anzahl;
		$paarungen = (int) $db->prepare('SELECT COUNT(*) AS anzahl FROM tl_schachligen_paarung WHERE pid=?')->execute((int) $row['id'])->anzahl;

		$symbol = Image::getHtml('bundles/contaoschachligen/images/liga'.$unsichtbar.'.svg', '', 'style="vertical-align:-3px"');
		$zusatz = array();

		if ($mannschaften > 0)
		{
			$zusatz[] = sprintf($GLOBALS['TL_LANG']['tl_schachligen']['anzahlMannschaften'] ?? '%d Mannschaften', $mannschaften);
		}

		if ($paarungen > 0)
		{
			$zusatz[] = sprintf($GLOBALS['TL_LANG']['tl_schachligen']['anzahlPaarungen'] ?? '%d Paarungen', $paarungen);
		}

		return $symbol.' '.$label.(array() !== $zusatz ? ' <span style="color:#999">('.implode(', ', $zusatz).')</span>' : '');
	}

	/**
	 * Zeigt eine Operation nur bei Ligen, nicht bei Wettbewerben.
	 *
	 * Ein leerer String blendet die Operation in Contao 4.13 und 5.7 aus
	 * (null täte das nur in 4.13). Im sichtbaren Fall muss das Markup selbst
	 * gebaut werden, weil ein button_callback das eingebaute Verhalten ersetzt.
	 *
	 * @param array<string,mixed> $row        Der Datensatz
	 * @param string|null         $href       Ziel der Operation, z. B. table=tl_schachligen_mannschaft
	 * @param string|null         $label      Beschriftung
	 * @param string|null         $title      Titelattribut
	 * @param string|null         $icon       Pfad des Symbols
	 * @param mixed               $attributes Weitere Attribute (in 5.7 ein HtmlAttributes-Objekt)
	 *
	 * @return string HTML des Knopfes oder Leerstring
	 */
	public function nurBeiLigen(array $row, ?string $href = '', ?string $label = '', ?string $title = '', ?string $icon = '', $attributes = ''): string
	{
		if (0 === (int) $row['pid'])
		{
			return '';
		}

		return '<a href="'.Backend::addToUrl($href.'&amp;id='.$row['id']).'" title="'.StringUtil::specialchars((string) $title).'"'.$attributes.'>'.Image::getHtml((string) $icon, (string) $label).'</a> ';
	}

	/**
	 * Erzeugt einen Alias aus dem Titel, wenn keiner eingetragen ist.
	 *
	 * Eigene kleine Umschrift statt Slug-Dienst (siehe Format::slug()). Bei
	 * Ligen und Staffeln wird die Saison des Wettbewerbs angehängt, weil der
	 * Alias in den Adressen des Frontend-Moduls steht („/spielwiese/bundesliga-2025-26.html“)
	 * und es eine „Bundesliga“ in jeder Saison gibt. Steht die Saison schon im
	 * Titel, kommt sie nicht doppelt hinein. Doppelte Aliase werden mit der
	 * Datensatz-ID eindeutig gemacht, damit das Speichern nie scheitert.
	 *
	 * @param mixed         $value Der eingegebene Alias
	 * @param DataContainer $dc    Der Data Container mit der Datensatz-ID
	 *
	 * @return string Der zu speichernde Alias
	 */
	public function aliasErzeugen($value, DataContainer $dc): string
	{
		$value = trim((string) $value);
		$db = Database::getInstance();

		if ('' === $value)
		{
			$titel = Input::post('title');

			if (null === $titel || '' === $titel)
			{
				$titel = (string) $db->prepare('SELECT title FROM tl_schachligen WHERE id=?')->execute((int) $dc->id)->title;
			}

			$titel = StringUtil::decodeEntities((string) $titel);
			$wettbewerb = Datenlader::wettbewerbVon((int) $dc->id);

			// Nur unterhalb eines Wettbewerbs; der Wettbewerb selbst trägt die Saison im eigenen Feld
			if ($wettbewerb > 0 && $wettbewerb !== (int) $dc->id)
			{
				$saison = (string) $db->prepare('SELECT saison FROM tl_schachligen WHERE id=?')->execute($wettbewerb)->saison;
				$titel = Format::wettbewerbstitel($titel, $saison);
			}

			$value = self::slug($titel);
		}

		if ('' === $value)
		{
			$value = 'liga-'.$dc->id;
		}

		$doppelt = $db->prepare('SELECT id FROM tl_schachligen WHERE alias=? AND id!=?')->execute($value, (int) $dc->id);

		if ($doppelt->numRows)
		{
			$value .= '-'.$dc->id;
		}

		return $value;
	}

	/**
	 * Wandelt einen Titel in einen URL-tauglichen Alias.
	 *
	 * Kurzweg zu Format::slug(), wo die Regel steht; die Methode bleibt hier,
	 * weil sie von außen schon genutzt werden kann.
	 *
	 * Umlaute werden ausgeschrieben, alles außer Buchstaben und Ziffern wird
	 * zum Bindestrich. Aus "Klasse 1.1 (Süd)" wird "klasse-1-1-sued".
	 *
	 * @param string $text Beliebiger Text in UTF-8
	 *
	 * @return string Alias aus a-z, 0-9 und Bindestrichen, ggf. leer
	 */
	public static function slug(string $text): string
	{
		return Format::slug($text);
	}
}

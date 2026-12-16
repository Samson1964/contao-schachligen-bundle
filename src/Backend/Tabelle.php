<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Backend;

use Contao\BackendTemplate;
use Contao\Database;
use Contao\Environment;
use Contao\Input;
use Contao\StringUtil;
use Contao\System;
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;

/**
 * Zeigt die Tabelle einer Staffel im Backend.
 *
 * Aufgerufen als key-Rückruf des Backend-Moduls (&key=tabelle) aus dem
 * Ligenbaum; die ID der Staffel steht im Parameter "id". So lassen sich
 * Eingaben prüfen, ohne eine Frontend-Seite anzulegen. Gerechnet wird wie im
 * Frontend, aber einschließlich unveröffentlichter Mannschaften und
 * Paarungen — gerade die will man vor dem Veröffentlichen sehen.
 */
class Tabelle
{
	/**
	 * Liefert das HTML der Tabellenseite.
	 *
	 * Ohne Mannschaften (Wettbewerb oder Gliederungsknoten) erscheint nur ein
	 * Hinweis. Die Seite ändert nichts.
	 *
	 * @return string HTML für den Hauptbereich des Backends
	 */
	public function anzeigen(): string
	{
		System::loadLanguageFile('default');
		System::loadLanguageFile('tl_schachligen');

		$liga = Database::getInstance()->prepare('SELECT * FROM tl_schachligen WHERE id=?')->execute((int) Input::get('id'));
		$vorlage = new BackendTemplate('be_schachligen_tabelle');
		$vorlage->zurueck = StringUtil::specialchars((string) preg_replace('/&(amp;)?(key=tabelle|id=\d+)/', '', Environment::get('request')));
		$vorlage->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$vorlage->sprache = $GLOBALS['TL_LANG']['tl_schachligen'] ?? array();
		$vorlage->zeilen = array();

		if (!$liga->numRows)
		{
			return $vorlage->parse();
		}

		$datensatz = $liga->row();
		$mannschaften = Datenlader::mannschaften((int) $datensatz['id'], false);
		$vorlage->titel = (string) $datensatz['title'];

		if (array() === $mannschaften)
		{
			return $vorlage->parse();
		}

		$einstellungen = Datenlader::einstellungen($datensatz);
		$paarungen = Datenlader::paarungen((int) $datensatz['id'], (int) $einstellungen['bretter'], false);
		$zeilen = (new Auswertung($mannschaften, $paarungen, $einstellungen))->tabelle();
		$mitRang = \count(array_filter($zeilen, static fn (array $z): bool => null !== $z['rang']));

		foreach ($zeilen as $i => $zeile)
		{
			$zeilen[$i]['marke'] = Auswertung::platzMarke($i, $mitRang, (int) $datensatz['aufsteiger'], (int) $datensatz['absteiger'], (string) ($mannschaften[(int) $zeile['id']]['ausgang'] ?? ''), null !== $zeile['rang']);
			$zeilen[$i]['unveroeffentlicht'] = empty($mannschaften[(int) $zeile['id']]['published']);
		}

		$vorlage->zeilen = $zeilen;
		$vorlage->berliner = \in_array('bw', (array) $einstellungen['feinwertung'], true);
		$vorlage->paarungen = \count($paarungen);
		$vorlage->gespielt = \count(array_filter($paarungen, static fn (array $p): bool => array() !== array_filter($p['bretter'], static fn (array $b): bool => '' !== $b['ergebnis']) || null !== $p['manuellHeim']));

		return $vorlage->parse();
	}
}

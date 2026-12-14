<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Backend;

use Contao\Controller;
use Contao\Database;
use Contao\Environment;
use Contao\Input;
use Contao\Message;
use Schachbulle\ContaoSchachligenBundle\Classes\Berger;

/**
 * Legt den kompletten Spielplan einer Staffel nach den Berger-Tabellen an.
 *
 * Aufgerufen als key-Rückruf des Backend-Moduls (&key=spielplan) aus der
 * Paarungsliste einer Staffel; die ID der Staffel steht im Parameter "id".
 */
class Spielplan
{
	/**
	 * Erzeugt alle Paarungen und kehrt zur Paarungsliste zurück.
	 *
	 * Die Mannschaften werden nach Losnummer auf die Berger-Plätze gesetzt,
	 * zurückgezogene ausgenommen. Bei Hin- und Rückrunde (Feld doppelrunde)
	 * folgt die Rückrunde mit getauschtem Heimrecht. Steht im Feld
	 * "Rundentermine" der Staffel je Zeile ein Datum, bekommt Runde n das
	 * Datum aus Zeile n.
	 *
	 * Bestehen bereits Paarungen, passiert nichts — ein zweiter Klick soll
	 * keinen doppelten Spielplan erzeugen und erst recht keine Ergebnisse
	 * überschreiben.
	 *
	 * Seiteneffekte: schreibt in tl_schachligen_paarung, setzt eine
	 * Backend-Meldung und leitet um (Controller::redirect beendet den Aufruf).
	 *
	 * @return string Wird nie erreicht, weil immer umgeleitet wird
	 */
	public function erzeugen(): string
	{
		$liga = (int) Input::get('id');
		$db = Database::getInstance();
		$zurueck = (string) preg_replace('/&(amp;)?key=spielplan/', '', Environment::get('request'));

		$staffel = $db->prepare('SELECT * FROM tl_schachligen WHERE id=? AND pid>0')->execute($liga);

		if (!$staffel->numRows)
		{
			Message::addError($GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanKeineStaffel'] ?? 'Keine Staffel gewählt.');
			Controller::redirect($zurueck);
		}

		$vorhanden = (int) $db->prepare('SELECT COUNT(*) AS anzahl FROM tl_schachligen_paarung WHERE pid=?')->execute($liga)->anzahl;

		if ($vorhanden > 0)
		{
			Message::addError($GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanVorhanden'] ?? 'Es gibt bereits Paarungen.');
			Controller::redirect($zurueck);
		}

		$mannschaften = $db->prepare("SELECT id FROM tl_schachligen_mannschaft WHERE pid=? AND zurueckgezogen='' ORDER BY losnummer, title")
			->execute($liga)
			->fetchEach('id');

		if (\count($mannschaften) < 2)
		{
			Message::addError($GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanZuWenige'] ?? 'Mindestens zwei Mannschaften nötig.');
			Controller::redirect($zurueck);
		}

		$termine = self::termine((string) $staffel->rundentermine);
		$anzahl = 0;

		foreach (Berger::runden(\count($mannschaften), !empty($staffel->doppelrunde)) as $runde => $paare)
		{
			foreach ($paare as list($heimLos, $gastLos))
			{
				$db->prepare('INSERT INTO tl_schachligen_paarung %s')
					->set(array
					(
						'pid'       => $liga,
						'tstamp'    => time(),
						'runde'     => $runde,
						'datum'     => isset($termine[$runde - 1]) ? (string) $termine[$runde - 1] : '',
						'heim'      => (int) $mannschaften[$heimLos - 1],
						'gast'      => (int) $mannschaften[$gastLos - 1],
						'published' => '1',
					))
					->execute();

				++$anzahl;
			}
		}

		Message::addConfirmation(sprintf($GLOBALS['TL_LANG']['tl_schachligen_paarung']['spielplanFertig'] ?? '%d Paarungen angelegt.', $anzahl));
		Controller::redirect($zurueck);

		return '';
	}

	/**
	 * Liest die Rundentermine aus dem Textfeld der Staffel.
	 *
	 * Erwartet je Zeile ein Datum im Format TT.MM.JJJJ (auch mit
	 * einstelligem Tag oder Monat). Leere oder unlesbare Zeilen ergeben einen
	 * leeren Eintrag, damit die Zählung der Runden nicht verrutscht.
	 *
	 * @param string $text Inhalt des Feldes rundentermine
	 *
	 * @return array<int, int|string> Index 0 = Runde 1; Zeitstempel oder Leerstring
	 */
	public static function termine(string $text): array
	{
		$termine = array();

		foreach (preg_split('/\R/', trim($text)) ?: array() as $zeile)
		{
			if (preg_match('/^\s*(\d{1,2})\.(\d{1,2})\.(\d{4})/', $zeile, $treffer))
			{
				$termine[] = (int) mktime(0, 0, 0, (int) $treffer[2], (int) $treffer[1], (int) $treffer[3]);
			}
			else
			{
				$termine[] = '';
			}
		}

		return '' === trim($text) ? array() : $termine;
	}
}

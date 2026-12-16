<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Classes;

use Contao\Database;
use Contao\StringUtil;

/**
 * Liest Wettbewerbe, Ligen, Mannschaften, Spieler und Paarungen aus der
 * Datenbank und bringt sie in die Form, die Auswertung erwartet.
 *
 * Alle Methoden sind statisch und ohne Zustand; die Datenbank kommt über
 * Database::getInstance(), das in Contao 4.13 und 5.7 gleich funktioniert.
 */
class Datenlader
{
	/**
	 * Liefert Wettbewerbe (Knoten der obersten Ebene) in Baumreihenfolge.
	 *
	 * @param array<int, int> $ids                Nur diese IDs; leer heißt alle
	 * @param bool            $nurVeroeffentlicht Unveröffentlichte auslassen
	 *
	 * @return array<int, array<string, mixed>> Liste der Datensätze
	 */
	public static function wettbewerbe(array $ids = array(), bool $nurVeroeffentlicht = true): array
	{
		$bedingung = 'pid=0';

		if (array() !== $ids)
		{
			$bedingung .= ' AND id IN ('.implode(',', array_map('intval', $ids)).')';
		}

		if ($nurVeroeffentlicht)
		{
			$bedingung .= " AND published='1'";
		}

		return Database::getInstance()
			->execute('SELECT * FROM tl_schachligen WHERE '.$bedingung.' ORDER BY sorting')
			->fetchAllAssoc();
	}

	/**
	 * Liefert alle Ligen unterhalb eines Wettbewerbs in Baumreihenfolge.
	 *
	 * Tiefensuche entlang "sorting": erst eine Liga, dann ihre Unterligen,
	 * dann die nächste Liga derselben Ebene — so wie sie im Backend-Baum
	 * stehen. Ist ein Knoten unveröffentlicht, fällt auf Wunsch sein ganzer
	 * Teilbaum weg.
	 *
	 * @param int  $wettbewerb         ID des Wettbewerbs
	 * @param bool $nurVeroeffentlicht Unveröffentlichte Teilbäume auslassen
	 *
	 * @return array<int, array{liga: array<string, mixed>, tiefe: int}> Tiefe 1 = direkt unter dem Wettbewerb
	 */
	public static function baum(int $wettbewerb, bool $nurVeroeffentlicht = true): array
	{
		$alle = Database::getInstance()
			->execute('SELECT * FROM tl_schachligen WHERE pid>0 ORDER BY sorting')
			->fetchAllAssoc();

		$kinder = array();

		foreach ($alle as $zeile)
		{
			$kinder[(int) $zeile['pid']][] = $zeile;
		}

		$ergebnis = array();
		$absteigen = static function (int $pid, int $tiefe) use (&$absteigen, &$ergebnis, $kinder, $nurVeroeffentlicht): void
		{
			foreach ($kinder[$pid] ?? array() as $zeile)
			{
				if ($nurVeroeffentlicht && empty($zeile['published']))
				{
					continue;
				}

				$ergebnis[] = array('liga' => $zeile, 'tiefe' => $tiefe);
				$absteigen((int) $zeile['id'], $tiefe + 1);
			}
		};

		$absteigen($wettbewerb, 1);

		return $ergebnis;
	}

	/**
	 * Sucht den Wettbewerb, unter dem eine Liga hängt.
	 *
	 * @param int $liga ID einer Liga (oder eines Wettbewerbs)
	 *
	 * @return int ID des Wettbewerbs; 0, wenn die Kette abreißt
	 */
	public static function wettbewerbVon(int $liga): int
	{
		$db = Database::getInstance();
		$id = $liga;

		// Begrenzt, damit ein fehlerhafter Kreis in den Daten nicht endlos läuft
		for ($i = 0; $i < 50 && $id > 0; ++$i)
		{
			$knoten = $db->prepare('SELECT id, pid FROM tl_schachligen WHERE id=?')->execute($id);

			if (!$knoten->numRows)
			{
				return 0;
			}

			if (0 === (int) $knoten->pid)
			{
				return (int) $knoten->id;
			}

			$id = (int) $knoten->pid;
		}

		return 0;
	}

	/**
	 * Liefert die IDs aller Ligen eines Wettbewerbs, gleich welcher Tiefe.
	 *
	 * @param int $wettbewerb ID des Wettbewerbs
	 *
	 * @return array<int, int> IDs, auch unveröffentlichter Ligen
	 */
	public static function ligenDesWettbewerbs(int $wettbewerb): array
	{
		if ($wettbewerb <= 0)
		{
			return array();
		}

		return array_map(
			static fn (array $eintrag): int => (int) $eintrag['liga']['id'],
			self::baum($wettbewerb, false)
		);
	}

	/**
	 * Liest die Mannschaften einer Liga.
	 *
	 * @param int  $liga               ID der Liga
	 * @param bool $nurVeroeffentlicht Unveröffentlichte auslassen
	 *
	 * @return array<int, array<string, mixed>> Mannschafts-ID => Datensatz (zurueckgezogen als bool)
	 */
	public static function mannschaften(int $liga, bool $nurVeroeffentlicht = true): array
	{
		$liste = Database::getInstance()
			->prepare('SELECT * FROM tl_schachligen_mannschaft WHERE pid=?'.($nurVeroeffentlicht ? " AND published='1'" : '').' ORDER BY losnummer, title')
			->execute($liga)
			->fetchAllAssoc();

		$ergebnis = array();

		foreach ($liste as $zeile)
		{
			$zeile['zurueckgezogen'] = !empty($zeile['zurueckgezogen']);
			$ergebnis[(int) $zeile['id']] = $zeile;
		}

		return $ergebnis;
	}

	/**
	 * Zählt die veröffentlichten Mannschaften mehrerer Ligen mit einer Abfrage.
	 *
	 * Die Liganavigation braucht nur die Unterscheidung zwischen Staffeln
	 * (mit Mannschaften, verlinkt) und Gliederungsknoten (ohne, nur
	 * Beschriftung); dafür sollen nicht alle Mannschaften geladen werden.
	 *
	 * @param array<int, int> $ligen IDs der Ligen
	 *
	 * @return array<int, int> Liga-ID => Anzahl; Ligen ohne Mannschaften fehlen
	 */
	public static function mannschaftszahlen(array $ligen): array
	{
		$ligen = array_filter(array_map('intval', $ligen));

		if (array() === $ligen)
		{
			return array();
		}

		$zeilen = Database::getInstance()
			->execute("SELECT pid, COUNT(*) AS anzahl FROM tl_schachligen_mannschaft WHERE published='1' AND pid IN (".implode(',', $ligen).') GROUP BY pid')
			->fetchAllAssoc();

		$ergebnis = array();

		foreach ($zeilen as $zeile)
		{
			$ergebnis[(int) $zeile['pid']] = (int) $zeile['anzahl'];
		}

		return $ergebnis;
	}

	/**
	 * Sucht eine Liga oder Staffel über ihren Alias.
	 *
	 * @param string $alias Der Alias aus der Adresse (auto_item)
	 *
	 * @return int ID der Liga; 0, wenn es keine Liga mit diesem Alias gibt.
	 *             Wettbewerbe (Wurzelknoten) werden nicht gefunden, weil die
	 *             Adresse immer eine Staffel bezeichnet. Ligen ohne Alias
	 *             (Datensätze von Hand angelegt) stehen mit ihrer ID in der
	 *             Adresse, siehe Schachligen::ligaAlias().
	 */
	public static function ligaNachAlias(string $alias): int
	{
		if ('' === $alias)
		{
			return 0;
		}

		return (int) Database::getInstance()
			->prepare("SELECT id FROM tl_schachligen WHERE (alias=? OR (alias='' AND id=?)) AND pid>0")
			->limit(1)
			->execute($alias, ctype_digit($alias) ? (int) $alias : 0)
			->id;
	}

	/**
	 * Liest die Spieler mehrerer Ligen auf einmal.
	 *
	 * Gebraucht wird der ganze Wettbewerb, weil Ersatzspieler aus einer
	 * Mannschaft einer anderen Liga stammen können.
	 *
	 * @param array<int, int> $ligen              IDs der Ligen
	 * @param bool            $nurVeroeffentlicht Unveröffentlichte Spieler auslassen
	 *
	 * @return array<int, array<string, mixed>> Spieler-ID => Datensatz
	 */
	public static function spieler(array $ligen, bool $nurVeroeffentlicht = true): array
	{
		if (array() === $ligen)
		{
			return array();
		}

		$liste = Database::getInstance()
			->execute(
				'SELECT s.* FROM tl_schachligen_spieler s JOIN tl_schachligen_mannschaft m ON m.id=s.pid'
				.' WHERE m.pid IN ('.implode(',', array_map('intval', $ligen)).')'
				.($nurVeroeffentlicht ? " AND s.published='1'" : '')
				.' ORDER BY s.rang'
			)
			->fetchAllAssoc();

		$ergebnis = array();

		foreach ($liste as $zeile)
		{
			$ergebnis[(int) $zeile['id']] = $zeile;
		}

		return $ergebnis;
	}

	/**
	 * Liest die Paarungen einer Liga, geordnet nach Runde.
	 *
	 * @param int  $liga               ID der Liga
	 * @param int  $bretter            Zahl der Bretter, die übernommen werden
	 * @param bool $nurVeroeffentlicht Unveröffentlichte Paarungen auslassen
	 *
	 * @return array<int, array<string, mixed>> Paarungen im Aufbau von Auswertung
	 */
	public static function paarungen(int $liga, int $bretter, bool $nurVeroeffentlicht = true): array
	{
		$liste = Database::getInstance()
			->prepare('SELECT * FROM tl_schachligen_paarung WHERE pid=?'.($nurVeroeffentlicht ? " AND published='1'" : '').' ORDER BY runde, id')
			->execute($liga)
			->fetchAllAssoc();

		return array_map(static fn (array $zeile): array => self::paarungAusZeile($zeile, $bretter), $liste);
	}

	/**
	 * Wandelt einen Datensatz aus tl_schachligen_paarung in den Aufbau von Auswertung.
	 *
	 * Die festen Brettfelder (heimSpielerN, ergebnisN, gastSpielerN) werden zu
	 * einer Liste zusammengefasst. Bretter jenseits der Brettzahl bleiben
	 * unbeachtet, auch wenn darin noch alte Werte stehen (etwa nachdem die
	 * Brettzahl der Staffel verkleinert wurde).
	 *
	 * @param array<string, mixed> $zeile   Der Datensatz
	 * @param int                  $bretter Zahl der Bretter
	 *
	 * @return array<string, mixed> Die Paarung
	 */
	public static function paarungAusZeile(array $zeile, int $bretter): array
	{
		$liste = array();

		for ($i = 1; $i <= max(1, $bretter); ++$i)
		{
			$liste[] = array
			(
				'heim'     => (int) ($zeile['heimSpieler'.$i] ?? 0),
				'gast'     => (int) ($zeile['gastSpieler'.$i] ?? 0),
				'ergebnis' => (string) ($zeile['ergebnis'.$i] ?? ''),
			);
		}

		$manuell = !empty($zeile['manuell']) && '' !== (string) ($zeile['manuellHeim'] ?? '') && '' !== (string) ($zeile['manuellGast'] ?? '');

		return array
		(
			'id'           => (int) ($zeile['id'] ?? 0),
			'runde'        => (int) ($zeile['runde'] ?? 0),
			'datum'        => (string) ($zeile['datum'] ?? ''),
			'uhrzeit'      => (string) ($zeile['uhrzeit'] ?? ''),
			'heim'         => (int) ($zeile['heim'] ?? 0),
			'gast'         => (int) ($zeile['gast'] ?? 0),
			'bretter'      => $liste,
			'manuellHeim'  => $manuell ? (float) $zeile['manuellHeim'] : null,
			'manuellGast'  => $manuell ? (float) $zeile['manuellGast'] : null,
			'manuellGrund' => (string) ($zeile['manuellGrund'] ?? ''),
			'bemerkung'    => (string) ($zeile['bemerkung'] ?? ''),
			'pgn'          => (string) ($zeile['pgn'] ?? ''),
		);
	}

	/**
	 * Zieht die Wertungsregeln aus einem Liga-Datensatz.
	 *
	 * @param array<string, mixed> $liga Der Datensatz aus tl_schachligen
	 *
	 * @return array<string, mixed> Einstellungen im Aufbau von Auswertung
	 */
	public static function einstellungen(array $liga): array
	{
		return array
		(
			'bretter'      => max(1, (int) ($liga['bretter'] ?? 8)),
			'mpSieg'       => (int) ($liga['mpSieg'] ?? 2),
			'mpRemis'      => (int) ($liga['mpRemis'] ?? 1),
			'mpNiederlage' => (int) ($liga['mpNiederlage'] ?? 0),
			'feinwertung'  => StringUtil::deserialize($liga['feinwertung'] ?? '', true),
			'rundentermine' => Format::rundentermine((string) ($liga['rundentermine'] ?? '')),
		);
	}
}

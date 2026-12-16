<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Classes;

/**
 * Zerlegt die Partien einer Paarung (PGN) und ordnet sie den Brettern zu.
 *
 * Je Paarung wird der PGN-Text aller Partien in einem Feld gespeichert, so
 * wie ihn Ergebnisdienste und Datenbanken exportieren. Welche Partie zu
 * welchem Brett gehört, wird beim Ausgeben bestimmt. Frei von Contao.
 */
class Pgn
{
	/**
	 * Teilt PGN-Text in einzelne Partien.
	 *
	 * Eine neue Partie beginnt mit der ersten Kopfzeile („[Tag "Wert"]“) nach
	 * einem Zugteil. Text vor der ersten Kopfzeile, der keine Züge enthält,
	 * wird verworfen.
	 *
	 * @param string $text Der PGN-Text, beliebig viele Partien
	 *
	 * @return array<int, string> Die Partien, jede mit Kopf und Zügen, ohne
	 *                            Leerzeilen am Anfang und Ende
	 */
	public static function partien(string $text): array
	{
		$partien = array();
		$aktuell = array();
		$imZugteil = false;

		foreach (preg_split('/\r\n|\r|\n/', $text) as $zeile)
		{
			$kopf = 1 === preg_match('/^\s*\[\w+\s+".*"\s*\]\s*$/u', $zeile);

			if ($kopf && $imZugteil)
			{
				$partien[] = $aktuell;
				$aktuell = array();
				$imZugteil = false;
			}

			if (!$kopf && '' !== trim($zeile))
			{
				$imZugteil = true;
			}

			$aktuell[] = $zeile;
		}

		$partien[] = $aktuell;
		$ergebnis = array();

		foreach ($partien as $zeilen)
		{
			$partie = trim(implode("\n", $zeilen));

			// Nur Partien mit Kopf oder Zügen; Reste ohne beides entfallen
			if ('' !== $partie && (preg_match('/^\s*\[/m', $partie) || preg_match('/\d+\./', $partie)))
			{
				$ergebnis[] = $partie;
			}
		}

		return $ergebnis;
	}

	/**
	 * Liest einen Kopfeintrag einer Partie.
	 *
	 * @param string $partie Eine Partie aus partien()
	 * @param string $tag    Name des Eintrags, etwa "White" oder "Board"
	 *
	 * @return string Der Wert, leer wenn es den Eintrag nicht gibt
	 */
	public static function kopf(string $partie, string $tag): string
	{
		return preg_match('/^\s*\['.preg_quote($tag, '/').'\s+"(.*)"\s*\]\s*$/mu', $partie, $m) ? stripcslashes($m[1]) : '';
	}

	/**
	 * Ordnet die Partien den Brettern zu.
	 *
	 * In dieser Reihenfolge:
	 *
	 * 1. Kopfeintrag „Board“ mit der Brettnummer.
	 * 2. Kopfeintrag „Round“ in der Form „Runde.Brett“ (etwa „3.2“).
	 * 3. Die Nachnamen der Spieler des Bretts kommen in „White“ und „Black“ vor.
	 * 4. Was übrig bleibt, geht in der Reihenfolge der Datei an die noch
	 *    freien Bretter.
	 *
	 * Ein Brett bekommt höchstens eine Partie; überzählige Partien bleiben
	 * ohne Brett (siehe Rückgabe).
	 *
	 * @param array<int, string>                         $partien Ergebnis von partien()
	 * @param int                                        $bretter Brettzahl der Staffel
	 * @param array<int, array{0: string, 1: string}>    $namen   Brettnummer (ab 1) => Nachnamen
	 *                                                            von Heim- und Gastspieler (leer = unbekannt)
	 *
	 * @return array{bretter: array<int, string>, ohneBrett: array<int, string>}
	 *         Brettnummer (ab 1) => Partie, und die Partien ohne Brett
	 */
	public static function zuordnen(array $partien, int $bretter, array $namen = array()): array
	{
		$zugeordnet = array();
		$offen = array();

		foreach ($partien as $partie)
		{
			$brett = (int) self::kopf($partie, 'Board');

			if ($brett <= 0 && preg_match('/^\d+\.(\d+)$/', self::kopf($partie, 'Round'), $m))
			{
				$brett = (int) $m[1];
			}

			if ($brett <= 0)
			{
				$brett = self::brettNachNamen($partie, $namen, $zugeordnet);
			}

			if ($brett >= 1 && $brett <= $bretter && !isset($zugeordnet[$brett]))
			{
				$zugeordnet[$brett] = $partie;
				continue;
			}

			$offen[] = $partie;
		}

		$ohneBrett = array();

		foreach ($offen as $partie)
		{
			$frei = 0;

			for ($i = 1; $i <= $bretter; ++$i)
			{
				if (!isset($zugeordnet[$i]))
				{
					$frei = $i;
					break;
				}
			}

			if ($frei > 0)
			{
				$zugeordnet[$frei] = $partie;
			}
			else
			{
				$ohneBrett[] = $partie;
			}
		}

		ksort($zugeordnet);

		return array('bretter' => $zugeordnet, 'ohneBrett' => $ohneBrett);
	}

	/**
	 * Sucht das Brett, dessen Spieler in den Kopfeinträgen White und Black stehen.
	 *
	 * Beide Nachnamen müssen vorkommen, wenn beide bekannt sind, sonst genügt
	 * der eine bekannte. Groß- und Kleinschreibung zählt nicht.
	 *
	 * @param string                                   $partie     Die Partie
	 * @param array<int, array{0: string, 1: string}>  $namen      Brettnummer => Nachnamen
	 * @param array<int, string>                       $zugeordnet Schon vergebene Bretter
	 *
	 * @return int Die Brettnummer, 0 wenn kein freies Brett passt
	 */
	private static function brettNachNamen(string $partie, array $namen, array $zugeordnet): int
	{
		$spieler = mb_strtolower(self::kopf($partie, 'White').' | '.self::kopf($partie, 'Black'), 'UTF-8');

		foreach ($namen as $brett => $paar)
		{
			$bekannt = array_filter(array_map(static fn ($n): string => mb_strtolower(trim((string) $n), 'UTF-8'), $paar), static fn (string $n): bool => '' !== $n);

			if (isset($zugeordnet[$brett]) || array() === $bekannt)
			{
				continue;
			}

			$alle = true;

			foreach ($bekannt as $name)
			{
				if (false === mb_strpos($spieler, $name, 0, 'UTF-8'))
				{
					$alle = false;
					break;
				}
			}

			if ($alle)
			{
				return (int) $brett;
			}
		}

		return 0;
	}
}

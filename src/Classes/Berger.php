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
 * Erzeugt Rundenturnier-Ansetzungen nach den Berger-Tabellen.
 *
 * Die Klasse ist frei von Contao und deshalb ohne Installation prüfbar.
 */
class Berger
{
	/**
	 * Liefert die Ansetzungen aller Runden für n Teilnehmer.
	 *
	 * Die Paarungen entsprechen zeichengleich den Berger-Tabellen des
	 * FIDE-Handbuchs (C.05, Anhang 1): Bei sechs Teilnehmern lautet Runde 1
	 * 1-6, 2-5, 3-4 und Runde 2 6-4, 5-3, 1-2. Der höchste Teilnehmer bleibt
	 * fest am ersten Brett und wechselt jede Runde die Farbe; die übrigen
	 * rücken je Runde um n/2 Plätze weiter (modulo n-1).
	 *
	 * Bei ungerader Teilnehmerzahl wird ein gedachter Teilnehmer n+1 ergänzt.
	 * Wer gegen ihn gelost ist, hat in dieser Runde spielfrei; diese Paarungen
	 * werden nicht zurückgegeben.
	 *
	 * @param int  $anzahl      Zahl der Teilnehmer (Losnummern 1 bis $anzahl), mindestens 2
	 * @param bool $doppelrunde Hängt eine Rückrunde mit getauschtem Heimrecht an
	 *
	 * @return array<int, array<int, array{0:int, 1:int}>> Runde (ab 1) => Liste von
	 *                                                     Paaren [Heim-Los, Gast-Los];
	 *                                                     leer bei weniger als zwei
	 *                                                     Teilnehmern
	 */
	public static function runden(int $anzahl, bool $doppelrunde = false): array
	{
		if ($anzahl < 2)
		{
			return array();
		}

		// Gerade Zahl herstellen; der Zusatzteilnehmer steht für "spielfrei"
		$n = 0 === $anzahl % 2 ? $anzahl : $anzahl + 1;
		$m = $n - 1;
		$halb = intdiv($n, 2);
		$runden = array();

		for ($r = 1; $r <= $m; ++$r)
		{
			// Teilnehmer am ersten Brett, der gegen den festen Teilnehmer n spielt
			$a = (($r - 1) * $halb) % $m + 1;
			$paare = array();

			// In ungeraden Runden hat der wandernde Teilnehmer Heimrecht
			$paare[] = 1 === $r % 2 ? array($a, $n) : array($n, $a);

			for ($k = 2; $k <= $halb; ++$k)
			{
				$heim = self::kreis($a + ($k - 1), $m);
				$gast = self::kreis($a - ($k - 1), $m);
				$paare[] = array($heim, $gast);
			}

			// Paarungen gegen den gedachten Teilnehmer fallen weg (spielfrei)
			$runden[$r] = array_values(array_filter(
				$paare,
				static fn (array $p): bool => $p[0] <= $anzahl && $p[1] <= $anzahl
			));
		}

		if ($doppelrunde)
		{
			foreach (range(1, $m) as $r)
			{
				$runden[$r + $m] = array_map(
					static fn (array $p): array => array($p[1], $p[0]),
					$runden[$r]
				);
			}
		}

		return $runden;
	}

	/**
	 * Bildet eine Zahl zyklisch auf den Bereich 1 bis $m ab.
	 *
	 * Gebraucht für das Weiterrücken auf dem Kreis der n-1 wandernden
	 * Teilnehmer; negative Werte und Werte über $m werden umgeschlagen.
	 *
	 * @param int $wert Beliebige ganze Zahl
	 * @param int $m    Größe des Kreises, mindestens 1
	 *
	 * @return int Wert zwischen 1 und $m
	 */
	private static function kreis(int $wert, int $m): int
	{
		return (($wert - 1) % $m + $m) % $m + 1;
	}
}

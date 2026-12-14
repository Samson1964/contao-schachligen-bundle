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
 * Formatiert Punktzahlen und Werte für die Ausgabe.
 *
 * Frei von Contao, damit die Templates wie die Tests dieselben Regeln nutzen.
 */
class Format
{
	/**
	 * Schreibt Brettpunkte mit Bruchzeichen, wie im Schach üblich.
	 *
	 * Aus 4.5 wird "4½", aus 0.5 wird "½", aus 3.0 wird "3". Werte, die keine
	 * Vielfachen von ½ sind (nur bei manueller Wertung denkbar), erscheinen mit
	 * Dezimalkomma.
	 *
	 * @param float|null $wert Die Punktzahl; null steht für "nicht gespielt"
	 *
	 * @return string Formatierte Zahl oder Leerstring bei null
	 */
	public static function punkte(?float $wert): string
	{
		if (null === $wert)
		{
			return '';
		}

		$ganz = floor($wert);
		$rest = $wert - $ganz;

		if (abs($rest) < 0.0001)
		{
			return (string) (int) $ganz;
		}

		if (abs($rest - 0.5) < 0.0001)
		{
			return ($ganz > 0 ? (string) (int) $ganz : '').'½';
		}

		return self::dezimal($wert, 2);
	}

	/**
	 * Schreibt eine Zahl mit Dezimalkomma und fester Stellenzahl.
	 *
	 * @param float|null $wert    Die Zahl; null ergibt einen Leerstring
	 * @param int        $stellen Zahl der Nachkommastellen, 0 bis 4
	 *
	 * @return string Zum Beispiel "43,0"
	 */
	public static function dezimal(?float $wert, int $stellen = 1): string
	{
		if (null === $wert)
		{
			return '';
		}

		return number_format($wert, $stellen, ',', '.');
	}

	/**
	 * Formatiert ein Mannschaftsergebnis aus zwei Brettpunktsummen.
	 *
	 * @param array{0:float, 1:float}|null $ergebnis Heim- und Gastpunkte oder null
	 *
	 * @return string Zum Beispiel "4½ : 3½", Leerstring wenn nicht gespielt
	 */
	public static function ergebnis(?array $ergebnis): string
	{
		if (null === $ergebnis)
		{
			return '';
		}

		return self::punkte((float) $ergebnis[0]).' : '.self::punkte((float) $ergebnis[1]);
	}
}

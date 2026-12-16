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
 * Liest CSV-Text mit Kopfzeile ein, wie ihn Tabellenkalkulationen exportieren.
 *
 * Frei von Contao, damit die Importregeln testbar bleiben.
 */
class Csv
{
	/**
	 * Zerlegt CSV-Text in Zeilen mit benannten Spalten.
	 *
	 * Die erste nicht leere Zeile ist die Kopfzeile. Das Trennzeichen
	 * (Semikolon, Komma oder Tabulator) wird an ihr erkannt: Es gilt das,
	 * das dort am häufigsten vorkommt. Excel speichert unter deutschem
	 * Gebietsschema mit Semikolon und in Windows-1252 — Text, der kein
	 * gültiges UTF-8 ist, wird deshalb aus Windows-1252 umgewandelt; ein
	 * Byte-Order-Mark am Anfang wird entfernt.
	 *
	 * Die Spaltennamen werden mit name() vereinheitlicht, sodass „FIDE-ID“,
	 * „Fide Id“ und „fideid“ dieselbe Spalte bezeichnen. Leere Zeilen
	 * entfallen; überzählige Werte ohne Spaltennamen werden verworfen,
	 * fehlende Werte am Zeilenende gelten als leer.
	 *
	 * @param string $text Der Inhalt der Datei
	 *
	 * @return array{spalten: array<int, string>, zeilen: array<int, array{zeile: int, werte: array<string, string>}>}
	 *         Die vereinheitlichten Spaltennamen und die Datenzeilen; zeile ist
	 *         die Zeilennummer in der Datei (1 = Kopfzeile), damit Meldungen
	 *         sich in der Tabellenkalkulation wiederfinden lassen
	 */
	public static function lesen(string $text): array
	{
		if (0 === strncmp($text, "\xEF\xBB\xBF", 3))
		{
			$text = substr($text, 3);
		}

		if (!mb_check_encoding($text, 'UTF-8'))
		{
			$text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
		}

		$text = str_replace(array("\r\n", "\r"), "\n", $text);
		$erste = '';

		foreach (explode("\n", $text) as $zeile)
		{
			if ('' !== trim($zeile))
			{
				$erste = $zeile;
				break;
			}
		}

		$trenner = ';';
		$anzahl = -1;

		foreach (array(';', ',', "\t") as $kandidat)
		{
			if (substr_count($erste, $kandidat) > $anzahl)
			{
				$anzahl = substr_count($erste, $kandidat);
				$trenner = $kandidat;
			}
		}

		// fgetcsv kommt mit Anführungszeichen und Zeilenumbrüchen in Feldern zurecht
		$strom = fopen('php://temp', 'r+');
		fwrite($strom, $text);
		rewind($strom);

		$spalten = null;
		$zeilen = array();
		$nummer = 0;

		while (false !== ($felder = fgetcsv($strom, 0, $trenner, '"', '')))
		{
			++$nummer;

			if (array(null) === $felder || '' === trim(implode('', $felder)))
			{
				continue;
			}

			if (null === $spalten)
			{
				$spalten = array_map(array(self::class, 'name'), $felder);
				continue;
			}

			$werte = array();

			foreach ($spalten as $i => $spalte)
			{
				if ('' !== $spalte)
				{
					$werte[$spalte] = trim((string) ($felder[$i] ?? ''));
				}
			}

			$zeilen[] = array('zeile' => $nummer, 'werte' => $werte);
		}

		fclose($strom);

		return array('spalten' => $spalten ?? array(), 'zeilen' => $zeilen);
	}

	/**
	 * Vereinheitlicht einen Spaltennamen.
	 *
	 * Kleinschreibung, ohne Leerzeichen, Punkte, Binde- und Unterstriche:
	 * „Akad. Titel“ wird zu „akadtitel“, „Brett 1 Heim“ zu „brett1heim“.
	 *
	 * @param string|null $name Der Spaltenkopf aus der Datei
	 *
	 * @return string Der vereinheitlichte Name, leer bei leerem Kopf
	 */
	public static function name(?string $name): string
	{
		return (string) preg_replace('/[\s._\-\/]+/u', '', mb_strtolower(trim((string) $name), 'UTF-8'));
	}
}

<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Dca;

use Contao\Database;
use Contao\DataContainer;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;

/**
 * Rückrufe für die Meldelisten (tl_schachligen_spieler).
 */
class Spieler
{
	/**
	 * Schlägt für einen neuen Spieler die nächste Rangnummer vor.
	 *
	 * Höchste vorhandene Rangnummer der Mannschaft plus eins. Bei einer
	 * leeren Meldeliste beginnt die Zählung bei 1.
	 *
	 * @param string              $table    Name der Tabelle
	 * @param int|string          $insertId ID des neuen Datensatzes
	 * @param array<string,mixed> $set      Die beim Anlegen geschriebenen Werte, mit pid
	 * @param DataContainer|null  $dc       Der Data Container, ungenutzt
	 */
	public function rangVorschlagen(string $table, $insertId, array $set, ?DataContainer $dc = null): void
	{
		$db = Database::getInstance();
		$hoechste = (int) $db->prepare('SELECT MAX(rang) AS rang FROM tl_schachligen_spieler WHERE pid=? AND id!=?')
			->execute((int) ($set['pid'] ?? 0), (int) $insertId)
			->rang;

		$db->prepare('UPDATE tl_schachligen_spieler SET rang=? WHERE id=?')
			->execute($hoechste + 1, (int) $insertId);
	}

	/**
	 * Beschriftet einen Spieler in der Meldeliste.
	 *
	 * @param array<string,mixed> $row   Der Datensatz
	 * @param string              $label Die vorformatierte Beschriftung
	 * @param mixed               ...$weitere Weitere Argumente, ungenutzt
	 *
	 * @return string HTML der Beschriftung, z. B. "3  FM Müller, Dr. Hans GER (DWZ 2105, Elo 2150)"
	 */
	public function beschriftung(array $row, string $label = '', ...$weitere): string
	{
		$name = Format::spielerBackend($row).('' !== (string) ($row['land'] ?? '') ? ' <span style="color:#999">'.$row['land'].'</span>' : '');
		$zahlen = array();

		if ((int) $row['dwz'] > 0)
		{
			$zahlen[] = 'DWZ '.(int) $row['dwz'].((int) $row['dwzIndex'] > 0 ? '-'.(int) $row['dwzIndex'] : '');
		}

		if ((int) $row['elo'] > 0)
		{
			$zahlen[] = 'Elo '.(int) $row['elo'];
		}

		return sprintf(
			'<span style="display:inline-block;min-width:3em;color:#999">%d</span> %s%s',
			(int) $row['rang'],
			$name,
			array() !== $zahlen ? ' <span style="color:#999">('.implode(', ', $zahlen).')</span>' : ''
		);
	}
	/**
	 * Schreibt die Föderation in Großbuchstaben.
	 *
	 * FIDE-Kürzel stehen immer groß („GER“); wer „ger“ tippt, soll nicht
	 * zweierlei Schreibweisen in der Datenbank hinterlassen, nach denen der
	 * Filter der Liste getrennt gruppiert.
	 *
	 * @param mixed         $value Die Eingabe
	 * @param DataContainer $dc    Der Data Container, ungenutzt
	 *
	 * @return string Das Kürzel in Großbuchstaben, leer bleibt leer
	 */
	public function landGross($value, DataContainer $dc): string
	{
		return strtoupper(trim((string) $value));
	}
}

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
	 * @return string HTML der Beschriftung, z. B. "3  FM Müller, Hans (DWZ 2105, Elo 2150)"
	 */
	public function beschriftung(array $row, string $label = '', ...$weitere): string
	{
		$name = trim(($row['titel'] ? $row['titel'].' ' : '').$row['nachname'].('' !== (string) $row['vorname'] ? ', '.$row['vorname'] : ''));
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
}

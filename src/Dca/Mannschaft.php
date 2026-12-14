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
 * Rückrufe für die Mannschaften (tl_schachligen_mannschaft).
 */
class Mannschaft
{
	/**
	 * Schlägt für eine neue Mannschaft die nächste freie Losnummer vor.
	 *
	 * Die Losnummer bestimmt die Reihenfolge im Spielplangenerator und in der
	 * Backend-Liste. Vorgeschlagen wird die bisher höchste Nummer der Staffel
	 * plus eins; ändern lässt sie sich jederzeit.
	 *
	 * @param string              $table    Name der Tabelle
	 * @param int|string          $insertId ID des neuen Datensatzes
	 * @param array<string,mixed> $set      Die beim Anlegen geschriebenen Werte, mit pid
	 * @param DataContainer|null  $dc       Der Data Container, ungenutzt
	 */
	public function losnummerVorschlagen(string $table, $insertId, array $set, ?DataContainer $dc = null): void
	{
		$db = Database::getInstance();
		$hoechste = (int) $db->prepare('SELECT MAX(losnummer) AS los FROM tl_schachligen_mannschaft WHERE pid=? AND id!=?')
			->execute((int) ($set['pid'] ?? 0), (int) $insertId)
			->los;

		$db->prepare('UPDATE tl_schachligen_mannschaft SET losnummer=? WHERE id=?')
			->execute($hoechste + 1, (int) $insertId);
	}

	/**
	 * Beschriftet eine Mannschaft in der Liste ihrer Staffel.
	 *
	 * Zeigt Losnummer, Name, Verein mit Mannschaftsnummer und die Zahl der
	 * gemeldeten Spieler; zurückgezogene Mannschaften werden durchgestrichen.
	 *
	 * Die Signatur deckt beide Fassungen ab: 4.13 ruft im Eltern-Modus mit
	 * drei, 5.7 mit vier Argumenten.
	 *
	 * @param array<string,mixed> $row   Der Datensatz
	 * @param string              $label Die vorformatierte Beschriftung
	 * @param mixed               ...$weitere Weitere Argumente, ungenutzt
	 *
	 * @return string HTML der Beschriftung
	 */
	public function beschriftung(array $row, string $label = '', ...$weitere): string
	{
		$spieler = (int) Database::getInstance()
			->prepare('SELECT COUNT(*) AS anzahl FROM tl_schachligen_spieler WHERE pid=?')
			->execute((int) $row['id'])
			->anzahl;

		$name = '<strong>'.$row['title'].'</strong>';

		if (!empty($row['zurueckgezogen']))
		{
			$name = '<s>'.$name.'</s> <span style="color:#c33">('.($GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['zurueckgezogen'][0] ?? 'zurückgezogen').')</span>';
		}

		$verein = '' !== (string) $row['verein'] ? $row['verein'].' '.(int) $row['nummer'].', ' : '';

		return sprintf(
			'<span style="display:inline-block;min-width:2em;color:#999">%d</span> %s <span style="color:#999">(%s%s)</span>',
			(int) $row['losnummer'],
			$name,
			$verein,
			sprintf($GLOBALS['TL_LANG']['tl_schachligen_mannschaft']['anzahlSpieler'] ?? '%d Spieler', $spieler)
		);
	}
}

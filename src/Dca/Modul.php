<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Dca;

use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;

/**
 * Rückrufe für die Einstellungen des Frontend-Moduls (tl_module).
 */
class Modul
{
	/**
	 * Liefert alle Wettbewerbe zur Auswahl im Modul.
	 *
	 * Unveröffentlichte erscheinen mit Hinweis, damit ein Modul schon vor der
	 * Freigabe eines neuen Wettbewerbs eingerichtet werden kann.
	 *
	 * @return array<int, string> Wettbewerbs-ID => "Titel [Saison]"
	 */
	public function wettbewerbe(): array
	{
		$optionen = array();

		foreach (Datenlader::wettbewerbe(array(), false) as $zeile)
		{
			$optionen[(int) $zeile['id']] = $zeile['title']
				.('' !== (string) $zeile['saison'] ? ' ['.$zeile['saison'].']' : '')
				.(empty($zeile['published']) ? ' ('.($GLOBALS['TL_LANG']['tl_module']['schachligen_unveroeffentlicht'] ?? 'unveröffentlicht').')' : '');
		}

		return $optionen;
	}
}

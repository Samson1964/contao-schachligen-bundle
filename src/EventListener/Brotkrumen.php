<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\EventListener;

use Contao\Database;
use Contao\Input;
use Contao\Module;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Schachbulle\ContaoSchachligenBundle\Classes\Ansicht;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Module\Schachligen;

/**
 * Ergänzt die Brotkrumen um Staffel und Ansicht des Schachligen-Moduls.
 *
 * Aus „Start › Spielwiese“ wird „Start › Spielwiese › Bundesliga › 3. Runde“.
 * Registriert über den Hook generateBreadcrumb in config.php.
 *
 * Das Brotkrumen-Modul steht meist im Kopfbereich und wird deshalb vor dem
 * Schachligen-Modul im Hauptbereich erzeugt. Der Hook kann also nicht auf
 * dessen Ergebnis warten, sondern bestimmt Staffel und Ansicht selbst aus
 * der Adresse — mit denselben Regeln (Classes\Ansicht). Er liest die
 * Parameter, ohne sie als benutzt zu markieren: Fehlt auf der Seite das
 * Modul, soll Contao weiterhin mit 404 antworten.
 */
class Brotkrumen
{
	/**
	 * Hängt Staffel und Ansicht an die Brotkrumen an.
	 *
	 * Wirkt nur, wenn die Adresse eine Staffel nennt und auf der aktuellen
	 * Seite ein Schachligen-Modul (ohne „Alle Ligen auf einer Seite“) in
	 * einem Artikel steht. Das Modul im Seitenlayout statt im Artikel wird
	 * nicht erkannt; dann bleiben die Brotkrumen, wie sie sind.
	 *
	 * @param array<int, array<string, mixed>> $items  Die Einträge des Brotkrumen-Moduls
	 * @param Module                           $module Das Brotkrumen-Modul, ungenutzt
	 *
	 * @return array<int, array<string, mixed>> Die ergänzten oder unveränderten Einträge
	 */
	public function ergaenzen(array $items, Module $module): array
	{
		global $objPage;

		$alias = (string) Input::get('auto_item', false, true);

		if ('' === $alias || array() === $items || !$objPage instanceof PageModel || null === ($modul = $this->modulAufSeite((int) $objPage->id)))
		{
			return $items;
		}

		$ligaId = Datenlader::ligaNachAlias($alias);

		if ($ligaId <= 0)
		{
			return $items;
		}

		// Nur Staffeln aus den Wettbewerben, die das Modul zeigen darf
		$erlaubt = array_map('intval', StringUtil::deserialize($modul['schachligen_wettbewerbe'], true));
		$wettbewerb = Datenlader::wettbewerbVon($ligaId);

		if (array() === array_filter(Datenlader::wettbewerbe($erlaubt), static fn (array $w): bool => (int) $w['id'] === $wettbewerb))
		{
			return $items;
		}

		$liga = Database::getInstance()->prepare('SELECT * FROM tl_schachligen WHERE id=?')->execute($ligaId)->row();
		$mannschaften = Datenlader::mannschaften($ligaId);
		$ausgaben = StringUtil::deserialize($modul['schachligen_ausgaben'], true);
		$verfuegbar = Ansicht::verfuegbar($ausgaben);
		$wunsch = array();

		foreach (array('ansicht', 'runde', 'mannschaft', 'aufstellung') as $schluessel)
		{
			$wert = Input::get($schluessel, false, true);
			$wunsch[$schluessel] = null === $wert ? null : (string) $wert;
		}

		// Runden werden hier nicht geladen: jede Rundennummer gilt als vorhanden,
		// ob es sie gibt, prüft das Modul selbst (und antwortet sonst mit 404)
		$runde = null !== $wunsch['runde'] && ctype_digit($wunsch['runde']) ? array((int) $wunsch['runde']) : array();
		$wahl = Ansicht::aufloesen($wunsch, $verfuegbar, $runde, Ansicht::mannschaftsAliase($mannschaften));

		if (null === $wahl)
		{
			return $items;
		}

		System::loadLanguageFile('default');
		$texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$istStart = $wahl['ansicht'] === Ansicht::start($verfuegbar) && null === $wahl['wert'];

		// Die Seite selbst ist nun nicht mehr das Ende der Kette, sondern ein Verweis
		$letzter = \count($items) - 1;
		$items[$letzter]['isActive'] = false;
		$items[$letzter]['href'] = Schachligen::seitenUrl('');

		$items[] = $this->eintrag((string) $liga['title'], Schachligen::seitenUrl(Ansicht::pfad(Schachligen::ligaAlias($liga))), $istStart, $liga);

		if (!$istStart)
		{
			$items[] = $this->eintrag(Schachligen::ansichtTitel($wahl['ansicht'], $wahl['wert'], $mannschaften, $texte), '', true, $liga);
		}

		return $items;
	}

	/**
	 * Sucht ein Schachligen-Modul in den Artikeln einer Seite.
	 *
	 * @param int $seite ID der Seite
	 *
	 * @return array<string, mixed>|null Datensatz des Moduls; null, wenn keines
	 *                                   eingebunden ist oder es alle Ligen auf
	 *                                   einer Seite zeigt
	 */
	private function modulAufSeite(int $seite): ?array
	{
		// In Contao 4.13 tragen alte Inhaltselemente in Artikeln noch ptable=''
		$ergebnis = Database::getInstance()
			->prepare(
				"SELECT m.* FROM tl_module m"
				." JOIN tl_content c ON c.module=m.id AND c.type='module' AND c.invisible=''"
				." JOIN tl_article a ON a.id=c.pid AND (c.ptable='tl_article' OR c.ptable='')"
				." WHERE a.pid=? AND m.type='schachligen_wettbewerb' AND m.schachligen_alleLigen=''"
			)
			->limit(1)
			->execute($seite);

		return $ergebnis->numRows ? $ergebnis->row() : null;
	}

	/**
	 * Baut einen Eintrag im Format des Brotkrumen-Moduls.
	 *
	 * @param string               $text  Angezeigter Text (aus der Datenbank, bereits kodiert)
	 * @param string               $href  Ziel; beim aktiven Eintrag die eigene Adresse oder leer
	 * @param bool                 $aktiv Letzter Eintrag der Kette
	 * @param array<string, mixed> $liga  Datensatz der Staffel, landet in „data“
	 *
	 * @return array<string, mixed> Ein Eintrag mit isRoot, isActive, href, title, link, data, class
	 */
	private function eintrag(string $text, string $href, bool $aktiv, array $liga): array
	{
		return array
		(
			'isRoot'   => false,
			'isActive' => $aktiv,
			// Für den aktiven Eintrag wie bei Contao die aktuelle Adresse ohne Abfrageteil
			'href'     => '' !== $href ? $href : strtok((string) System::getContainer()->get('request_stack')->getCurrentRequest()->getRequestUri(), '?'),
			'title'    => StringUtil::specialchars(strip_tags($text)),
			'link'     => $text,
			'data'     => $liga,
			'class'    => 'sl-brotkrumen',
		);
	}
}

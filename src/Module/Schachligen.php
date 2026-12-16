<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Module;

use Contao\BackendTemplate;
use Contao\Config;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\Database;
use Contao\Date;
use Contao\FrontendTemplate;
use Contao\Input;
use Contao\Module;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Schachbulle\ContaoSchachligenBundle\Classes\Ansicht;
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;
use Schachbulle\ContaoSchachligenBundle\Classes\Pgn;
use Schachbulle\ContaoSchachligenBundle\Classes\Wertung;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend-Modul "Schachligen: Wettbewerb".
 *
 * Zeigt je Aufruf eine Staffel des gewählten Wettbewerbs und darin eine
 * Ansicht (Tabelle, Kreuztabelle, Termine, eine Runde, Aufstellungen,
 * Mannschaftsseite, Fortschrittstabelle, Spielerstatistik), jeweils unter
 * eigener Adresse (siehe Classes\Ansicht). Wahlweise gibt es wie bis 0.2
 * alle Ligen und Staffeln untereinander auf einer Seite. Jede Ausgabe hat ein
 * eigenes Template (schachligen_<ausgabe>), damit sie sich einzeln
 * anpassen lässt; ebenso die beiden Navigationen.
 */
class Schachligen extends Module
{
	/**
	 * Alle Ausgaben in der Reihenfolge der Voreinstellung.
	 */
	public const AUSGABEN = array('navigation', 'tabelle', 'kreuztabelle', 'runden', 'einzel', 'fortschritt', 'statistik', 'meldelisten');

	/**
	 * Haupttemplate des Moduls.
	 *
	 * @var string
	 */
	protected $strTemplate = 'mod_schachligen';

	/**
	 * Gewählte Wertungsanzeige des Moduls, einer der Werte aus Wertung::MODI.
	 *
	 * Wird in compile() gesetzt und von allen Ausgaben gelesen.
	 *
	 * @var string
	 */
	private string $wertung = Wertung::VORGABE;

	/**
	 * Gibt im Backend einen Platzhalter aus, im Frontend das Modul.
	 *
	 * TL_MODE gibt es unter Contao 5 nicht mehr; der Scope-Matcher ist in
	 * beiden Fassungen öffentlich erreichbar.
	 *
	 * @return string HTML des Moduls bzw. des Platzhalters
	 */
	public function generate()
	{
		$request = System::getContainer()->get('request_stack')->getCurrentRequest();

		if (null !== $request && System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest($request))
		{
			$platzhalter = new BackendTemplate('be_wildcard');
			$platzhalter->wildcard = '### '.mb_strtoupper($GLOBALS['TL_LANG']['FMD']['schachligen_wettbewerb'][0] ?? 'Schachligen', 'UTF-8').' ###';
			$platzhalter->title = $this->headline;
			$platzhalter->id = $this->id;
			$platzhalter->link = $this->name;
			$platzhalter->href = 'contao?do=themes&amp;table=tl_module&amp;act=edit&amp;id='.$this->id;

			return $platzhalter->parse();
		}

		return parent::generate();
	}

	/**
	 * Baut die Ausgabe des gewählten Wettbewerbs.
	 *
	 * Zwei Betriebsarten:
	 *
	 * - Vorgabe: genau eine Staffel je Aufruf, gewählt über die Adresse
	 *   (auto_item = Alias der Staffel), darin eine Ansicht. Oben stehen die
	 *   Liganavigation und die Navigation der Ansichten (Tickets #2 und #3).
	 * - „Alle Ligen auf einer Seite“: das Verhalten von 0.1/0.2, alle Staffeln
	 *   untereinander mit aufklappbaren Ausgaben und Sprungmarken.
	 *
	 * Den Wettbewerb bestimmt in der Vorgabe die Staffel aus der Adresse;
	 * ohne Staffel gilt der GET-Parameter "wettbewerb" (Alias oder ID),
	 * sofern er zu den im Modul erlaubten gehört, sonst der erste erlaubte.
	 * Alle Spieler des Wettbewerbs werden auf einmal geladen, weil
	 * Ersatzspieler aus Mannschaften anderer Staffeln kommen können.
	 *
	 * @throws PageNotFoundException Bei einer Adresse, die keine Staffel oder
	 *                               Ansicht dieses Moduls bezeichnet
	 */
	protected function compile(): void
	{
		System::loadLanguageFile('default');
		$GLOBALS['TL_CSS'][] = 'bundles/contaoschachligen/schachligen.css|static';

		$erlaubt = array_map('intval', StringUtil::deserialize($this->schachligen_wettbewerbe, true));
		$wettbewerbe = Datenlader::wettbewerbe($erlaubt);
		$alleLigen = !empty($this->schachligen_alleLigen);

		$this->Template->leer = array() === $wettbewerbe;
		$this->Template->modus = $alleLigen ? 'alle' : 'einzeln';
		$this->Template->ligen = array();
		$this->Template->wettbewerbe = array();
		$this->Template->auswahl = false;
		$this->Template->navigation = false;
		$this->Template->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();

		if ($this->Template->leer)
		{
			return;
		}

		// Herunterladen von Partien (?pgn=<Paarung> oder ?pgn=<Paarung>-<Brett>) beendet den Aufruf
		if (null !== Input::get('pgn'))
		{
			$this->pgnAusliefern((string) Input::get('pgn'), $wettbewerbe);
		}

		$this->wertung = Wertung::modus((string) $this->schachligen_wertung);
		$ausgaben = array_values(array_intersect(StringUtil::deserialize($this->schachligen_ausgaben, true), self::AUSGABEN));
		$aktuell = null;
		$ligaId = 0;

		// In der Vorgabe legt die Staffel aus der Adresse den Wettbewerb fest.
		// Im Modus „alle Ligen“ wird auto_item bewusst nicht gelesen: Contao
		// antwortet dann auf solche Adressen mit 404, wie es sein soll.
		if (!$alleLigen)
		{
			$ligaAlias = (string) Input::get('auto_item');

			if ('' !== $ligaAlias)
			{
				$ligaId = Datenlader::ligaNachAlias($ligaAlias);
				$aktuell = $ligaId > 0 ? $this->wettbewerbMitId($wettbewerbe, Datenlader::wettbewerbVon($ligaId)) : null;

				if (null === $aktuell)
				{
					throw new PageNotFoundException('Schachligen: unbekannte Liga "'.$ligaAlias.'"');
				}
			}
		}

		$aktuell ??= $this->waehleWettbewerb($wettbewerbe);

		// Die Saison steht nur dann hinter dem Titel, wenn der Titel sie nicht
		// schon enthält (siehe Format::wettbewerbstitel())
		$aktuell['saisonZusatz'] = Format::saisonZusatz((string) $aktuell['title'], (string) $aktuell['saison']);

		$this->Template->aktuell = $aktuell;
		$this->Template->wettbewerbe = array_map(
			static fn (array $w): array => array
			(
				'wert'  => '' !== (string) $w['alias'] ? $w['alias'] : $w['id'],
				'titel' => Format::wettbewerbstitel((string) $w['title'], (string) $w['saison']),
				'aktiv' => (int) $w['id'] === (int) $aktuell['id'],
			),
			$wettbewerbe
		);
		$this->Template->auswahl = !empty($this->schachligen_auswahl) && \count($wettbewerbe) > 1;
		// Die Auswahl schickt an die Seite ohne Staffel, sonst gewänne die Staffel aus der Adresse
		$this->Template->formAction = $alleLigen ? '' : self::seitenUrl('');
		$this->Template->navigation = \in_array('navigation', $ausgaben, true);

		$baum = Datenlader::baum((int) $aktuell['id']);
		$spieler = Datenlader::spieler(array_map(static fn (array $e): int => (int) $e['liga']['id'], $baum));

		if (!$alleLigen)
		{
			$this->einzelansicht($aktuell, $baum, $ligaId, $ausgaben, $spieler);

			return;
		}

		$offen = StringUtil::deserialize($this->schachligen_offen, true);
		$ligen = array();

		foreach ($baum as $eintrag)
		{
			$ligen[] = $this->liga($eintrag['liga'], $eintrag['tiefe'], $ausgaben, $offen, $spieler);
		}

		$this->Template->ligen = $ligen;
	}

	/**
	 * Liefert die Partien einer Paarung oder eines Bretts als PGN-Datei aus.
	 *
	 * Ausgeliefert wird nur, was das Modul auch anzeigen dürfte: eine
	 * veröffentlichte Paarung in einer veröffentlichten Staffel eines der
	 * erlaubten Wettbewerbe. Die Zuordnung zu den Brettern rechnet
	 * Classes\Pgn wie in den Einzelergebnissen.
	 *
	 * @param string                           $wert        „<Paarung-ID>“ oder „<Paarung-ID>-<Brett>“
	 * @param array<int, array<string, mixed>> $wettbewerbe Die im Modul erlaubten Wettbewerbe
	 *
	 * @throws ResponseException     Immer bei Erfolg, mit der Datei als Antwort
	 * @throws PageNotFoundException Wenn es die Partie nicht gibt oder sie nicht gezeigt werden darf
	 */
	private function pgnAusliefern(string $wert, array $wettbewerbe): void
	{
		if (1 !== preg_match('/^([1-9]\d*)(?:-([1-9]\d?))?$/', $wert, $m))
		{
			throw new PageNotFoundException('Schachligen: ungültige PGN-Adresse');
		}

		$db = Database::getInstance();
		$zeile = $db->prepare("SELECT * FROM tl_schachligen_paarung WHERE id=? AND published='1'")->execute((int) $m[1]);

		if (!$zeile->numRows || '' === trim((string) $zeile->pgn))
		{
			throw new PageNotFoundException('Schachligen: keine Partien');
		}

		$staffel = (int) $zeile->pid;
		$wettbewerb = $this->wettbewerbMitId($wettbewerbe, Datenlader::wettbewerbVon($staffel));
		$ligen = null === $wettbewerb ? array() : array_map(static fn (array $e): int => (int) $e['liga']['id'], Datenlader::baum((int) $wettbewerb['id']));

		if (!\in_array($staffel, $ligen, true))
		{
			throw new PageNotFoundException('Schachligen: Staffel nicht freigegeben');
		}

		$partien = Pgn::partien((string) $zeile->pgn);
		$name = 'paarung-'.(int) $m[1];

		if (isset($m[2]))
		{
			$bretter = (int) $db->prepare('SELECT bretter FROM tl_schachligen WHERE id=?')->execute($staffel)->bretter;
			$paarung = Datenlader::paarungAusZeile($zeile->row(), max(1, $bretter));
			$ids = array_filter(array_merge(array_column($paarung['bretter'], 'heim'), array_column($paarung['bretter'], 'gast')));
			$spieler = array();

			if (array() !== $ids)
			{
				foreach ($db->execute('SELECT id, nachname FROM tl_schachligen_spieler WHERE id IN ('.implode(',', array_map('intval', $ids)).')')->fetchAllAssoc() as $person)
				{
					$spieler[(int) $person['id']] = $person;
				}
			}

			$zuordnung = Pgn::zuordnen($partien, \count($paarung['bretter']), self::pgnNamen($paarung['bretter'], $spieler));

			if (!isset($zuordnung['bretter'][(int) $m[2]]))
			{
				throw new PageNotFoundException('Schachligen: keine Partie an diesem Brett');
			}

			$partien = array($zuordnung['bretter'][(int) $m[2]]);
			$name .= '-brett-'.(int) $m[2];
		}

		throw new ResponseException(new Response(implode("\n\n", $partien)."\n", 200, array
		(
			'Content-Type'        => 'application/x-chess-pgn; charset=utf-8',
			'Content-Disposition' => 'attachment; filename="'.$name.'.pgn"',
		)));
	}

	/**
	 * Stellt die Nachnamen der Spieler je Brett für Classes\Pgn::zuordnen() zusammen.
	 *
	 * @param array<int, array<string, mixed>> $bretter Bretter der Paarung (heim, gast = Spieler-ID)
	 * @param array<int, array<string, mixed>> $spieler Spieler-ID => Datensatz mit nachname
	 *
	 * @return array<int, array{0: string, 1: string}> Brettnummer (ab 1) => Nachnamen
	 */
	private static function pgnNamen(array $bretter, array $spieler): array
	{
		$namen = array();

		foreach (array_values($bretter) as $i => $brett)
		{
			$namen[$i + 1] = array
			(
				(string) ($spieler[(int) $brett['heim']]['nachname'] ?? ''),
				(string) ($spieler[(int) $brett['gast']]['nachname'] ?? ''),
			);
		}

		return $namen;
	}

	/**
	 * Sucht einen Wettbewerb in der Liste der erlaubten.
	 *
	 * @param array<int, array<string, mixed>> $wettbewerbe Die im Modul erlaubten Wettbewerbe
	 * @param int                              $id          Gesuchte ID; 0 findet nichts
	 *
	 * @return array<string, mixed>|null Der Datensatz, oder null, wenn das Modul
	 *                                   diesen Wettbewerb nicht zeigen darf
	 */
	private function wettbewerbMitId(array $wettbewerbe, int $id): ?array
	{
		foreach ($wettbewerbe as $wettbewerb)
		{
			if ($id > 0 && (int) $wettbewerb['id'] === $id)
			{
				return $wettbewerb;
			}
		}

		return null;
	}

	/**
	 * Stellt die Ausgabe für genau eine Staffel und eine Ansicht zusammen.
	 *
	 * Ohne Staffel in der Adresse gilt die erste Staffel des Wettbewerbs in
	 * Baumreihenfolge. Die Parameter ansicht, runde, mannschaft und
	 * aufstellung werden immer gelesen, auch wenn sie fehlen — Contao 5
	 * antwortet auf gesetzte, aber ungelesene Parameter mit 404.
	 *
	 * Setzt die Templatevariablen staffel, ueberschrift, blaettern, teile,
	 * ligennavigation und ansichtsnavigation sowie den Seitentitel.
	 *
	 * @param array<string, mixed>             $wettbewerb Datensatz des Wettbewerbs
	 * @param array<int, array<string, mixed>> $baum       Ergebnis von Datenlader::baum()
	 * @param int                              $ligaId     Staffel aus der Adresse; 0 = erste Staffel
	 * @param array<int, string>               $ausgaben   Gewählte Ausgaben in Reihenfolge
	 * @param array<int, array<string, mixed>> $spieler    Alle Spieler des Wettbewerbs
	 *
	 * @throws PageNotFoundException Wenn Staffel oder Ansicht nicht passen
	 */
	private function einzelansicht(array $wettbewerb, array $baum, int $ligaId, array $ausgaben, array $spieler): void
	{
		$wunsch = array();

		foreach (array('ansicht', 'runde', 'mannschaft', 'aufstellung') as $schluessel)
		{
			$wert = Input::get($schluessel);
			$wunsch[$schluessel] = null === $wert ? null : (string) $wert;
		}

		$zahlen = Datenlader::mannschaftszahlen(array_map(static fn (array $e): int => (int) $e['liga']['id'], $baum));
		$staffeln = array_values(array_filter($baum, static fn (array $e): bool => isset($zahlen[(int) $e['liga']['id']])));

		$this->Template->staffel = null;
		$this->Template->ligennavigation = '';
		$this->Template->ansichtsnavigation = '';

		if (array() === $staffeln)
		{
			if ($ligaId > 0 || array() !== array_filter($wunsch))
			{
				throw new PageNotFoundException('Schachligen: Wettbewerb ohne Staffeln');
			}

			return;
		}

		$eintrag = $staffeln[0];

		if ($ligaId > 0)
		{
			$treffer = array_values(array_filter($staffeln, static fn (array $e): bool => (int) $e['liga']['id'] === $ligaId));

			// Gliederungsknoten und unveröffentlichte Staffeln haben keine eigene Seite
			if (array() === $treffer)
			{
				throw new PageNotFoundException('Schachligen: Liga ohne Mannschaften oder unveröffentlicht');
			}

			$eintrag = $treffer[0];
		}

		$liga = $eintrag['liga'];
		$ligaAlias = self::ligaAlias($liga);
		$mannschaften = Datenlader::mannschaften((int) $liga['id']);
		$einstellungen = Datenlader::einstellungen($liga);
		$auswertung = new Auswertung($mannschaften, Datenlader::paarungen((int) $liga['id'], $einstellungen['bretter']), $einstellungen, $spieler);
		$rundenNummern = array_keys($auswertung->runden());
		$aliase = Ansicht::mannschaftsAliase($mannschaften);
		$verfuegbar = Ansicht::verfuegbar($ausgaben);
		$start = Ansicht::start($verfuegbar);
		$wahl = Ansicht::aufloesen($wunsch, $verfuegbar, $rundenNummern, $aliase);

		if (null === $wahl)
		{
			throw new PageNotFoundException('Schachligen: unbekannte Ansicht');
		}

		// Querverweise für die Templates: Mannschaftsnamen auf die
		// Mannschaftsseite, Rundennummern auf die Rundenseite
		$verweise = array('mannschaft' => array(), 'runde' => array(), 'spiellokale' => array());

		foreach ($aliase as $id => $alias)
		{
			$verweise['mannschaft'][$id] = self::seitenUrl(Ansicht::pfad($ligaAlias, 'mannschaft', $alias, $start));
		}

		if (\in_array('runde', $verfuegbar, true))
		{
			foreach ($rundenNummern as $nummer)
			{
				$verweise['runde'][$nummer] = self::seitenUrl(Ansicht::pfad($ligaAlias, 'runde', $nummer, $start));
			}
		}

		$texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$ueberschrift = self::ansichtTitel($wahl['ansicht'], $wahl['wert'], $mannschaften, $texte);

		$this->Template->staffel = array
		(
			'titel'   => (string) $liga['title'],
			'hinweis' => (string) $liga['hinweis'],
			'url'     => self::seitenUrl(Ansicht::pfad($ligaAlias)),
		);
		$this->Template->ansicht = $wahl['ansicht'];
		$this->Template->ueberschrift = $ueberschrift;
		$this->Template->blaettern = $this->blaettern($wahl, $rundenNummern, $ligaAlias, $start, $texte);
		$this->Template->teile = $this->ansichtTeile($wahl, $ausgaben, $liga, $mannschaften, $auswertung, $einstellungen, $spieler, $verweise, $texte);

		if ($this->Template->navigation)
		{
			$this->Template->ligennavigation = $this->ligennavigation($baum, $zahlen, (int) $liga['id']);
		}

		$this->Template->ansichtsnavigation = $this->ansichtsnavigation($verfuegbar, $start, $wahl, $ligaAlias, $rundenNummern, $texte);

		// Seitentitel je Ansicht, z. B. „Bundesliga · 3. Runde · Schachbundesliga 2025/26“;
		// die Startansicht braucht ihren Namen nicht im Titel
		$istStart = $wahl['ansicht'] === $start && null === $wahl['wert'];
		self::seitentitel(implode(' · ', array_filter(array
		(
			(string) $liga['title'],
			$istStart ? '' : $ueberschrift,
			Format::wettbewerbstitel((string) $wettbewerb['title'], (string) $wettbewerb['saison']),
		))));
	}

	/**
	 * Rendert die Teile einer Ansicht.
	 *
	 * Die meisten Ansichten bestehen aus einer Ausgabe. Die Rundenseite
	 * kombiniert Paarungen und Einzelergebnisse (je nachdem, welche davon im
	 * Modul gewählt sind), die Mannschaftsseite Meldeliste,
	 * Einzelbilanzen und alle Kämpfe der Mannschaft.
	 *
	 * @param array{ansicht:string, wert:int|string|null} $wahl          Ergebnis von Ansicht::aufloesen()
	 * @param array<int, string>                          $ausgaben      Gewählte Ausgaben des Moduls
	 * @param array<string, mixed>                        $liga          Datensatz der Staffel
	 * @param array<int, array<string, mixed>>            $mannschaften  Mannschaften der Staffel
	 * @param Auswertung                                  $auswertung    Auswertung der Staffel
	 * @param array<string, mixed>                        $einstellungen Wertungsregeln
	 * @param array<int, array<string, mixed>>            $spieler       Alle Spieler des Wettbewerbs
	 * @param array<string, array<int, string>>           $verweise      Querverweise (mannschaft, runde, spiellokale)
	 * @param array<string, mixed>                        $texte         Sprachtexte
	 *
	 * @return array<int, array{schluessel:string, titel:string, html:string}> Nicht leere Teile in Reihenfolge
	 */
	private function ansichtTeile(array $wahl, array $ausgaben, array $liga, array $mannschaften, Auswertung $auswertung, array $einstellungen, array $spieler, array $verweise, array $texte): array
	{
		$ansicht = $wahl['ansicht'];
		$wert = $wahl['wert'];
		$plan = array();

		switch ($ansicht)
		{
			case 'termine':
				// In der Terminübersicht steht das Spiellokal der Heimmannschaft dabei
				foreach ($mannschaften as $id => $mannschaft)
				{
					$verweise['spiellokale'][$id] = trim((string) strtok((string) $mannschaft['spiellokal'], "\n"));
				}

				$plan[] = array('runden', array());
				break;

			case 'runde':
				foreach (array('runden', 'einzel') as $ausgabe)
				{
					if (\in_array($ausgabe, $ausgaben, true))
					{
						$plan[] = array($ausgabe, array('runde' => (int) $wert));
					}
				}
				break;

			case 'aufstellung':
				$plan[] = array('meldelisten', null === $wert ? array() : array('mannschaft' => (int) $wert));
				break;

			case 'mannschaft':
				$plan[] = array('meldelisten', array('mannschaft' => (int) $wert));
				$plan[] = array('fortschritt', array('mannschaft' => (int) $wert));
				$plan[] = array('runden', array('mannschaft' => (int) $wert));
				break;

			default:
				$plan[] = array($ansicht, array());
		}

		$bilanzen = null;
		$teile = array();

		foreach ($plan as list($ausgabe, $filter))
		{
			if (\in_array($ausgabe, array('fortschritt', 'statistik'), true))
			{
				$bilanzen ??= $auswertung->spielerbilanzen(Wertung::rechenzahl($this->wertung));
			}

			$html = $this->ausgabe($ausgabe, $liga, $mannschaften, $auswertung, $einstellungen, $spieler, $bilanzen, $verweise, $filter);

			if ('' !== $html)
			{
				$teile[] = array
				(
					'schluessel' => $ausgabe,
					'titel'      => (string) ($texte['teile'][$ausgabe] ?? $texte['ausgaben'][$ausgabe] ?? $ausgabe),
					'html'       => $html,
				);
			}
		}

		return $teile;
	}

	/**
	 * Liefert die Verweise zur vorigen und nächsten Runde.
	 *
	 * @param array{ansicht:string, wert:int|string|null} $wahl          Die gezeigte Ansicht
	 * @param array<int, int>                             $rundenNummern Angesetzte Runden
	 * @param string                                      $ligaAlias     Alias der Staffel
	 * @param string|null                                 $start         Startansicht des Moduls
	 * @param array<string, mixed>                        $texte         Sprachtexte
	 *
	 * @return array<int, array{richtung:string, url:string, text:string}> Leer außerhalb der Rundenseiten
	 */
	private function blaettern(array $wahl, array $rundenNummern, string $ligaAlias, ?string $start, array $texte): array
	{
		if ('runde' !== $wahl['ansicht'])
		{
			return array();
		}

		$verweise = array();

		foreach (Ansicht::nachbarn($rundenNummern, (int) $wahl['wert']) as $richtung => $nummer)
		{
			if (null !== $nummer)
			{
				$verweise[] = array
				(
					'richtung' => $richtung,
					'url'      => self::seitenUrl(Ansicht::pfad($ligaAlias, 'runde', $nummer, $start)),
					'text'     => sprintf((string) ($texte['zurueck' === $richtung ? 'vorigeRunde' : 'naechsteRunde'] ?? '%s'), $nummer),
				);
			}
		}

		return $verweise;
	}

	/**
	 * Rendert die Liganavigation: alle Ligen des Wettbewerbs in Baumreihenfolge.
	 *
	 * Staffeln (Ligen mit Mannschaften) werden verlinkt, Gliederungsknoten
	 * erscheinen nur als Beschriftung ihrer Gruppe.
	 *
	 * @param array<int, array<string, mixed>> $baum    Ergebnis von Datenlader::baum()
	 * @param array<int, int>                  $zahlen  Liga-ID => Anzahl Mannschaften
	 * @param int                              $aktiv   ID der gezeigten Staffel
	 *
	 * @return string HTML des Templates schachligen_ligennavigation
	 */
	private function ligennavigation(array $baum, array $zahlen, int $aktiv): string
	{
		$eintraege = array();

		$vorigeTiefe = 0;

		foreach ($baum as $eintrag)
		{
			$liga = $eintrag['liga'];
			$id = (int) $liga['id'];

			$eintraege[] = array
			(
				// Eine Liga der obersten Ebene nach einer Gruppe beginnt eine neue Zeile,
				// sonst sähe sie aus wie ein Teil dieser Gruppe
				'umbruch'   => 1 === (int) $eintrag['tiefe'] && $vorigeTiefe > 1,
				'titel'     => '' !== (string) $liga['kurztitel'] ? (string) $liga['kurztitel'] : (string) $liga['title'],
				'langtitel' => (string) $liga['title'],
				'tiefe'     => (int) $eintrag['tiefe'],
				'url'       => isset($zahlen[$id]) ? self::seitenUrl(Ansicht::pfad(self::ligaAlias($liga))) : '',
				'aktiv'     => $id === $aktiv,
			);

			$vorigeTiefe = (int) $eintrag['tiefe'];
		}

		$vorlage = new FrontendTemplate('schachligen_ligennavigation');
		$vorlage->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$vorlage->eintraege = $eintraege;

		return trim($vorlage->parse());
	}

	/**
	 * Rendert die Navigation der Ansichten einer Staffel.
	 *
	 * Reihenfolge wie die Ausgaben in der Moduleinstellung. Die Runden
	 * erscheinen als eigene Gruppe mit einem Verweis je Runde. Die
	 * Mannschaftsseite fehlt hier; sie wird über die Mannschaftsnamen
	 * erreicht.
	 *
	 * @param array<int, string>                          $verfuegbar    Ergebnis von Ansicht::verfuegbar()
	 * @param string|null                                 $start         Startansicht
	 * @param array{ansicht:string, wert:int|string|null} $wahl          Gezeigte Ansicht
	 * @param string                                      $ligaAlias     Alias der Staffel
	 * @param array<int, int>                             $rundenNummern Angesetzte Runden
	 * @param array<string, mixed>                        $texte         Sprachtexte
	 *
	 * @return string HTML des Templates schachligen_ansichtsnavigation
	 */
	private function ansichtsnavigation(array $verfuegbar, ?string $start, array $wahl, string $ligaAlias, array $rundenNummern, array $texte): string
	{
		$eintraege = array();

		foreach ($verfuegbar as $ansicht)
		{
			if ('mannschaft' === $ansicht)
			{
				continue;
			}

			if ('runde' === $ansicht)
			{
				if (array() === $rundenNummern)
				{
					continue;
				}

				$runden = array();

				foreach ($rundenNummern as $nummer)
				{
					$runden[] = array
					(
						'nummer' => $nummer,
						'url'    => self::seitenUrl(Ansicht::pfad($ligaAlias, 'runde', $nummer, $start)),
						'aktiv'  => 'runde' === $wahl['ansicht'] && $nummer === (int) $wahl['wert'],
					);
				}

				$eintraege[] = array('ansicht' => 'runde', 'titel' => (string) ($texte['ansichten']['runde'] ?? 'Runden'), 'url' => '', 'aktiv' => 'runde' === $wahl['ansicht'], 'runden' => $runden);

				continue;
			}

			$eintraege[] = array
			(
				'ansicht' => $ansicht,
				'titel'   => (string) ($texte['ansichten'][$ansicht] ?? $ansicht),
				'url'     => self::seitenUrl(Ansicht::pfad($ligaAlias, $ansicht, null, $start)),
				// Auch die Aufstellung einer einzelnen Mannschaft gehört zu „Aufstellungen“
				'aktiv'   => $ansicht === $wahl['ansicht'],
				'runden'  => array(),
			);
		}

		$vorlage = new FrontendTemplate('schachligen_ansichtsnavigation');
		$vorlage->texte = $texte;
		$vorlage->eintraege = $eintraege;
		// Auf der Aufstellung einer einzelnen Mannschaft bleibt „Aufstellungen“ ein Link zurück zur Übersicht
		$vorlage->unterseite = null !== $wahl['wert'] && 'runde' !== $wahl['ansicht'];

		return trim($vorlage->parse());
	}

	/**
	 * Liefert die Überschrift einer Ansicht.
	 *
	 * Öffentlich und statisch, weil auch die Brotkrumen sie brauchen.
	 *
	 * @param string                           $ansicht      Name der Ansicht
	 * @param int|string|null                  $wert         Rundennummer bzw. Mannschafts-ID
	 * @param array<int, array<string, mixed>> $mannschaften Mannschaften der Staffel (für Namen)
	 * @param array<string, mixed>             $texte        Sprachtexte $GLOBALS['TL_LANG']['MSC']['schachligen']
	 *
	 * @return string Zum Beispiel „Tabelle“, „3. Runde“ oder „SC Viernheim“
	 */
	public static function ansichtTitel(string $ansicht, $wert, array $mannschaften, array $texte): string
	{
		$name = (string) ($mannschaften[(int) $wert]['title'] ?? '');

		switch ($ansicht)
		{
			case 'runde':
				return sprintf((string) ($texte['rundeNr'] ?? '%s. Runde'), (int) $wert);

			case 'mannschaft':
				return $name;

			case 'aufstellung':
				return null === $wert ? (string) ($texte['ansichten']['aufstellung'] ?? 'Aufstellungen') : sprintf((string) ($texte['aufstellungVon'] ?? '%s'), $name);

			default:
				return (string) ($texte['ansichtTitel'][$ansicht] ?? $texte['ansichten'][$ansicht] ?? $ansicht);
		}
	}

	/**
	 * Liefert den Alias einer Staffel für die Adresse.
	 *
	 * @param array<string, mixed> $liga Datensatz aus tl_schachligen
	 *
	 * @return string Der Alias; bei alten Datensätzen ohne Alias die ID
	 */
	public static function ligaAlias(array $liga): string
	{
		return '' !== (string) ($liga['alias'] ?? '') ? (string) $liga['alias'] : (string) $liga['id'];
	}

	/**
	 * Erzeugt die Adresse der aktuellen Seite mit angehängten Parametern.
	 *
	 * Contao 5 erzeugt Adressen über den Content-URL-Generator,
	 * PageModel::getFrontendUrl() ist dort seit 5.3 abgekündigt. In 4.13
	 * gibt es den Generator noch nicht, deshalb die Weiche.
	 *
	 * @param string $parameter Parameterteil wie „/bl/runde/3“; leer für die Seite selbst
	 *
	 * @return string Die Adresse, relativ zur Website wie in Contao üblich;
	 *                leer, wenn es (etwa in der Backend-Vorschau) keine Seite gibt
	 */
	public static function seitenUrl(string $parameter): string
	{
		global $objPage;

		if (!$objPage instanceof PageModel)
		{
			return '';
		}

		$container = System::getContainer();

		if ($container->has('contao.routing.content_url_generator'))
		{
			return $container->get('contao.routing.content_url_generator')->generate($objPage, '' === $parameter ? array() : array('parameters' => $parameter));
		}

		return $objPage->getFrontendUrl('' === $parameter ? null : $parameter);
	}

	/**
	 * Setzt den Seitentitel im Browser und für Suchmaschinen.
	 *
	 * Beide Fassungen lesen den Titel aus der HtmlHeadBag des
	 * Antwortkontexts. Zusätzlich wird pageTitle der Seite gesetzt, das in
	 * 4.13 noch von {{page::pageTitle}} gelesen wird.
	 *
	 * @param string $titel Der neue Titel ohne Website-Namen; der kommt aus dem Layout
	 */
	private static function seitentitel(string $titel): void
	{
		global $objPage;

		$container = System::getContainer();

		if ($container->has('contao.routing.response_context_accessor'))
		{
			$kontext = $container->get('contao.routing.response_context_accessor')->getResponseContext();

			if (null !== $kontext && $kontext->has(HtmlHeadBag::class))
			{
				$kontext->get(HtmlHeadBag::class)->setTitle($titel);
			}
		}

		if ($objPage instanceof PageModel)
		{
			$objPage->pageTitle = $titel;
		}
	}

	/**
	 * Bestimmt den anzuzeigenden Wettbewerb.
	 *
	 * @param array<int, array<string, mixed>> $wettbewerbe Die erlaubten Wettbewerbe, nicht leer
	 *
	 * @return array<string, mixed> Der gewählte Datensatz
	 */
	private function waehleWettbewerb(array $wettbewerbe): array
	{
		$wunsch = (string) Input::get('wettbewerb');

		if ('' !== $wunsch)
		{
			foreach ($wettbewerbe as $wettbewerb)
			{
				if ($wunsch === (string) $wettbewerb['alias'] || $wunsch === (string) $wettbewerb['id'])
				{
					return $wettbewerb;
				}
			}
		}

		return $wettbewerbe[0];
	}

	/**
	 * Stellt alle Ausgaben einer Liga zusammen.
	 *
	 * Ligen ohne Mannschaften (reine Gliederungsknoten wie „Klasse 1“ über
	 * ihren Staffeln) bekommen nur Überschrift und Hinweis.
	 *
	 * @param array<string, mixed>             $liga     Datensatz der Liga
	 * @param int                              $tiefe    Tiefe im Baum, 1 = direkt unter dem Wettbewerb
	 * @param array<int, string>               $ausgaben Gewählte Ausgaben in Reihenfolge
	 * @param array<int, string>               $offen    Ausgaben, die aufgeklappt starten
	 * @param array<int, array<string, mixed>> $spieler  Alle Spieler des Wettbewerbs
	 *
	 * @return array<string, mixed> Daten für das Haupttemplate
	 */
	private function liga(array $liga, int $tiefe, array $ausgaben, array $offen, array $spieler): array
	{
		$mannschaften = Datenlader::mannschaften((int) $liga['id']);
		$einstellungen = Datenlader::einstellungen($liga);
		$teile = array();

		if (array() !== $mannschaften)
		{
			$paarungen = Datenlader::paarungen((int) $liga['id'], $einstellungen['bretter']);
			$auswertung = new Auswertung($mannschaften, $paarungen, $einstellungen, $spieler);
			$bilanzen = null;

			foreach ($ausgaben as $ausgabe)
			{
				if ('navigation' === $ausgabe)
				{
					continue;
				}

				if (\in_array($ausgabe, array('fortschritt', 'statistik'), true))
				{
					$bilanzen ??= $auswertung->spielerbilanzen(Wertung::rechenzahl($this->wertung));
				}

				$html = $this->ausgabe($ausgabe, $liga, $mannschaften, $auswertung, $einstellungen, $spieler, $bilanzen);

				if ('' !== $html)
				{
					$teile[] = array
					(
						'schluessel' => $ausgabe,
						'titel'      => $GLOBALS['TL_LANG']['MSC']['schachligen']['ausgaben'][$ausgabe] ?? $ausgabe,
						'offen'      => \in_array($ausgabe, $offen, true),
						'html'       => $html,
					);
				}
			}
		}

		return array
		(
			'id'        => (int) $liga['id'],
			'anker'     => 'sl-'.('' !== (string) $liga['alias'] ? $liga['alias'] : $liga['id']),
			'titel'     => (string) $liga['title'],
			'kurztitel' => '' !== (string) $liga['kurztitel'] ? (string) $liga['kurztitel'] : (string) $liga['title'],
			'tiefe'     => $tiefe,
			'hl'        => 'h'.min(6, $tiefe + 1),
			'hinweis'   => (string) $liga['hinweis'],
			'staffel'   => array() !== $mannschaften,
			'ausgaben'  => $teile,
		);
	}

	/**
	 * Rendert eine einzelne Ausgabe mit ihrem Template.
	 *
	 * @param string                                       $ausgabe       Schlüssel aus AUSGABEN
	 * @param array<string, mixed>                         $liga          Datensatz der Liga
	 * @param array<int, array<string, mixed>>             $mannschaften  Mannschaften der Liga
	 * @param Auswertung                                   $auswertung    Die Auswertung der Liga
	 * @param array<string, mixed>                         $einstellungen Wertungsregeln
	 * @param array<int, array<string, mixed>>             $spieler       Alle Spieler des Wettbewerbs
	 * @param array<int, array<int, array<string,mixed>>>|null $bilanzen  Spielerbilanzen, falls schon berechnet
	 * @param array<string, array<int, string>>            $verweise      Querverweise für die Templates:
	 *                                                                    mannschaft (ID => Adresse),
	 *                                                                    runde (Nummer => Adresse),
	 *                                                                    spiellokale (ID => Text); im Modus
	 *                                                                    „alle Ligen“ leer, dann ohne Links
	 * @param array<string, int>                           $filter        Einschränkung auf eine Runde
	 *                                                                    („runde“) oder eine Mannschaft
	 *                                                                    („mannschaft“); leer = alles
	 *
	 * @return string HTML der Ausgabe; leer, wenn es nichts zu zeigen gibt
	 */
	private function ausgabe(string $ausgabe, array $liga, array $mannschaften, Auswertung $auswertung, array $einstellungen, array $spieler, ?array $bilanzen, array $verweise = array(), array $filter = array()): string
	{
		$vorlage = new FrontendTemplate('schachligen_'.$ausgabe);
		$vorlage->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$vorlage->liga = $liga;
		// Wertungsspalten („dwz“, „elo“, „dwzElo“) für alle Ausgaben mit Spielern
		$vorlage->wertung = Wertung::spalten($this->wertung);
		$vorlage->land = !empty($this->schachligen_land);
		$vorlage->rechenzahl = Wertung::rechenzahl($this->wertung);
		$vorlage->mannschaftUrl = $verweise['mannschaft'] ?? array();
		$vorlage->rundeUrl = $verweise['runde'] ?? array();
		$vorlage->spiellokale = $verweise['spiellokale'] ?? array();
		// Auf der Seite einer Runde wäre die Rundenüberschrift doppelt
		$vorlage->rundenTitel = !isset($filter['runde']);
		$nurMannschaft = (int) ($filter['mannschaft'] ?? 0);

		// Bei der Mannschaftsseite zeigen Meldeliste und Bilanzen nur diese Mannschaft
		if ($nurMannschaft > 0 && \in_array($ausgabe, array('meldelisten', 'fortschritt', 'statistik'), true))
		{
			$mannschaften = array_intersect_key($mannschaften, array($nurMannschaft => true));
		}

		switch ($ausgabe)
		{
			case 'tabelle':
				$vorlage->zeilen = $auswertung->tabelle();
				$vorlage->aufsteiger = (int) $liga['aufsteiger'];
				$vorlage->absteiger = (int) $liga['absteiger'];
				$vorlage->ausgaenge = array_map(static fn (array $m): string => (string) ($m['ausgang'] ?? ''), $mannschaften);
				$vorlage->berliner = \in_array('bw', (array) $einstellungen['feinwertung'], true);
				break;

			case 'kreuztabelle':
				$kreuz = $auswertung->kreuztabelle();
				$vorlage->reihenfolge = $kreuz['reihenfolge'];
				$vorlage->zellen = $kreuz['zellen'];
				break;

			case 'runden':
			case 'einzel':
				$runden = self::rundenFiltern($auswertung->runden(), $filter, $mannschaften);

				if (array() === $runden)
				{
					return '';
				}

				$vorlage->runden = $this->rundenAufbereiten($runden, $spieler);
				break;

			case 'fortschritt':
			case 'statistik':
				$vorlage->mannschaften = $mannschaften;
				$vorlage->bilanzen = $bilanzen ?? array();
				$vorlage->rundenzahl = $auswertung->rundenzahl();
				break;

			case 'meldelisten':
				$listen = array();

				foreach ($mannschaften as $id => $mannschaft)
				{
					$listen[$id] = array_values(array_filter($spieler, static fn (array $s): bool => (int) $s['pid'] === (int) $id));
				}

				// Ganz ohne Meldungen entfällt die Ausgabe; die Aufstellung einer
				// einzelnen Mannschaft zeigt dann „Keine Spieler gemeldet“
				if (array() === array_filter($listen) && $nurMannschaft <= 0)
				{
					return '';
				}

				$vorlage->mannschaften = $mannschaften;
				$vorlage->listen = $listen;
				break;

			default:
				return '';
		}

		// Templates können ganz leer bleiben (etwa Einzelergebnisse vor der
		// ersten Runde); dann soll auch kein leerer Aufklapper erscheinen
		return trim($vorlage->parse());
	}

	/**
	 * Schränkt die Runden auf eine Runde oder die Kämpfe einer Mannschaft ein.
	 *
	 * Bei einer Mannschaft bleiben nur ihre Paarungen; Runden, in denen sie
	 * spielfrei war, bleiben mit diesem Vermerk stehen, alle anderen
	 * Spielfrei-Einträge entfallen.
	 *
	 * @param array<int, array<string, mixed>> $runden       Ergebnis von Auswertung::runden()
	 * @param array<string, int>               $filter       „runde“ und/oder „mannschaft“
	 * @param array<int, array<string, mixed>> $mannschaften Mannschaften der Staffel (für den Namen)
	 *
	 * @return array<int, array<string, mixed>> Die verbleibenden Runden, Schlüssel = Rundennummer
	 */
	private static function rundenFiltern(array $runden, array $filter, array $mannschaften): array
	{
		if (isset($filter['runde']))
		{
			$runden = array_intersect_key($runden, array((int) $filter['runde'] => true));
		}

		$id = (int) ($filter['mannschaft'] ?? 0);

		if ($id <= 0)
		{
			return $runden;
		}

		$name = (string) ($mannschaften[$id]['title'] ?? '');

		foreach ($runden as $r => $runde)
		{
			$runden[$r]['paarungen'] = array_values(array_filter(
				$runde['paarungen'],
				static fn (array $p): bool => (int) $p['heim'] === $id || (int) $p['gast'] === $id
			));
			$runden[$r]['spielfrei'] = \in_array($name, $runde['spielfrei'], true) ? array($name) : array();

			if (array() === $runden[$r]['paarungen'] && array() === $runden[$r]['spielfrei'])
			{
				unset($runden[$r]);
			}
		}

		return $runden;
	}

	/**
	 * Ergänzt die Runden um formatierte Termine und Spielernamen.
	 *
	 * @param array<int, array<string, mixed>> $runden  Ergebnis von Auswertung::runden()
	 * @param array<int, array<string, mixed>> $spieler Alle Spieler des Wettbewerbs
	 *
	 * @return array<int, array<string, mixed>> Die Runden mit den Zusatzfeldern
	 *                                          termin (Text) und je Brett heimName,
	 *                                          gastName, heimFideTitel, gastFideTitel,
	 *                                          heimDwz, gastDwz, heimElo, gastElo sowie
	 *                                          heimSpieler und gastSpieler (Datensatz oder
	 *                                          null, für wertungszellen()). Der Mannschaftsname heißt
	 *                                          weiter heimTitel; deshalb trägt der
	 *                                          FIDE-Titel den Zusatz „Fide“. Mit hinterlegten
	 *                                          Partien kommen je Paarung und Brett pgnUrl
	 *                                          (Adresse zum Herunterladen, sonst leer) dazu.
	 */
	private function rundenAufbereiten(array $runden, array $spieler): array
	{
		global $objPage;
		$format = (string) ($objPage->dateFormat ?? Config::get('dateFormat'));

		foreach ($runden as $r => $runde)
		{
			$runden[$r]['termin'] = '' !== (string) $runde['datum'] ? Date::parse($format, (int) $runde['datum']) : '';

			foreach ($runde['paarungen'] as $p => $paarung)
			{
				$runden[$r]['paarungen'][$p]['termin'] = '' !== (string) $paarung['datum'] ? Date::parse($format, (int) $paarung['datum']) : '';

				foreach ($paarung['bretter'] as $b => $brett)
				{
					foreach (array('heim', 'gast') as $seite)
					{
						$person = $spieler[(int) $brett[$seite]] ?? null;
						$runden[$r]['paarungen'][$p]['bretter'][$b][$seite.'Name'] = null === $person ? '' : self::name($person);
						$runden[$r]['paarungen'][$p]['bretter'][$b][$seite.'Dwz'] = null === $person || (int) $person['dwz'] <= 0 ? '' : (string) $person['dwz'];
						$runden[$r]['paarungen'][$p]['bretter'][$b][$seite.'Elo'] = null === $person || (int) $person['elo'] <= 0 ? '' : (string) $person['elo'];
						$runden[$r]['paarungen'][$p]['bretter'][$b][$seite.'FideTitel'] = null === $person ? '' : (string) $person['titel'];
						$runden[$r]['paarungen'][$p]['bretter'][$b][$seite.'Spieler'] = $person;
					}

					$runden[$r]['paarungen'][$p]['bretter'][$b]['text'] = self::ergebniszeichen((string) $brett['ergebnis']);
				}

				// Partien zum Herunterladen: alle der Paarung und je Brett die zugeordnete
				$runden[$r]['paarungen'][$p]['pgnUrl'] = '';

				if ('' !== trim((string) ($paarung['pgn'] ?? '')) && (int) ($paarung['id'] ?? 0) > 0)
				{
					$basis = self::seitenUrl('').'?pgn='.(int) $paarung['id'];
					$zuordnung = Pgn::zuordnen(Pgn::partien((string) $paarung['pgn']), \count($paarung['bretter']), self::pgnNamen($paarung['bretter'], $spieler));
					$runden[$r]['paarungen'][$p]['pgnUrl'] = $basis;

					foreach (array_keys($paarung['bretter']) as $b)
					{
						$runden[$r]['paarungen'][$p]['bretter'][$b]['pgnUrl'] = isset($zuordnung['bretter'][$b + 1]) ? $basis.'-'.($b + 1) : '';
					}
				}
			}
		}

		return $runden;
	}

	/**
	 * Setzt den Anzeigenamen eines Spielers zusammen.
	 *
	 * Der akademische Titel steht vor dem Vornamen („Prof. Dr. Christian Mann“),
	 * der FIDE-Titel nicht: Den setzen die Templates in eine eigene Spalte bzw.
	 * ein eigenes Element.
	 *
	 * @param array<string, mixed> $spieler Datensatz aus tl_schachligen_spieler
	 *
	 * @return string "Titel Vorname Nachname", fehlende Teile entfallen
	 */
	public static function name(array $spieler): string
	{
		return trim((string) preg_replace('/\s+/u', ' ', ($spieler['akadTitel'] ?? '').' '.$spieler['vorname'].' '.$spieler['nachname']));
	}

	/**
	 * Schreibt ein Brettergebnis für die Anzeige.
	 *
	 * Das gespeicherte "-" wird zum typografischen Minus, damit "+ : −"
	 * gleich breit wie "1 : 0" wirkt.
	 *
	 * @param string $ergebnis Gespeichertes Zeichen wie "1:0" oder "-:+"
	 *
	 * @return string Anzeigetext, leer bei offenem Brett
	 */
	public static function ergebniszeichen(string $ergebnis): string
	{
		if ('' === $ergebnis)
		{
			return '';
		}

		return str_replace(array('-', ':'), array('−', ' : '), $ergebnis);
	}

	/**
	 * Liefert die Spaltenüberschrift einer Wertungsspalte.
	 *
	 * @param string               $spalte „dwz“, „elo“ oder „dwzElo“ (siehe Wertung::spalten())
	 * @param array<string, mixed> $texte  Die Sprachtexte $GLOBALS['TL_LANG']['MSC']['schachligen']
	 *
	 * @return string Zum Beispiel „DWZ“; bei unbekannter Spalte ein Leerstring
	 */
	public static function wertungskopf(string $spalte, array $texte): string
	{
		return (string) ($texte[$spalte] ?? '');
	}

	/**
	 * Schreibt die Wertungszellen eines Spielers als Tabellenzellen.
	 *
	 * Eine Elo, die in der Spalte „DWZ, ersatzweise Elo“ nur mangels DWZ
	 * steht, bekommt die Klasse sl-elo-ersatz (kursiv) und einen Tooltip,
	 * damit sie nicht für eine DWZ gehalten wird.
	 *
	 * @param array<string, mixed>|null $spieler Datensatz aus tl_schachligen_spieler,
	 *                                           null bei leerem Brett (ergibt leere Zellen)
	 * @param array<int, string>        $spalten Spalten aus Wertung::spalten()
	 * @param array<string, mixed>      $texte   Die Sprachtexte des Bundles
	 * @param bool                      $index   DWZ mit Index („2450-123“), für Meldelisten
	 *
	 * @return string HTML mit genau einem <td> je Spalte
	 */
	public static function wertungszellen(?array $spieler, array $spalten, array $texte, bool $index = false): string
	{
		$html = '';

		foreach ($spalten as $spalte)
		{
			$zelle = Wertung::zelle($spieler, $spalte, $index);

			$html .= $zelle['ersatz']
				? '<td class="sl-zahl sl-elo-ersatz" title="'.StringUtil::specialchars((string) ($texte['eloErsatz'] ?? '')).'">'.$zelle['text'].'</td>'
				: '<td class="sl-zahl">'.$zelle['text'].'</td>';
		}

		return $html;
	}

	/**
	 * Schreibt einen Text als Verweis, sofern es eine Adresse gibt.
	 *
	 * Für die Querverweise in den Templates: Im Modus „alle Ligen auf einer
	 * Seite“ gibt es keine Einzelseiten, dann bleibt der Text ohne Link.
	 *
	 * @param string      $text  Bereits HTML-sicherer Text (aus der Datenbank, von Contao kodiert)
	 * @param string|null $url   Ziel; null oder leer ergibt reinen Text
	 * @param string      $titel Optionaler Tooltip
	 *
	 * @return string HTML
	 */
	public static function verweis(string $text, ?string $url, string $titel = ''): string
	{
		if (null === $url || '' === $url)
		{
			return $text;
		}

		return '<a href="'.StringUtil::specialchars($url).'"'.('' !== $titel ? ' title="'.StringUtil::specialchars($titel).'"' : '').'>'.$text.'</a>';
	}

	/**
	 * Formatiert eine Punktzahl für die Templates (Kurzweg zu Format::punkte()).
	 *
	 * @param float|null $wert Die Punktzahl
	 *
	 * @return string Zum Beispiel "4½"
	 */
	public static function punkte(?float $wert): string
	{
		return Format::punkte($wert);
	}
}

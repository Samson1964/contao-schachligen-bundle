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
use Contao\Date;
use Contao\FrontendTemplate;
use Contao\Input;
use Contao\Module;
use Contao\StringUtil;
use Contao\System;
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;
use Schachbulle\ContaoSchachligenBundle\Classes\Wertung;

/**
 * Frontend-Modul "Schachligen: Wettbewerb".
 *
 * Gibt für den gewählten Wettbewerb alle Ligen und Staffeln in der
 * Reihenfolge des Backend-Baums aus, je Staffel mit den eingestellten
 * Ausgaben (Tabelle, Kreuztabelle, Runden, Einzelergebnisse,
 * Fortschrittstabelle, Spielerstatistik, Meldelisten). Jede Ausgabe hat ein
 * eigenes Template (schachligen_<ausgabe>), damit sie sich einzeln
 * anpassen lässt.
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
	 * Der Wettbewerb kommt aus dem GET-Parameter "wettbewerb" (Alias oder
	 * ID), sofern er zu den im Modul erlaubten gehört; sonst gilt der erste
	 * erlaubte. Alle Spieler des Wettbewerbs werden auf einmal geladen, weil
	 * Ersatzspieler aus Mannschaften anderer Staffeln kommen können.
	 */
	protected function compile(): void
	{
		System::loadLanguageFile('default');
		$GLOBALS['TL_CSS'][] = 'bundles/contaoschachligen/schachligen.css|static';

		$erlaubt = array_map('intval', StringUtil::deserialize($this->schachligen_wettbewerbe, true));
		$wettbewerbe = Datenlader::wettbewerbe($erlaubt);

		$this->Template->leer = array() === $wettbewerbe;
		$this->Template->ligen = array();
		$this->Template->wettbewerbe = array();
		$this->Template->auswahl = false;
		$this->Template->navigation = false;
		$this->Template->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();

		if ($this->Template->leer)
		{
			return;
		}

		$aktuell = $this->waehleWettbewerb($wettbewerbe);
		$this->wertung = Wertung::modus((string) $this->schachligen_wertung);
		$ausgaben = array_values(array_intersect(StringUtil::deserialize($this->schachligen_ausgaben, true), self::AUSGABEN));
		$offen = StringUtil::deserialize($this->schachligen_offen, true);

		$baum = Datenlader::baum((int) $aktuell['id']);
		$spieler = Datenlader::spieler(array_map(static fn (array $e): int => (int) $e['liga']['id'], $baum));
		$ligen = array();

		foreach ($baum as $eintrag)
		{
			$ligen[] = $this->liga($eintrag['liga'], $eintrag['tiefe'], $ausgaben, $offen, $spieler);
		}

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
		$this->Template->navigation = \in_array('navigation', $ausgaben, true);
		$this->Template->ligen = $ligen;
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
	 *
	 * @return string HTML der Ausgabe; leer, wenn es nichts zu zeigen gibt
	 */
	private function ausgabe(string $ausgabe, array $liga, array $mannschaften, Auswertung $auswertung, array $einstellungen, array $spieler, ?array $bilanzen): string
	{
		$vorlage = new FrontendTemplate('schachligen_'.$ausgabe);
		$vorlage->texte = $GLOBALS['TL_LANG']['MSC']['schachligen'] ?? array();
		$vorlage->liga = $liga;
		// Wertungsspalten („dwz“, „elo“, „dwzElo“) für alle Ausgaben mit Spielern
		$vorlage->wertung = Wertung::spalten($this->wertung);
		$vorlage->rechenzahl = Wertung::rechenzahl($this->wertung);

		switch ($ausgabe)
		{
			case 'tabelle':
				$vorlage->zeilen = $auswertung->tabelle();
				$vorlage->aufsteiger = (int) $liga['aufsteiger'];
				$vorlage->absteiger = (int) $liga['absteiger'];
				$vorlage->berliner = \in_array('bw', (array) $einstellungen['feinwertung'], true);
				break;

			case 'kreuztabelle':
				$kreuz = $auswertung->kreuztabelle();
				$vorlage->reihenfolge = $kreuz['reihenfolge'];
				$vorlage->zellen = $kreuz['zellen'];
				break;

			case 'runden':
			case 'einzel':
				$runden = $auswertung->runden();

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

				if (array() === array_filter($listen))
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
	 *                                          FIDE-Titel den Zusatz „Fide“.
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
			}
		}

		return $runden;
	}

	/**
	 * Setzt den Anzeigenamen eines Spielers zusammen.
	 *
	 * @param array<string, mixed> $spieler Datensatz aus tl_schachligen_spieler
	 *
	 * @return string "Vorname Nachname", bei fehlendem Vornamen nur der Nachname
	 */
	public static function name(array $spieler): string
	{
		return trim($spieler['vorname'].' '.$spieler['nachname']);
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

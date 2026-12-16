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
 * Prüft eine Paarung auf Widersprüche, bevor oder nachdem sie gespeichert wird.
 *
 * Fehler verhindern das Speichern (der DCA-Rückruf wirft sie als Feldfehler),
 * Warnungen erscheinen nur als Hinweis. Die Klasse ist frei von Contao, damit
 * die Maske im Backend und der CSV-Import dieselben Regeln nutzen.
 *
 * Eine Paarung hat den Aufbau aus Datenlader::paarungAusZeile() (runde, datum,
 * heim, gast, bretter mit heim/gast/ergebnis), zusätzlich pid = Staffel.
 *
 * Der Kontext beschreibt die Umgebung:
 *
 * - andere:       alle anderen Paarungen des Wettbewerbs (gleicher Aufbau, mit pid)
 * - doppelrunde:  bool, ob die Staffel Hin- und Rückrunde spielt
 * - mannschaften: Mannschafts-ID => Name, für die Meldungen
 * - spieler:      Spieler-ID => Name, für die Meldungen
 * - rangfolge:    Spieler-ID => array(Mannschaftsnummer, Rangnummer), für die
 *                 Brettreihenfolge
 *
 * Jede Meldung ist array(feld, text, werte): feld = Formularfeld, an dem sie
 * erscheinen soll, text = Schlüssel in $GLOBALS['TL_LANG']['tl_schachligen_paarung']['pruefung'],
 * werte = Platzhalter für sprintf().
 */
class Pruefung
{
	/**
	 * Ergebnisse und welche Seite dafür einen Spieler braucht.
	 *
	 * Bei kampflosen Ergebnissen darf der Spieler der Verliererseite fehlen —
	 * er ist ja nicht erschienen.
	 */
	private const BRAUCHT = array
	(
		'1:0' => array('heim' => true, 'gast' => true),
		'½:½' => array('heim' => true, 'gast' => true),
		'0:1' => array('heim' => true, 'gast' => true),
		'+:-' => array('heim' => true, 'gast' => false),
		'-:+' => array('heim' => false, 'gast' => true),
		'-:-' => array('heim' => false, 'gast' => false),
	);

	/**
	 * Sucht Fehler, die das Speichern verhindern.
	 *
	 * - Heim und Gast sind dieselbe Mannschaft.
	 * - Eine Mannschaft spielt in derselben Runde der Staffel zweimal.
	 * - Dieselbe Begegnung ist in der Staffel doppelt angesetzt: ohne Rückrunde
	 *   dasselbe Paar in beliebiger Richtung, mit Rückrunde dasselbe Heimrecht.
	 * - Ein Spieler steht an zwei Brettern oder auf beiden Seiten.
	 * - Ein Spieler spielt in derselben Runde eine zweite Partie: in derselben
	 *   Staffel immer, in einer anderen Staffel des Wettbewerbs nur, wenn beide
	 *   Kämpfe dasselbe Datum haben (die Bundesliga spielt ihre 3. Runde nicht
	 *   am selben Tag wie die 2. Bundesliga).
	 *
	 * @param array<string, mixed> $paarung Die zu prüfende Paarung
	 * @param array<string, mixed> $kontext Siehe Klassenbeschreibung
	 *
	 * @return array<int, array{feld: string, text: string, werte: array<int, mixed>}> Leer, wenn alles stimmt
	 */
	public static function fehler(array $paarung, array $kontext): array
	{
		$meldungen = array();
		$heim = (int) $paarung['heim'];
		$gast = (int) $paarung['gast'];
		$runde = (int) $paarung['runde'];
		$staffel = (int) ($paarung['pid'] ?? 0);
		$namen = $kontext['mannschaften'] ?? array();
		$andere = $kontext['andere'] ?? array();

		if ($heim > 0 && $heim === $gast)
		{
			$meldungen[] = self::meldung('gast', 'gleicheMannschaft', array());
		}

		foreach ($andere as $kampf)
		{
			if ((int) ($kampf['pid'] ?? 0) !== $staffel)
			{
				continue;
			}

			$paar = array((int) $kampf['heim'], (int) $kampf['gast']);

			if ((int) $kampf['runde'] === $runde)
			{
				foreach (array('heim' => $heim, 'gast' => $gast) as $seite => $mannschaft)
				{
					if ($mannschaft > 0 && \in_array($mannschaft, $paar, true))
					{
						$meldungen[] = self::meldung($seite, 'mannschaftDoppelt', array($namen[$mannschaft] ?? $mannschaft, $runde));
					}
				}
			}

			$gleich = $paar === array($heim, $gast);
			$gedreht = $paar === array($gast, $heim);

			if ($heim > 0 && $gast > 0 && ($gleich || (empty($kontext['doppelrunde']) && $gedreht)))
			{
				$meldungen[] = self::meldung('gast', 'begegnungDoppelt', array((int) $kampf['runde']));
			}
		}

		// Spieler innerhalb der Paarung, in der Reihenfolge der Maske
		$gesehen = array();

		foreach ($paarung['bretter'] as $i => $brett)
		{
			foreach (array('heim', 'gast') as $seite)
			{
				$id = (int) $brett[$seite];

				if ($id <= 0)
				{
					continue;
				}

				if (isset($gesehen[$id]))
				{
					$meldungen[] = self::meldung($seite.'Spieler'.($i + 1), 'spielerDoppelt', array(self::spielername($id, $kontext), $gesehen[$id]));
				}
				else
				{
					$gesehen[$id] = $i + 1;
				}
			}
		}

		// Spieler in einer anderen Paarung derselben Runde
		foreach (self::andereEinsaetze($paarung, $kontext) as $einsatz)
		{
			if ($einsatz['gleicheStaffel'] || $einsatz['gleichesDatum'])
			{
				$meldungen[] = self::meldung($einsatz['feld'], 'spielerZweimal', array(self::spielername($einsatz['spieler'], $kontext), $runde, $einsatz['kampf']));
			}
		}

		return $meldungen;
	}

	/**
	 * Sucht Auffälligkeiten, die das Speichern nicht verhindern.
	 *
	 * - Ein Brett hat Spieler, aber kein Ergebnis — nur, wenn der Kampf schon
	 *   Ergebnisse hat; vorab eingetragene Aufstellungen sind kein Fehler.
	 * - Ein Brett hat ein Ergebnis, aber es fehlt ein Spieler, der dafür nötig
	 *   ist (bei kampflosen Ergebnissen darf die Verliererseite fehlen).
	 * - Die Brettreihenfolge widerspricht der Meldeliste: Auf einem tieferen
	 *   Brett sitzt ein Spieler mit kleinerer Rangnummer. Verglichen wird erst
	 *   die Mannschaftsnummer, dann der Rang, damit Ersatzspieler aus der
	 *   zweiten Mannschaft auch bei fortlaufender Zählung je Mannschaft hinten
	 *   stehen dürfen.
	 * - Ein Spieler spielt in derselben Runde in einer anderen Staffel, und
	 *   mindestens einer der Kämpfe hat kein Datum; ob das ein Fehler ist,
	 *   lässt sich dann nicht sagen.
	 *
	 * @param array<string, mixed> $paarung Die gespeicherte Paarung
	 * @param array<string, mixed> $kontext Siehe Klassenbeschreibung
	 *
	 * @return array<int, array{feld: string, text: string, werte: array<int, mixed>}> Leer, wenn nichts auffällt
	 */
	public static function warnungen(array $paarung, array $kontext): array
	{
		$meldungen = array();
		$mitErgebnis = array() !== array_filter($paarung['bretter'], static fn (array $b): bool => '' !== (string) $b['ergebnis']);

		foreach ($paarung['bretter'] as $i => $brett)
		{
			$nummer = $i + 1;
			$ergebnis = (string) $brett['ergebnis'];
			$hat = array('heim' => (int) $brett['heim'] > 0, 'gast' => (int) $brett['gast'] > 0);

			if ('' === $ergebnis)
			{
				if ($mitErgebnis && ($hat['heim'] || $hat['gast']))
				{
					$meldungen[] = self::meldung('ergebnis'.$nummer, 'brettOhneErgebnis', array($nummer));
				}

				continue;
			}

			foreach (self::BRAUCHT[$ergebnis] ?? array() as $seite => $noetig)
			{
				if ($noetig && !$hat[$seite])
				{
					$meldungen[] = self::meldung($seite.'Spieler'.$nummer, 'ergebnisOhneSpieler', array($nummer, $ergebnis));
				}
			}
		}

		$rangfolge = $kontext['rangfolge'] ?? array();

		foreach (array('heim', 'gast') as $seite)
		{
			$vorher = null;

			foreach ($paarung['bretter'] as $i => $brett)
			{
				$id = (int) $brett[$seite];

				if ($id <= 0 || !isset($rangfolge[$id]))
				{
					continue;
				}

				if (null !== $vorher && $rangfolge[$id] < $rangfolge[$vorher['id']])
				{
					$meldungen[] = self::meldung($seite.'Spieler'.($i + 1), 'reihenfolge', array($i + 1, self::spielername($id, $kontext), $vorher['brett'], self::spielername($vorher['id'], $kontext)));
				}

				$vorher = array('id' => $id, 'brett' => $i + 1);
			}
		}

		foreach (self::andereEinsaetze($paarung, $kontext) as $einsatz)
		{
			if (!$einsatz['gleicheStaffel'] && !$einsatz['gleichesDatum'] && $einsatz['datumFehlt'])
			{
				$meldungen[] = self::meldung($einsatz['feld'], 'spielerZweimalOhneDatum', array(self::spielername($einsatz['spieler'], $kontext), (int) $paarung['runde'], $einsatz['kampf']));
			}
		}

		return $meldungen;
	}

	/**
	 * Findet die Spieler der Paarung, die in derselben Runde noch woanders spielen.
	 *
	 * @param array<string, mixed> $paarung Die Paarung
	 * @param array<string, mixed> $kontext Siehe Klassenbeschreibung
	 *
	 * @return array<int, array<string, mixed>> Je Treffer: feld, spieler, kampf (Text „Heim – Gast“),
	 *                                         gleicheStaffel, gleichesDatum, datumFehlt
	 */
	private static function andereEinsaetze(array $paarung, array $kontext): array
	{
		$treffer = array();
		$namen = $kontext['mannschaften'] ?? array();
		$datum = (int) ($paarung['datum'] ?? 0);

		foreach ($kontext['andere'] ?? array() as $kampf)
		{
			if ((int) $kampf['runde'] !== (int) $paarung['runde'])
			{
				continue;
			}

			$dort = array();

			foreach ($kampf['bretter'] as $brett)
			{
				$dort[(int) $brett['heim']] = true;
				$dort[(int) $brett['gast']] = true;
			}

			unset($dort[0]);
			$anderesDatum = (int) ($kampf['datum'] ?? 0);

			foreach ($paarung['bretter'] as $i => $brett)
			{
				foreach (array('heim', 'gast') as $seite)
				{
					$id = (int) $brett[$seite];

					if ($id > 0 && isset($dort[$id]))
					{
						$treffer[] = array
						(
							'feld'           => $seite.'Spieler'.($i + 1),
							'spieler'        => $id,
							'kampf'          => ($namen[(int) $kampf['heim']] ?? '?').' – '.($namen[(int) $kampf['gast']] ?? '?'),
							'gleicheStaffel' => (int) ($kampf['pid'] ?? 0) === (int) ($paarung['pid'] ?? 0),
							'gleichesDatum'  => $datum > 0 && $datum === $anderesDatum,
							'datumFehlt'     => $datum <= 0 || $anderesDatum <= 0,
						);
					}
				}
			}
		}

		return $treffer;
	}

	/**
	 * Liefert den Namen eines Spielers für eine Meldung.
	 *
	 * @param int                  $id      Spieler-ID
	 * @param array<string, mixed> $kontext Kontext mit spieler (ID => Name)
	 *
	 * @return string Der Name, ersatzweise „ID 123“
	 */
	private static function spielername(int $id, array $kontext): string
	{
		return (string) ($kontext['spieler'][$id] ?? 'ID '.$id);
	}

	/**
	 * Baut eine Meldung.
	 *
	 * @param string            $feld  Formularfeld
	 * @param string            $text  Sprachschlüssel
	 * @param array<int, mixed> $werte Platzhalter
	 *
	 * @return array{feld: string, text: string, werte: array<int, mixed>}
	 */
	private static function meldung(string $feld, string $text, array $werte): array
	{
		return array('feld' => $feld, 'text' => $text, 'werte' => $werte);
	}
}

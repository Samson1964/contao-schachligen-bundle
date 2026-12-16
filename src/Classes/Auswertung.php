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
 * Rechnet Tabelle, Kreuztabelle, Runden und Spielerbilanzen einer Staffel aus.
 *
 * Die Klasse ist frei von Contao: Sie bekommt fertige Felder und gibt Felder
 * zurück. Datenbankzugriffe erledigt der Datenlader, die Darstellung erledigen
 * die Templates. Nichts davon wird gespeichert — alle Werte entstehen bei
 * jedem Aufruf neu aus den Brettergebnissen, damit eine nachträgliche
 * Korrektur nie eine veraltete Summe hinterlässt.
 *
 * Erwartete Eingaben:
 *
 * - Mannschaften: id => array(id, title, losnummer, zurueckgezogen)
 * - Paarungen:    Liste von array(id, runde, datum, uhrzeit, heim, gast,
 *                 bretter => Liste von array(heim, gast, ergebnis),
 *                 manuellHeim => float|null, manuellGast => float|null)
 * - Einstellungen: array(bretter, mpSieg, mpRemis, mpNiederlage, feinwertung,
 *                 rundentermine => Liste, Index 0 = Runde 1, Zeitstempel oder '')
 * - Spieler:      id => array(id, pid, rang, vorname, nachname, titel, dwz, elo)
 */
class Auswertung
{
	/**
	 * Brettpunkte je Ergebniszeichen, aus Sicht von Heim und Gast.
	 *
	 * "-:-" heißt: beide Spieler fehlen, beide verlieren.
	 */
	public const ERGEBNISSE = array
	(
		'1:0' => array(1.0, 0.0),
		'½:½' => array(0.5, 0.5),
		'0:1' => array(0.0, 1.0),
		'+:-' => array(1.0, 0.0),
		'-:+' => array(0.0, 1.0),
		'-:-' => array(0.0, 0.0),
	);

	/**
	 * Ergebnisse, die nicht am Brett entschieden wurden.
	 */
	public const KAMPFLOS = array('+:-', '-:+', '-:-');

	/**
	 * Mögliche Werte des Mannschaftsfeldes „Ausgang“ und ihre Farbe in der Tabelle.
	 *
	 * Rückzug nach der Saison wird wie ein Abstieg markiert, Verzicht auf den
	 * Aufstieg gar nicht: Die Mannschaft bleibt in der Liga.
	 */
	public const AUSGAENGE = array
	(
		'auf'      => 'auf',
		'ab'       => 'ab',
		'verzicht' => '',
		'rueckzug' => 'ab',
	);

	/**
	 * Mögliche Kriterien der Feinwertung, in der Reihenfolge der Voreinstellung.
	 */
	public const FEINWERTUNGEN = array('bp', 'dvmp', 'dvbp', 'bw', 'siege');

	/** @var array<int, array<string, mixed>> */
	private array $mannschaften;

	/** @var array<int, array<string, mixed>> */
	private array $paarungen;

	/** @var array<string, mixed> */
	private array $einstellungen;

	/** @var array<int, array<string, mixed>> */
	private array $spieler;

	/** @var array<int, array<string, mixed>>|null Zwischenspeicher für tabelle() */
	private ?array $werte = null;

	/**
	 * Übernimmt die Daten einer Staffel.
	 *
	 * @param array<int, array<string, mixed>> $mannschaften  Mannschaften der Staffel, Schlüssel = ID
	 * @param array<int, array<string, mixed>> $paarungen     Paarungen der Staffel, nach Runde geordnet
	 * @param array<string, mixed>             $einstellungen Wertungsregeln der Staffel; fehlende
	 *                                                        Schlüssel bekommen die übliche
	 *                                                        Voreinstellung (2/1/0, Brettpunkte)
	 * @param array<int, array<string, mixed>> $spieler       Alle Spieler des Wettbewerbs, Schlüssel = ID;
	 *                                                        nur für die Spielerbilanzen nötig
	 */
	public function __construct(array $mannschaften, array $paarungen, array $einstellungen = array(), array $spieler = array())
	{
		$this->mannschaften = $mannschaften;
		$this->paarungen = $paarungen;
		$this->spieler = $spieler;
		$this->einstellungen = array_merge(
			array
			(
				'bretter'      => 8,
				'mpSieg'       => 2,
				'mpRemis'      => 1,
				'mpNiederlage' => 0,
				'feinwertung'  => array('bp'),
				'rundentermine' => array(),
			),
			$einstellungen
		);
	}

	/**
	 * Übersetzt ein Ergebniszeichen in Brettpunkte.
	 *
	 * @param string|null $ergebnis Zeichen wie "1:0", "½:½" oder "+:-"
	 *
	 * @return array{0:float, 1:float}|null Punkte für Heim und Gast, oder null
	 *                                      wenn das Brett (noch) kein Ergebnis hat
	 */
	public static function brett(?string $ergebnis): ?array
	{
		if (null === $ergebnis || !isset(self::ERGEBNISSE[$ergebnis]))
		{
			return null;
		}

		return self::ERGEBNISSE[$ergebnis];
	}

	/**
	 * Ermittelt das Mannschaftsergebnis einer Paarung.
	 *
	 * Eine manuelle Wertung (Schiedsgericht, kampflos, Rückzug) hat Vorrang vor
	 * den Brettern. Ohne sie gilt eine Paarung erst als gespielt, wenn
	 * mindestens ein Brett ein Ergebnis hat — eine offene Begegnung bringt so
	 * keiner Mannschaft einen Punkt für ein vermeintliches 0:0.
	 *
	 * @param array<string, mixed> $paarung Eine Paarung im oben beschriebenen Aufbau
	 *
	 * @return array{0:float, 1:float}|null Brettpunkte Heim und Gast, oder null wenn ungespielt
	 */
	public function ergebnis(array $paarung): ?array
	{
		if (isset($paarung['manuellHeim'], $paarung['manuellGast']))
		{
			return array((float) $paarung['manuellHeim'], (float) $paarung['manuellGast']);
		}

		$summe = null;

		foreach ($paarung['bretter'] ?? array() as $brett)
		{
			$punkte = self::brett($brett['ergebnis'] ?? null);

			if (null === $punkte)
			{
				continue;
			}

			$summe ??= array(0.0, 0.0);
			$summe[0] += $punkte[0];
			$summe[1] += $punkte[1];
		}

		return $summe;
	}

	/**
	 * Prüft, ob eine Paarung in die Wertung eingeht.
	 *
	 * Paarungen mit einer zurückgezogenen oder unbekannten Mannschaft werden
	 * vollständig gestrichen, so wie es die Turnierordnungen üblicherweise
	 * vorsehen. Spielfreie Einträge (Heim oder Gast 0) zählen ebenfalls nicht.
	 *
	 * @param array<string, mixed> $paarung Eine Paarung
	 *
	 * @return bool true, wenn die Paarung gewertet wird
	 */
	public function zaehlt(array $paarung): bool
	{
		foreach (array('heim', 'gast') as $seite)
		{
			$id = (int) ($paarung[$seite] ?? 0);

			if (!isset($this->mannschaften[$id]) || !empty($this->mannschaften[$id]['zurueckgezogen']))
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Berechnet die Tabelle der Staffel.
	 *
	 * Erstes Kriterium sind immer die Mannschaftspunkte, danach folgen die
	 * eingestellten Feinwertungen in ihrer Reihenfolge. Mannschaften, die nach
	 * allen Kriterien gleich stehen, teilen sich den Rang und werden
	 * alphabetisch aufgeführt. Zurückgezogene Mannschaften stehen ohne Rang am
	 * Ende.
	 *
	 * @return array<int, array<string, mixed>> Tabellenzeilen mit den Schlüsseln rang, id,
	 *                                          title, losnummer, zurueckgezogen, spiele,
	 *                                          siege, remis, niederlagen, mp, mpGegen,
	 *                                          bp, bpGegen, bw
	 */
	public function tabelle(): array
	{
		$werte = $this->werte();
		$aktiv = array();
		$raus = array();

		foreach ($werte as $id => $zeile)
		{
			if (!empty($zeile['zurueckgezogen']))
			{
				$raus[] = $id;
			}
			else
			{
				$aktiv[] = $id;
			}
		}

		$kriterien = array_merge(array('mp'), $this->feinwertung());
		$tabelle = array();
		$platz = 1;

		foreach ($this->ordne($aktiv, $kriterien) as $gruppe)
		{
			usort($gruppe, fn (int $a, int $b): int => strnatcasecmp((string) $werte[$a]['title'], (string) $werte[$b]['title']));

			foreach ($gruppe as $id)
			{
				$tabelle[] = array_merge($werte[$id], array('rang' => $platz));
			}

			$platz += \count($gruppe);
		}

		foreach ($raus as $id)
		{
			$tabelle[] = array_merge($werte[$id], array('rang' => null));
		}

		return $tabelle;
	}

	/**
	 * Baut die Kreuztabelle in der Reihenfolge der Tabelle.
	 *
	 * Jede Zelle enthält die Brettpunkte der Zeilenmannschaft gegen die
	 * Spaltenmannschaft — bei Hin- und Rückrunde mehrere Einträge. Offene
	 * Begegnungen erscheinen als Eintrag ohne Text, damit das Template einen
	 * Platzhalter setzen kann.
	 *
	 * @return array{reihenfolge: array<int, array<string, mixed>>, zellen: array<int, array<int, array<int, array<string, mixed>>>>}
	 */
	public function kreuztabelle(): array
	{
		$reihenfolge = $this->tabelle();
		$zellen = array();

		foreach ($this->paarungen as $paarung)
		{
			if (!$this->zaehlt($paarung))
			{
				continue;
			}

			$heim = (int) $paarung['heim'];
			$gast = (int) $paarung['gast'];
			$ergebnis = $this->ergebnis($paarung);

			$zellen[$heim][$gast][] = array
			(
				'punkte' => null === $ergebnis ? null : $ergebnis[0],
				'text'   => null === $ergebnis ? '' : Format::punkte($ergebnis[0]),
				'heim'   => true,
				'runde'  => (int) $paarung['runde'],
			);

			$zellen[$gast][$heim][] = array
			(
				'punkte' => null === $ergebnis ? null : $ergebnis[1],
				'text'   => null === $ergebnis ? '' : Format::punkte($ergebnis[1]),
				'heim'   => false,
				'runde'  => (int) $paarung['runde'],
			);
		}

		return array('reihenfolge' => $reihenfolge, 'zellen' => $zellen);
	}

	/**
	 * Ordnet die Paarungen nach Runden und ergänzt die Ergebnisse.
	 *
	 * Das Datum einer Runde kommt aus den Rundenterminen der Staffel; ohne
	 * Eintrag gilt das häufigste Datum ihrer Paarungen (siehe
	 * Format::haeufigstesDatum()), nicht das der zuerst angelegten.
	 *
	 * Paarungen mit zurückgezogenen Mannschaften bleiben sichtbar, aber mit
	 * dem Merker "gestrichen". Wer in einer Runde in keiner Paarung steht, wird
	 * als spielfrei geführt — das ergibt sich bei ungerader Mannschaftszahl.
	 *
	 * @return array<int, array<string, mixed>> Runde => array(runde, datum, paarungen, spielfrei)
	 */
	public function runden(): array
	{
		$runden = array();

		foreach ($this->paarungen as $paarung)
		{
			$r = (int) $paarung['runde'];
			$runden[$r] ??= array('runde' => $r, 'datum' => '', 'paarungen' => array(), 'spielfrei' => array());
			$ergebnis = $this->ergebnis($paarung);

			$runden[$r]['paarungen'][] = array_merge($paarung, array
			(
				'ergebnis'   => $ergebnis,
				'text'       => Format::ergebnis($ergebnis),
				'gestrichen' => !$this->zaehlt($paarung),
				'heimTitel'  => (string) ($this->mannschaften[(int) $paarung['heim']]['title'] ?? ''),
				'gastTitel'  => (string) ($this->mannschaften[(int) $paarung['gast']]['title'] ?? ''),
			));
		}

		ksort($runden);

		foreach ($runden as $r => $runde)
		{
			// Rundentermin: der Eintrag der Staffel, sonst das häufigste Paarungsdatum;
			// abweichende Paarungsdaten zeigt das Template je Zeile
			$termin = $this->einstellungen['rundentermine'][$r - 1] ?? '';
			$runden[$r]['datum'] = '' !== (string) $termin ? $termin : Format::haeufigstesDatum(array_column($runde['paarungen'], 'datum'));

			$dabei = array();

			foreach ($runde['paarungen'] as $paarung)
			{
				$dabei[(int) $paarung['heim']] = true;
				$dabei[(int) $paarung['gast']] = true;
			}

			foreach ($this->mannschaften as $id => $mannschaft)
			{
				if (!isset($dabei[$id]) && empty($mannschaft['zurueckgezogen']))
				{
					$runden[$r]['spielfrei'][] = (string) $mannschaft['title'];
				}
			}
		}

		return $runden;
	}

	/**
	 * Bestimmt die Markierung einer Tabellenzeile.
	 *
	 * Ohne eingetragenen Ausgang zählen die Auf- und Abstiegsplätze der
	 * Staffel: die ersten $aufsteiger und die letzten $absteiger Plätze unter
	 * den Mannschaften mit Rang. Ein Ausgang an der Mannschaft überstimmt das —
	 * so lässt sich abbilden, dass ein Dritter absteigt (Lizenzentzug, freiwilliger
	 * Rückzug) oder ein Erster auf den Aufstieg verzichtet.
	 *
	 * @param int         $index      Position in der Tabelle, 0 = erster Platz
	 * @param int         $mitRang    Zahl der Mannschaften mit Rang (ohne zurückgezogene)
	 * @param int         $aufsteiger Zahl der Aufstiegsplätze der Staffel
	 * @param int         $absteiger  Zahl der Abstiegsplätze der Staffel
	 * @param string      $ausgang    Feld „Ausgang“ der Mannschaft, leer oder ein Schlüssel aus AUSGAENGE
	 * @param bool        $hatRang    false für zurückgezogene Mannschaften: die bekommen nie eine Farbe
	 *
	 * @return array{farbe: string, ausgang: string} farbe „auf“, „ab“ oder leer;
	 *                                               ausgang der gültige Ausgang oder leer
	 */
	public static function platzMarke(int $index, int $mitRang, int $aufsteiger, int $absteiger, string $ausgang = '', bool $hatRang = true): array
	{
		if (!$hatRang)
		{
			return array('farbe' => '', 'ausgang' => '');
		}

		if (isset(self::AUSGAENGE[$ausgang]))
		{
			return array('farbe' => self::AUSGAENGE[$ausgang], 'ausgang' => $ausgang);
		}

		if ($index < $aufsteiger)
		{
			return array('farbe' => 'auf', 'ausgang' => '');
		}

		if ($absteiger > 0 && $index >= $mitRang - $absteiger)
		{
			return array('farbe' => 'ab', 'ausgang' => '');
		}

		return array('farbe' => '', 'ausgang' => '');
	}

	/**
	 * Höchste angesetzte Runde der Staffel.
	 *
	 * @return int 0, wenn noch keine Paarung angelegt ist
	 */
	public function rundenzahl(): int
	{
		$max = 0;

		foreach ($this->paarungen as $paarung)
		{
			$max = max($max, (int) $paarung['runde']);
		}

		return $max;
	}

	/**
	 * Stellt die Einzelbilanzen der Spieler je Mannschaft zusammen.
	 *
	 * Grundlage für die Fortschrittstabelle und die Spielerstatistik. Je
	 * Mannschaft erscheinen zuerst die gemeldeten Spieler nach Rangnummer,
	 * dahinter Ersatzspieler aus anderen Mannschaften, die für sie angetreten
	 * sind. Kampflose Partien zählen bei Punkten und Partien mit, nicht aber
	 * bei Gegnerschnitt, Erwartung und Leistung — so hält es auch die
	 * DWZ-Auswertung.
	 *
	 * @param string $zahl Feld der Wertungszahl, mit der Gegnerschnitt, Erwartung
	 *                     und Leistung rechnen: „dwz“ (Vorgabe) oder „elo“. Die
	 *                     Schlüssel der Rückgabe heißen trotzdem dwzPartien und
	 *                     dwzPunkte, damit Templates nicht nach der Zahl fragen müssen.
	 *
	 * @return array<int, array<int, array<string, mixed>>> Mannschafts-ID => Liste von Zeilen
	 *                                                      (spieler, ersatz, ergebnisse,
	 *                                                      punkte, partien, prozent,
	 *                                                      gegnerschnitt, erwartung,
	 *                                                      leistung, dwzPartien)
	 */
	public function spielerbilanzen(string $zahl = 'dwz'): array
	{
		// Sammeln: Mannschaft => Spieler => Runde => Einzelergebnis
		$einsaetze = array();

		foreach ($this->paarungen as $paarung)
		{
			if (!$this->zaehlt($paarung))
			{
				continue;
			}

			foreach (array_values($paarung['bretter'] ?? array()) as $index => $brett)
			{
				$zeichen = (string) ($brett['ergebnis'] ?? '');
				$punkte = self::brett($zeichen);

				if (null === $punkte)
				{
					continue;
				}

				$teile = explode(':', $zeichen);
				$kampflos = \in_array($zeichen, self::KAMPFLOS, true);

				foreach (array(0 => array('heim', 'gast'), 1 => array('gast', 'heim')) as $seite => $rollen)
				{
					$spielerId = (int) ($brett[$rollen[0]] ?? 0);

					if ($spielerId <= 0)
					{
						continue;
					}

					$einsaetze[(int) $paarung[$rollen[0]]][$spielerId][(int) $paarung['runde']] = array
					(
						'zeichen'  => $teile[$seite],
						'wert'     => $punkte[$seite],
						'brett'    => $index + 1,
						'kampflos' => $kampflos,
						'gegner'   => (int) ($brett[$rollen[1]] ?? 0),
					);
				}
			}
		}

		$bilanzen = array();

		foreach ($this->mannschaften as $mannschaftId => $mannschaft)
		{
			$gemeldet = array();
			$ersatz = array();

			foreach ($this->spieler as $id => $spieler)
			{
				if ((int) $spieler['pid'] === (int) $mannschaftId)
				{
					$gemeldet[] = $id;
				}
			}

			foreach (array_keys($einsaetze[$mannschaftId] ?? array()) as $id)
			{
				if (!\in_array($id, $gemeldet, true) && isset($this->spieler[$id]))
				{
					$ersatz[] = $id;
				}
			}

			$nachRang = fn (int $a, int $b): int => ((int) $this->spieler[$a]['rang']) <=> ((int) $this->spieler[$b]['rang']);
			usort($gemeldet, $nachRang);
			usort($ersatz, $nachRang);

			$zeilen = array();

			foreach (array_merge($gemeldet, $ersatz) as $id)
			{
				$zeilen[] = $this->bilanz($this->spieler[$id], $einsaetze[$mannschaftId][$id] ?? array(), !\in_array($id, $gemeldet, true), $zahl);
			}

			$bilanzen[$mannschaftId] = $zeilen;
		}

		return $bilanzen;
	}

	/**
	 * Erwartungswert einer Partie nach der Wahrscheinlichkeitsformel der DWZ.
	 *
	 * @param int $eigen  Wertungszahl des Spielers
	 * @param int $gegner Wertungszahl des Gegners
	 *
	 * @return float Erwarteter Punktgewinn zwischen 0 und 1
	 */
	public static function erwartung(int $eigen, int $gegner): float
	{
		return 1 / (1 + 10 ** (($gegner - $eigen) / 400));
	}

	/**
	 * Berechnet die Turnierleistung.
	 *
	 * Gesucht ist die Wertungszahl, bei der die Summe der Erwartungswerte
	 * gegen die tatsächlichen Gegner genau die erzielten Punkte ergibt. Die
	 * Summe steigt streng mit der Zahl, deshalb genügt eine Intervallhalbierung.
	 * Bei 0 % oder 100 % gibt es keine endliche Lösung; dann kommt null zurück.
	 *
	 * @param array<int, int> $gegner Wertungszahlen der Gegner (nur gewertete Partien)
	 * @param float           $punkte Erzielte Punkte in genau diesen Partien
	 *
	 * @return int|null Die Leistung, gerundet; null ohne Partien oder bei 0 %/100 %
	 */
	public static function leistung(array $gegner, float $punkte): ?int
	{
		$anzahl = \count($gegner);

		if (0 === $anzahl || $punkte <= 0 || $punkte >= $anzahl)
		{
			return null;
		}

		$unten = min($gegner) - 1600;
		$oben = max($gegner) + 1600;

		for ($i = 0; $i < 60; ++$i)
		{
			$mitte = ($unten + $oben) / 2;
			$summe = 0.0;

			foreach ($gegner as $zahl)
			{
				$summe += 1 / (1 + 10 ** (($zahl - $mitte) / 400));
			}

			if ($summe < $punkte)
			{
				$unten = $mitte;
			}
			else
			{
				$oben = $mitte;
			}
		}

		return (int) round(($unten + $oben) / 2);
	}

	/**
	 * Rechnet die Rohwerte aller Mannschaften aus (ohne Rangfolge).
	 *
	 * Das Ergebnis wird zwischengespeichert, weil Tabelle, Kreuztabelle und
	 * Direktvergleich darauf zugreifen.
	 *
	 * @return array<int, array<string, mixed>> Mannschafts-ID => Kennzahlen
	 */
	private function werte(): array
	{
		if (null !== $this->werte)
		{
			return $this->werte;
		}

		$werte = array();

		foreach ($this->mannschaften as $id => $mannschaft)
		{
			$werte[$id] = array
			(
				'id'             => (int) $id,
				'title'          => (string) ($mannschaft['title'] ?? ''),
				'losnummer'      => (int) ($mannschaft['losnummer'] ?? 0),
				'zurueckgezogen' => !empty($mannschaft['zurueckgezogen']),
				'spiele'         => 0,
				'siege'          => 0,
				'remis'          => 0,
				'niederlagen'    => 0,
				'mp'             => 0.0,
				'mpGegen'        => 0.0,
				'bp'             => 0.0,
				'bpGegen'        => 0.0,
				'bw'             => 0.0,
			);
		}

		foreach ($this->paarungen as $paarung)
		{
			if (!$this->zaehlt($paarung))
			{
				continue;
			}

			$ergebnis = $this->ergebnis($paarung);

			if (null === $ergebnis)
			{
				continue;
			}

			$heim = (int) $paarung['heim'];
			$gast = (int) $paarung['gast'];
			$mp = $this->mannschaftspunkte($ergebnis);

			foreach (array(array($heim, 0), array($gast, 1)) as list($id, $seite))
			{
				$gegenSeite = 1 - $seite;
				++$werte[$id]['spiele'];
				$werte[$id]['bp'] += $ergebnis[$seite];
				$werte[$id]['bpGegen'] += $ergebnis[$gegenSeite];
				$werte[$id]['mp'] += $mp[$seite];
				$werte[$id]['mpGegen'] += $mp[$gegenSeite];

				if ($ergebnis[$seite] > $ergebnis[$gegenSeite])
				{
					++$werte[$id]['siege'];
				}
				elseif ($ergebnis[$seite] < $ergebnis[$gegenSeite])
				{
					++$werte[$id]['niederlagen'];
				}
				else
				{
					++$werte[$id]['remis'];
				}
			}

			// Berliner Wertung: Ein Sieg an Brett i zählt (Brettzahl + 1 - i)
			// Punkte, ein Remis die Hälfte. Manuelle Wertungen haben keine
			// Bretter und tragen deshalb nichts bei.
			if (!isset($paarung['manuellHeim'], $paarung['manuellGast']))
			{
				$anzahl = max((int) $this->einstellungen['bretter'], \count($paarung['bretter'] ?? array()));

				foreach (array_values($paarung['bretter'] ?? array()) as $index => $brett)
				{
					$punkte = self::brett($brett['ergebnis'] ?? null);

					if (null !== $punkte)
					{
						$gewicht = $anzahl - $index;
						$werte[$heim]['bw'] += $punkte[0] * $gewicht;
						$werte[$gast]['bw'] += $punkte[1] * $gewicht;
					}
				}
			}
		}

		return $this->werte = $werte;
	}

	/**
	 * Verteilt die Mannschaftspunkte nach den Einstellungen der Staffel.
	 *
	 * @param array{0:float, 1:float} $ergebnis Brettpunkte Heim und Gast
	 *
	 * @return array{0:float, 1:float} Mannschaftspunkte Heim und Gast
	 */
	private function mannschaftspunkte(array $ergebnis): array
	{
		$sieg = (float) $this->einstellungen['mpSieg'];
		$remis = (float) $this->einstellungen['mpRemis'];
		$niederlage = (float) $this->einstellungen['mpNiederlage'];

		if ($ergebnis[0] > $ergebnis[1])
		{
			return array($sieg, $niederlage);
		}

		if ($ergebnis[0] < $ergebnis[1])
		{
			return array($niederlage, $sieg);
		}

		return array($remis, $remis);
	}

	/**
	 * Liefert die gültigen Feinwertungen in eingestellter Reihenfolge.
	 *
	 * Unbekannte Schlüssel (etwa aus einer älteren Fassung) werden verworfen.
	 *
	 * @return array<int, string>
	 */
	private function feinwertung(): array
	{
		$liste = $this->einstellungen['feinwertung'];

		if (!\is_array($liste))
		{
			$liste = array();
		}

		return array_values(array_filter($liste, static fn ($k): bool => \in_array($k, self::FEINWERTUNGEN, true)));
	}

	/**
	 * Teilt eine Gruppe von Mannschaften rekursiv nach den Kriterien auf.
	 *
	 * Das erste Kriterium zerlegt die Gruppe in Untergruppen mit gleichem
	 * Wert (absteigend sortiert), jede Untergruppe wird mit den restlichen
	 * Kriterien weiter zerlegt. Der Direktvergleich wird dabei immer nur
	 * innerhalb der gerade punktgleichen Untergruppe berechnet — genau so,
	 * wie ihn die Turnierordnungen verstehen.
	 *
	 * @param array<int, int>    $ids       Mannschafts-IDs der Gruppe
	 * @param array<int, string> $kriterien Noch anzuwendende Kriterien
	 *
	 * @return array<int, array<int, int>> Geordnete Liste von Gruppen gleichrangiger Mannschaften
	 */
	private function ordne(array $ids, array $kriterien): array
	{
		if (\count($ids) <= 1 || array() === $kriterien)
		{
			return array() === $ids ? array() : array($ids);
		}

		$kriterium = array_shift($kriterien);
		$werte = $this->kriteriumswerte($kriterium, $ids);
		$gruppen = array();

		foreach ($ids as $id)
		{
			$gruppen[(string) round($werte[$id], 4)][] = $id;
		}

		uksort($gruppen, static fn ($a, $b): int => (float) $b <=> (float) $a);
		$ergebnis = array();

		foreach ($gruppen as $gruppe)
		{
			foreach ($this->ordne($gruppe, $kriterien) as $teil)
			{
				$ergebnis[] = $teil;
			}
		}

		return $ergebnis;
	}

	/**
	 * Berechnet die Werte eines Kriteriums für eine Gruppe.
	 *
	 * @param string          $kriterium mp, bp, bw, siege, dvmp (Mannschaftspunkte im
	 *                                   Direktvergleich) oder dvbp (Brettpunkte im
	 *                                   Direktvergleich)
	 * @param array<int, int> $ids       Mannschaften der Gruppe
	 *
	 * @return array<int, float> Mannschafts-ID => Wert
	 */
	private function kriteriumswerte(string $kriterium, array $ids): array
	{
		$werte = $this->werte();
		$ergebnis = array();

		if ('dvmp' !== $kriterium && 'dvbp' !== $kriterium)
		{
			foreach ($ids as $id)
			{
				$ergebnis[$id] = (float) $werte[$id][$kriterium];
			}

			return $ergebnis;
		}

		$gruppe = array_flip($ids);
		$ergebnis = array_fill_keys($ids, 0.0);

		foreach ($this->paarungen as $paarung)
		{
			$heim = (int) $paarung['heim'];
			$gast = (int) $paarung['gast'];

			if (!isset($gruppe[$heim], $gruppe[$gast]) || !$this->zaehlt($paarung))
			{
				continue;
			}

			$bp = $this->ergebnis($paarung);

			if (null === $bp)
			{
				continue;
			}

			$punkte = 'dvmp' === $kriterium ? $this->mannschaftspunkte($bp) : $bp;
			$ergebnis[$heim] += $punkte[0];
			$ergebnis[$gast] += $punkte[1];
		}

		return $ergebnis;
	}

	/**
	 * Fasst die Einsätze eines Spielers für eine Mannschaft zusammen.
	 *
	 * @param array<string, mixed>              $spieler   Stammdaten des Spielers
	 * @param array<int, array<string, mixed>>  $einsaetze Runde => Einzelergebnis
	 * @param bool                              $ersatz    true, wenn der Spieler für eine
	 *                                                     andere als seine eigene Mannschaft spielte
	 * @param string                            $zahl      Feld der Wertungszahl: „dwz“ oder „elo“
	 *
	 * @return array<string, mixed> Eine Zeile der Bilanz
	 */
	private function bilanz(array $spieler, array $einsaetze, bool $ersatz, string $zahl = 'dwz'): array
	{
		$punkte = 0.0;
		$gegnerZahlen = array();
		$gewertetePunkte = 0.0;
		$erwartung = 0.0;
		$eigen = (int) ($spieler[$zahl] ?? 0);

		ksort($einsaetze);

		foreach ($einsaetze as $einsatz)
		{
			$punkte += $einsatz['wert'];

			if ($einsatz['kampflos'])
			{
				continue;
			}

			$gegnerZahl = (int) ($this->spieler[$einsatz['gegner']][$zahl] ?? 0);

			if ($gegnerZahl <= 0)
			{
				continue;
			}

			$gegnerZahlen[] = $gegnerZahl;
			$gewertetePunkte += $einsatz['wert'];

			if ($eigen > 0)
			{
				$erwartung += self::erwartung($eigen, $gegnerZahl);
			}
		}

		$partien = \count($einsaetze);
		$dwzPartien = \count($gegnerZahlen);

		return array
		(
			'spieler'       => $spieler,
			'ersatz'        => $ersatz,
			'ergebnisse'    => $einsaetze,
			'punkte'        => $punkte,
			'partien'       => $partien,
			'prozent'       => $partien > 0 ? 100 * $punkte / $partien : null,
			'dwzPartien'    => $dwzPartien,
			'dwzPunkte'     => $gewertetePunkte,
			'gegnerschnitt' => $dwzPartien > 0 ? (int) round(array_sum($gegnerZahlen) / $dwzPartien) : null,
			'erwartung'     => $dwzPartien > 0 && $eigen > 0 ? $erwartung : null,
			'leistung'      => self::leistung($gegnerZahlen, $gewertetePunkte),
		);
	}
}

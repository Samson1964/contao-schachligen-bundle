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
 * Regeln für die Ansichten einer Staffel und ihre Adressen.
 *
 * Das Frontend-Modul zeigt je Aufruf genau eine Staffel und darin eine
 * Ansicht. Die Adresse folgt dem Schema, das Contao 4.13 und 5.x ohne eigene
 * Route verstehen: Der erste Pfadteil hinter dem Seitenalias wird zum
 * auto_item (Alias der Staffel), danach folgen Schlüssel-Wert-Paare.
 *
 *     /spielwiese/bl.html                        Startansicht (meist die Tabelle)
 *     /spielwiese/bl/ansicht/termine.html        Ansicht ohne Wert
 *     /spielwiese/bl/runde/3.html                eine Runde
 *     /spielwiese/bl/aufstellung/sc-viernheim.html  Meldeliste einer Mannschaft
 *     /spielwiese/bl/mannschaft/sc-viernheim.html   Mannschaftsseite
 *
 * Eine Ansicht ohne Wert („/bl/termine“) passt nicht in dieses Schema:
 * Contao läse „bl“ als Schlüssel mit dem Wert „termine“. Deshalb das feste
 * Paar „ansicht/…“. Frei von Contao, damit die Regeln getestet werden können.
 */
class Ansicht
{
	/**
	 * Ansichten ohne Wert, erreichbar über „ansicht/<name>“.
	 */
	public const OHNE_WERT = array('tabelle', 'kreuztabelle', 'termine', 'aufstellung', 'fortschritt', 'statistik');

	/**
	 * Welche Ansichten eine Ausgabe der Moduleinstellung freischaltet.
	 *
	 * „runden“ (Spielplan und Ergebnisse) ergibt die Terminübersicht und die
	 * Rundenseiten, „einzel“ nur die Rundenseiten (dort mit den Brettern).
	 */
	public const AUS_AUSGABE = array
	(
		'tabelle'      => array('tabelle'),
		'kreuztabelle' => array('kreuztabelle'),
		'runden'       => array('termine', 'runde'),
		'einzel'       => array('runde'),
		'meldelisten'  => array('aufstellung'),
		'fortschritt'  => array('fortschritt'),
		'statistik'    => array('statistik'),
	);

	/**
	 * Ermittelt die Ansichten, die ein Modul anbietet.
	 *
	 * Die Reihenfolge folgt der Reihenfolge der Ausgaben in der
	 * Moduleinstellung; sie bestimmt auch die Ansichtsnavigation. Die
	 * Mannschaftsseite steht immer zur Verfügung, weil Tabellen und
	 * Spielpläne auf sie verlinken.
	 *
	 * @param array<int, string> $ausgaben Gewählte Ausgaben des Moduls in ihrer Reihenfolge
	 *
	 * @return array<int, string> Ansichtsnamen ohne Doppelte, „mannschaft“ immer zuletzt
	 */
	public static function verfuegbar(array $ausgaben): array
	{
		$ansichten = array();

		foreach ($ausgaben as $ausgabe)
		{
			foreach (self::AUS_AUSGABE[$ausgabe] ?? array() as $ansicht)
			{
				if (!\in_array($ansicht, $ansichten, true))
				{
					$ansichten[] = $ansicht;
				}
			}
		}

		$ansichten[] = 'mannschaft';

		return $ansichten;
	}

	/**
	 * Bestimmt die Ansicht, die ohne weitere Angabe in der Adresse erscheint.
	 *
	 * @param array<int, string> $verfuegbar Ergebnis von verfuegbar()
	 *
	 * @return string|null Die erste Ansicht ohne Wert, null wenn das Modul
	 *                     keine solche anbietet (dann ist die erste Runde der
	 *                     Einstieg, sofern es Runden gibt)
	 */
	public static function start(array $verfuegbar): ?string
	{
		foreach ($verfuegbar as $ansicht)
		{
			if (\in_array($ansicht, self::OHNE_WERT, true))
			{
				return $ansicht;
			}
		}

		return null;
	}

	/**
	 * Ordnet jeder Mannschaft einer Staffel einen eindeutigen Alias zu.
	 *
	 * Grundlage ist das Feld „alias“; bei älteren Datensätzen, in denen es
	 * noch leer ist, wird er aus dem Namen gebildet. Kommt ein Alias in der
	 * Staffel doppelt vor, bekommt der spätere die Datensatz-ID angehängt.
	 *
	 * @param array<int, array<string, mixed>> $mannschaften Mannschaft-ID => Datensatz (title, alias)
	 *
	 * @return array<int, string> Mannschaft-ID => Alias
	 */
	public static function mannschaftsAliase(array $mannschaften): array
	{
		$aliase = array();

		foreach ($mannschaften as $id => $mannschaft)
		{
			$alias = trim((string) ($mannschaft['alias'] ?? ''));

			if ('' === $alias)
			{
				$alias = Format::slug((string) ($mannschaft['title'] ?? ''));
			}

			if ('' === $alias || \in_array($alias, $aliase, true))
			{
				$alias = ('' === $alias ? 'mannschaft' : $alias).'-'.$id;
			}

			$aliase[(int) $id] = $alias;
		}

		return $aliase;
	}

	/**
	 * Wertet die Parameter einer Adresse aus.
	 *
	 * Erlaubt ist höchstens einer der Schlüssel ansicht, runde, mannschaft
	 * und aufstellung. Alles, was nicht passt, ergibt null — das Modul
	 * antwortet dann mit „Seite nicht gefunden“, statt stillschweigend die
	 * Startansicht zu zeigen.
	 * Die Startansicht hat nur die kurze Adresse der Staffel; „ansicht/<start>“
	 * gilt als ungültig, damit es keine zwei Adressen für dieselbe Seite gibt.
	 *
	 * @param array<string, string|null> $wunsch     Werte der Schlüssel ansicht, runde,
	 *                                               mannschaft, aufstellung (null = nicht gesetzt)
	 * @param array<int, string>         $verfuegbar Ergebnis von verfuegbar()
	 * @param array<int, int>            $runden     Nummern der angesetzten Runden
	 * @param array<int, string>         $aliase     Ergebnis von mannschaftsAliase()
	 *
	 * @return array{ansicht:string, wert:int|string|null}|null Die gewählte Ansicht samt
	 *                                                         Rundennummer bzw. Mannschafts-ID,
	 *                                                         oder null bei ungültiger Adresse
	 */
	public static function aufloesen(array $wunsch, array $verfuegbar, array $runden, array $aliase): ?array
	{
		$gesetzt = array_filter($wunsch, static fn ($wert): bool => null !== $wert);

		if (\count($gesetzt) > 1)
		{
			return null;
		}

		if (array() === $gesetzt)
		{
			$start = self::start($verfuegbar);

			if (null !== $start)
			{
				return array('ansicht' => $start, 'wert' => null);
			}

			// Ohne Übersichten bleibt nur die erste Runde als Einstieg
			if (\in_array('runde', $verfuegbar, true) && array() !== $runden)
			{
				return array('ansicht' => 'runde', 'wert' => min($runden));
			}

			return null;
		}

		$schluessel = (string) array_key_first($gesetzt);
		$wert = (string) $gesetzt[$schluessel];

		switch ($schluessel)
		{
			case 'ansicht':
				return \in_array($wert, self::OHNE_WERT, true) && \in_array($wert, $verfuegbar, true) && $wert !== self::start($verfuegbar)
					? array('ansicht' => $wert, 'wert' => null)
					: null;

			case 'runde':
				// Nur Ziffern ohne führende Null, damit „/runde/03“ keine zweite Adresse für Runde 3 ist
				if (!\in_array('runde', $verfuegbar, true) || 1 !== preg_match('/^[1-9]\d*$/', $wert) || !\in_array((int) $wert, $runden, true))
				{
					return null;
				}

				return array('ansicht' => 'runde', 'wert' => (int) $wert);

			case 'mannschaft':
			case 'aufstellung':
				if (!\in_array($schluessel, $verfuegbar, true))
				{
					return null;
				}

				$id = array_search($wert, $aliase, true);

				return false === $id ? null : array('ansicht' => $schluessel, 'wert' => (int) $id);
		}

		return null;
	}

	/**
	 * Baut den Parameterteil einer Adresse (ohne Seitenalias und Endung).
	 *
	 * @param string          $liga    Alias der Staffel
	 * @param string|null     $ansicht Name der Ansicht; null oder die Startansicht
	 *                                 ergibt die kurze Adresse der Staffel
	 * @param int|string|null $wert    Rundennummer bzw. Mannschafts-Alias
	 * @param string|null     $start   Startansicht des Moduls (siehe start())
	 *
	 * @return string Zum Beispiel „/bl“, „/bl/runde/3“ oder „/bl/ansicht/termine“
	 */
	public static function pfad(string $liga, ?string $ansicht = null, $wert = null, ?string $start = null): string
	{
		$pfad = '/'.$liga;

		if (null === $ansicht || ($ansicht === $start && null === $wert))
		{
			return $pfad;
		}

		if (null === $wert || '' === (string) $wert)
		{
			return $pfad.'/ansicht/'.$ansicht;
		}

		return $pfad.'/'.$ansicht.'/'.$wert;
	}

	/**
	 * Bestimmt die Nachbarrunden für das Blättern auf einer Rundenseite.
	 *
	 * @param array<int, int> $runden Nummern der angesetzten Runden, beliebig sortiert
	 * @param int             $runde  Die gezeigte Runde
	 *
	 * @return array{zurueck:int|null, vor:int|null} Vorige und nächste Runde, null am Rand
	 */
	public static function nachbarn(array $runden, int $runde): array
	{
		sort($runden);
		$position = array_search($runde, $runden, true);

		if (false === $position)
		{
			return array('zurueck' => null, 'vor' => null);
		}

		return array
		(
			'zurueck' => $runden[$position - 1] ?? null,
			'vor'     => $runden[$position + 1] ?? null,
		);
	}
}

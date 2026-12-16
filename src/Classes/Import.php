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
 * Regeln für den CSV-Import von Meldelisten und Paarungen.
 *
 * Die Klasse prüft und übersetzt einzelne Zeilen; das Lesen und Schreiben der
 * Datenbank übernimmt Backend\Import. So lassen sich die Regeln ohne Contao
 * testen.
 *
 * Meldungen haben den Aufbau array(text, werte): text = Schlüssel in
 * $GLOBALS['TL_LANG']['tl_schachligen']['import'], werte = Platzhalter für
 * sprintf().
 */
class Import
{
	/**
	 * Spalten der Meldeliste: Feld in tl_schachligen_spieler => erlaubte
	 * (mit Csv::name() vereinheitlichte) Spaltennamen.
	 *
	 * „mannschaft“ ist kein Spielerfeld, sondern bestimmt die Mannschaft.
	 */
	public const MELDELISTE = array
	(
		'mannschaft' => array('mannschaft', 'team'),
		'rang'       => array('rang', 'rangnummer', 'nr'),
		'titel'      => array('titel', 'fidetitel'),
		'akadTitel'  => array('akadtitel', 'akademischertitel'),
		'nachname'   => array('nachname', 'name'),
		'vorname'    => array('vorname'),
		'dwz'        => array('dwz'),
		'dwzIndex'   => array('index', 'dwzindex'),
		'elo'        => array('elo'),
		'fideId'     => array('fideid', 'fide'),
		'zps'        => array('zps'),
		'land'       => array('land', 'föderation', 'foederation', 'föd', 'fed'),
	);

	/**
	 * Feste Spalten der Paarungen; die Brettspalten erkennt brettspalte().
	 */
	public const PAARUNGEN = array
	(
		'runde'   => array('runde', 'rd'),
		'datum'   => array('datum'),
		'uhrzeit' => array('uhrzeit', 'zeit', 'beginn'),
		'heim'    => array('heim', 'heimlos', 'heimmannschaft'),
		'gast'    => array('gast', 'gastlos', 'gastmannschaft'),
	);

	/**
	 * Zulässige FIDE-Titel, wie im Auswahlfeld der Spielermaske.
	 */
	public const FIDE_TITEL = array('GM', 'IM', 'FM', 'CM', 'WGM', 'WIM', 'WFM', 'WCM');

	/**
	 * Ordnet die Spalten einer Datei den Feldern zu.
	 *
	 * @param array<int, string>                $spalten Vereinheitlichte Spaltennamen der Datei
	 * @param array<string, array<int, string>> $schema  MELDELISTE oder PAARUNGEN
	 *
	 * @return array<string, string> Feld => Spaltenname, nur für vorhandene Spalten
	 */
	public static function zuordnung(array $spalten, array $schema): array
	{
		$zuordnung = array();

		foreach ($schema as $feld => $namen)
		{
			foreach ($namen as $name)
			{
				if (\in_array($name, $spalten, true))
				{
					$zuordnung[$feld] = $name;
					break;
				}
			}
		}

		return $zuordnung;
	}

	/**
	 * Erkennt eine Brettspalte der Paarungen.
	 *
	 * Erlaubt sind „h1“, „e1“, „g1“, die ausgeschriebenen Formen „heim1“,
	 * „ergebnis1“ (auch „erg1“), „gast1“ und die Formen mit vorangestellter
	 * Nummer wie „Brett 1 Heim“ („brett1heim“, „1heim“).
	 *
	 * @param string $spalte Vereinheitlichter Spaltenname
	 *
	 * @return array{0: int, 1: string}|null Brettnummer (ab 1) und Teil
	 *                                       ("heim", "ergebnis", "gast"),
	 *                                       null bei einer anderen Spalte
	 */
	public static function brettspalte(string $spalte): ?array
	{
		$teile = array('h' => 'heim', 'heim' => 'heim', 'e' => 'ergebnis', 'erg' => 'ergebnis', 'ergebnis' => 'ergebnis', 'g' => 'gast', 'gast' => 'gast');

		if (preg_match('/^(heim|h|ergebnis|erg|e|gast|g)(\d{1,2})$/', $spalte, $m) || preg_match('/^(?:brett)?(\d{1,2})(heim|h|ergebnis|erg|e|gast|g)$/', $spalte, $n))
		{
			list($teil, $nummer) = isset($m[1]) ? array($m[1], $m[2]) : array($n[2], $n[1]);

			return (int) $nummer > 0 ? array((int) $nummer, $teile[$teil]) : null;
		}

		return null;
	}

	/**
	 * Prüft eine Zeile der Meldeliste und wandelt sie in Spielerfelder um.
	 *
	 * Übernommen werden nur Felder, deren Spalte es in der Datei gibt — eine
	 * Datei ohne DWZ-Spalte lässt die DWZ vorhandener Spieler unberührt.
	 * Ist kein akademischer Titel angegeben (Spalte fehlt oder leer), wird
	 * er wie bei der Migration vom Anfang des Vornamens abgetrennt.
	 *
	 * @param array<string, string> $werte     Die Werte der Zeile (Spaltenname => Wert)
	 * @param array<string, string> $zuordnung Ergebnis von zuordnung() mit MELDELISTE
	 *
	 * @return array{felder: array<string, int|string>, mannschaft: string, fehler: array<int, array{0: string, 1: array<int, mixed>}>}
	 *         Die Spielerfelder, der Eintrag der Mannschaftsspalte und die Fehler
	 *         (leer, wenn die Zeile übernommen werden kann)
	 */
	public static function spieler(array $werte, array $zuordnung): array
	{
		$felder = array();
		$fehler = array();
		$wert = static fn (string $feld): string => isset($zuordnung[$feld]) ? trim((string) ($werte[$zuordnung[$feld]] ?? '')) : '';

		foreach (array_keys(self::MELDELISTE) as $feld)
		{
			if ('mannschaft' === $feld || !isset($zuordnung[$feld]))
			{
				continue;
			}

			$inhalt = $wert($feld);

			switch ($feld)
			{
				case 'rang':
				case 'dwz':
				case 'dwzIndex':
				case 'elo':
				case 'fideId':
					if ('' !== $inhalt && 1 !== preg_match('/^\d+$/', $inhalt))
					{
						$fehler[] = array('keineZahl', array($zuordnung[$feld], $inhalt));
						continue 2;
					}

					$felder[$feld] = (int) $inhalt;
					break;

				case 'titel':
					$inhalt = strtoupper($inhalt);

					if ('' !== $inhalt && !\in_array($inhalt, self::FIDE_TITEL, true))
					{
						$fehler[] = array('titelUnbekannt', array($inhalt));
						continue 2;
					}

					$felder[$feld] = $inhalt;
					break;

				case 'land':
					if ('' !== $inhalt && 1 !== preg_match('/^[A-Za-z]{3}$/', $inhalt))
					{
						$fehler[] = array('landUngueltig', array($inhalt));
						continue 2;
					}

					$felder[$feld] = strtoupper($inhalt);
					break;

				default:
					$felder[$feld] = $inhalt;
			}
		}

		// Ist die Rangnummer keine Zahl, steht der Fehler schon oben
		if (!isset($zuordnung['rang']) || (isset($felder['rang']) && $felder['rang'] <= 0))
		{
			$fehler[] = array('rangFehlt', array());
		}

		if ('' === ($felder['nachname'] ?? ''))
		{
			$fehler[] = array('nachnameFehlt', array());
		}

		if ('' === ($felder['akadTitel'] ?? '') && isset($felder['vorname']))
		{
			$geteilt = Format::akadTitelTrennen((string) $felder['vorname']);

			if ('' !== $geteilt['akadTitel'])
			{
				$felder['akadTitel'] = $geteilt['akadTitel'];
				$felder['vorname'] = $geteilt['vorname'];
			}
		}

		return array('felder' => $felder, 'mannschaft' => $wert('mannschaft'), 'fehler' => $fehler);
	}

	/**
	 * Liest eine Zeile der Paarungen.
	 *
	 * Mannschaften werden noch nicht aufgelöst (dafür mannschaftFinden()),
	 * Spieler noch nicht über ihre Rangnummer gesucht (spielerNachRang()).
	 *
	 * @param array<string, string> $werte     Die Werte der Zeile
	 * @param array<string, string> $zuordnung Ergebnis von zuordnung() mit PAARUNGEN
	 * @param array<string, array{0: int, 1: string}> $brettspalten Spaltenname => Ergebnis von brettspalte()
	 * @param int                   $bretter   Brettzahl der Staffel
	 *
	 * @return array{runde: int, datum: int|string|null, uhrzeit: string|null, heim: string, gast: string, bretter: array<int, array<string, int|string>>, fehler: array<int, array{0: string, 1: array<int, mixed>}>}
	 *         datum und uhrzeit sind null, wenn die Spalte fehlt (dann bleibt der
	 *         gespeicherte Wert); bretter ist nach Brettnummer ab 1 geschlüsselt
	 *         und enthält je Brett nur die Teile (heim, gast als Rangnummer;
	 *         ergebnis) aus vorhandenen Spalten
	 */
	public static function paarung(array $werte, array $zuordnung, array $brettspalten, int $bretter): array
	{
		$fehler = array();
		$wert = static fn (string $feld): string => isset($zuordnung[$feld]) ? trim((string) ($werte[$zuordnung[$feld]] ?? '')) : '';

		$runde = $wert('runde');

		if (1 !== preg_match('/^[1-9]\d{0,2}$/', $runde))
		{
			$fehler[] = array('rundeUngueltig', array($runde));
		}

		$datum = null;

		if (isset($zuordnung['datum']))
		{
			$datum = self::datum($wert('datum'));

			if (null === $datum)
			{
				$fehler[] = array('datumUngueltig', array($wert('datum')));
			}
		}

		$uhrzeit = null;

		if (isset($zuordnung['uhrzeit']))
		{
			$uhrzeit = $wert('uhrzeit');

			if ('' !== $uhrzeit && 1 !== preg_match('/^([01]?\d|2[0-3])[:.][0-5]\d$/', $uhrzeit))
			{
				$fehler[] = array('uhrzeitUngueltig', array($uhrzeit));
			}

			$uhrzeit = '' === $uhrzeit ? '' : str_pad(str_replace('.', ':', $uhrzeit), 5, '0', STR_PAD_LEFT);
		}

		foreach (array('heim', 'gast') as $seite)
		{
			if ('' === $wert($seite))
			{
				$fehler[] = array('mannschaftFehlt', array($seite));
			}
		}

		$liste = array();

		foreach ($brettspalten as $spalte => list($nummer, $teil))
		{
			$inhalt = trim((string) ($werte[$spalte] ?? ''));

			if ($nummer > $bretter)
			{
				if ('' !== $inhalt)
				{
					$fehler[] = array('brettZuViel', array($nummer, $bretter));
				}

				continue;
			}

			if ('ergebnis' === $teil)
			{
				$ergebnis = self::ergebnis($inhalt);

				if (null === $ergebnis)
				{
					$fehler[] = array('ergebnisUnbekannt', array($nummer, $inhalt));
					continue;
				}

				$liste[$nummer]['ergebnis'] = $ergebnis;
				continue;
			}

			if ('' !== $inhalt && 1 !== preg_match('/^\d+$/', $inhalt))
			{
				$fehler[] = array('rangUngueltig', array($nummer, $inhalt));
				continue;
			}

			$liste[$nummer][$teil] = (int) $inhalt;
		}

		ksort($liste);

		return array
		(
			'runde'   => (int) $runde,
			'datum'   => $datum,
			'uhrzeit' => $uhrzeit,
			'heim'    => $wert('heim'),
			'gast'    => $wert('gast'),
			'bretter' => $liste,
			'fehler'  => $fehler,
		);
	}

	/**
	 * Vereinheitlicht ein Brettergebnis.
	 *
	 * Erkannt werden die Schreibweisen der Ergebnisdienste und
	 * Tabellenkalkulationen: Trenner Doppelpunkt, Bindestrich oder
	 * Schrägstrich, Remis als „½“, „0,5“, „0.5“ oder „1/2“ je Seite, kampflos
	 * als „+“ und „-“. Ein einzelnes „=“ oder „remis“ ist ein Remis.
	 *
	 * @param string $text Das Ergebnis aus der Datei
	 *
	 * @return string|null Einer der Schlüssel aus Auswertung::ERGEBNISSE, '' für
	 *                     ein leeres Feld, null für Unlesbares
	 */
	public static function ergebnis(string $text): ?string
	{
		$text = str_replace(array(' ', '–'), array('', '-'), trim($text));

		if ('' === $text)
		{
			return '';
		}

		// Kampflos ohne Trenner, wie manche Ergebnisdienste es schreiben
		$kurz = array('+-' => '+:-', '-+' => '-:+', '--' => '-:-');

		if (isset($kurz[$text]))
		{
			return $kurz[$text];
		}

		if ('=' === $text || 'remis' === strtolower($text) || '1/2-1/2' === $text || '1/2:1/2' === $text)
		{
			return '½:½';
		}

		if (1 !== preg_match('/^(1|0|½|0[.,]5|\+|-)[:\-\/](1|0|½|0[.,]5|\+|-)$/u', $text, $m))
		{
			return null;
		}

		$seite = static fn (string $s): string => \in_array($s, array('0.5', '0,5'), true) ? '½' : $s;
		$ergebnis = $seite($m[1]).':'.$seite($m[2]);

		return \in_array($ergebnis, array('1:0', '½:½', '0:1', '+:-', '-:+', '-:-'), true) ? $ergebnis : null;
	}

	/**
	 * Wandelt ein Datum in einen Zeitstempel (Mitternacht, Serverzeit).
	 *
	 * @param string $text „TT.MM.JJJJ“ (auch einstellige Tag- und Monatszahlen
	 *                     und zweistelliges Jahr) oder „JJJJ-MM-TT“
	 *
	 * @return int|string|null Der Zeitstempel, '' für ein leeres Feld,
	 *                         null für ein ungültiges Datum
	 */
	public static function datum(string $text)
	{
		$text = trim($text);

		if ('' === $text)
		{
			return '';
		}

		if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{2}|\d{4})$/', $text, $m))
		{
			list(, $tag, $monat, $jahr) = $m;
			$jahr = 2 === \strlen($jahr) ? 2000 + (int) $jahr : (int) $jahr;
		}
		elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m))
		{
			list(, $jahr, $monat, $tag) = $m;
		}
		else
		{
			return null;
		}

		return checkdate((int) $monat, (int) $tag, (int) $jahr) ? (int) mktime(0, 0, 0, (int) $monat, (int) $tag, (int) $jahr) : null;
	}

	/**
	 * Sucht eine Mannschaft der Staffel.
	 *
	 * Eine Zahl ist die Losnummer, alles andere der Name (ohne Rücksicht auf
	 * Groß- und Kleinschreibung und mehrfache Leerzeichen).
	 *
	 * @param string                                  $text         Eintrag aus der Datei
	 * @param array<int, array{title: string, losnummer: int}> $mannschaften Mannschaft-ID => Datensatz
	 *
	 * @return int|null Die ID, oder null wenn es keine oder mehrere passende gibt
	 */
	public static function mannschaftFinden(string $text, array $mannschaften): ?int
	{
		$text = trim($text);
		$treffer = array();

		foreach ($mannschaften as $id => $mannschaft)
		{
			$passt = 1 === preg_match('/^\d+$/', $text)
				? (int) $mannschaft['losnummer'] === (int) $text
				: self::vergleichsname((string) $mannschaft['title']) === self::vergleichsname($text);

			if ($passt)
			{
				$treffer[] = (int) $id;
			}
		}

		return 1 === \count($treffer) ? $treffer[0] : null;
	}

	/**
	 * Sucht einen Spieler über seine Rangnummer.
	 *
	 * Zuerst in der eigenen Mannschaft, dann in den Mannschaften, aus denen
	 * Ersatzspieler kommen dürfen (in deren Reihenfolge) — so wie die
	 * Auswahlliste der Paarungsmaske.
	 *
	 * @param int                         $rang       Rangnummer aus der Datei
	 * @param array<int, int>             $reihenfolge Mannschaft-IDs: zuerst die eigene,
	 *                                                dann die Ersatzmannschaften
	 * @param array<int, array<int, int>> $raenge     Mannschaft-ID => (Rangnummer => Spieler-ID)
	 *
	 * @return int|null Die Spieler-ID, oder null wenn niemand diese Nummer hat
	 */
	public static function spielerNachRang(int $rang, array $reihenfolge, array $raenge): ?int
	{
		foreach ($reihenfolge as $mannschaft)
		{
			if (isset($raenge[$mannschaft][$rang]))
			{
				return $raenge[$mannschaft][$rang];
			}
		}

		return null;
	}

	/**
	 * Vereinheitlicht einen Mannschaftsnamen zum Vergleich.
	 *
	 * @param string $name Der Name
	 *
	 * @return string Kleingeschrieben, Leerraum zu einem Leerzeichen zusammengefasst
	 */
	private static function vergleichsname(string $name): string
	{
		return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)), 'UTF-8');
	}
}

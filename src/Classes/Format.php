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
 * Formatiert Punktzahlen und Werte für die Ausgabe.
 *
 * Frei von Contao, damit die Templates wie die Tests dieselben Regeln nutzen.
 */
class Format
{
	/**
	 * Schreibt Brettpunkte mit Bruchzeichen, wie im Schach üblich.
	 *
	 * Aus 4.5 wird "4½", aus 0.5 wird "½", aus 3.0 wird "3". Werte, die keine
	 * Vielfachen von ½ sind (nur bei manueller Wertung denkbar), erscheinen mit
	 * Dezimalkomma.
	 *
	 * @param float|null $wert Die Punktzahl; null steht für "nicht gespielt"
	 *
	 * @return string Formatierte Zahl oder Leerstring bei null
	 */
	public static function punkte(?float $wert): string
	{
		if (null === $wert)
		{
			return '';
		}

		$ganz = floor($wert);
		$rest = $wert - $ganz;

		if (abs($rest) < 0.0001)
		{
			return (string) (int) $ganz;
		}

		if (abs($rest - 0.5) < 0.0001)
		{
			return ($ganz > 0 ? (string) (int) $ganz : '').'½';
		}

		return self::dezimal($wert, 2);
	}

	/**
	 * Schreibt eine Zahl mit Dezimalkomma und fester Stellenzahl.
	 *
	 * @param float|null $wert    Die Zahl; null ergibt einen Leerstring
	 * @param int        $stellen Zahl der Nachkommastellen, 0 bis 4
	 *
	 * @return string Zum Beispiel "43,0"
	 */
	public static function dezimal(?float $wert, int $stellen = 1): string
	{
		if (null === $wert)
		{
			return '';
		}

		return number_format($wert, $stellen, ',', '.');
	}

	/**
	 * Formatiert ein Mannschaftsergebnis aus zwei Brettpunktsummen.
	 *
	 * @param array{0:float, 1:float}|null $ergebnis Heim- und Gastpunkte oder null
	 *
	 * @return string Zum Beispiel "4½ : 3½", Leerstring wenn nicht gespielt
	 */
	public static function ergebnis(?array $ergebnis): string
	{
		if (null === $ergebnis)
		{
			return '';
		}

		return self::punkte((float) $ergebnis[0]).' : '.self::punkte((float) $ergebnis[1]);
	}

	/**
	 * Wandelt einen Text in einen URL-tauglichen Alias.
	 *
	 * Umlaute werden ausgeschrieben, alles außer Buchstaben und Ziffern wird
	 * zum Bindestrich. Aus „Klasse 1.1 (Süd)“ wird „klasse-1-1-sued“, aus
	 * „Bundesliga 2025/26“ wird „bundesliga-2025-26“. Eine eigene kleine
	 * Umschrift statt des Slug-Dienstes, weil dessen Einstellungen in 4.13 und
	 * 5.7 auseinanderlaufen und die Regel auch ohne Contao (Tests) gelten soll.
	 *
	 * @param string $text Beliebiger Text in UTF-8
	 *
	 * @return string Alias aus a-z, 0-9 und Bindestrichen, ggf. leer
	 */
	public static function slug(string $text): string
	{
		$text = mb_strtolower($text, 'UTF-8');
		$text = strtr($text, array('ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a'));
		$text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);

		return trim($text, '-');
	}

	/**
	 * Setzt Titel und Saison eines Wettbewerbs zu einer Anzeige zusammen.
	 *
	 * Die Saison wird nur angehängt, wenn sie nicht schon im Titel steht. Viele
	 * Wettbewerbe heißen ohnehin „Schachbundesliga 2025/26“; ohne diese Prüfung
	 * erschiene die Saison doppelt. Als gleichwertig gelten die üblichen
	 * Schreibweisen einer Doppelsaison: „2025/26“, „2025-26“, „2025–26“,
	 * „2025/2026“ und dieselben mit Leerzeichen um das Trennzeichen. Eine Saison
	 * aus einem einzelnen Jahr („2026“) gilt als enthalten, wenn das Jahr als
	 * eigene Zahl im Titel steht. Alles andere wird als Text ohne Rücksicht auf
	 * Groß- und Kleinschreibung gesucht.
	 *
	 * @param string $titel  Titel des Wettbewerbs, darf leer sein
	 * @param string $saison Inhalt des Feldes „Saison“, darf leer sein
	 *
	 * @return string Zum Beispiel „Berliner Mannschaftsmeisterschaft 2026/27“;
	 *                ohne Saison nur der Titel, ohne Titel nur die Saison
	 */
	public static function wettbewerbstitel(string $titel, string $saison): string
	{
		return trim(trim($titel).' '.self::saisonZusatz($titel, $saison));
	}

	/**
	 * Liefert die Saison, sofern sie hinter dem Titel noch fehlt.
	 *
	 * Für Templates, die Titel und Saison getrennt auszeichnen (etwa die
	 * Saison in einem eigenen span). Die Regeln sind dieselben wie bei
	 * wettbewerbstitel().
	 *
	 * @param string $titel  Titel des Wettbewerbs, darf leer sein
	 * @param string $saison Inhalt des Feldes „Saison“, darf leer sein
	 *
	 * @return string Die bereinigte Saison, oder ein Leerstring, wenn sie fehlt
	 *                oder schon im Titel steht
	 */
	public static function saisonZusatz(string $titel, string $saison): string
	{
		$saison = trim($saison);

		if ('' === $saison || self::saisonImTitel(trim($titel), $saison))
		{
			return '';
		}

		return $saison;
	}

	/**
	 * Prüft, ob eine Saison in irgendeiner üblichen Schreibweise im Titel steht.
	 *
	 * @param string $titel  Titel des Wettbewerbs
	 * @param string $saison Nicht leere Saison, z. B. „2025/26“ oder „2026“
	 *
	 * @return bool true, wenn der Titel die Saison schon enthält
	 */
	private static function saisonImTitel(string $titel, string $saison): bool
	{
		// Doppelsaison: Startjahr vierstellig, Endjahr zwei- oder vierstellig
		if (preg_match('/^(\d{4})\s*[\/\-–]\s*(\d{2}|\d{4})$/u', $saison, $teile))
		{
			$ende = substr($teile[2], -2);
			$jahrhundert = substr((string) ((int) $teile[1] + 1), 0, 2);
			$muster = '/(?<!\d)'.$teile[1].'\s*[\/\-–]\s*(?:'.$ende.'|'.$jahrhundert.$ende.')(?!\d)/u';

			return 1 === preg_match($muster, $titel);
		}

		if (preg_match('/^\d{4}$/', $saison))
		{
			return 1 === preg_match('/(?<!\d)'.$saison.'(?!\d)/', $titel);
		}

		return false !== mb_stripos($titel, $saison, 0, 'UTF-8');
	}
	/**
	 * Trennt akademische Titel vom Anfang eines Vornamens ab.
	 *
	 * Vor Version 0.4 gab es kein Feld für „Dr.“ oder „Prof. Dr.“; beim Erfassen
	 * landete der Titel deshalb im Vornamen („Prof. Dr. Christian“). Erkannt
	 * werden beliebige Folgen aus „Prof.“, „Dr.“ samt Zusätzen wie „Dr.-Ing.“,
	 * „Dr. med.“ oder „Dr. h. c.“ am Anfang. Was danach kommt, bleibt Vorname.
	 *
	 * @param string $vorname Der Vorname, wie er gespeichert ist
	 *
	 * @return array{akadTitel: string, vorname: string} Titel (leer, wenn keiner
	 *                                                   gefunden wurde) und der
	 *                                                   bereinigte Vorname
	 */
	public static function akadTitelTrennen(string $vorname): array
	{
		$muster = '/^((?:(?:Prof\.|Dr\.(?:-[A-Za-zÄÖÜäöü]+\.)?(?:\s+(?:med|rer|nat|phil|jur|oec|pol|h|c|habil|sc|paed|theol|dent|vet)\.)*)\s*)+)(.*)$/u';

		if (!preg_match($muster, trim($vorname), $teile))
		{
			return array('akadTitel' => '', 'vorname' => trim($vorname));
		}

		return array('akadTitel' => trim((string) preg_replace('/\s+/u', ' ', $teile[1])), 'vorname' => trim($teile[2]));
	}

	/**
	 * Schreibt einen Spieler für Listen im Backend: Nachname zuerst.
	 *
	 * Reihenfolge FIDE-Titel, Nachname, akademischer Titel, Vorname, also
	 * „IM Mann, Prof. Dr. Christian“. So bleibt die Liste nach Nachnamen lesbar.
	 *
	 * @param array<string, mixed> $spieler Datensatz mit titel, akadTitel, nachname, vorname;
	 *                                      fehlende Schlüssel gelten als leer
	 *
	 * @return string Der Name, ohne HTML
	 */
	public static function spielerBackend(array $spieler): string
	{
		$vorname = trim(($spieler['akadTitel'] ?? '').' '.($spieler['vorname'] ?? ''));
		$titel = (string) ($spieler['titel'] ?? '');

		return trim(('' !== $titel ? $titel.' ' : '').($spieler['nachname'] ?? '').('' !== $vorname ? ', '.$vorname : ''));
	}

	/**
	 * Liest die Rundentermine aus dem Textfeld einer Staffel.
	 *
	 * Erwartet je Zeile ein Datum im Format TT.MM.JJJJ (auch mit
	 * einstelligem Tag oder Monat). Leere oder unlesbare Zeilen ergeben einen
	 * leeren Eintrag, damit die Zählung der Runden nicht verrutscht.
	 *
	 * @param string $text Inhalt des Feldes rundentermine
	 *
	 * @return array<int, int|string> Index 0 = Runde 1; Zeitstempel (Mitternacht,
	 *                                Zeitzone des Servers) oder Leerstring
	 */
	public static function rundentermine(string $text): array
	{
		if ('' === trim($text))
		{
			return array();
		}

		$termine = array();

		foreach (preg_split('/\R/', trim($text)) ?: array() as $zeile)
		{
			if (preg_match('/^\s*(\d{1,2})\.(\d{1,2})\.(\d{4})/', $zeile, $treffer))
			{
				$termine[] = (int) mktime(0, 0, 0, (int) $treffer[2], (int) $treffer[1], (int) $treffer[3]);
			}
			else
			{
				$termine[] = '';
			}
		}

		return $termine;
	}

	/**
	 * Bestimmt das häufigste Datum unter mehreren Paarungen einer Runde.
	 *
	 * Ersatz für den Rundentermin, wenn die Staffel keinen kennt. Das erste
	 * angelegte Datum taugt dafür nicht: In der 2. Bundesliga Nord lagen die
	 * Kämpfe der 3. Runde 2025/26 zwischen November und Februar, und die
	 * zuerst angelegte Paarung war die verlegte. Bei Gleichstand gewinnt das
	 * frühere Datum.
	 *
	 * @param array<int, int|string> $daten Zeitstempel der Paarungen; leere Werte zählen nicht
	 *
	 * @return int|string Der Zeitstempel, oder Leerstring ohne jedes Datum
	 */
	public static function haeufigstesDatum(array $daten)
	{
		$anzahl = array();

		foreach ($daten as $datum)
		{
			if ('' !== (string) $datum && (int) $datum !== 0)
			{
				$anzahl[(int) $datum] = ($anzahl[(int) $datum] ?? 0) + 1;
			}
		}

		if (array() === $anzahl)
		{
			return '';
		}

		ksort($anzahl);

		return (int) array_search(max($anzahl), $anzahl, true);
	}
}

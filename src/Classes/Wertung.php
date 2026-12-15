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
 * Legt fest, welche Wertungszahlen (DWZ, Elo) eine Ausgabe zeigt.
 *
 * Die Einstellung kommt aus dem Modulfeld „schachligen_wertung“ und gilt für
 * alle Ausgaben eines Moduls gleich: Einzelergebnisse, Meldelisten,
 * Fortschrittstabelle und Spielerstatistik. Frei von Contao, damit Modul,
 * Templates und Tests dieselben Regeln nutzen.
 */
class Wertung
{
	/**
	 * Erlaubte Einstellungen in der Reihenfolge der Auswahlliste.
	 *
	 * - dwz:    nur DWZ
	 * - elo:    nur Elo
	 * - beide:  DWZ und Elo in zwei Spalten
	 * - dwzElo: eine Spalte mit der DWZ, ersatzweise der Elo
	 */
	public const MODI = array('beide', 'dwz', 'elo', 'dwzElo');

	/**
	 * Gilt, wenn das Modul noch keinen Wert gespeichert hat.
	 *
	 * „beide“ entspricht dem, was Meldelisten und Fortschrittstabelle vor
	 * Einführung der Einstellung zeigten.
	 */
	public const VORGABE = 'beide';

	/**
	 * Bereinigt einen gespeicherten Wert.
	 *
	 * @param string|null $modus Wert aus der Datenbank; leer oder unbekannt bei
	 *                           Modulen aus der Zeit vor der Einstellung
	 *
	 * @return string Einer der Werte aus MODI
	 */
	public static function modus(?string $modus): string
	{
		return \in_array($modus, self::MODI, true) ? $modus : self::VORGABE;
	}

	/**
	 * Liefert die Spalten, die eine Ausgabe für eine Einstellung zeigt.
	 *
	 * @param string $modus Einer der Werte aus MODI; Unbekanntes gilt als VORGABE
	 *
	 * @return array<int, string> Spaltenschlüssel in Anzeigereihenfolge:
	 *                            „dwz“, „elo“ oder „dwzElo“
	 */
	public static function spalten(string $modus): array
	{
		switch (self::modus($modus))
		{
			case 'dwz':
				return array('dwz');

			case 'elo':
				return array('elo');

			case 'dwzElo':
				return array('dwzElo');

			default:
				return array('dwz', 'elo');
		}
	}

	/**
	 * Liefert den Inhalt einer Wertungsspalte für einen Spieler.
	 *
	 * In der Spalte „dwzElo“ steht die DWZ; nur wenn der Spieler keine hat,
	 * rückt die Elo nach und wird als Ersatz gekennzeichnet, damit niemand sie
	 * für eine DWZ hält.
	 *
	 * @param array<string, mixed>|null $spieler Datensatz aus tl_schachligen_spieler
	 *                                           oder null bei leerem Brett
	 * @param string                    $spalte  „dwz“, „elo“ oder „dwzElo“
	 * @param bool                      $index   Bei der DWZ den Index anhängen
	 *                                           („2450-123“), wie in der Meldeliste
	 *
	 * @return array{text:string, ersatz:bool} Anzeigetext (leer, wenn keine Zahl
	 *                                         vorliegt) und ob es eine Ersatz-Elo ist
	 */
	public static function zelle(?array $spieler, string $spalte, bool $index = false): array
	{
		$leer = array('text' => '', 'ersatz' => false);

		if (null === $spieler)
		{
			return $leer;
		}

		$dwz = (int) ($spieler['dwz'] ?? 0);
		$elo = (int) ($spieler['elo'] ?? 0);
		$dwzText = $dwz > 0 ? $dwz.($index && (int) ($spieler['dwzIndex'] ?? 0) > 0 ? '-'.(int) $spieler['dwzIndex'] : '') : '';

		switch ($spalte)
		{
			case 'dwz':
				return array('text' => $dwzText, 'ersatz' => false);

			case 'elo':
				return array('text' => $elo > 0 ? (string) $elo : '', 'ersatz' => false);

			case 'dwzElo':
				if ('' !== $dwzText)
				{
					return array('text' => $dwzText, 'ersatz' => false);
				}

				return $elo > 0 ? array('text' => (string) $elo, 'ersatz' => true) : $leer;

			default:
				return $leer;
		}
	}

	/**
	 * Bestimmt die Zahl, mit der die Spielerstatistik rechnet.
	 *
	 * Gegnerschnitt, Erwartung und Leistung beruhen auf Elo nur dann, wenn das
	 * Modul ausschließlich Elo zeigt. In allen anderen Einstellungen bleibt es
	 * bei der DWZ; eine Mischung aus beiden Zahlen in einem Schnitt wäre
	 * nicht aussagekräftig.
	 *
	 * @param string $modus Einer der Werte aus MODI
	 *
	 * @return string Feldname „dwz“ oder „elo“
	 */
	public static function rechenzahl(string $modus): string
	{
		return 'elo' === self::modus($modus) ? 'elo' : 'dwz';
	}
}

<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Tests\Classes;

use PHPUnit\Framework\TestCase;
use Schachbulle\ContaoSchachligenBundle\Classes\Pruefung;

/**
 * Prüft die Plausibilitätsregeln für Paarungen.
 */
class PruefungTest extends TestCase
{
	/**
	 * Eine einwandfreie Paarung ergibt weder Fehler noch Warnungen.
	 */
	public function testSauber(): void
	{
		$paarung = $this->paarung(1, 1, 2, array(array(11, '1:0', 21), array(12, '½:½', 22)));

		$this->assertSame(array(), Pruefung::fehler($paarung, $this->kontext()));
		$this->assertSame(array(), Pruefung::warnungen($paarung, $this->kontext()));
	}

	/**
	 * Heim und Gast dürfen nicht dieselbe Mannschaft sein.
	 */
	public function testGleicheMannschaft(): void
	{
		$this->assertSame(array('gleicheMannschaft'), $this->texte(Pruefung::fehler($this->paarung(1, 1, 1, array()), $this->kontext())));
	}

	/**
	 * Ein Spieler an zwei Brettern oder auf beiden Seiten.
	 */
	public function testSpielerDoppelt(): void
	{
		$fehler = Pruefung::fehler($this->paarung(1, 1, 2, array(array(11, '1:0', 21), array(21, '0:1', 11))), $this->kontext());

		$this->assertSame(array('spielerDoppelt', 'spielerDoppelt'), $this->texte($fehler));
		$this->assertSame('heimSpieler2', $fehler[0]['feld']);
		$this->assertSame(array('Gast Eins', 1), $fehler[0]['werte']);
	}

	/**
	 * Mannschaft zweimal in einer Runde und doppelt angesetzte Begegnung.
	 */
	public function testDoppelteAnsetzung(): void
	{
		$kontext = $this->kontext(array($this->paarung(1, 1, 3, array(), 7), $this->paarung(4, 2, 1, array(), 8)));

		$this->assertSame(array('mannschaftDoppelt'), $this->texte(Pruefung::fehler($this->paarung(1, 1, 4, array()), $kontext)));
		$this->assertSame(array('begegnungDoppelt'), $this->texte(Pruefung::fehler($this->paarung(2, 1, 2, array()), $kontext)));

		// Mit Rückrunde ist die gedrehte Begegnung erlaubt, dasselbe Heimrecht nicht
		$kontext['doppelrunde'] = true;
		$this->assertSame(array(), Pruefung::fehler($this->paarung(2, 1, 2, array()), $kontext));
		$this->assertSame(array('begegnungDoppelt'), $this->texte(Pruefung::fehler($this->paarung(5, 2, 1, array()), $kontext)));
	}

	/**
	 * Zweiter Einsatz in derselben Runde: Staffel, gleiches Datum, fehlendes Datum.
	 */
	public function testSpielerZweimal(): void
	{
		$paarung = $this->paarung(1, 1, 2, array(array(11, '1:0', 21)));
		$paarung['datum'] = 1000;

		// Dieselbe Staffel: immer ein Fehler
		$andere = $this->paarung(1, 3, 4, array(array(31, '1:0', 11)), 9);
		$this->assertSame(array('spielerZweimal'), $this->texte(Pruefung::fehler($paarung, $this->kontext(array($andere)))));

		// Andere Staffel, anderes Datum: erlaubt
		$andere['pid'] = 2;
		$andere['datum'] = 2000;
		$this->assertSame(array(), Pruefung::fehler($paarung, $this->kontext(array($andere))));
		$this->assertSame(array(), Pruefung::warnungen($paarung, $this->kontext(array($andere))));

		// Andere Staffel, gleiches Datum: Fehler
		$andere['datum'] = 1000;
		$this->assertSame(array('spielerZweimal'), $this->texte(Pruefung::fehler($paarung, $this->kontext(array($andere)))));

		// Andere Staffel ohne Datum: nur Warnung
		$andere['datum'] = '';
		$this->assertSame(array(), Pruefung::fehler($paarung, $this->kontext(array($andere))));
		$this->assertSame(array('spielerZweimalOhneDatum'), $this->texte(Pruefung::warnungen($paarung, $this->kontext(array($andere)))));
	}

	/**
	 * Bretter ohne Ergebnis und Ergebnisse ohne nötige Spieler.
	 */
	public function testBretter(): void
	{
		// Reine Aufstellung ohne jedes Ergebnis: keine Warnung
		$this->assertSame(array(), Pruefung::warnungen($this->paarung(1, 1, 2, array(array(11, '', 21), array(12, '', 22))), $this->kontext()));

		$warnungen = Pruefung::warnungen($this->paarung(1, 1, 2, array(
			array(11, '1:0', 21),
			array(12, '', 22),      // Spieler, aber kein Ergebnis
			array(0, '0:1', 23),    // Heimspieler fehlt
			array(13, '+:-', 0),    // kampflos: Gast darf fehlen
			array(0, '-:+', 0),     // kampflos: Gastspieler fehlt
			array(0, '-:-', 0),     // beidseitig kampflos: niemand nötig
		)), $this->kontext());

		$this->assertSame(array('brettOhneErgebnis', 'ergebnisOhneSpieler', 'ergebnisOhneSpieler'), $this->texte($warnungen));
		$this->assertSame(array('ergebnis2', 'heimSpieler3', 'gastSpieler5'), array_column($warnungen, 'feld'));
	}

	/**
	 * Brettreihenfolge nach Mannschaftsnummer und Rang.
	 */
	public function testReihenfolge(): void
	{
		// Ersatzspieler 15 (zweite Mannschaft, Rang 1) hinter Rang 2 der ersten: in Ordnung
		$this->assertSame(array(), Pruefung::warnungen($this->paarung(1, 1, 2, array(array(11, '1:0', 21), array(12, '1:0', 22), array(15, '+:-', 0))), $this->kontext()));

		$warnungen = Pruefung::warnungen($this->paarung(1, 1, 2, array(array(12, '1:0', 21), array(11, '1:0', 22))), $this->kontext());
		$this->assertSame(array('reihenfolge'), $this->texte($warnungen));
		$this->assertSame(array(2, 'Heim Eins', 1, 'Heim Zwei'), $warnungen[0]['werte']);
	}

	/**
	 * Baut eine Paarung.
	 *
	 * @param int                           $runde   Runde
	 * @param int                           $heim    Heimmannschaft
	 * @param int                           $gast    Gastmannschaft
	 * @param array<int, array<int, mixed>> $bretter Je Brett array(Heimspieler, Ergebnis, Gastspieler)
	 * @param int                           $id      ID der Paarung
	 *
	 * @return array<string, mixed>
	 */
	private function paarung(int $runde, int $heim, int $gast, array $bretter, int $id = 0): array
	{
		return array
		(
			'id' => $id, 'pid' => 1, 'runde' => $runde, 'datum' => '', 'heim' => $heim, 'gast' => $gast,
			'bretter' => array_map(static fn (array $b): array => array('heim' => $b[0], 'ergebnis' => $b[1], 'gast' => $b[2]), $bretter),
		);
	}

	/**
	 * Kontext einer Staffel mit vier Mannschaften.
	 *
	 * @param array<int, array<string, mixed>> $andere Weitere Paarungen
	 *
	 * @return array<string, mixed>
	 */
	private function kontext(array $andere = array()): array
	{
		return array
		(
			'andere'       => $andere,
			'doppelrunde'  => false,
			'mannschaften' => array(1 => 'Heim', 2 => 'Gast', 3 => 'Drei', 4 => 'Vier'),
			'spieler'      => array(11 => 'Heim Eins', 12 => 'Heim Zwei', 13 => 'Heim Drei', 15 => 'Ersatz', 21 => 'Gast Eins', 22 => 'Gast Zwei', 23 => 'Gast Drei'),
			'rangfolge'    => array(11 => array(1, 1), 12 => array(1, 2), 13 => array(1, 3), 15 => array(2, 1), 21 => array(1, 1), 22 => array(1, 2), 23 => array(1, 3)),
		);
	}

	/**
	 * Zieht die Sprachschlüssel aus einer Liste von Meldungen.
	 *
	 * @param array<int, array<string, mixed>> $meldungen Meldungen
	 *
	 * @return array<int, string>
	 */
	private function texte(array $meldungen): array
	{
		return array_column($meldungen, 'text');
	}
}

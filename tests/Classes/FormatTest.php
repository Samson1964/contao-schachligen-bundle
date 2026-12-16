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
use Schachbulle\ContaoSchachligenBundle\Classes\Format;

/**
 * Prüft die Zahlenformate der Ausgabe.
 */
class FormatTest extends TestCase
{
	/**
	 * Halbe Punkte werden mit Bruchzeichen geschrieben.
	 */
	public function testPunkte(): void
	{
		$this->assertSame('4½', Format::punkte(4.5));
		$this->assertSame('½', Format::punkte(0.5));
		$this->assertSame('0', Format::punkte(0.0));
		$this->assertSame('8', Format::punkte(8.0));
		$this->assertSame('2,25', Format::punkte(2.25));
		$this->assertSame('', Format::punkte(null));
	}

	/**
	 * Dezimalzahlen mit Komma und Tausenderpunkt.
	 */
	public function testDezimal(): void
	{
		$this->assertSame('43,0', Format::dezimal(43.0));
		$this->assertSame('66,67', Format::dezimal(66.6666, 2));
		$this->assertSame('', Format::dezimal(null));
	}

	/**
	 * Mannschaftsergebnis aus zwei Summen.
	 */
	public function testErgebnis(): void
	{
		$this->assertSame('4½ : 3½', Format::ergebnis(array(4.5, 3.5)));
		$this->assertSame('', Format::ergebnis(null));
	}

	/**
	 * Die Saison wird angehängt, solange sie nicht schon im Titel steht.
	 */
	public function testWettbewerbstitelHaengtSaisonAn(): void
	{
		$this->assertSame('Berliner Mannschaftsmeisterschaft 2026/27', Format::wettbewerbstitel('Berliner Mannschaftsmeisterschaft', '2026/27'));
		$this->assertSame('Pokal', Format::wettbewerbstitel('Pokal', ''));
		$this->assertSame('2026/27', Format::wettbewerbstitel('', '2026/27'));
		// Andere Saison im Titel: trotzdem anhängen
		$this->assertSame('Liga 2024/25 2025/26', Format::wettbewerbstitel('Liga 2024/25', '2025/26'));
		// Teil einer längeren Zahl zählt nicht
		$this->assertSame('Liga 120262 2026', Format::wettbewerbstitel('Liga 120262', '2026'));
	}

	/**
	 * Übliche Schreibweisen derselben Saison gelten als gleich (Ticket #5).
	 */
	public function testWettbewerbstitelErkenntSaisonImTitel(): void
	{
		$this->assertSame('Schachbundesliga 2025/26', Format::wettbewerbstitel('Schachbundesliga 2025/26', '2025/26'));
		$this->assertSame('Schachbundesliga 2025-26', Format::wettbewerbstitel('Schachbundesliga 2025-26', '2025/26'));
		$this->assertSame('Schachbundesliga 2025/2026', Format::wettbewerbstitel('Schachbundesliga 2025/2026', '2025/26'));
		$this->assertSame('Schachbundesliga 2025 – 26', Format::wettbewerbstitel('Schachbundesliga 2025 – 26', '2025/2026'));
		$this->assertSame('Liga 1999/00', Format::wettbewerbstitel('Liga 1999/00', '1999/2000'));
		$this->assertSame('Pokal 2026', Format::wettbewerbstitel('Pokal 2026', '2026'));
		$this->assertSame('Frühjahr 2026', Format::wettbewerbstitel('Frühjahr 2026', 'frühjahr 2026'));
	}

	/**
	 * Für getrennte Auszeichnung liefert saisonZusatz() nur den fehlenden Teil.
	 */
	public function testSaisonZusatz(): void
	{
		$this->assertSame('2026/27', Format::saisonZusatz('Berliner Mannschaftsmeisterschaft', ' 2026/27 '));
		$this->assertSame('', Format::saisonZusatz('Schachbundesliga 2025/26', '2025/26'));
		$this->assertSame('', Format::saisonZusatz('Pokal', ''));
	}

	/**
	 * Akademische Titel werden vom Vornamen getrennt, andere Vornamen bleiben.
	 */
	public function testAkadTitelTrennen(): void
	{
		$this->assertSame(array('akadTitel' => 'Prof. Dr.', 'vorname' => 'Christian'), Format::akadTitelTrennen('Prof. Dr. Christian'));
		$this->assertSame(array('akadTitel' => 'Dr.', 'vorname' => 'Hans-Peter'), Format::akadTitelTrennen('Dr.  Hans-Peter'));
		$this->assertSame(array('akadTitel' => 'Dr.-Ing.', 'vorname' => 'Ute'), Format::akadTitelTrennen('Dr.-Ing. Ute'));
		$this->assertSame(array('akadTitel' => 'Dr. med.', 'vorname' => 'Anna'), Format::akadTitelTrennen('Dr. med. Anna'));
		$this->assertSame(array('akadTitel' => 'Dr. Dr.', 'vorname' => 'Karl'), Format::akadTitelTrennen('Dr. Dr. Karl'));
		$this->assertSame(array('akadTitel' => '', 'vorname' => 'Drago'), Format::akadTitelTrennen('Drago'));
		$this->assertSame(array('akadTitel' => '', 'vorname' => 'Profi'), Format::akadTitelTrennen('Profi'));
		$this->assertSame(array('akadTitel' => 'Dr.', 'vorname' => ''), Format::akadTitelTrennen('Dr.'));
	}

	/**
	 * Im Backend steht der Nachname vorn, der akademische Titel beim Vornamen.
	 */
	public function testSpielerBackend(): void
	{
		$this->assertSame('IM Mann, Prof. Dr. Christian', Format::spielerBackend(array('titel' => 'IM', 'akadTitel' => 'Prof. Dr.', 'nachname' => 'Mann', 'vorname' => 'Christian')));
		$this->assertSame('Müller, Hans', Format::spielerBackend(array('titel' => '', 'nachname' => 'Müller', 'vorname' => 'Hans')));
		$this->assertSame('GM Carlsen', Format::spielerBackend(array('titel' => 'GM', 'nachname' => 'Carlsen', 'vorname' => '')));
	}

	/**
	 * Rundentermine: je Zeile ein Datum, unlesbare Zeilen halten den Platz.
	 */
	public function testRundentermine(): void
	{
		$this->assertSame(array(), Format::rundentermine("  \n "));
		$termine = Format::rundentermine("5.10.2025\nverlegt\n16.11.2025");
		$this->assertSame(mktime(0, 0, 0, 10, 5, 2025), $termine[0]);
		$this->assertSame('', $termine[1]);
		$this->assertSame(mktime(0, 0, 0, 11, 16, 2025), $termine[2]);
	}

	/**
	 * Das häufigste Datum gewinnt, bei Gleichstand das frühere.
	 */
	public function testHaeufigstesDatum(): void
	{
		$this->assertSame('', Format::haeufigstesDatum(array('', 0)));
		$this->assertSame(200, Format::haeufigstesDatum(array(300, 200, 200, '', 100)));
		$this->assertSame(100, Format::haeufigstesDatum(array(300, 100, 300, 100)));
	}
}

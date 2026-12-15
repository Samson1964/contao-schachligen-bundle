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
}

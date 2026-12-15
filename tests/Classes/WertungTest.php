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
use Schachbulle\ContaoSchachligenBundle\Classes\Wertung;

/**
 * Prüft die Wahl der Wertungszahlen (Ticket #4).
 */
class WertungTest extends TestCase
{
	/**
	 * Leere und unbekannte Werte fallen auf die Vorgabe zurück.
	 */
	public function testModus(): void
	{
		$this->assertSame('beide', Wertung::modus(''));
		$this->assertSame('beide', Wertung::modus(null));
		$this->assertSame('beide', Wertung::modus('unsinn'));
		$this->assertSame('elo', Wertung::modus('elo'));
	}

	/**
	 * Jede Einstellung ergibt ihre Spalten.
	 */
	public function testSpalten(): void
	{
		$this->assertSame(array('dwz', 'elo'), Wertung::spalten('beide'));
		$this->assertSame(array('dwz', 'elo'), Wertung::spalten(''));
		$this->assertSame(array('dwz'), Wertung::spalten('dwz'));
		$this->assertSame(array('elo'), Wertung::spalten('elo'));
		$this->assertSame(array('dwzElo'), Wertung::spalten('dwzElo'));
	}

	/**
	 * Zelleninhalte, auch mit DWZ-Index und ohne Spieler.
	 */
	public function testZelle(): void
	{
		$spieler = array('dwz' => 2450, 'dwzIndex' => 123, 'elo' => 2501);

		$this->assertSame(array('text' => '2450', 'ersatz' => false), Wertung::zelle($spieler, 'dwz'));
		$this->assertSame(array('text' => '2450-123', 'ersatz' => false), Wertung::zelle($spieler, 'dwz', true));
		$this->assertSame(array('text' => '2501', 'ersatz' => false), Wertung::zelle($spieler, 'elo'));
		$this->assertSame(array('text' => '2450', 'ersatz' => false), Wertung::zelle($spieler, 'dwzElo'));
		$this->assertSame(array('text' => '', 'ersatz' => false), Wertung::zelle(null, 'dwz'));
		$this->assertSame(array('text' => '', 'ersatz' => false), Wertung::zelle($spieler, 'unbekannt'));
	}

	/**
	 * Ohne DWZ rückt in „dwzElo“ die Elo nach, als Ersatz markiert
	 * (Beispiel aus dem Ticket: GM Kobalia, nur Elo 2534).
	 */
	public function testEloAlsErsatz(): void
	{
		$ohneDwz = array('dwz' => 0, 'dwzIndex' => 0, 'elo' => 2534);

		$this->assertSame(array('text' => '2534', 'ersatz' => true), Wertung::zelle($ohneDwz, 'dwzElo'));
		$this->assertSame(array('text' => '', 'ersatz' => false), Wertung::zelle($ohneDwz, 'dwz'));
		$this->assertSame(array('text' => '', 'ersatz' => false), Wertung::zelle(array('dwz' => 0, 'elo' => 0), 'dwzElo'));
	}

	/**
	 * Nur bei „nur Elo“ rechnet die Statistik mit der Elo.
	 */
	public function testRechenzahl(): void
	{
		$this->assertSame('elo', Wertung::rechenzahl('elo'));
		$this->assertSame('dwz', Wertung::rechenzahl('beide'));
		$this->assertSame('dwz', Wertung::rechenzahl('dwzElo'));
		$this->assertSame('dwz', Wertung::rechenzahl(''));
	}
}

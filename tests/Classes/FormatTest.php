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
}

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
use Schachbulle\ContaoSchachligenBundle\Classes\Pgn;

/**
 * Prüft das Zerlegen und Zuordnen von Partien.
 */
class PgnTest extends TestCase
{
	/**
	 * Partien werden an der ersten Kopfzeile nach einem Zugteil getrennt.
	 */
	public function testPartien(): void
	{
		$pgn = "Vorspann ohne Züge\n\n".self::partie('Jäger, Till', 'Roth, Otto', '')."\n\n".self::partie('Weiß, Otto', 'Hahn, Paula', '')."\r\n";
		$partien = Pgn::partien($pgn);

		$this->assertCount(2, $partien);
		$this->assertSame('Jäger, Till', Pgn::kopf($partien[0], 'White'));
		$this->assertSame('Hahn, Paula', Pgn::kopf($partien[1], 'Black'));
		$this->assertStringEndsWith('1-0', $partien[1]);
		$this->assertSame('', Pgn::kopf($partien[0], 'Board'));
		$this->assertSame(array(), Pgn::partien("  \n"));
	}

	/**
	 * Zuordnung über Board, Round, Namen und Reihenfolge.
	 */
	public function testZuordnen(): void
	{
		$partien = array
		(
			self::partie('A', 'B', '[Board "3"]'),
			self::partie('C', 'D', '[Round "5.1"]'),
			self::partie('Hahn, Paula', 'Roth, Otto', ''),
			self::partie('E', 'F', ''),
			self::partie('G', 'H', '[Board "3"]'),
		);
		$namen = array(1 => array('Jäger', 'Kern'), 2 => array('Roth', 'Hahn'), 3 => array('', ''), 4 => array('Weiß', ''));
		$zuordnung = Pgn::zuordnen($partien, 4, $namen);

		$this->assertSame(array(1, 2, 3, 4), array_keys($zuordnung['bretter']));
		$this->assertSame('C', Pgn::kopf($zuordnung['bretter'][1], 'White'));
		$this->assertSame('Hahn, Paula', Pgn::kopf($zuordnung['bretter'][2], 'White'), 'Farben vertauscht ist egal');
		$this->assertSame('A', Pgn::kopf($zuordnung['bretter'][3], 'White'));
		$this->assertSame('E', Pgn::kopf($zuordnung['bretter'][4], 'White'), 'Rest in Dateireihenfolge');
		$this->assertCount(1, $zuordnung['ohneBrett']);
		$this->assertSame('G', Pgn::kopf($zuordnung['ohneBrett'][0], 'White'));
	}

	/**
	 * Baut eine kleine Partie.
	 *
	 * @param string $weiss Name in White
	 * @param string $schwarz Name in Black
	 * @param string $zusatz Weitere Kopfzeile oder leer
	 *
	 * @return string Die Partie
	 */
	private static function partie(string $weiss, string $schwarz, string $zusatz): string
	{
		return "[Event \"Liga\"]\n[White \"".$weiss."\"]\n[Black \"".$schwarz."\"]\n".('' !== $zusatz ? $zusatz."\n" : '')."[Result \"1-0\"]\n\n1. e4 e5 2. Qh5 Nc6\n3. Bc4 Nf6 4. Qxf7# 1-0";
	}
}

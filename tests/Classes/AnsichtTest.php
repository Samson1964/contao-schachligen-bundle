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
use Schachbulle\ContaoSchachligenBundle\Classes\Ansicht;

/**
 * Prüft Ansichten und Adressen des Frontend-Moduls (Tickets #2 und #3).
 */
class AnsichtTest extends TestCase
{
	/**
	 * Alle Ausgaben der Voreinstellung.
	 */
	private const ALLE = array('navigation', 'tabelle', 'kreuztabelle', 'runden', 'einzel', 'fortschritt', 'statistik', 'meldelisten');

	/**
	 * Die Ausgaben bestimmen Ansichten und ihre Reihenfolge.
	 */
	public function testVerfuegbar(): void
	{
		$this->assertSame(
			array('tabelle', 'kreuztabelle', 'termine', 'runde', 'fortschritt', 'statistik', 'aufstellung', 'mannschaft'),
			Ansicht::verfuegbar(self::ALLE)
		);
		$this->assertSame(array('runde', 'mannschaft'), Ansicht::verfuegbar(array('einzel')));
		$this->assertSame(array('mannschaft'), Ansicht::verfuegbar(array('navigation')));
	}

	/**
	 * Die Startansicht ist die erste Ansicht ohne Wert.
	 */
	public function testStart(): void
	{
		$this->assertSame('tabelle', Ansicht::start(Ansicht::verfuegbar(self::ALLE)));
		$this->assertSame('termine', Ansicht::start(Ansicht::verfuegbar(array('runden', 'tabelle'))));
		$this->assertNull(Ansicht::start(Ansicht::verfuegbar(array('einzel'))));
	}

	/**
	 * Aliase aus dem Feld, ersatzweise aus dem Namen, immer eindeutig.
	 */
	public function testMannschaftsAliase(): void
	{
		$aliase = Ansicht::mannschaftsAliase(array
		(
			4 => array('title' => 'SC Viernheim', 'alias' => ''),
			7 => array('title' => 'Düsseldorfer SK', 'alias' => 'dsk'),
			9 => array('title' => 'SC Viernheim', 'alias' => ''),
			12 => array('title' => '???', 'alias' => ''),
		));

		$this->assertSame(array(4 => 'sc-viernheim', 7 => 'dsk', 9 => 'sc-viernheim-9', 12 => 'mannschaft-12'), $aliase);
	}

	/**
	 * Gültige Adressen werden in Ansicht und Wert übersetzt.
	 */
	public function testAufloesen(): void
	{
		$verfuegbar = Ansicht::verfuegbar(self::ALLE);
		$runden = array(1, 2, 3);
		$aliase = array(4 => 'sc-viernheim', 7 => 'dsk');
		$leer = array('ansicht' => null, 'runde' => null, 'mannschaft' => null, 'aufstellung' => null);

		$this->assertSame(array('ansicht' => 'tabelle', 'wert' => null), Ansicht::aufloesen($leer, $verfuegbar, $runden, $aliase));
		$this->assertSame(array('ansicht' => 'termine', 'wert' => null), Ansicht::aufloesen(array('ansicht' => 'termine') + $leer, $verfuegbar, $runden, $aliase));
		$this->assertSame(array('ansicht' => 'runde', 'wert' => 3), Ansicht::aufloesen(array('runde' => '3') + $leer, $verfuegbar, $runden, $aliase));
		$this->assertSame(array('ansicht' => 'mannschaft', 'wert' => 7), Ansicht::aufloesen(array('mannschaft' => 'dsk') + $leer, $verfuegbar, $runden, $aliase));
		$this->assertSame(array('ansicht' => 'aufstellung', 'wert' => 4), Ansicht::aufloesen(array('aufstellung' => 'sc-viernheim') + $leer, $verfuegbar, $runden, $aliase));
	}

	/**
	 * Alles Unbekannte führt zu „nicht gefunden“ statt zur Startansicht.
	 */
	public function testAufloesenUngueltig(): void
	{
		$verfuegbar = Ansicht::verfuegbar(array('tabelle', 'runden'));
		$runden = array(1, 2, 3);
		$aliase = array(4 => 'sc-viernheim');
		$leer = array('ansicht' => null, 'runde' => null, 'mannschaft' => null, 'aufstellung' => null);

		foreach (array
		(
			array('ansicht' => 'unsinn'),
			array('ansicht' => 'tabelle'),               // Startansicht nur unter /bl
			array('ansicht' => 'statistik'),              // im Modul nicht gewählt
			array('ansicht' => 'runde'),                  // braucht einen Wert
			array('ansicht' => 'mannschaft'),
			array('runde' => '4'),
			array('runde' => '0'),
			array('runde' => '03'),
			array('runde' => 'x'),
			array('mannschaft' => 'unbekannt'),
			array('aufstellung' => 'sc-viernheim'),       // Meldelisten nicht gewählt
			array('runde' => '1', 'ansicht' => 'tabelle'), // zwei Angaben
		) as $wunsch)
		{
			$this->assertNull(Ansicht::aufloesen($wunsch + $leer, $verfuegbar, $runden, $aliase), json_encode($wunsch));
		}
	}

	/**
	 * Ohne Übersichten ist die erste Runde der Einstieg.
	 */
	public function testAufloesenNurRunden(): void
	{
		$leer = array('ansicht' => null, 'runde' => null, 'mannschaft' => null, 'aufstellung' => null);
		$verfuegbar = Ansicht::verfuegbar(array('einzel'));

		$this->assertSame(array('ansicht' => 'runde', 'wert' => 2), Ansicht::aufloesen($leer, $verfuegbar, array(3, 2), array()));
		$this->assertNull(Ansicht::aufloesen($leer, $verfuegbar, array(), array()));
	}

	/**
	 * Adressen in der Form, die Contao als auto_item und Paare liest.
	 */
	public function testPfad(): void
	{
		$this->assertSame('/bl', Ansicht::pfad('bl'));
		$this->assertSame('/bl', Ansicht::pfad('bl', 'tabelle', null, 'tabelle'));
		$this->assertSame('/bl/ansicht/termine', Ansicht::pfad('bl', 'termine', null, 'tabelle'));
		$this->assertSame('/bl/runde/3', Ansicht::pfad('bl', 'runde', 3, 'tabelle'));
		$this->assertSame('/bl/mannschaft/dsk', Ansicht::pfad('bl', 'mannschaft', 'dsk', 'tabelle'));
	}

	/**
	 * Blättern zwischen Runden, auch mit Lücken.
	 */
	public function testNachbarn(): void
	{
		$this->assertSame(array('zurueck' => null, 'vor' => 2), Ansicht::nachbarn(array(3, 1, 2), 1));
		$this->assertSame(array('zurueck' => 1, 'vor' => 5), Ansicht::nachbarn(array(1, 2, 5), 2));
		$this->assertSame(array('zurueck' => 2, 'vor' => null), Ansicht::nachbarn(array(1, 2, 5), 5));
		$this->assertSame(array('zurueck' => null, 'vor' => null), Ansicht::nachbarn(array(1, 2), 7));
	}
}

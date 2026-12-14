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
use Schachbulle\ContaoSchachligenBundle\Classes\Berger;

/**
 * Prüft die Ansetzungen gegen die gedruckten Berger-Tabellen.
 */
class BergerTest extends TestCase
{
	/**
	 * Vier Teilnehmer: Tabelle aus dem FIDE-Handbuch C.05.
	 */
	public function testVierTeilnehmerEntsprechenDerTabelle(): void
	{
		$this->assertSame(
			array
			(
				1 => array(array(1, 4), array(2, 3)),
				2 => array(array(4, 3), array(1, 2)),
				3 => array(array(2, 4), array(3, 1)),
			),
			Berger::runden(4)
		);
	}

	/**
	 * Sechs Teilnehmer: Tabelle aus dem FIDE-Handbuch C.05.
	 */
	public function testSechsTeilnehmerEntsprechenDerTabelle(): void
	{
		$this->assertSame(
			array
			(
				1 => array(array(1, 6), array(2, 5), array(3, 4)),
				2 => array(array(6, 4), array(5, 3), array(1, 2)),
				3 => array(array(2, 6), array(3, 1), array(4, 5)),
				4 => array(array(6, 5), array(1, 4), array(2, 3)),
				5 => array(array(3, 6), array(4, 2), array(5, 1)),
			),
			Berger::runden(6)
		);
	}

	/**
	 * Bei zehn Teilnehmern spielt jeder genau einmal gegen jeden.
	 */
	public function testJederSpieltGegenJeden(): void
	{
		$runden = Berger::runden(10);
		$begegnungen = array();

		$this->assertCount(9, $runden);

		foreach ($runden as $paare)
		{
			$this->assertCount(5, $paare);
			$inRunde = array();

			foreach ($paare as list($heim, $gast))
			{
				$inRunde[] = $heim;
				$inRunde[] = $gast;
				$schluessel = min($heim, $gast).'-'.max($heim, $gast);
				$this->assertArrayNotHasKey($schluessel, $begegnungen);
				$begegnungen[$schluessel] = true;
			}

			// Niemand spielt zweimal in einer Runde
			$this->assertCount(10, array_unique($inRunde));
		}

		$this->assertCount(45, $begegnungen);
	}

	/**
	 * Ungerade Zahl: Je Runde hat genau einer spielfrei, jeder genau einmal.
	 */
	public function testUngeradeZahlErgibtSpielfrei(): void
	{
		$runden = Berger::runden(5);
		$frei = array();

		$this->assertCount(5, $runden);

		foreach ($runden as $paare)
		{
			$this->assertCount(2, $paare);
			$dabei = array();

			foreach ($paare as $paar)
			{
				$dabei = array_merge($dabei, $paar);
			}

			$fehlend = array_values(array_diff(range(1, 5), $dabei));
			$this->assertCount(1, $fehlend);
			$frei[] = $fehlend[0];
		}

		sort($frei);
		$this->assertSame(range(1, 5), $frei);
	}

	/**
	 * Die Rückrunde tauscht das Heimrecht.
	 */
	public function testDoppelrundeTauschtHeimrecht(): void
	{
		$runden = Berger::runden(4, true);

		$this->assertCount(6, $runden);
		$this->assertSame(array(array(4, 1), array(3, 2)), $runden[4]);
		$this->assertSame(array(array(4, 2), array(1, 3)), $runden[6]);
	}

	/**
	 * Weniger als zwei Teilnehmer ergeben keinen Spielplan.
	 */
	public function testZuWenigeTeilnehmer(): void
	{
		$this->assertSame(array(), Berger::runden(1));
		$this->assertSame(array(), Berger::runden(0));
	}
}

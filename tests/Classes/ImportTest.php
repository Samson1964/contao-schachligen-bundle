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
use Schachbulle\ContaoSchachligenBundle\Classes\Csv;
use Schachbulle\ContaoSchachligenBundle\Classes\Import;

/**
 * Prüft das Einlesen von CSV-Dateien und die Importregeln.
 */
class ImportTest extends TestCase
{
	/**
	 * Semikolon, Byte-Order-Mark, Anführungszeichen und vereinheitlichte Köpfe.
	 */
	public function testCsvSemikolon(): void
	{
		$csv = Csv::lesen("\xEF\xBB\xBFMannschaft;Rang;Akad. Titel;FIDE-ID\r\n\"SK Turm; 1\";101;Dr.;4611016\r\n\r\nSK Turm 1;102\r\n");

		$this->assertSame(array('mannschaft', 'rang', 'akadtitel', 'fideid'), $csv['spalten']);
		$this->assertCount(2, $csv['zeilen']);
		$this->assertSame(2, $csv['zeilen'][0]['zeile']);
		$this->assertSame('SK Turm; 1', $csv['zeilen'][0]['werte']['mannschaft']);
		$this->assertSame(4, $csv['zeilen'][1]['zeile']);
		$this->assertSame('', $csv['zeilen'][1]['werte']['fideid']);
	}

	/**
	 * Komma als Trenner und Text in Windows-1252 (Excel).
	 */
	public function testCsvKommaUndAnsi(): void
	{
		$csv = Csv::lesen("Nachname,Vorname\nM\xFCller,J\xF6rg\n");

		$this->assertSame('Müller', $csv['zeilen'][0]['werte']['nachname']);
		$this->assertSame('Jörg', $csv['zeilen'][0]['werte']['vorname']);
	}

	/**
	 * Eine Meldelistenzeile wird geprüft und umgewandelt.
	 */
	public function testSpieler(): void
	{
		$spalten = array('mannschaft', 'rang', 'titel', 'nachname', 'vorname', 'dwz', 'land');
		$zuordnung = Import::zuordnung($spalten, Import::MELDELISTE);
		$zeile = Import::spieler(array('mannschaft' => 'SK Turm 1', 'rang' => '101', 'titel' => 'im', 'nachname' => 'Mann', 'vorname' => 'Prof. Dr. Christian', 'dwz' => '2410', 'land' => 'ger'), $zuordnung);

		$this->assertSame(array(), $zeile['fehler']);
		$this->assertSame('SK Turm 1', $zeile['mannschaft']);
		$this->assertSame(101, $zeile['felder']['rang']);
		$this->assertSame('IM', $zeile['felder']['titel']);
		$this->assertSame('Prof. Dr.', $zeile['felder']['akadTitel']);
		$this->assertSame('Christian', $zeile['felder']['vorname']);
		$this->assertSame(2410, $zeile['felder']['dwz']);
		$this->assertSame('GER', $zeile['felder']['land']);
		$this->assertArrayNotHasKey('elo', $zeile['felder'], 'Ohne Spalte bleibt das Feld unberührt');

		// Leere Spalte für den akademischen Titel: ebenfalls aus dem Vornamen
		$mitSpalte = Import::spieler(array('rang' => '1', 'nachname' => 'Roth', 'vorname' => 'Dr. Otto', 'akadtitel' => ''), Import::zuordnung(array('rang', 'nachname', 'vorname', 'akadtitel'), Import::MELDELISTE));
		$this->assertSame(array('Dr.', 'Otto'), array($mitSpalte['felder']['akadTitel'], $mitSpalte['felder']['vorname']));
	}

	/**
	 * Fehlerhafte Meldelistenzeilen.
	 */
	public function testSpielerFehler(): void
	{
		$zuordnung = Import::zuordnung(array('rang', 'titel', 'nachname', 'elo', 'land'), Import::MELDELISTE);
		$zeile = Import::spieler(array('rang' => 'x', 'titel' => 'NM', 'nachname' => '', 'elo' => '2.100', 'land' => 'DE'), $zuordnung);
		$texte = array_column($zeile['fehler'], 0);

		$this->assertSame(array('keineZahl', 'titelUnbekannt', 'keineZahl', 'landUngueltig', 'nachnameFehlt'), $texte);

		$ohneRang = Import::spieler(array('nachname' => 'Roth'), Import::zuordnung(array('nachname'), Import::MELDELISTE));
		$this->assertSame(array('rangFehlt'), array_column($ohneRang['fehler'], 0));
	}

	/**
	 * Brettspalten in den erlaubten Schreibweisen.
	 */
	public function testBrettspalte(): void
	{
		$this->assertSame(array(1, 'heim'), Import::brettspalte('h1'));
		$this->assertSame(array(12, 'ergebnis'), Import::brettspalte('ergebnis12'));
		$this->assertSame(array(3, 'gast'), Import::brettspalte('brett3gast'));
		$this->assertSame(array(2, 'ergebnis'), Import::brettspalte('2erg'));
		$this->assertNull(Import::brettspalte('heim'));
		$this->assertNull(Import::brettspalte('h0'));
		$this->assertNull(Import::brettspalte('runde'));
	}

	/**
	 * Schreibweisen von Brettergebnissen.
	 */
	public function testErgebnis(): void
	{
		$this->assertSame('1:0', Import::ergebnis('1-0'));
		$this->assertSame('0:1', Import::ergebnis('0 : 1'));
		$this->assertSame('½:½', Import::ergebnis('0,5-0,5'));
		$this->assertSame('½:½', Import::ergebnis('1/2-1/2'));
		$this->assertSame('½:½', Import::ergebnis('='));
		$this->assertSame('+:-', Import::ergebnis('+-'));
		$this->assertSame('-:+', Import::ergebnis('-/+'));
		$this->assertSame('-:-', Import::ergebnis('--'));
		$this->assertSame('', Import::ergebnis(' '));
		$this->assertNull(Import::ergebnis('1:1'));
		$this->assertNull(Import::ergebnis('2-0'));
	}

	/**
	 * Datumsformate.
	 */
	public function testDatum(): void
	{
		$this->assertSame(mktime(0, 0, 0, 10, 5, 2025), Import::datum('05.10.2025'));
		$this->assertSame(mktime(0, 0, 0, 10, 5, 2025), Import::datum('5.10.25'));
		$this->assertSame(mktime(0, 0, 0, 10, 5, 2025), Import::datum('2025-10-05'));
		$this->assertSame('', Import::datum(''));
		$this->assertNull(Import::datum('31.02.2025'));
		$this->assertNull(Import::datum('morgen'));
	}

	/**
	 * Eine Paarungszeile mit Brettern.
	 */
	public function testPaarung(): void
	{
		$spalten = array('runde', 'datum', 'uhrzeit', 'heim', 'gast', 'h1', 'e1', 'g1', 'h2', 'e2', 'g2', 'h3', 'e3', 'g3');
		$brettspalten = array();

		foreach ($spalten as $spalte)
		{
			if (null !== ($brett = Import::brettspalte($spalte)))
			{
				$brettspalten[$spalte] = $brett;
			}
		}

		$werte = array('runde' => '3', 'datum' => '16.11.2025', 'uhrzeit' => '9.30', 'heim' => '1', 'gast' => 'SK Turm 1', 'h1' => '101', 'e1' => '1-0', 'g1' => '201', 'h2' => '', 'e2' => '+-', 'g2' => '', 'h3' => '', 'e3' => '', 'g3' => '');
		$paarung = Import::paarung($werte, Import::zuordnung($spalten, Import::PAARUNGEN), $brettspalten, 2);

		$this->assertSame(array(), $paarung['fehler']);
		$this->assertSame(3, $paarung['runde']);
		$this->assertSame('09:30', $paarung['uhrzeit']);
		$this->assertSame('SK Turm 1', $paarung['gast']);
		$this->assertSame(array(1 => array('heim' => 101, 'ergebnis' => '1:0', 'gast' => 201), 2 => array('heim' => 0, 'ergebnis' => '+:-', 'gast' => 0)), $paarung['bretter']);

		$werte['e3'] = '1-0';
		$werte['e1'] = 'x';
		$werte['runde'] = '0';
		$fehlerhaft = Import::paarung($werte, Import::zuordnung($spalten, Import::PAARUNGEN), $brettspalten, 2);
		$this->assertSame(array('rundeUngueltig', 'ergebnisUnbekannt', 'brettZuViel'), array_column($fehlerhaft['fehler'], 0));
	}

	/**
	 * Mannschaften über Losnummer oder Namen, Spieler über die Rangnummer.
	 */
	public function testZuordnen(): void
	{
		$mannschaften = array(7 => array('title' => 'SK Turm 1', 'losnummer' => 1), 8 => array('title' => 'SC Läufer  2', 'losnummer' => 2));

		$this->assertSame(7, Import::mannschaftFinden('1', $mannschaften));
		$this->assertSame(8, Import::mannschaftFinden('sc läufer 2', $mannschaften));
		$this->assertNull(Import::mannschaftFinden('3', $mannschaften));
		$this->assertNull(Import::mannschaftFinden('SK Turm', $mannschaften));

		$raenge = array(7 => array(101 => 1, 102 => 2), 9 => array(201 => 5, 101 => 6));

		$this->assertSame(2, Import::spielerNachRang(102, array(7, 9), $raenge));
		$this->assertSame(1, Import::spielerNachRang(101, array(7, 9), $raenge), 'Die eigene Mannschaft geht vor');
		$this->assertSame(5, Import::spielerNachRang(201, array(7, 9), $raenge), 'Ersatzspieler aus der tieferen Mannschaft');
		$this->assertNull(Import::spielerNachRang(301, array(7, 9), $raenge));
	}
}

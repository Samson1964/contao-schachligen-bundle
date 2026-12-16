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
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;

/**
 * Prüft Tabelle, Feinwertung, Kreuztabelle und Spielerbilanzen an einer
 * kleinen Staffel mit vier Mannschaften und vier Brettern.
 *
 * Ausgangslage (von Hand nachgerechnet):
 *
 * - Runde 1: A–D 2½:1½ (Brett 4 kampflos für D), B–C 2:2
 * - Runde 2: D–C 0:4, A–B 2:2 (an Brett 4 spielt für A der Ersatzspieler 15)
 * - Runde 3: B–D und C–A noch offen
 *
 * Damit: A 3 MP / 4½ BP, B 2 / 4, C 3 / 6, D 0 / 1½.
 */
class AuswertungTest extends TestCase
{
	/**
	 * Mit Brettpunkten als Feinwertung liegt C vor A.
	 */
	public function testTabelleMitBrettpunkten(): void
	{
		$tabelle = $this->auswertung(array('bp'))->tabelle();

		$this->assertSame(array('C', 'A', 'B', 'D'), array_column($tabelle, 'title'));
		$this->assertSame(array(1, 2, 3, 4), array_column($tabelle, 'rang'));
		$this->assertSame(array(3.0, 3.0, 2.0, 0.0), array_column($tabelle, 'mp'));
		$this->assertSame(array(6.0, 4.5, 4.0, 1.5), array_column($tabelle, 'bp'));
		$this->assertSame(2, $tabelle[1]['spiele']);
		$this->assertSame(1, $tabelle[1]['siege']);
		$this->assertSame(1, $tabelle[1]['remis']);
		$this->assertSame(0, $tabelle[1]['niederlagen']);
		$this->assertSame(1.0, $tabelle[1]['mpGegen']);
	}

	/**
	 * Ohne gespielten Direktvergleich teilen sich A und C den ersten Rang.
	 */
	public function testDirektvergleichOhneBegegnungErgibtGleichstand(): void
	{
		$tabelle = $this->auswertung(array('dvmp'))->tabelle();

		$this->assertSame(array('A', 'C', 'B', 'D'), array_column($tabelle, 'title'));
		$this->assertSame(array(1, 1, 3, 4), array_column($tabelle, 'rang'));
	}

	/**
	 * Der Direktvergleich entscheidet, wenn die Begegnung gespielt ist.
	 */
	public function testDirektvergleichEntscheidet(): void
	{
		$paarungen = $this->paarungen();
		// C–A in Runde 3: A gewinnt 3:1
		$paarungen[5]['bretter'] = $this->bretter(array('0:1', '0:1', '1:0', '0:1'), 31, 11);

		$tabelle = (new Auswertung($this->mannschaften(), $paarungen, array('bretter' => 4, 'feinwertung' => array('dvmp', 'bp')), $this->spieler()))->tabelle();

		// A hat jetzt 5 MP und steht allein vorn; C (3 MP) vor B (2 MP)
		$this->assertSame(array('A', 'C', 'B', 'D'), array_column($tabelle, 'title'));
		$this->assertSame(array(5.0, 3.0, 2.0, 0.0), array_column($tabelle, 'mp'));
	}

	/**
	 * Berliner Wertung: Gewichte 4-3-2-1 bei vier Brettern.
	 */
	public function testBerlinerWertung(): void
	{
		$werte = array();

		foreach ($this->auswertung(array('bp'))->tabelle() as $zeile)
		{
			$werte[$zeile['title']] = $zeile['bw'];
		}

		$this->assertSame(array('C' => 15.0, 'A' => 13.5, 'B' => 9.5, 'D' => 2.0), $werte);
	}

	/**
	 * Eine zurückgezogene Mannschaft verliert alle Ergebnisse und steht ohne Rang am Ende.
	 */
	public function testRueckzugStreichtErgebnisse(): void
	{
		$mannschaften = $this->mannschaften();
		$mannschaften[4]['zurueckgezogen'] = true;

		$tabelle = (new Auswertung($mannschaften, $this->paarungen(), array('bretter' => 4, 'feinwertung' => array('bp'))))->tabelle();

		$this->assertSame(array('B', 'A', 'C', 'D'), array_column($tabelle, 'title'));
		$this->assertSame(array(1, 2, 2, null), array_column($tabelle, 'rang'));
		$this->assertSame(array(2.0, 1.0, 1.0, 0.0), array_column($tabelle, 'mp'));
	}

	/**
	 * Eine manuelle Wertung hat Vorrang vor den Brettern.
	 */
	public function testManuelleWertung(): void
	{
		$auswertung = $this->auswertung(array('bp'));

		$this->assertSame(array(4.0, 0.0), $auswertung->ergebnis(array('bretter' => $this->bretter(array('0:1', '0:1', '0:1', '0:1'), 1, 2), 'manuellHeim' => 4.0, 'manuellGast' => 0.0)));
		$this->assertNull($auswertung->ergebnis(array('bretter' => $this->bretter(array('', '', '', ''), 1, 2))));
	}

	/**
	 * Kreuztabelle in Tabellenreihenfolge, offene Begegnungen ohne Text.
	 */
	public function testKreuztabelle(): void
	{
		$kreuz = $this->auswertung(array('bp'))->kreuztabelle();

		$this->assertSame(array('C', 'A', 'B', 'D'), array_column($kreuz['reihenfolge'], 'title'));
		$this->assertSame('2½', $kreuz['zellen'][1][4][0]['text']);
		$this->assertSame('1½', $kreuz['zellen'][4][1][0]['text']);
		$this->assertTrue($kreuz['zellen'][1][4][0]['heim']);
		$this->assertSame('', $kreuz['zellen'][3][1][0]['text']);
	}

	/**
	 * Runden mit Ergebnistext und spielfreier Mannschaft bei ungerader Zahl.
	 */
	public function testRundenUndSpielfrei(): void
	{
		$auswertung = $this->auswertung(array('bp'));
		$runden = $auswertung->runden();

		$this->assertSame(3, $auswertung->rundenzahl());
		$this->assertSame('2½ : 1½', $runden[1]['paarungen'][0]['text']);
		$this->assertSame('', $runden[3]['paarungen'][0]['text']);
		$this->assertSame(array(), $runden[1]['spielfrei']);

		$mannschaften = $this->mannschaften();
		$mannschaften[5] = array('id' => 5, 'title' => 'E', 'losnummer' => 5);
		$runden = (new Auswertung($mannschaften, $this->paarungen()))->runden();

		$this->assertSame(array('E'), $runden[1]['spielfrei']);
	}

	/**
	 * Auf- und Abstiegsplätze, überstimmt vom Ausgang der Mannschaft.
	 */
	public function testPlatzMarke(): void
	{
		// 10 Mannschaften mit Rang, 2 Auf-, 2 Abstiegsplätze
		$this->assertSame(array('farbe' => 'auf', 'ausgang' => ''), Auswertung::platzMarke(1, 10, 2, 2));
		$this->assertSame(array('farbe' => '', 'ausgang' => ''), Auswertung::platzMarke(2, 10, 2, 2));
		$this->assertSame(array('farbe' => 'ab', 'ausgang' => ''), Auswertung::platzMarke(8, 10, 2, 2));
		$this->assertSame(array('farbe' => '', 'ausgang' => ''), Auswertung::platzMarke(9, 10, 2, 0));

		// Der Dritte steigt ab, der Erste verzichtet, der Zehnte zieht zurück
		$this->assertSame(array('farbe' => 'ab', 'ausgang' => 'ab'), Auswertung::platzMarke(2, 10, 2, 2, 'ab'));
		$this->assertSame(array('farbe' => '', 'ausgang' => 'verzicht'), Auswertung::platzMarke(0, 10, 2, 2, 'verzicht'));
		$this->assertSame(array('farbe' => 'ab', 'ausgang' => 'rueckzug'), Auswertung::platzMarke(9, 10, 2, 2, 'rueckzug'));

		// Unbekannter Ausgang zählt nicht, zurückgezogene Mannschaften bleiben ohne Farbe
		$this->assertSame(array('farbe' => 'auf', 'ausgang' => ''), Auswertung::platzMarke(0, 10, 2, 2, 'quatsch'));
		$this->assertSame(array('farbe' => '', 'ausgang' => ''), Auswertung::platzMarke(10, 10, 2, 2, 'ab', false));
	}

	/**
	 * Rundentermin aus der Staffel, sonst das häufigste Paarungsdatum.
	 */
	public function testRundentermin(): void
	{
		$paarungen = $this->paarungen();
		$paarungen[0]['datum'] = 900;  // zuerst angelegt, aber verlegt
		$paarungen[1]['datum'] = 500;
		$paarungen[2]['datum'] = 700;
		$paarungen[3]['datum'] = 700;

		$runden = (new Auswertung($this->mannschaften(), $paarungen))->runden();
		$this->assertSame(500, $runden[1]['datum']);
		$this->assertSame(700, $runden[2]['datum']);
		$this->assertSame('', $runden[3]['datum']);

		$runden = (new Auswertung($this->mannschaften(), $paarungen, array('rundentermine' => array(400, '', 800))))->runden();
		$this->assertSame(400, $runden[1]['datum']);
		$this->assertSame(700, $runden[2]['datum']);
		$this->assertSame(800, $runden[3]['datum']);
	}

	/**
	 * Spielerbilanzen: gemeldete Spieler, Ersatzspieler, kampflose Partien.
	 */
	public function testSpielerbilanzen(): void
	{
		$bilanzen = $this->auswertung(array('bp'))->spielerbilanzen();

		// A: vier gemeldete Spieler, dahinter der Ersatzspieler 15
		$this->assertSame(array(11, 12, 13, 14, 15), array_map(static fn (array $z): int => $z['spieler']['id'], $bilanzen[1]));
		$this->assertTrue($bilanzen[1][4]['ersatz']);
		$this->assertSame('½', $bilanzen[1][4]['ergebnisse'][2]['zeichen']);
		$this->assertSame(4, $bilanzen[1][4]['ergebnisse'][2]['brett']);

		// Spieler 11: zwei Siege, 100 % — keine endliche Leistung
		$this->assertSame(2.0, $bilanzen[1][0]['punkte']);
		$this->assertSame(2, $bilanzen[1][0]['partien']);
		$this->assertNull($bilanzen[1][0]['leistung']);

		// Spieler 12: 1 aus 2 gegen 1500 und 1850
		$zeile = $bilanzen[1][1];
		$this->assertSame(1675, $zeile['gegnerschnitt']);
		$this->assertEqualsWithDelta(
			1.0,
			Auswertung::erwartung($zeile['leistung'], 1500) + Auswertung::erwartung($zeile['leistung'], 1850),
			0.01
		);
		$this->assertEqualsWithDelta(
			Auswertung::erwartung(1900, 1500) + Auswertung::erwartung(1900, 1850),
			$zeile['erwartung'],
			0.0001
		);

		// Spieler 14 hat in Runde 1 kampflos verloren: zählt als Partie, nicht für die DWZ
		$zeile = $bilanzen[1][3];
		$this->assertSame('-', $zeile['ergebnisse'][1]['zeichen']);
		$this->assertTrue($zeile['ergebnisse'][1]['kampflos']);
		$this->assertSame(1, $zeile['partien']);
		$this->assertSame(0, $zeile['dwzPartien']);
		$this->assertNull($zeile['gegnerschnitt']);
	}

	/**
	 * Mit „elo“ rechnen Gegnerschnitt und Erwartung mit der Elo (Ticket #4).
	 */
	public function testSpielerbilanzenNachElo(): void
	{
		// Elo liegt bei allen 100 über der DWZ
		$spieler = array_map(static fn (array $s): array => array('elo' => $s['dwz'] + 100) + $s, $this->spieler());
		$auswertung = new Auswertung($this->mannschaften(), $this->paarungen(), array('bretter' => 4), $spieler);

		// Spieler 12 (DWZ 1900, Elo 2000) gegen 1500 und 1850 DWZ, also 1600 und 1950 Elo
		$zeile = $auswertung->spielerbilanzen('elo')[1][1];
		$this->assertSame(1775, $zeile['gegnerschnitt']);
		$this->assertEqualsWithDelta(
			Auswertung::erwartung(2000, 1600) + Auswertung::erwartung(2000, 1950),
			$zeile['erwartung'],
			0.0001
		);

		// Vorgabe bleibt die DWZ
		$this->assertSame(1675, $auswertung->spielerbilanzen()[1][1]['gegnerschnitt']);

		// Ohne Elo-Zahlen gibt es nach Elo nichts zu rechnen
		$zeile = $this->auswertung(array('bp'))->spielerbilanzen('elo')[1][1];
		$this->assertNull($zeile['gegnerschnitt']);
		$this->assertNull($zeile['erwartung']);
		$this->assertSame(2, $zeile['partien']);
	}

	/**
	 * Leistung und Erwartung an einfachen Fällen.
	 */
	public function testLeistungUndErwartung(): void
	{
		$this->assertSame(0.5, Auswertung::erwartung(2000, 2000));
		$this->assertSame(1500, Auswertung::leistung(array(1500, 1500), 1.0));
		$this->assertNull(Auswertung::leistung(array(2000), 1.0));
		$this->assertNull(Auswertung::leistung(array(2000), 0.0));
		$this->assertNull(Auswertung::leistung(array(), 0.0));
		$this->assertGreaterThan(2000, Auswertung::leistung(array(2000, 2000, 2000), 2.0));
	}

	/**
	 * Unbekannte Ergebniszeichen gelten als nicht gespielt.
	 */
	public function testBrett(): void
	{
		$this->assertSame(array(0.5, 0.5), Auswertung::brett('½:½'));
		$this->assertSame(array(0.0, 0.0), Auswertung::brett('-:-'));
		$this->assertNull(Auswertung::brett(''));
		$this->assertNull(Auswertung::brett('2:0'));
		$this->assertNull(Auswertung::brett(null));
	}

	/**
	 * Baut die Prüfstaffel mit der gewünschten Feinwertung.
	 *
	 * @param array<int, string> $feinwertung Kriterien hinter den Mannschaftspunkten
	 */
	private function auswertung(array $feinwertung): Auswertung
	{
		return new Auswertung(
			$this->mannschaften(),
			$this->paarungen(),
			array('bretter' => 4, 'feinwertung' => $feinwertung),
			$this->spieler()
		);
	}

	/**
	 * Vier Mannschaften A bis D mit den IDs 1 bis 4.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function mannschaften(): array
	{
		$liste = array();

		foreach (array(1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D') as $id => $name)
		{
			$liste[$id] = array('id' => $id, 'title' => $name, 'losnummer' => $id, 'zurueckgezogen' => false);
		}

		return $liste;
	}

	/**
	 * Spieler: Mannschaft m hat die IDs m1 bis m4, dazu der Ersatzspieler 15
	 * aus einer Mannschaft außerhalb der Staffel.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function spieler(): array
	{
		$basis = array(1 => 2000, 2 => 1950, 3 => 1900, 4 => 1600);
		$liste = array();

		foreach ($basis as $m => $dwz)
		{
			for ($r = 1; $r <= 4; ++$r)
			{
				$id = $m * 10 + $r;
				$liste[$id] = array('id' => $id, 'pid' => $m, 'rang' => $r, 'vorname' => 'V', 'nachname' => 'N'.$id, 'titel' => '', 'dwz' => $dwz - 100 * ($r - 1), 'elo' => 0);
			}
		}

		$liste[15] = array('id' => 15, 'pid' => 99, 'rang' => 1, 'vorname' => 'E', 'nachname' => 'Ersatz', 'titel' => '', 'dwz' => 1700, 'elo' => 0);

		return $liste;
	}

	/**
	 * Die sechs Paarungen der Prüfstaffel.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function paarungen(): array
	{
		$p = static fn (int $id, int $runde, int $heim, int $gast, array $bretter): array => array
		(
			'id' => $id, 'runde' => $runde, 'datum' => '', 'uhrzeit' => '',
			'heim' => $heim, 'gast' => $gast, 'bretter' => $bretter,
			'manuellHeim' => null, 'manuellGast' => null,
		);

		$a2 = $this->bretter(array('1:0', '0:1', '½:½', '½:½'), 11, 21);
		$a2[3]['heim'] = 15;

		return array
		(
			0 => $p(1, 1, 1, 4, $this->bretter(array('1:0', '1:0', '½:½', '-:+'), 11, 41)),
			1 => $p(2, 1, 2, 3, $this->bretter(array('½:½', '½:½', '½:½', '½:½'), 21, 31)),
			2 => $p(3, 2, 4, 3, $this->bretter(array('0:1', '0:1', '0:1', '0:1'), 41, 31)),
			3 => $p(4, 2, 1, 2, $a2),
			4 => $p(5, 3, 2, 4, $this->bretter(array('', '', '', ''), 21, 41)),
			5 => $p(6, 3, 3, 1, $this->bretter(array('', '', '', ''), 31, 11)),
		);
	}

	/**
	 * Bretter mit fortlaufenden Spieler-IDs ab den angegebenen Startwerten.
	 *
	 * @param array<int, string> $ergebnisse Ergebniszeichen je Brett
	 * @param int                $heim       ID des Heimspielers an Brett 1
	 * @param int                $gast       ID des Gastspielers an Brett 1
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function bretter(array $ergebnisse, int $heim, int $gast): array
	{
		$bretter = array();

		foreach ($ergebnisse as $i => $ergebnis)
		{
			$bretter[] = array('heim' => $heim + $i, 'gast' => $gast + $i, 'ergebnis' => $ergebnis);
		}

		return $bretter;
	}
}

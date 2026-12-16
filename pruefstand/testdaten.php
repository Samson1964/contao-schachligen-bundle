<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

/*
 * Prüfstand: legt in einer Contao-Testinstallation einen vollständigen
 * Testwettbewerb an.
 *
 * - Wettbewerb „[Test] Schachligen-Prüfstand“ (Alias sl-pruefstand) mit
 *   Landesliga (6 Mannschaften, 8 Bretter), Gliederungsknoten „Stadtliga“
 *   und darunter Stadtliga A (5 Mannschaften, 6 Bretter, also spielfrei) und
 *   Stadtliga B (4 Mannschaften, Hin- und Rückrunde, eine zurückgezogen),
 *   dazu die Kreisklasse ohne Paarungen für den Spielplangenerator
 * - Meldelisten, Spielplan nach Berger, Ergebnisse der ersten drei Runden,
 *   darunter ein kampfloses Brett, ein festgesetztes Ergebnis und ein
 *   Ersatzspieler aus der zweiten Mannschaft
 * - Seite „[Test] Schachligen“ (Alias schachligen-pruefstand) mit dem Modul
 * - Backend-Administrator sl-admin, Passwort bei jedem Lauf neu
 *
 * Die Zugangsdaten stehen danach in pruefstand/zugang-<kennung>.local.md, das
 * Git ignoriert — nie in Chat oder Commit. Wiederholbar: Der Testwettbewerb
 * wird samt allem darunter gelöscht und neu angelegt, Seite, Modul und Konto
 * werden an Alias bzw. Namen erkannt und aktualisiert. Die Zufallswerte haben
 * einen festen Startwert, jeder Lauf erzeugt also dieselben Ergebnisse.
 *
 * Aufruf: C:/xampp/php/php.exe pruefstand/testdaten.php F:/Claude/contao-test-413 413
 */

use Contao\ManagerBundle\HttpKernel\ContaoKernel;
use Schachbulle\ContaoSchachligenBundle\Classes\Berger;
use Symfony\Component\Console\Input\ArgvInput;

$projekt = rtrim(str_replace('\\', '/', $argv[1] ?? ''), '/');
$kennung = preg_replace('/[^0-9a-z]/', '', (string) ($argv[2] ?? ''));

if ('' === $projekt || '' === $kennung || !is_file($projekt.'/vendor/autoload.php'))
{
	fwrite(STDERR, "Aufruf: php testdaten.php <contao-verzeichnis> <kennung, etwa 57 oder 413>\n");

	exit(1);
}

require $projekt.'/vendor/autoload.php';

$kernel = ContaoKernel::fromInput($projekt, new ArgvInput(array('x', '--env=prod')));
$kernel->boot();
$container = $kernel->getContainer();
$db = $container->get('database_connection');
$container->get('contao.framework')->initialize();
$jetzt = time();
mt_srand(1964);

// Contao 5.7 speichert Ja/Nein-Felder des Kerns als boolean, 4.13 als char(1)
$standard = $db->fetchOne("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tl_user' AND COLUMN_NAME='disable'");
$nein = is_numeric($standard) ? 0 : '';
$ja = is_numeric($standard) ? 1 : '1';

/**
 * Legt eine Zeile an oder aktualisiert sie.
 *
 * @param object               $db      Die DBAL-Verbindung
 * @param string               $tabelle Tabelle
 * @param string               $spalte  Erkennungsspalte
 * @param string               $wert    Erkennungswert
 * @param array<string, mixed> $werte   Spalten
 *
 * @return int Die ID
 */
function ablegen(object $db, string $tabelle, string $spalte, string $wert, array $werte): int
{
	$id = $db->fetchOne('SELECT id FROM '.$tabelle.' WHERE '.$spalte.' = ?', array($wert));

	if (false === $id)
	{
		$db->insert($tabelle, $werte + array($spalte => $wert));

		return (int) $db->lastInsertId();
	}

	$db->update($tabelle, $werte, array('id' => $id));

	return (int) $id;
}

/**
 * Fügt eine Zeile ein und gibt die neue ID zurück.
 *
 * @param object               $db      Die DBAL-Verbindung
 * @param string               $tabelle Tabelle
 * @param array<string, mixed> $werte   Spalten
 *
 * @return int Die ID
 */
function einfuegen(object $db, string $tabelle, array $werte): int
{
	$db->insert($tabelle, $werte);

	return (int) $db->lastInsertId();
}

// Alten Testwettbewerb samt Teilbaum entfernen
$alt = $db->fetchOne("SELECT id FROM tl_schachligen WHERE alias='sl-pruefstand' AND pid=0");

if (false !== $alt)
{
	$ligen = array((int) $alt);

	for ($i = 0; $i < count($ligen); ++$i)
	{
		foreach ($db->fetchFirstColumn('SELECT id FROM tl_schachligen WHERE pid=?', array($ligen[$i])) as $kind)
		{
			$ligen[] = (int) $kind;
		}
	}

	$liste = implode(',', $ligen);
	$db->executeStatement("DELETE s FROM tl_schachligen_spieler s JOIN tl_schachligen_mannschaft m ON m.id=s.pid WHERE m.pid IN ($liste)");
	$db->executeStatement("DELETE FROM tl_schachligen_mannschaft WHERE pid IN ($liste)");
	$db->executeStatement("DELETE FROM tl_schachligen_paarung WHERE pid IN ($liste)");
	$db->executeStatement("DELETE FROM tl_schachligen WHERE id IN ($liste)");
}

/**
 * Legt einen Knoten im Ligenbaum an (Wettbewerb, Gliederung oder Staffel).
 *
 * Ohne Angaben in $mehr gelten 8 Bretter, 2/1/0 Mannschaftspunkte und die
 * Feinwertung Brettpunkte, direkter Vergleich, Berliner Wertung.
 *
 * @param int                  $pid     Elternknoten, 0 für einen Wettbewerb
 * @param int                  $sorting Reihenfolge unter Geschwistern
 * @param string               $titel   Bezeichnung
 * @param string               $alias   Alias, im Prüfstand eindeutig
 * @param array<string, mixed> $mehr    Abweichende oder zusätzliche Spalten
 *
 * @return int Die ID des neuen Knotens
 */
$knoten = static function (int $pid, int $sorting, string $titel, string $alias, array $mehr = array()) use ($db, $jetzt): int
{
	return einfuegen($db, 'tl_schachligen', $mehr + array
	(
		'pid' => $pid, 'sorting' => $sorting, 'tstamp' => $jetzt, 'title' => $titel, 'alias' => $alias,
		'bretter' => 8, 'mpSieg' => 2, 'mpRemis' => 1, 'mpNiederlage' => 0,
		'feinwertung' => serialize(array('bp', 'dvmp', 'bw')), 'published' => '1',
	));
};

// Saison absichtlich auch im Titel: darf im Frontend nur einmal erscheinen (Ticket #5)
$wettbewerb = $knoten(0, 999999, '[Test] Schachligen-Prüfstand 2026/27', 'sl-pruefstand', array('saison' => '2026/27'));
$landesliga = $knoten($wettbewerb, 128, 'Landesliga', 'sl-test-landesliga', array('aufsteiger' => 1, 'absteiger' => 2, 'kurztitel' => 'LL'));
$stadtliga = $knoten($wettbewerb, 256, 'Stadtliga', 'sl-test-stadtliga', array('hinweis' => '<p>Zwei Staffeln auf einer Ebene.</p>'));
$staffelA = $knoten($stadtliga, 128, 'Stadtliga A', 'sl-test-stadtliga-a', array('bretter' => 6, 'aufsteiger' => 1, 'absteiger' => 1, 'rundentermine' => "13.09.2026\n04.10.2026\n01.11.2026\n22.11.2026\n13.12.2026"));
$staffelB = $knoten($stadtliga, 256, 'Stadtliga B', 'sl-test-stadtliga-b', array('bretter' => 6, 'doppelrunde' => '1', 'feinwertung' => serialize(array('dvmp', 'bp'))));

$vornamen = array('Anna', 'Bernd', 'Clara', 'Dieter', 'Erik', 'Frieda', 'Gustav', 'Hanna', 'Ingo', 'Jana', 'Klaus', 'Lena', 'Max', 'Nina', 'Otto', 'Paula', 'Rainer', 'Sophie', 'Till', 'Ute');
$nachnamen = array('Adler', 'Bach', 'Czerny', 'Dorn', 'Ebert', 'Fuchs', 'Graf', 'Hahn', 'Ilgner', 'Jäger', 'Kühn', 'Lorenz', 'Möller', 'Nowak', 'Oswald', 'Pohl', 'Quast', 'Roth', 'Schütz', 'Thiel', 'Ulbrich', 'Vogt', 'Weiß', 'Zander');

/**
 * Legt eine Mannschaft samt Meldeliste mit Zufallsspielern an.
 *
 * Die Ranglistennummern folgen dem Muster des Vorbilds (101, 102 … für die
 * erste Mannschaft, 201 … für die zweite). Die DWZ fällt mit dem Rang.
 *
 * @param int    $liga   Staffel
 * @param int    $los    Losnummer
 * @param string $verein Vereinsname, verbindet Mannschaften für Ersatzspieler
 * @param int    $nummer Mannschaftsnummer im Verein
 * @param int    $anzahl Anzahl gemeldeter Spieler
 * @param int    $basis  DWZ-Ausgangswert für Brett 1
 * @param bool   $raus   Mannschaft hat zurückgezogen
 *
 * @return int Die ID der Mannschaft
 */
$mannschaftAnlegen = static function (int $liga, int $los, string $verein, int $nummer, int $anzahl, int $basis, bool $raus = false) use ($db, $jetzt, $vornamen, $nachnamen): int
{
	$id = einfuegen($db, 'tl_schachligen_mannschaft', array
	(
		'pid' => $liga, 'tstamp' => $jetzt, 'title' => $verein.' '.$nummer, 'losnummer' => $los,
		'verein' => $verein, 'nummer' => $nummer, 'kapitaen' => $vornamen[mt_rand(0, 19)].' '.$nachnamen[mt_rand(0, 23)],
		'spiellokal' => 'Schachcafé '.$verein."\nMusterstraße ".mt_rand(1, 99).', 10115 Berlin',
		'zurueckgezogen' => $raus ? '1' : '', 'published' => '1',
	));

	for ($r = 1; $r <= $anzahl; ++$r)
	{
		$dwz = max(1000, $basis - 25 * $r + mt_rand(-60, 60));
		// In starken Mannschaften ein ausländischer GM ohne DWZ, nur mit Elo
		// (Ticket #4: Elo als Ersatz in der Spalte „DWZ/Elo“)
		$ohneDwz = $basis > 2150 && 2 === $r;
		einfuegen($db, 'tl_schachligen_spieler', array
		(
			'pid' => $id, 'tstamp' => $jetzt, 'rang' => $nummer * 100 + $r,
			'titel' => $ohneDwz ? 'GM' : (($basis > 2150 && 1 === $r) ? 'FM' : ''),
			'vorname' => $vornamen[mt_rand(0, 19)], 'nachname' => $nachnamen[mt_rand(0, 23)],
			'dwz' => $ohneDwz ? 0 : $dwz, 'dwzIndex' => $ohneDwz ? 0 : mt_rand(5, 150),
			'elo' => $ohneDwz ? 2534 : ($dwz > 1700 ? $dwz + mt_rand(-40, 40) : 0),
			'published' => '1',
		));
	}

	return $id;
};

$mannschaften = array
(
	$landesliga => array(
		$mannschaftAnlegen($landesliga, 1, 'SF Teststadt', 1, 10, 2150),
		$mannschaftAnlegen($landesliga, 2, 'SC Rochade', 1, 10, 2200),
		$mannschaftAnlegen($landesliga, 3, 'SV Bauernsturm', 1, 10, 2050),
		$mannschaftAnlegen($landesliga, 4, 'TSG Springer', 1, 10, 2100),
		$mannschaftAnlegen($landesliga, 5, 'SK Läufer', 1, 10, 2000),
		$mannschaftAnlegen($landesliga, 6, 'SG Turm', 1, 10, 1950),
	),
	$staffelA => array(
		$mannschaftAnlegen($staffelA, 1, 'SF Teststadt', 2, 8, 1850),
		$mannschaftAnlegen($staffelA, 2, 'SC Rochade', 2, 8, 1800),
		$mannschaftAnlegen($staffelA, 3, 'SV Bauernsturm', 2, 8, 1750),
		$mannschaftAnlegen($staffelA, 4, 'SK Läufer', 2, 8, 1700),
		$mannschaftAnlegen($staffelA, 5, 'Schachfreunde Dame', 1, 8, 1780),
	),
	$staffelB => array(
		$mannschaftAnlegen($staffelB, 1, 'TSG Springer', 2, 8, 1700),
		$mannschaftAnlegen($staffelB, 2, 'SG Turm', 2, 8, 1650),
		$mannschaftAnlegen($staffelB, 3, 'SC Patt', 1, 8, 1600),
		$mannschaftAnlegen($staffelB, 4, 'SV Remis', 1, 8, 1550, true),
	),
);

$bretterJeLiga = array($landesliga => 8, $staffelA => 6, $staffelB => 6);
$termine = array($staffelA => array(1 => '13.09.2026', '04.10.2026', '01.11.2026', '22.11.2026', '13.12.2026'));
$ergebnisse = array('1:0', '1:0', '½:½', '½:½', '½:½', '0:1', '0:1');
$paarungen = 0;

foreach ($mannschaften as $liga => $ids)
{
	$doppel = $liga === $staffelB;

	foreach (Berger::runden(count($ids), $doppel) as $runde => $paare)
	{
		foreach ($paare as $nr => list($h, $g))
		{
			$heim = $ids[$h - 1];
			$gast = $ids[$g - 1];
			$werte = array('pid' => $liga, 'tstamp' => $jetzt, 'runde' => $runde, 'heim' => $heim, 'gast' => $gast, 'published' => '1');

			if (isset($termine[$liga][$runde]))
			{
				$werte['datum'] = (string) strtotime(str_replace('.', '-', implode('-', array_reverse(explode('.', $termine[$liga][$runde])))));
			}

			// Die ersten drei Runden sind gespielt
			if ($runde <= 3)
			{
				$heimSpieler = $db->fetchFirstColumn('SELECT id FROM tl_schachligen_spieler WHERE pid=? ORDER BY rang', array($heim));
				$gastSpieler = $db->fetchFirstColumn('SELECT id FROM tl_schachligen_spieler WHERE pid=? ORDER BY rang', array($gast));

				for ($b = 1; $b <= $bretterJeLiga[$liga]; ++$b)
				{
					$werte['heimSpieler'.$b] = (int) $heimSpieler[$b - 1];
					$werte['gastSpieler'.$b] = (int) $gastSpieler[$b - 1];
					$werte['ergebnis'.$b] = $ergebnisse[mt_rand(0, 6)];
				}

				// Landesliga Runde 1, erste Paarung: Ersatzspieler aus SF Teststadt 2 an Brett 8
				if ($liga === $landesliga && 1 === $runde && 0 === $nr)
				{
					$werte['heimSpieler8'] = (int) $db->fetchOne('SELECT id FROM tl_schachligen_spieler WHERE pid=? ORDER BY rang LIMIT 1', array($mannschaften[$staffelA][0]));
				}

				// Landesliga Runde 2, erste Paarung: Brett 8 kampflos
				if ($liga === $landesliga && 2 === $runde && 0 === $nr)
				{
					$werte['gastSpieler8'] = 0;
					$werte['ergebnis8'] = '+:-';
				}

				// Stadtliga A Runde 3, erste Paarung: Ergebnis festgesetzt
				if ($liga === $staffelA && 3 === $runde && 0 === $nr)
				{
					for ($b = 1; $b <= 6; ++$b)
					{
						$werte['heimSpieler'.$b] = 0;
						$werte['gastSpieler'.$b] = 0;
						$werte['ergebnis'.$b] = '';
					}

					$werte['manuell'] = '1';
					$werte['manuellHeim'] = '6';
					$werte['manuellGast'] = '0';
					$werte['manuellGrund'] = 'kampflos';
				}
			}

			einfuegen($db, 'tl_schachligen_paarung', $werte);
			++$paarungen;
		}
	}
}

// Kreisklasse ohne Paarungen: zum Ausprobieren von „Spielplan erzeugen“.
// Erst nach den übrigen Staffeln angelegt, damit deren Zufallswerte gleich bleiben.
$kreisklasse = $knoten($wettbewerb, 384, 'Kreisklasse', 'sl-test-kreisklasse', array('bretter' => 4, 'rundentermine' => "20.09.2026\n18.10.2026\n15.11.2026"));
$mannschaftAnlegen($kreisklasse, 1, 'SF Teststadt', 3, 6, 1500);
$mannschaftAnlegen($kreisklasse, 2, 'SC Rochade', 3, 6, 1450);
$mannschaftAnlegen($kreisklasse, 3, 'SC Patt', 2, 6, 1400);
$mannschaftAnlegen($kreisklasse, 4, 'Schachfreunde Dame', 2, 6, 1350);

// Backend-Administrator für den Prüfstand
$passwort = bin2hex(random_bytes(8));
ablegen($db, 'tl_user', 'username', 'sl-admin', array
(
	'tstamp'    => $jetzt,
	'dateAdded' => $jetzt,
	'name'      => 'Schachligen Prüfstand',
	'email'     => 'sl-admin@example.org',
	'language'  => 'de',
	'password'  => password_hash($passwort, PASSWORD_DEFAULT),
	'admin'     => $ja,
	'disable'   => $nein,
	'pwChange'  => $nein,
));

// Seite mit dem Modul
$wurzel = (int) $db->fetchOne("SELECT id FROM tl_page WHERE type = 'root' ORDER BY sorting LIMIT 1");
$theme = (int) $db->fetchOne('SELECT id FROM tl_theme ORDER BY id LIMIT 1');
$seite = ablegen($db, 'tl_page', 'alias', 'schachligen-pruefstand', array('tstamp' => $jetzt, 'pid' => $wurzel, 'sorting' => 99999, 'title' => '[Test] Schachligen', 'type' => 'regular', 'published' => $ja));
$artikel = ablegen($db, 'tl_article', 'alias', 'schachligen-pruefstand', array('tstamp' => $jetzt, 'pid' => $seite, 'sorting' => 128, 'title' => '[Test] Schachligen', 'inColumn' => 'main', 'published' => $ja));
$modul = ablegen($db, 'tl_module', 'name', '[Test] Schachligen Wettbewerb', array
(
	'tstamp' => $jetzt, 'pid' => $theme, 'type' => 'schachligen_wettbewerb',
	'headline' => serialize(array('unit' => 'h1', 'value' => 'Mannschaftsmeisterschaft')),
	'schachligen_wettbewerbe' => serialize(array()),
	'schachligen_auswahl' => '1',
	'schachligen_ausgaben' => serialize(array('navigation', 'tabelle', 'kreuztabelle', 'runden', 'einzel', 'fortschritt', 'statistik', 'meldelisten')),
	'schachligen_offen' => serialize(array('tabelle', 'kreuztabelle')),
));

// Brotkrumen davor, um den Hook zu prüfen (Staffel und Ansicht werden angehängt)
$brotkrumen = ablegen($db, 'tl_module', 'name', '[Test] Schachligen Brotkrumen', array('tstamp' => $jetzt, 'pid' => $theme, 'type' => 'breadcrumb'));

foreach (array(64 => $brotkrumen, 128 => $modul) as $sortierung => $id)
{
	if (false === $db->fetchOne("SELECT id FROM tl_content WHERE pid = ? AND ptable = 'tl_article' AND type = 'module' AND module = ?", array($artikel, $id)))
	{
		$db->insert('tl_content', array('pid' => $artikel, 'ptable' => 'tl_article', 'sorting' => $sortierung, 'tstamp' => $jetzt, 'type' => 'module', 'module' => $id));
	}
}

file_put_contents(
	__DIR__.'/zugang-'.$kennung.'.local.md',
	"# Testzugang Schachligen (nicht versioniert)\n\nInstallation: $projekt\nSeite: /schachligen-pruefstand (Alias)\n\n- Backend sl-admin / $passwort\n"
);

printf("Wettbewerb %d, %d Paarungen, Seite %d, Modul %d angelegt. Zugang: pruefstand/zugang-%s.local.md\n", $wettbewerb, $paarungen, $seite, $modul, $kennung);

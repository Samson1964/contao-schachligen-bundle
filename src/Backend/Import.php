<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Backend;

use Contao\BackendTemplate;
use Contao\Database;
use Contao\Environment;
use Contao\Input;
use Contao\StringUtil;
use Contao\System;
use Schachbulle\ContaoSchachligenBundle\Classes\Csv;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Classes\Import as Regeln;
use Schachbulle\ContaoSchachligenBundle\Classes\Pruefung;
use Schachbulle\ContaoSchachligenBundle\Dca\Paarung;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * CSV-Import von Meldelisten und Paarungen einer Staffel.
 *
 * Aufgerufen als key-Rückruf des Backend-Moduls aus der Mannschaftsliste
 * (&key=importMeldeliste) bzw. der Paarungsliste (&key=importPaarungen); die
 * ID der Staffel steht im Parameter "id". Die Seite zeigt ein Formular für
 * eine Datei oder eingefügten Text. „Prüfen“ liest alles und meldet, was
 * geschähe, ohne zu schreiben; „Importieren“ schreibt die fehlerfreien
 * Zeilen. Die Regeln für einzelne Zeilen stehen in Classes\Import.
 */
class Import
{
	/**
	 * Formularkennung im Feld FORM_SUBMIT.
	 */
	private const FORMULAR = 'schachligen_import';

	/**
	 * Gesammelte Meldungen des Laufs.
	 *
	 * @var array<int, array{art: string, zeile: int, text: string}>
	 */
	private array $meldungen = array();

	/**
	 * Zähler des Laufs: neu, aktualisiert, übersprungen.
	 *
	 * @var array<string, int>
	 */
	private array $zahlen = array('neu' => 0, 'aktualisiert' => 0, 'uebersprungen' => 0);

	/**
	 * Importiert eine Meldeliste (Spieler) in die Mannschaften der Staffel.
	 *
	 * Spalten siehe Classes\Import::MELDELISTE; Pflicht sind Mannschaft,
	 * Rang und Nachname. Die Mannschaft ist der Name oder die Losnummer;
	 * ein unbekannter Name legt die Mannschaft an. Ein Spieler mit derselben
	 * Rangnummer in derselben Mannschaft wird aktualisiert, sonst angelegt —
	 * gelöscht wird nichts, weil Paarungen auf die Spieler verweisen.
	 *
	 * Seiteneffekte beim Importieren: schreibt in tl_schachligen_spieler und
	 * tl_schachligen_mannschaft.
	 *
	 * @return string HTML für den Hauptbereich des Backends
	 */
	public function meldeliste(): string
	{
		return $this->seite('meldeliste');
	}

	/**
	 * Importiert Paarungen mit Brettern und Ergebnissen in die Staffel.
	 *
	 * Spalten siehe Classes\Import::PAARUNGEN und Import::brettspalte(); Pflicht
	 * sind Runde, Heim und Gast. Spieler werden über ihre Rangnummer in der
	 * Mannschaft gesucht, danach in den Mannschaften, aus denen Ersatzspieler
	 * kommen dürfen. Eine Paarung mit gleicher Runde, Heim- und
	 * Gastmannschaft wird aktualisiert (etwa ein vorher erzeugter
	 * Spielplan), sonst angelegt. Die Prüfungen der Paarungsmaske laufen mit:
	 * Zeilen mit Fehlern werden übersprungen, Warnungen nur gemeldet.
	 *
	 * Seiteneffekte beim Importieren: schreibt in tl_schachligen_paarung.
	 *
	 * @return string HTML für den Hauptbereich des Backends
	 */
	public function paarungen(): string
	{
		return $this->seite('paarungen');
	}

	/**
	 * Baut die Importseite und führt den Import aus, wenn das Formular gesendet wurde.
	 *
	 * Den Text liefert eine hochgeladene Datei oder, ohne Datei, das
	 * Textfeld. Der Text wird roh aus dem Request gelesen, nicht über
	 * Input::post(), das Sonderzeichen umschreiben würde.
	 *
	 * @param string $art "meldeliste" oder "paarungen"
	 *
	 * @return string HTML für den Hauptbereich des Backends
	 */
	private function seite(string $art): string
	{
		System::loadLanguageFile('default');
		System::loadLanguageFile('tl_schachligen');
		System::loadLanguageFile('tl_schachligen_paarung');

		$sprache = $GLOBALS['TL_LANG']['tl_schachligen']['import'] ?? array();
		$liga = Database::getInstance()->prepare('SELECT * FROM tl_schachligen WHERE id=? AND pid>0')->execute((int) Input::get('id'));
		$request = System::getContainer()->get('request_stack')->getCurrentRequest();

		$vorlage = new BackendTemplate('be_schachligen_import');
		$vorlage->art = $art;
		$vorlage->sprache = $sprache;
		$vorlage->zurueck = StringUtil::specialchars((string) preg_replace('/&(amp;)?key=\w+/', '', Environment::get('request')));
		$vorlage->aktion = StringUtil::specialchars(Environment::get('request'));
		$vorlage->formular = self::FORMULAR;
		$vorlage->token = System::getContainer()->get('contao.csrf.token_manager')->getDefaultTokenValue();
		$vorlage->staffel = $liga->numRows ? (string) $liga->title : '';
		$vorlage->text = '';
		$vorlage->gelaufen = false;
		$vorlage->probe = true;

		if (!$liga->numRows || null === $request || self::FORMULAR !== $request->request->get('FORM_SUBMIT'))
		{
			return $vorlage->parse();
		}

		$text = (string) $request->request->get('csv', '');
		$datei = $request->files->get('datei');

		if ($datei instanceof UploadedFile && $datei->isValid())
		{
			$text = (string) file_get_contents($datei->getPathname());
		}
		else
		{
			// Nur eingefügter Text wird wieder ins Feld geschrieben, damit er sich korrigieren lässt
			$vorlage->text = StringUtil::specialchars($text);
		}

		$probe = 'importieren' !== $request->request->get('aktion');
		$csv = Csv::lesen($text);

		if (array() === $csv['zeilen'])
		{
			$this->melden('fehler', 0, 'leer', array());
		}
		elseif ('meldeliste' === $art)
		{
			$this->meldelisteEinlesen($liga->row(), $csv, $probe);
		}
		else
		{
			$this->paarungenEinlesen($liga->row(), $csv, $probe);
		}

		$vorlage->gelaufen = true;
		$vorlage->probe = $probe;
		$vorlage->meldungen = $this->meldungen;
		$vorlage->zahlen = $this->zahlen;

		return $vorlage->parse();
	}

	/**
	 * Liest die Zeilen einer Meldeliste und schreibt sie, wenn gewünscht.
	 *
	 * @param array<string, mixed>                                            $liga  Datensatz der Staffel
	 * @param array{spalten: array<int, string>, zeilen: array<int, array{zeile: int, werte: array<string, string>}>} $csv Ergebnis von Csv::lesen()
	 * @param bool                                                            $probe true = nichts schreiben
	 */
	private function meldelisteEinlesen(array $liga, array $csv, bool $probe): void
	{
		$db = Database::getInstance();
		$zuordnung = Regeln::zuordnung($csv['spalten'], Regeln::MELDELISTE);

		if (!$this->pflichtspalten($zuordnung, array('mannschaft', 'rang', 'nachname')))
		{
			return;
		}

		$this->unbekannteSpalten($csv['spalten'], Regeln::MELDELISTE, false);

		$mannschaften = array();
		$teams = $db->prepare('SELECT id, title, losnummer FROM tl_schachligen_mannschaft WHERE pid=?')->execute((int) $liga['id']);

		while ($teams->next())
		{
			$mannschaften[(int) $teams->id] = array('title' => (string) $teams->title, 'losnummer' => (int) $teams->losnummer);
		}

		$raenge = array();

		if (array() !== $mannschaften)
		{
			$personen = $db->execute('SELECT id, pid, rang FROM tl_schachligen_spieler WHERE pid IN ('.implode(',', array_keys($mannschaften)).')');

			while ($personen->next())
			{
				$raenge[(int) $personen->pid][(int) $personen->rang] = (int) $personen->id;
			}
		}

		$losnummer = array() === $mannschaften ? 0 : max(array_column($mannschaften, 'losnummer'));
		$probeId = 0;
		$gesehen = array();

		foreach ($csv['zeilen'] as $zeile)
		{
			$spieler = Regeln::spieler($zeile['werte'], $zuordnung);

			if ($this->fehlerMelden($zeile['zeile'], $spieler['fehler']))
			{
				continue;
			}

			$mannschaft = Regeln::mannschaftFinden($spieler['mannschaft'], $mannschaften);

			if (null === $mannschaft)
			{
				// Eine Zahl muss eine vorhandene Losnummer sein; ein Name legt die Mannschaft an
				if ('' === $spieler['mannschaft'] || 1 === preg_match('/^\d+$/', $spieler['mannschaft']))
				{
					$this->melden('fehler', $zeile['zeile'], 'mannschaftUnbekannt', array($spieler['mannschaft']));
					++$this->zahlen['uebersprungen'];
					continue;
				}

				$titel = trim((string) preg_replace('/\s+/u', ' ', $spieler['mannschaft']));
				++$losnummer;

				if ($probe)
				{
					$mannschaft = --$probeId;
				}
				else
				{
					$mannschaft = (int) $db->prepare('INSERT INTO tl_schachligen_mannschaft %s')
						->set(array('pid' => (int) $liga['id'], 'tstamp' => time(), 'title' => $titel, 'losnummer' => $losnummer, 'nummer' => 1, 'published' => '1'))
						->execute()
						->insertId;
				}

				$mannschaften[$mannschaft] = array('title' => $titel, 'losnummer' => $losnummer);
				$this->melden('info', $zeile['zeile'], 'mannschaftNeu', array($titel, $losnummer));
			}

			$rang = (int) $spieler['felder']['rang'];
			$schluessel = $mannschaft.'|'.$rang;

			if (isset($gesehen[$schluessel]))
			{
				$this->melden('fehler', $zeile['zeile'], 'rangDoppelt', array($rang, $mannschaften[$mannschaft]['title'], $gesehen[$schluessel]));
				++$this->zahlen['uebersprungen'];
				continue;
			}

			$gesehen[$schluessel] = $zeile['zeile'];
			$felder = $spieler['felder'] + array('tstamp' => time());

			if (isset($raenge[$mannschaft][$rang]))
			{
				if (!$probe)
				{
					$db->prepare('UPDATE tl_schachligen_spieler %s WHERE id=?')->set($felder)->execute($raenge[$mannschaft][$rang]);
				}

				++$this->zahlen['aktualisiert'];
				continue;
			}

			if (!$probe)
			{
				$db->prepare('INSERT INTO tl_schachligen_spieler %s')->set($felder + array('pid' => $mannschaft, 'published' => '1'))->execute();
			}

			++$this->zahlen['neu'];
		}
	}

	/**
	 * Liest die Zeilen der Paarungen und schreibt sie, wenn gewünscht.
	 *
	 * Der Prüfkontext (andere Paarungen des Wettbewerbs, Namen, Rangfolge)
	 * wird einmal geladen und mit jeder übernommenen Zeile fortgeschrieben,
	 * damit auch Widersprüche innerhalb der Datei auffallen — beim Prüfen
	 * ebenso wie beim Importieren.
	 *
	 * @param array<string, mixed>                                            $liga  Datensatz der Staffel
	 * @param array{spalten: array<int, string>, zeilen: array<int, array{zeile: int, werte: array<string, string>}>} $csv Ergebnis von Csv::lesen()
	 * @param bool                                                            $probe true = nichts schreiben
	 */
	private function paarungenEinlesen(array $liga, array $csv, bool $probe): void
	{
		$db = Database::getInstance();
		$staffel = (int) $liga['id'];
		$bretter = max(1, min((int) $liga['bretter'], 12));
		$zuordnung = Regeln::zuordnung($csv['spalten'], Regeln::PAARUNGEN);

		if (!$this->pflichtspalten($zuordnung, array('runde', 'heim', 'gast')))
		{
			return;
		}

		$brettspalten = array();

		foreach ($csv['spalten'] as $spalte)
		{
			if (null !== ($brett = Regeln::brettspalte($spalte)))
			{
				$brettspalten[$spalte] = $brett;
			}
		}

		$this->unbekannteSpalten($csv['spalten'], Regeln::PAARUNGEN, true);

		// Mannschaften des ganzen Wettbewerbs: die der Staffel für Heim und Gast,
		// alle für die Ersatzspieler aus tieferen Mannschaften desselben Vereins
		$ligen = array_values(array_unique(array_merge(array($staffel), array_map('intval', Datenlader::ligenDesWettbewerbs(Datenlader::wettbewerbVon($staffel))))));
		$alle = array();
		$teams = $db->execute('SELECT id, pid, title, losnummer, verein, nummer FROM tl_schachligen_mannschaft WHERE pid IN ('.implode(',', $ligen).') ORDER BY nummer');

		while ($teams->next())
		{
			$alle[(int) $teams->id] = $teams->row();
		}

		$mannschaften = array_filter($alle, static fn (array $m): bool => (int) $m['pid'] === $staffel);
		$raenge = array();

		if (array() !== $alle)
		{
			$personen = $db->execute('SELECT id, pid, rang FROM tl_schachligen_spieler WHERE pid IN ('.implode(',', array_keys($alle)).')');

			while ($personen->next())
			{
				$raenge[(int) $personen->pid][(int) $personen->rang] = (int) $personen->id;
			}
		}

		$vorhanden = array();

		foreach ($db->prepare('SELECT * FROM tl_schachligen_paarung WHERE pid=?')->execute($staffel)->fetchAllAssoc() as $zeile)
		{
			$vorhanden[(int) $zeile['runde'].'|'.(int) $zeile['heim'].'|'.(int) $zeile['gast']] = $zeile;
		}

		$kontext = Paarung::kontext(array('pid' => $staffel, 'id' => 0));
		$probeId = 0;

		foreach ($csv['zeilen'] as $zeile)
		{
			$eingabe = Regeln::paarung($zeile['werte'], $zuordnung, $brettspalten, $bretter);

			if ($this->fehlerMelden($zeile['zeile'], $eingabe['fehler']))
			{
				continue;
			}

			$ids = array();

			foreach (array('heim', 'gast') as $seite)
			{
				$ids[$seite] = Regeln::mannschaftFinden($eingabe[$seite], $mannschaften);

				if (null === $ids[$seite])
				{
					$this->melden('fehler', $zeile['zeile'], 'mannschaftUnbekannt', array($eingabe[$seite]));
				}
			}

			if (\in_array(null, $ids, true))
			{
				++$this->zahlen['uebersprungen'];
				continue;
			}

			$schluessel = $eingabe['runde'].'|'.$ids['heim'].'|'.$ids['gast'];
			$bestand = $vorhanden[$schluessel] ?? null;
			$werte = $bestand ?? array('id' => 0, 'pid' => $staffel, 'runde' => $eingabe['runde'], 'heim' => $ids['heim'], 'gast' => $ids['gast'], 'published' => '1');

			foreach (array('datum', 'uhrzeit') as $feld)
			{
				if (null !== $eingabe[$feld])
				{
					$werte[$feld] = (string) $eingabe[$feld];
				}
			}

			$fehler = array();

			foreach ($eingabe['bretter'] as $nummer => $brett)
			{
				if (isset($brett['ergebnis']))
				{
					$werte['ergebnis'.$nummer] = $brett['ergebnis'];
				}

				foreach (array('heim', 'gast') as $seite)
				{
					if (!isset($brett[$seite]))
					{
						continue;
					}

					$spieler = 0;

					if ($brett[$seite] > 0)
					{
						$spieler = Regeln::spielerNachRang($brett[$seite], $this->ersatzreihenfolge($ids[$seite], $alle), $raenge);

						if (null === $spieler)
						{
							$fehler[] = array('spielerUnbekannt', array($nummer, $brett[$seite], $alle[$ids[$seite]]['title']));
							continue;
						}
					}

					$werte[$seite.'Spieler'.$nummer] = $spieler;
				}
			}

			if ($this->fehlerMelden($zeile['zeile'], $fehler))
			{
				continue;
			}

			$paarung = Datenlader::paarungAusZeile($werte, $bretter);
			$paarung['pid'] = $staffel;
			$umfeld = $kontext;
			$umfeld['andere'] = array_values(array_filter($kontext['andere'], static fn (array $k): bool => 0 === $paarung['id'] || (int) $k['id'] !== $paarung['id']));
			$pruefung = Pruefung::fehler($paarung, $umfeld);

			if (array() !== $pruefung)
			{
				foreach ($pruefung as $meldung)
				{
					$this->meldungUebernehmen('fehler', $zeile['zeile'], $meldung);
				}

				++$this->zahlen['uebersprungen'];
				continue;
			}

			foreach (Pruefung::warnungen($paarung, $umfeld) as $meldung)
			{
				$this->meldungUebernehmen('warnung', $zeile['zeile'], $meldung);
			}

			$speichern = $werte;
			unset($speichern['id']);
			$speichern['tstamp'] = time();

			if (null !== $bestand)
			{
				if (!$probe)
				{
					$db->prepare('UPDATE tl_schachligen_paarung %s WHERE id=?')->set($speichern)->execute((int) $bestand['id']);
				}

				++$this->zahlen['aktualisiert'];
			}
			else
			{
				$werte['id'] = $probe ? --$probeId : (int) $db->prepare('INSERT INTO tl_schachligen_paarung %s')->set($speichern)->execute()->insertId;
				++$this->zahlen['neu'];
			}

			// Für die folgenden Zeilen: diese Paarung gehört jetzt zum Bestand
			$vorhanden[$schluessel] = $werte;
			$fortgeschrieben = Datenlader::paarungAusZeile($werte, $bretter);
			$fortgeschrieben['pid'] = $staffel;
			$umfeld['andere'][] = $fortgeschrieben;
			$kontext['andere'] = $umfeld['andere'];
		}
	}

	/**
	 * Liefert die Mannschaften, in denen die Rangnummern einer Mannschaft gesucht werden.
	 *
	 * Zuerst die Mannschaft selbst, dann die tieferen Mannschaften desselben
	 * Vereins im Wettbewerb (höhere Mannschaftsnummer), aufsteigend — wie in
	 * der Auswahlliste der Paarungsmaske.
	 *
	 * @param int                                $mannschaft ID der Mannschaft
	 * @param array<int, array<string, mixed>>   $alle       Alle Mannschaften des Wettbewerbs, nach Nummer sortiert
	 *
	 * @return array<int, int> Mannschaft-IDs
	 */
	private function ersatzreihenfolge(int $mannschaft, array $alle): array
	{
		$reihenfolge = array($mannschaft);
		$verein = trim((string) ($alle[$mannschaft]['verein'] ?? ''));

		if ('' === $verein)
		{
			return $reihenfolge;
		}

		foreach ($alle as $id => $andere)
		{
			if ($verein === trim((string) $andere['verein']) && (int) $andere['nummer'] > (int) $alle[$mannschaft]['nummer'])
			{
				$reihenfolge[] = (int) $id;
			}
		}

		return $reihenfolge;
	}

	/**
	 * Prüft, ob die Pflichtspalten vorhanden sind, und meldet fehlende.
	 *
	 * @param array<string, string> $zuordnung Ergebnis von Classes\Import::zuordnung()
	 * @param array<int, string>    $pflicht   Felder, die eine Spalte brauchen
	 *
	 * @return bool true, wenn alle vorhanden sind
	 */
	private function pflichtspalten(array $zuordnung, array $pflicht): bool
	{
		$fehlend = array_diff($pflicht, array_keys($zuordnung));

		if (array() !== $fehlend)
		{
			$this->melden('fehler', 1, 'spaltenFehlen', array(implode(', ', $fehlend)));

			return false;
		}

		return true;
	}

	/**
	 * Meldet Spalten, die der Import nicht kennt und deshalb übergeht.
	 *
	 * @param array<int, string>                $spalten   Vereinheitlichte Spaltennamen der Datei
	 * @param array<string, array<int, string>> $schema    MELDELISTE oder PAARUNGEN
	 * @param bool                              $bretter   true = Brettspalten gelten als bekannt
	 */
	private function unbekannteSpalten(array $spalten, array $schema, bool $bretter): void
	{
		$bekannt = array_merge(...array_values($schema));
		$fremd = array_filter($spalten, static fn (string $s): bool => '' !== $s && !\in_array($s, $bekannt, true) && (!$bretter || null === Regeln::brettspalte($s)));

		if (array() !== $fremd)
		{
			$this->melden('info', 1, 'spaltenIgnoriert', array(implode(', ', $fremd)));
		}
	}

	/**
	 * Meldet die Fehler einer Zeile und zählt sie als übersprungen.
	 *
	 * @param int                                                $zeile  Zeilennummer in der Datei
	 * @param array<int, array{0: string, 1: array<int, mixed>}> $fehler Fehler aus Classes\Import
	 *
	 * @return bool true, wenn es Fehler gab (die Zeile also übersprungen wird)
	 */
	private function fehlerMelden(int $zeile, array $fehler): bool
	{
		foreach ($fehler as list($text, $werte))
		{
			$this->melden('fehler', $zeile, $text, $werte);
		}

		if (array() !== $fehler)
		{
			++$this->zahlen['uebersprungen'];
		}

		return array() !== $fehler;
	}

	/**
	 * Übernimmt eine Meldung von Classes\Pruefung mit dem Text der Paarungsmaske.
	 *
	 * @param string                                                      $art     "fehler" oder "warnung"
	 * @param int                                                         $zeile   Zeilennummer in der Datei
	 * @param array{feld: string, text: string, werte: array<int, mixed>} $meldung Die Meldung
	 */
	private function meldungUebernehmen(string $art, int $zeile, array $meldung): void
	{
		$this->meldungen[] = array('art' => $art, 'zeile' => $zeile, 'text' => Paarung::meldungstext($meldung));
	}

	/**
	 * Legt eine Meldung mit Text aus der Sprachdatei ab.
	 *
	 * Die Werte werden maskiert, weil sie aus der hochgeladenen Datei stammen
	 * und im Backend als HTML erscheinen.
	 *
	 * @param string             $art   "fehler", "warnung" oder "info"
	 * @param int                $zeile Zeilennummer in der Datei, 0 = ohne
	 * @param string             $text  Schlüssel in $GLOBALS['TL_LANG']['tl_schachligen']['import']['meldungen']
	 * @param array<int, mixed>  $werte Platzhalter
	 */
	private function melden(string $art, int $zeile, string $text, array $werte): void
	{
		$vorlage = $GLOBALS['TL_LANG']['tl_schachligen']['import']['meldungen'][$text] ?? $text;
		$werte = array_map(static fn ($w) => \is_string($w) ? StringUtil::specialchars($w) : $w, $werte);

		$this->meldungen[] = array('art' => $art, 'zeile' => $zeile, 'text' => vsprintf($vorlage, $werte));
	}
}

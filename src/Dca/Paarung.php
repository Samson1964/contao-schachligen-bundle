<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Dca;

use Contao\Database;
use Contao\DataContainer;
use Contao\Date;
use Contao\Input;
use Contao\Message;
use Schachbulle\ContaoSchachligenBundle\Classes\Auswertung;
use Schachbulle\ContaoSchachligenBundle\Classes\Datenlader;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;
use Schachbulle\ContaoSchachligenBundle\Classes\Pgn;
use Schachbulle\ContaoSchachligenBundle\Classes\Pruefung;

/**
 * Rückrufe für die Paarungen (tl_schachligen_paarung).
 */
class Paarung
{
	/**
	 * Zwischenspeicher der Spielerlisten je Mannschaft für die Dauer eines Aufrufs.
	 *
	 * Die Optionen werden für jedes Brett einzeln abgefragt (bis zu 24-mal je
	 * Maske); ohne Zwischenspeicher wären das ebenso viele Abfragen.
	 *
	 * @var array<int, array<string, array<int, string>>>
	 */
	private static array $spielerlisten = array();

	/**
	 * Fehler der Prüfung je Paarung für die Dauer eines Aufrufs.
	 *
	 * Die Prüfung hängt an bis zu 26 Feldern; gerechnet wird nur beim ersten.
	 *
	 * @var array<int, array<int, array<string, mixed>>>
	 */
	private static array $fehler = array();

	/**
	 * Baut die Palette mit der gewünschten Zahl von Brettern.
	 *
	 * @param int $bretter Zahl der Bretter, 1 bis Baum::MAX_BRETTER
	 *
	 * @return string Die Palette für tl_schachligen_paarung
	 */
	public static function palette(int $bretter): string
	{
		$felder = array();

		for ($i = 1; $i <= max(1, min($bretter, Baum::MAX_BRETTER)); ++$i)
		{
			$felder[] = 'heimSpieler'.$i.',ergebnis'.$i.',gastSpieler'.$i;
		}

		return '{paarung_legend},runde,datum,uhrzeit,heim,gast;{bretter_legend},'.implode(',', $felder).';{wertung_legend:hide},manuell;{bemerkung_legend:hide},bemerkung;{pgn_legend:hide},pgn;{publish_legend},published';
	}

	/**
	 * Richtet die Eingabemaske auf die Staffel ein.
	 *
	 * Setzt die Palette auf die Brettzahl der Staffel und bindet unter
	 * Contao 4 eine kleine Stildatei ein, die dort die Breitenklasse w33 nachrüstet
	 * (Contao 5 bringt sie mit). Läuft im Konstruktor von DC_Table, also vor
	 * dem Laden des Datensatzes — die Staffel wird deshalb über die
	 * Datensatz-ID nachgeschlagen.
	 *
	 * @param DataContainer|null $dc Der Data Container
	 */
	public function maskeEinrichten(?DataContainer $dc = null): void
	{
		// Die Konstante VERSION gibt es nur bis Contao 4
		if (\defined('VERSION'))
		{
			$GLOBALS['TL_CSS'][] = 'bundles/contaoschachligen/backend.css|static';
		}

		if (null === $dc || (int) $dc->id <= 0 || !\in_array(Input::get('act'), array('edit', 'show'), true))
		{
			return;
		}

		$liga = Database::getInstance()
			->prepare('SELECT l.bretter FROM tl_schachligen_paarung p JOIN tl_schachligen l ON l.id=p.pid WHERE p.id=?')
			->limit(1)
			->execute((int) $dc->id);

		if ($liga->numRows)
		{
			$GLOBALS['TL_DCA']['tl_schachligen_paarung']['palettes']['default'] = self::palette((int) $liga->bretter);
		}
	}

	/**
	 * Schlägt für eine neue Paarung die zuletzt bearbeitete Runde vor.
	 *
	 * Wer eine Runde von Hand ansetzt, legt mehrere Paarungen derselben Runde
	 * hintereinander an — deshalb die höchste vorhandene Runde, nicht die
	 * nächste.
	 *
	 * @param string              $table    Name der Tabelle
	 * @param int|string          $insertId ID des neuen Datensatzes
	 * @param array<string,mixed> $set      Die beim Anlegen geschriebenen Werte, mit pid
	 * @param DataContainer|null  $dc       Der Data Container, ungenutzt
	 */
	public function rundeVorschlagen(string $table, $insertId, array $set, ?DataContainer $dc = null): void
	{
		$db = Database::getInstance();
		$runde = (int) $db->prepare('SELECT MAX(runde) AS runde FROM tl_schachligen_paarung WHERE pid=? AND id!=?')
			->execute((int) ($set['pid'] ?? 0), (int) $insertId)
			->runde;

		$db->prepare('UPDATE tl_schachligen_paarung SET runde=? WHERE id=?')
			->execute(max(1, $runde), (int) $insertId);
	}

	/**
	 * Beschriftet eine Paarung in der Liste der Staffel.
	 *
	 * Zeigt Runde, Termin, beide Mannschaften und das aus den Brettern
	 * errechnete Ergebnis — dieselbe Rechnung wie im Frontend.
	 *
	 * @param array<string,mixed> $row   Der Datensatz
	 * @param string              $label Die vorformatierte Beschriftung, ungenutzt
	 * @param mixed               ...$weitere Weitere Argumente, ungenutzt
	 *
	 * @return string HTML der Beschriftung
	 */
	public function beschriftung(array $row, string $label = '', ...$weitere): string
	{
		$db = Database::getInstance();
		$namen = array();

		foreach (array('heim', 'gast') as $seite)
		{
			$namen[$seite] = (string) $db->prepare('SELECT title FROM tl_schachligen_mannschaft WHERE id=?')->execute((int) $row[$seite])->title;
		}

		$paarung = Datenlader::paarungAusZeile($row, Baum::MAX_BRETTER);
		$ergebnis = Format::ergebnis((new Auswertung(array(), array()))->ergebnis($paarung));
		$termin = '' !== (string) $row['datum'] ? Date::parse('d.m.Y', (int) $row['datum']).' ' : '';

		return sprintf(
			'<span style="display:inline-block;min-width:5.5em;color:#999">%s %d</span> <span style="color:#999">%s</span>%s – %s <strong style="margin-left:1em">%s</strong>',
			$GLOBALS['TL_LANG']['tl_schachligen_paarung']['runde'][0] ?? 'Runde',
			(int) $row['runde'],
			$termin,
			$namen['heim'] ?: '?',
			$namen['gast'] ?: '?',
			$ergebnis
		);
	}

	/**
	 * Liefert die Mannschaften der Staffel für Heim und Gast.
	 *
	 * @param DataContainer|null $dc Der Data Container mit der ID der Paarung
	 *
	 * @return array<int, string> Mannschafts-ID => "Los. Name"
	 */
	public function mannschaften(?DataContainer $dc = null): array
	{
		$liga = $this->ligaDerPaarung($dc);

		if ($liga <= 0)
		{
			return array();
		}

		$optionen = array();
		$liste = Database::getInstance()
			->prepare('SELECT id, title, losnummer FROM tl_schachligen_mannschaft WHERE pid=? ORDER BY losnummer, title')
			->execute($liga);

		while ($liste->next())
		{
			$optionen[(int) $liste->id] = ((int) $liste->losnummer > 0 ? $liste->losnummer.'. ' : '').$liste->title;
		}

		return $optionen;
	}

	/**
	 * Spielerauswahl für die Heimbretter.
	 *
	 * @param DataContainer|null $dc Der Data Container mit der ID der Paarung
	 *
	 * @return array<string, array<int, string>> Optgroups: Mannschaftsname => Spieler
	 */
	public function heimSpieler(?DataContainer $dc = null): array
	{
		return $this->spielerFuer('heim', $dc);
	}

	/**
	 * Spielerauswahl für die Gastbretter.
	 *
	 * @param DataContainer|null $dc Der Data Container mit der ID der Paarung
	 *
	 * @return array<string, array<int, string>> Optgroups: Mannschaftsname => Spieler
	 */
	public function gastSpieler(?DataContainer $dc = null): array
	{
		return $this->spielerFuer('gast', $dc);
	}

	/**
	 * Prüft eine manuell eingegebene Punktzahl und vereinheitlicht sie.
	 *
	 * Erlaubt sind Dezimalkomma, Dezimalpunkt und das Zeichen ½ ("4½", "4,5",
	 * "4.5"). Gespeichert wird immer mit Punkt, damit die Auswertung den Wert
	 * ohne Umweg als Zahl lesen kann.
	 *
	 * @param mixed         $value Die Eingabe
	 * @param DataContainer $dc    Der Data Container, ungenutzt
	 *
	 * @throws \RuntimeException Wenn die Eingabe keine Zahl ist; Contao zeigt die
	 *                           Meldung am Feld an
	 *
	 * @return string Die Zahl mit Dezimalpunkt
	 */
	public function punktzahlPruefen($value, DataContainer $dc): string
	{
		$text = str_replace(array(',', ' '), array('.', ''), trim((string) $value));
		$text = (string) preg_replace('/^(\d*)½$/u', '$1.5', $text);

		if ('.5' === substr($text, 0, 2))
		{
			$text = '0'.$text;
		}

		if ('' === $text || !is_numeric($text) || (float) $text < 0)
		{
			throw new \RuntimeException($GLOBALS['TL_LANG']['tl_schachligen_paarung']['keinePunktzahl'] ?? 'Bitte eine Punktzahl wie 4,5 eingeben.');
		}

		return (string) (float) $text;
	}

	/**
	 * Prüft beim Speichern, ob das Feld an einem Fehler beteiligt ist.
	 *
	 * Hängt als save_callback an Heim, Gast und allen Spielerfeldern. Die
	 * Regeln (Classes\Pruefung::fehler()) laufen einmal je Paarung und Aufruf
	 * über die gesendeten Werte; jedes Feld wirft dann nur die Meldungen, die
	 * zu ihm gehören. Contao zeigt sie am Feld und speichert die Paarung nicht.
	 *
	 * @param mixed         $value Der gesendete Wert, wird unverändert zurückgegeben
	 * @param DataContainer $dc    Der Data Container mit ID und aktuellem Feld
	 *
	 * @throws \RuntimeException Mit dem Text des ersten Fehlers an diesem Feld
	 *
	 * @return mixed Der Wert
	 */
	public function fehlerPruefen($value, DataContainer $dc)
	{
		$id = (int) $dc->id;

		if ($id <= 0)
		{
			return $value;
		}

		if (!isset(self::$fehler[$id]))
		{
			$paarung = self::gesendetePaarung($dc);
			self::$fehler[$id] = null === $paarung ? array() : Pruefung::fehler($paarung, self::kontext($paarung));
		}

		foreach (self::$fehler[$id] as $meldung)
		{
			if ($meldung['feld'] === $dc->field)
			{
				throw new \RuntimeException(self::meldungstext($meldung));
			}
		}

		return $value;
	}

	/**
	 * Zeigt nach dem Speichern Warnungen zur Paarung an.
	 *
	 * Warnungen (Classes\Pruefung::warnungen()) halten das Speichern nicht
	 * auf, etwa ein Brett ohne Ergebnis in einem schon gespielten Kampf. Sie
	 * erscheinen als Hinweis über der Maske bzw. der Liste, jeweils mit Runde
	 * und Begegnung, damit sie auch beim Bearbeiten mehrerer Paarungen
	 * zuzuordnen sind.
	 *
	 * Hinterlegte Partien werden gezählt: Gibt es mehr als Bretter, bleiben
	 * die überzähligen ohne Brett und sind im Frontend nur über „alle Partien“
	 * zu bekommen.
	 *
	 * Seiteneffekt: Message::addInfo() in der Sitzung.
	 *
	 * @param DataContainer|null $dc Der Data Container mit der ID der Paarung
	 */
	public function warnungenZeigen(?DataContainer $dc = null): void
	{
		if (null === $dc || (int) $dc->id <= 0)
		{
			return;
		}

		$zeile = Database::getInstance()->prepare('SELECT * FROM tl_schachligen_paarung WHERE id=?')->execute((int) $dc->id);

		if (!$zeile->numRows)
		{
			return;
		}

		$paarung = self::paarungAusDatensatz($zeile->row());
		$kontext = self::kontext($paarung);
		$kopf = sprintf(
			'%s %d, %s – %s: ',
			$GLOBALS['TL_LANG']['tl_schachligen_paarung']['runde'][0] ?? 'Runde',
			(int) $paarung['runde'],
			$kontext['mannschaften'][(int) $paarung['heim']] ?? '?',
			$kontext['mannschaften'][(int) $paarung['gast']] ?? '?'
		);

		foreach (Pruefung::warnungen($paarung, $kontext) as $meldung)
		{
			Message::addInfo($kopf.self::meldungstext($meldung));
		}

		// Mehr Partien als Bretter: die überzähligen erscheinen nirgends
		$partien = \count(Pgn::partien((string) $zeile->pgn));

		if ($partien > \count($paarung['bretter']))
		{
			Message::addInfo($kopf.sprintf($GLOBALS['TL_LANG']['tl_schachligen_paarung']['pruefung']['pgnZuViele'] ?? '%d / %d', $partien, \count($paarung['bretter'])));
		}
	}

	/**
	 * Setzt die Paarung aus Datenbank und gesendetem Formular zusammen.
	 *
	 * Grundlage ist der gespeicherte Datensatz; jedes Feld, das im Formular
	 * gesendet wurde, ersetzt den gespeicherten Wert. Beim Bearbeiten mehrerer
	 * Datensätze (act=editAll) tragen die Felder die ID als Anhang
	 * („heim_12“).
	 *
	 * @param DataContainer $dc Der Data Container mit der ID der Paarung
	 *
	 * @return array<string, mixed>|null Die Paarung im Aufbau von Classes\Pruefung,
	 *                                   oder null, wenn es den Datensatz nicht gibt
	 */
	private static function gesendetePaarung(DataContainer $dc): ?array
	{
		$id = (int) $dc->id;
		$zeile = Database::getInstance()->prepare('SELECT * FROM tl_schachligen_paarung WHERE id=?')->execute($id);

		if (!$zeile->numRows)
		{
			return null;
		}

		$werte = $zeile->row();
		$anhang = 'editAll' === Input::get('act') ? '_'.$id : '';
		$felder = array('runde', 'heim', 'gast');

		for ($i = 1; $i <= Baum::MAX_BRETTER; ++$i)
		{
			array_push($felder, 'heimSpieler'.$i, 'ergebnis'.$i, 'gastSpieler'.$i);
		}

		foreach ($felder as $feld)
		{
			$gesendet = Input::post($feld.$anhang);

			if (null !== $gesendet)
			{
				$werte[$feld] = $gesendet;
			}
		}

		// Das Datum kommt formatiert („05.10.2025“); unlesbar bleibt das gespeicherte
		$datum = Input::post('datum'.$anhang);

		if (null !== $datum)
		{
			try
			{
				$werte['datum'] = '' === trim((string) $datum) ? '' : (new Date((string) $datum, Date::getNumericDateFormat()))->tstamp;
			}
			catch (\Exception $e)
			{
				// Ungültige Eingabe: Contao meldet sie am Feld selbst
			}
		}

		return self::paarungAusDatensatz($werte);
	}

	/**
	 * Wandelt einen Datensatz in den Aufbau von Classes\Pruefung um.
	 *
	 * Die Zahl der Bretter kommt aus der Staffel; Bretter jenseits davon
	 * werden nicht geprüft, auch wenn alte Werte darin stehen.
	 *
	 * @param array<string, mixed> $zeile Datensatz aus tl_schachligen_paarung
	 *
	 * @return array<string, mixed> Die Paarung mit pid
	 */
	private static function paarungAusDatensatz(array $zeile): array
	{
		$bretter = (int) Database::getInstance()->prepare('SELECT bretter FROM tl_schachligen WHERE id=?')->execute((int) $zeile['pid'])->bretter;
		$paarung = Datenlader::paarungAusZeile($zeile, max(1, min($bretter, Baum::MAX_BRETTER)));
		$paarung['pid'] = (int) $zeile['pid'];

		return $paarung;
	}

	/**
	 * Lädt das Umfeld einer Paarung für die Prüfungen.
	 *
	 * Gelesen werden alle anderen Paarungen des Wettbewerbs (für Spieler, die
	 * in derselben Runde in einer anderen Staffel aushelfen), die Namen der
	 * Mannschaften und Spieler für die Meldungen und die Rangfolge der Spieler
	 * (Mannschaftsnummer, Rangnummer) für die Brettreihenfolge.
	 *
	 * @param array<string, mixed> $paarung Die Paarung mit pid
	 *
	 * @return array<string, mixed> Der Kontext im Aufbau von Classes\Pruefung
	 */
	public static function kontext(array $paarung): array
	{
		$db = Database::getInstance();
		$staffel = (int) $paarung['pid'];
		$ligen = Datenlader::ligenDesWettbewerbs(Datenlader::wettbewerbVon($staffel));
		$ligen = array_values(array_unique(array_merge(array($staffel), array_map('intval', $ligen))));
		$liste = implode(',', $ligen);

		$andere = array();
		$zeilen = $db->prepare('SELECT * FROM tl_schachligen_paarung WHERE pid IN ('.$liste.') AND id!=?')->execute((int) $paarung['id'])->fetchAllAssoc();

		foreach ($zeilen as $zeile)
		{
			$kampf = Datenlader::paarungAusZeile($zeile, Baum::MAX_BRETTER);
			$kampf['pid'] = (int) $zeile['pid'];
			$andere[] = $kampf;
		}

		$mannschaften = array();
		$nummern = array();
		$teams = $db->execute('SELECT id, title, nummer FROM tl_schachligen_mannschaft WHERE pid IN ('.$liste.')');

		while ($teams->next())
		{
			$mannschaften[(int) $teams->id] = (string) $teams->title;
			$nummern[(int) $teams->id] = (int) $teams->nummer;
		}

		$spieler = array();
		$rangfolge = array();

		if (array() !== $mannschaften)
		{
			$personen = $db->execute('SELECT id, pid, rang, titel, akadTitel, nachname, vorname FROM tl_schachligen_spieler WHERE pid IN ('.implode(',', array_keys($mannschaften)).')');

			while ($personen->next())
			{
				$spieler[(int) $personen->id] = Format::spielerBackend($personen->row());
				$rangfolge[(int) $personen->id] = array($nummern[(int) $personen->pid] ?? 0, (int) $personen->rang);
			}
		}

		return array
		(
			'andere'       => $andere,
			'doppelrunde'  => (bool) $db->prepare('SELECT doppelrunde FROM tl_schachligen WHERE id=?')->execute($staffel)->doppelrunde,
			'mannschaften' => $mannschaften,
			'spieler'      => $spieler,
			'rangfolge'    => $rangfolge,
		);
	}

	/**
	 * Übersetzt eine Prüfmeldung in den Text der Sprachdatei.
	 *
	 * @param array{feld: string, text: string, werte: array<int, mixed>} $meldung Die Meldung
	 *
	 * @return string Der Text mit eingesetzten Werten; ohne Sprachtext der Schlüssel
	 */
	public static function meldungstext(array $meldung): string
	{
		$vorlage = $GLOBALS['TL_LANG']['tl_schachligen_paarung']['pruefung'][$meldung['text']] ?? $meldung['text'];

		return vsprintf($vorlage, $meldung['werte']);
	}

	/**
	 * Stellt die Spielerauswahl für eine Seite der Paarung zusammen.
	 *
	 * Zur Wahl stehen die gemeldeten Spieler der Mannschaft und dahinter die
	 * Spieler aller tieferen Mannschaften desselben Vereins im selben
	 * Wettbewerb (höhere Mannschaftsnummer) — als Ersatzspieler. Jede
	 * Mannschaft bildet eine eigene Gruppe in der Auswahlliste.
	 *
	 * Beim Speichern nach einem Mannschaftswechsel (submitOnChange) steht die
	 * neue Mannschaft schon im Formular, unter Contao 5 aber noch nicht in der
	 * Datenbank — deshalb hat der gesendete Wert Vorrang.
	 *
	 * @param string             $seite "heim" oder "gast"
	 * @param DataContainer|null $dc    Der Data Container mit der ID der Paarung
	 *
	 * @return array<string, array<int, string>> Optgroups: Mannschaftsname => Spieler-ID => Beschriftung
	 */
	private function spielerFuer(string $seite, ?DataContainer $dc): array
	{
		if (null === $dc || (int) $dc->id <= 0)
		{
			return array();
		}

		$mannschaft = 0;

		if ('tl_schachligen_paarung' === Input::post('FORM_SUBMIT') && null !== Input::post($seite))
		{
			$mannschaft = (int) Input::post($seite);
		}

		if ($mannschaft <= 0)
		{
			$mannschaft = (int) Database::getInstance()
				->prepare('SELECT '.$seite.' FROM tl_schachligen_paarung WHERE id=?')
				->execute((int) $dc->id)
				->$seite;
		}

		if ($mannschaft <= 0)
		{
			return array();
		}

		return self::$spielerlisten[$mannschaft] ??= self::spielerlisteMitErsatz($mannschaft);
	}

	/**
	 * Liest die Spieler einer Mannschaft samt möglicher Ersatzspieler.
	 *
	 * @param int $mannschaft ID der Mannschaft
	 *
	 * @return array<string, array<int, string>> Optgroups: Mannschaftsname => Spieler-ID => Beschriftung
	 */
	private static function spielerlisteMitErsatz(int $mannschaft): array
	{
		$db = Database::getInstance();
		$eigene = $db->prepare('SELECT id, pid, title, verein, nummer FROM tl_schachligen_mannschaft WHERE id=?')->execute($mannschaft);

		if (!$eigene->numRows)
		{
			return array();
		}

		$mannschaften = array((int) $eigene->id => (string) $eigene->title);

		// Ersatzspieler: tiefere Mannschaften desselben Vereins im selben Wettbewerb
		if ('' !== trim((string) $eigene->verein))
		{
			$ligen = Datenlader::ligenDesWettbewerbs(Datenlader::wettbewerbVon((int) $eigene->pid));

			if (array() !== $ligen)
			{
				$tiefere = $db->prepare('SELECT id, title FROM tl_schachligen_mannschaft WHERE verein=? AND nummer>? AND pid IN ('.implode(',', array_map('intval', $ligen)).') ORDER BY nummer')
					->execute((string) $eigene->verein, (int) $eigene->nummer);

				while ($tiefere->next())
				{
					$mannschaften[(int) $tiefere->id] = (string) $tiefere->title;
				}
			}
		}

		$optionen = array();
		$spieler = $db->execute('SELECT id, pid, rang, titel, akadTitel, nachname, vorname, dwz FROM tl_schachligen_spieler WHERE pid IN ('.implode(',', array_keys($mannschaften)).') ORDER BY rang, nachname');

		while ($spieler->next())
		{
			$gruppe = $mannschaften[(int) $spieler->pid];
			$name = Format::spielerBackend($spieler->row());
			$optionen[$gruppe][(int) $spieler->id] = $spieler->rang.'. '.$name.((int) $spieler->dwz > 0 ? ' ('.$spieler->dwz.')' : '');
		}

		return $optionen;
	}

	/**
	 * Ermittelt die Staffel, zu der die bearbeitete Paarung gehört.
	 *
	 * @param DataContainer|null $dc Der Data Container mit der ID der Paarung
	 *
	 * @return int ID der Staffel, 0 wenn unbekannt
	 */
	private function ligaDerPaarung(?DataContainer $dc): int
	{
		if (null === $dc || (int) $dc->id <= 0)
		{
			return 0;
		}

		// Beim Bearbeiten einer Paarung steht deren ID im Data Container
		$pid = Database::getInstance()
			->prepare('SELECT pid FROM tl_schachligen_paarung WHERE id=?')
			->execute((int) $dc->id);

		return $pid->numRows ? (int) $pid->pid : 0;
	}
}

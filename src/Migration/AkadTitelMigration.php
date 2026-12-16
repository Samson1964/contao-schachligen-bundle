<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;
use Schachbulle\ContaoSchachligenBundle\Classes\Format;

/**
 * Verschiebt akademische Titel aus dem Vornamen in das Feld akadTitel.
 *
 * Bis Version 0.3 gab es für „Dr.“ und „Prof. Dr.“ kein Feld; bei der
 * Bundesliga 2025/26 standen sie deshalb bei 22 von 707 Spielern im Vornamen.
 * Die Migration läuft nur für Spieler, deren akadTitel noch leer ist, und
 * lässt einen bereits gepflegten Titel unberührt.
 *
 * Contao führt Migrationen vor und nach der Schemaaktualisierung aus. Beim
 * ersten Durchlauf fehlt die Spalte noch; shouldRun() prüft das und wartet
 * auf den zweiten.
 */
class AkadTitelMigration extends AbstractMigration
{
	private Connection $connection;

	/**
	 * Übernimmt die Datenbankverbindung (Autowiring).
	 *
	 * @param Connection $connection Die Doctrine-Verbindung der Installation
	 */
	public function __construct(Connection $connection)
	{
		$this->connection = $connection;
	}

	/**
	 * Name der Migration, wie ihn contao:migrate und das Installtool zeigen.
	 *
	 * @return string Kurze Beschreibung auf Deutsch
	 */
	public function getName(): string
	{
		return 'Schachligen: akademische Titel aus dem Vornamen übernehmen';
	}

	/**
	 * Prüft, ob es Vornamen mit führendem akademischem Titel gibt.
	 *
	 * Die SQL-Abfrage sucht grob nach „Dr.“ oder „Prof.“ am Anfang; ob der
	 * Titel wirklich abgetrennt werden kann, entscheidet erst
	 * Format::akadTitelTrennen(). Damit die Migration nicht endlos angeboten
	 * wird, zählen nur Treffer, die sich auch trennen lassen.
	 *
	 * @return bool true, wenn mindestens ein Spieler umzustellen ist
	 */
	public function shouldRun(): bool
	{
		return array() !== $this->kandidaten();
	}

	/**
	 * Trennt die Titel ab und schreibt beide Felder.
	 *
	 * Seiteneffekt: ändert tl_schachligen_spieler.vorname und .akadTitel.
	 * Der Zeitstempel bleibt, weil sich am Spieler inhaltlich nichts ändert.
	 *
	 * @return MigrationResult Erfolg mit der Zahl der umgestellten Spieler
	 */
	public function run(): MigrationResult
	{
		$anzahl = 0;

		foreach ($this->kandidaten() as $id => $teile)
		{
			$this->connection->update('tl_schachligen_spieler', array('akadTitel' => $teile['akadTitel'], 'vorname' => $teile['vorname']), array('id' => $id));
			++$anzahl;
		}

		return $this->createResult(true, sprintf('%d Spieler: akademischer Titel aus dem Vornamen übernommen.', $anzahl));
	}

	/**
	 * Sucht die Spieler, bei denen sich ein Titel abtrennen lässt.
	 *
	 * @return array<int, array{akadTitel: string, vorname: string}> Spieler-ID => neue Werte;
	 *                                                               leer, wenn Tabelle oder
	 *                                                               Spalte noch fehlen
	 */
	private function kandidaten(): array
	{
		$schema = $this->connection->createSchemaManager();

		if (!$schema->tablesExist(array('tl_schachligen_spieler')))
		{
			return array();
		}

		$spalten = array_change_key_case($schema->listTableColumns('tl_schachligen_spieler'), CASE_LOWER);

		if (!isset($spalten['akadtitel']))
		{
			return array();
		}

		$zeilen = $this->connection->fetchAllAssociative(
			"SELECT id, vorname FROM tl_schachligen_spieler WHERE akadTitel='' AND (vorname LIKE 'Dr.%' OR vorname LIKE 'Prof.%')"
		);

		$ergebnis = array();

		foreach ($zeilen as $zeile)
		{
			$teile = Format::akadTitelTrennen((string) $zeile['vorname']);

			if ('' !== $teile['akadTitel'])
			{
				$ergebnis[(int) $zeile['id']] = $teile;
			}
		}

		return $ergebnis;
	}
}

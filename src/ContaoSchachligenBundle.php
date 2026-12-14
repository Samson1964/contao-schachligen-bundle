<?php

declare(strict_types=1);

/*
 * Schachligen für Contao Open Source CMS
 *
 * @author    Frank Hoppe
 * @license   LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoSchachligenBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Hauptklasse des Bundles.
 *
 * Sie enthält keine eigene Logik. Symfony leitet aus ihrem Namen den
 * öffentlichen Pfad der Assets ab (bundles/contaoschachligen) und findet über
 * sie die Erweiterungsklasse im Verzeichnis DependencyInjection.
 */
class ContaoSchachligenBundle extends Bundle
{
}

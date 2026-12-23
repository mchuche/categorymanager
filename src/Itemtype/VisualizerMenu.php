<?php

/**
 * -------------------------------------------------------------------------
 * CategoryManager plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of CategoryManager.
 *
 * CategoryManager is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * CategoryManager is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with CategoryManager. If not, see <https://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 mchuche
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/mchuche/categorymanager
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Categorymanager\Itemtype;

use CommonGLPI;
use Session;
use Ticket;

/**
 * Entrée du menu « Outils » et règles d'accès au visualiseur.
 */
class VisualizerMenu extends CommonGLPI
{
    /**
     * Droit stocké dans glpi_profilerights (colonne name).
     * Réglé par profil : Configuration > Profils > [profil] > onglet CategoryManager.
     */
    public static string $rightname = 'plugin_categorymanager';

    public static function getTypeName($nb = 0)
    {
        return _n('Category visualizer', 'Category visualizers', $nb, 'categorymanager');
    }

    public static function getIcon(): string
    {
        return 'ti ti-chart-donut-2';
    }

    /**
     * Le menu pointe vers la route Symfony, pas vers un fichier front/.
     */
    public static function getSearchURL($full = true)
    {
        return ($full ? self::getRootDoc() : '') . '/plugins/categorymanager/visualizer';
    }

    /**
     * Préfixe d'URL de GLPI (vide s'il est installé à la racine du site).
     */
    public static function getRootDoc(): string
    {
        /** @var array<string, mixed> $CFG_GLPI */
        global $CFG_GLPI;

        $root = $CFG_GLPI['root_doc'] ?? '';

        return is_string($root) ? $root : '';
    }

    public static function canView(): bool
    {
        return Session::haveRight(self::getEffectiveRight(), READ);
    }

    /**
     * Lève l'exception GLPI habituelle si l'utilisateur n'a pas accès au visualiseur.
     */
    public static function checkVisualizerAccess(): void
    {
        Session::checkRight(self::getEffectiveRight(), READ);
    }

    /**
     * Droit à contrôler : celui du plugin, ou la lecture des tickets tant que la session ouverte
     * avant l'installation du plugin ne le connaît pas encore.
     */
    private static function getEffectiveRight(): string
    {
        $profile = $_SESSION['glpiactiveprofile'] ?? null;

        return is_array($profile) && array_key_exists(self::$rightname, $profile)
            ? self::$rightname
            : Ticket::$rightname;
    }
}

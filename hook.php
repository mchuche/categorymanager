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

use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;

/**
 * Crée le droit du plugin pour chaque profil qui ne l'a pas encore.
 *
 * Lecture par défaut pour les profils de l'interface centrale, aucun droit pour l'interface
 * simplifiée (Self-Service) : le visualiseur n'y existe pas. Un droit déjà présent n'est jamais
 * modifié, pour respecter le choix de l'administrateur lors d'une mise à jour.
 */
function plugin_categorymanager_install(): bool
{
    /** @var DBmysql $DB */
    global $DB;

    $existing = [];
    foreach ($DB->request([
        'SELECT' => ['profiles_id'],
        'FROM'   => ProfileRight::getTable(),
        'WHERE'  => ['name' => VisualizerMenu::$rightname],
    ]) as $row) {
        if (is_array($row)) {
            $existing[] = $row['profiles_id'];
        }
    }

    foreach ($DB->request([
        'SELECT' => ['id', 'interface'],
        'FROM'   => Profile::getTable(),
    ]) as $row) {
        if (!is_array($row) || in_array($row['id'], $existing, false)) {
            continue;
        }

        $DB->insert(ProfileRight::getTable(), [
            'profiles_id' => $row['id'],
            'name'        => VisualizerMenu::$rightname,
            'rights'      => $row['interface'] === 'central' ? READ : 0,
        ]);
    }

    // Vide le cache des noms de droits possibles (liste dérivée de glpi_profilerights)
    ProfileRight::cleanAllPossibleRights();

    return true;
}

/**
 * Supprime le droit du plugin de tous les profils.
 */
function plugin_categorymanager_uninstall(): bool
{
    if (!ProfileRight::deleteProfileRights([VisualizerMenu::$rightname])) {
        return false;
    }

    ProfileRight::cleanAllPossibleRights();

    return true;
}

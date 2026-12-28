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
use GlpiPlugin\Categorymanager\Profile\ProfileTab;

/** Version affichée dans Configuration > Plugins */
/** @phpstan-ignore theCodingMachineSafe.function (constante jamais définie ailleurs) */
define('PLUGIN_CATEGORYMANAGER_VERSION', '0.3.0');

// Version minimale de GLPI, incluse
/** @phpstan-ignore theCodingMachineSafe.function (constante jamais définie ailleurs) */
define('PLUGIN_CATEGORYMANAGER_MIN_GLPI', '12.0.0');

// Version maximale de GLPI, exclue
/** @phpstan-ignore theCodingMachineSafe.function (constante jamais définie ailleurs) */
define('PLUGIN_CATEGORYMANAGER_MAX_GLPI', '12.0.99');

/**
 * Initialisation : menu et onglet Profil.
 * Les classes de src/ (PSR-4) et les routes de src/Controller/ sont chargées par GLPI.
 */
function plugin_init_categorymanager(): void
{
    /** @var array<string, array<string, mixed>> $PLUGIN_HOOKS */
    global $PLUGIN_HOOKS;

    // Entrée dans le menu « Outils » (clé interne GLPI : tools)
    $PLUGIN_HOOKS['menu_toadd']['categorymanager'] = [
        'tools' => VisualizerMenu::class,
    ];

    Plugin::registerClass(VisualizerMenu::class);

    // Onglet « CategoryManager » sur Configuration > Profils : matrice du droit plugin_categorymanager
    Plugin::registerClass(ProfileTab::class, [
        'addtabon' => Profile::class,
    ]);
}

/**
 * Métadonnées du plugin (nom, version, prérequis).
 *
 * @return array{
 *      name: string,
 *      version: string,
 *      author: string,
 *      license: string,
 *      homepage: string,
 *      csp_compliant: bool,
 *      requirements: array{
 *          glpi: array{min: string, max: string},
 *          php: array{min: string}
 *      }
 * }
 */
function plugin_version_categorymanager(): array
{
    return [
        'name'          => 'CategoryManager',
        'version'       => PLUGIN_CATEGORYMANAGER_VERSION,
        'author'        => 'mchuche',
        'license'       => 'GPLv3+',
        'homepage'      => 'https://github.com/mchuche/categorymanager',
        // Tous les <script> passent par Html::script() / Html::scriptBlock(), qui posent le nonce (GLPI >= 12.0.4)
        'csp_compliant' => true,
        'requirements'  => [
            'glpi' => [
                'min' => PLUGIN_CATEGORYMANAGER_MIN_GLPI,
                'max' => PLUGIN_CATEGORYMANAGER_MAX_GLPI,
            ],
            'php'  => [
                'min' => '8.3.0',
            ],
        ],
    ];
}

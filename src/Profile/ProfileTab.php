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

namespace GlpiPlugin\Categorymanager\Profile;

use CommonGLPI;
use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use Html;
use Profile;
use Session;

/**
 * Onglet « CategoryManager » de Configuration > Profils > [profil] : droit d'accès au visualiseur.
 */
class ProfileTab extends Profile
{
    /** Droit requis pour modifier les profils (pas le droit du plugin). */
    public static string $rightname = 'profile';

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Profile && $item->getID() > 0) {
            return self::createTabEntry(
                __('CategoryManager', 'categorymanager'),
                0,
                $item::class,
                VisualizerMenu::getIcon(),
            );
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof Profile) {
            (new self())->showRightsForm($item->getID());
        }

        return true;
    }

    /**
     * Affiche la matrice de droits, enregistrée par le formulaire standard du profil GLPI.
     */
    private function showRightsForm(int $profiles_id): void
    {
        $profile = new Profile();
        if (!$profile->can($profiles_id, READ)) {
            return;
        }

        $can_edit = Session::haveRight(self::$rightname, UPDATE);

        echo "<div class='spaced'>";
        if ($can_edit) {
            echo "<form method='post' action='" . htmlescape(Profile::getFormURL()) . "'>";
        }

        $profile->displayRightsChoiceMatrix(
            [
                [
                    'itemtype' => VisualizerMenu::class,
                    'label'    => __('Access to the ITIL category visualizer', 'categorymanager'),
                    'field'    => VisualizerMenu::$rightname,
                    'rights'   => [READ => __('Read')],
                ],
            ],
            [
                'canedit' => $can_edit,
                'title'   => __('Access', 'categorymanager'),
            ],
        );

        if ($can_edit) {
            echo "<div class='text-center'>";
            echo Html::hidden('id', ['value' => $profiles_id]);
            echo Html::submit(_x('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary']);
            echo '</div>';
            Html::closeForm();
        }

        echo '</div>';
    }
}

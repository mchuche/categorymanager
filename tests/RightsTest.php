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

namespace GlpiPlugin\Categorymanager\Tests;

use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use Profile;
use ProfileRight;
use Ticket;

final class RightsTest extends VisualizerTestCase
{
    private function getRight(string $profile): ?int
    {
        $rights = getAllDataFromTable(ProfileRight::getTable(), [
            'profiles_id' => getItemByTypeName(Profile::class, $profile, true),
            'name'        => VisualizerMenu::$rightname,
        ]);

        return $rights === [] ? null : (int) reset($rights)['rights'];
    }

    public function testInstallGrantsReadToCentralProfilesOnly(): void
    {
        $this->assertTrue(plugin_categorymanager_uninstall());
        $this->assertNull($this->getRight('Technician'));

        $this->assertTrue(plugin_categorymanager_install());

        $this->assertSame(READ, $this->getRight('Technician'));
        $this->assertSame(0, $this->getRight('Self-Service'));
    }

    public function testUpdateKeepsAdministratorChoices(): void
    {
        ProfileRight::updateProfileRights(
            getItemByTypeName(Profile::class, 'Technician', true),
            [VisualizerMenu::$rightname => 0],
        );

        $this->assertTrue(plugin_categorymanager_install());

        $this->assertSame(0, $this->getRight('Technician'));
    }

    public function testMenuFollowsThePluginRight(): void
    {
        $this->login();

        $_SESSION['glpiactiveprofile'][VisualizerMenu::$rightname] = READ;
        $this->assertTrue(VisualizerMenu::canView());

        $_SESSION['glpiactiveprofile'][VisualizerMenu::$rightname] = 0;
        $this->assertFalse(VisualizerMenu::canView());
    }

    public function testMenuFallsBackToTicketRightInOlderSessions(): void
    {
        $this->login();
        unset($_SESSION['glpiactiveprofile'][VisualizerMenu::$rightname]);

        $_SESSION['glpiactiveprofile'][Ticket::$rightname] = READ;
        $this->assertTrue(VisualizerMenu::canView());

        $_SESSION['glpiactiveprofile'][Ticket::$rightname] = 0;
        $this->assertFalse(VisualizerMenu::canView());
    }
}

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

use CommonITILActor;
use Glpi\Tests\DbTestCase;
use Group;
use Group_Ticket;
use ITILCategory;
use Ticket;

abstract class VisualizerTestCase extends DbTestCase
{
    protected function createCategory(string $name, int $parent = 0): int
    {
        return $this->createItem(ITILCategory::class, [
            'name'              => $name,
            'entities_id'       => $this->getTestRootEntity(true),
            'is_recursive'      => 1,
            'itilcategories_id' => $parent,
        ])->getID();
    }

    protected function createAssignableGroup(string $name): int
    {
        return $this->createItem(Group::class, [
            'name'         => $name,
            'entities_id'  => $this->getTestRootEntity(true),
            'is_recursive' => 1,
            'is_assign'    => 1,
        ])->getID();
    }

    /**
     * Les colonnes calculées par GLPI (statut, dates, suppression) sont forcées en base.
     *
     * @param array<string, mixed> $forced
     */
    protected function createTicket(int $category, array $forced = [], ?int $entity = null): int
    {
        global $DB;

        $id = $this->createItem(Ticket::class, [
            'name'              => 'CategoryManager test',
            'content'           => 'CategoryManager test',
            'entities_id'       => $entity ?? $this->getTestRootEntity(true),
            'itilcategories_id' => $category,
        ])->getID();

        if ($forced !== []) {
            $DB->update(Ticket::getTable(), $forced, ['id' => $id]);
        }

        return $id;
    }

    protected function linkGroup(int $ticket, int $group, int $type = CommonITILActor::ASSIGN): void
    {
        global $DB;

        $DB->insert(Group_Ticket::getTable(), [
            'tickets_id' => $ticket,
            'groups_id'  => $group,
            'type'       => $type,
        ]);
    }
}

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
use CommonITILObject;
use GlpiPlugin\Categorymanager\Service\NativeDataService;

final class NativeDataServiceTest extends VisualizerTestCase
{
    public function testCategoriesExposeHierarchy(): void
    {
        $this->login();
        $parent = $this->createCategory('CM parent');
        $child = $this->createCategory('CM child', $parent);

        $categories = array_column(NativeDataService::getItilCategories(), null, 'id');

        $this->assertSame(0, $categories[$parent]['itilcategories_id']);
        $this->assertSame($parent, $categories[$child]['itilcategories_id']);
        $this->assertSame('CM parent > CM child', $categories[$child]['completename']);
    }

    public function testOnlyAssignableGroupsAreListed(): void
    {
        $this->login();
        $assignable = $this->createAssignableGroup('CM assignable');
        $other = $this->createAssignableGroup('CM other');
        $this->updateItem('Group', $other, ['is_assign' => 0]);

        $ids = array_column(NativeDataService::getAssignableGroups(), 'id');

        $this->assertContains($assignable, $ids);
        $this->assertNotContains($other, $ids);
    }

    public function testCountsIgnoreDeletedTicketsAndKeepEmptyCategories(): void
    {
        $this->login();
        $used = $this->createCategory('CM used');
        $empty = $this->createCategory('CM empty');
        $this->createTicket($used);
        $this->createTicket($used);
        $this->createTicket($used, ['is_deleted' => 1]);

        $this->assertSame(
            [$used => 2, $empty => 0],
            NativeDataService::getTicketCountsByCategory([$used, $empty]),
        );
    }

    public function testUnknownIdsAreCountedAsZero(): void
    {
        $this->login();
        $first = $this->createCategory('CM first');
        $last = $this->createCategory('CM last');
        $this->createTicket($first);
        $this->createTicket($last);

        $counts = NativeDataService::getTicketCountsByCategory([$first, ...range(900000, 900199), $last]);

        $this->assertCount(202, $counts);
        $this->assertSame(1, $counts[$first]);
        $this->assertSame(1, $counts[$last]);
    }

    public function testShowAllEntitiesGivesTheSameCounts(): void
    {
        $this->login();
        $category = $this->createCategory('CM all entities');
        $child = getItemByTypeName('Entity', '_test_child_1', true);
        $this->createTicket($category);
        $this->createTicket($category, [], $child);
        $this->createTicket($category, ['is_deleted' => 1]);
        $other = $this->createCategory('CM not requested');
        $this->createTicket($other);

        $_SESSION['glpishowallentities'] = 1;

        $this->assertSame([$category => 2], NativeDataService::getTicketCountsByCategory([$category]));
        $this->assertSame([], NativeDataService::getTicketCountsByCategory([]));
    }

    public function testNoIdsMeansNoCounts(): void
    {
        $this->login();

        $this->assertSame([], NativeDataService::getTicketCountsByCategory([]));
    }

    public function testDateRangeIncludesStartAndExcludesEnd(): void
    {
        $this->login();
        $category = $this->createCategory('CM range');
        $this->createTicket($category, ['date' => '2026-01-31 23:59:59']);
        $this->createTicket($category, ['date' => '2026-02-01 00:00:00']);
        $this->createTicket($category, ['date' => '2026-02-28 23:59:59']);
        $this->createTicket($category, ['date' => '2026-03-01 00:00:00']);

        $this->assertSame(
            [$category => 2],
            NativeDataService::getTicketCountsByCategoryInDateRange(
                [$category],
                '2026-02-01 00:00:00',
                '2026-03-01 00:00:00',
            ),
        );
    }

    public function testCountsAreLimitedToActiveEntities(): void
    {
        $this->login();
        $category = $this->createCategory('CM entities');
        $child_1 = getItemByTypeName('Entity', '_test_child_1', true);
        $child_2 = getItemByTypeName('Entity', '_test_child_2', true);
        $this->createTicket($category, ['date' => '2026-02-10 10:00:00'], $child_1);
        $this->createTicket($category, ['date' => '2026-02-10 10:00:00'], $child_2);
        $range = ['2026-02-01', '2026-03-01'];

        $this->setEntity('_test_root_entity', true);
        $this->assertSame([$category => 2], NativeDataService::getTicketCountsByCategory([$category]));
        $this->assertSame(
            [$category => 2],
            NativeDataService::getTicketCountsByCategoryInDateRange([$category], ...$range),
        );

        $this->setEntity('_test_child_1', false);
        $this->assertSame([$category => 1], NativeDataService::getTicketCountsByCategory([$category]));
        $this->assertSame(
            [$category => 1],
            NativeDataService::getTicketCountsByCategoryInDateRange([$category], ...$range),
        );
    }

    public function testLongAndShortRangesUseTheSameRules(): void
    {
        $this->login();
        $category = $this->createCategory('CM long range');
        $child_1 = getItemByTypeName('Entity', '_test_child_1', true);
        $child_2 = getItemByTypeName('Entity', '_test_child_2', true);
        $in_range = ['date' => '2026-02-10 10:00:00'];
        $this->createTicket($category, $in_range, $child_1);
        $this->createTicket($category, $in_range, $child_2);
        $this->createTicket($category, $in_range + ['is_deleted' => 1], $child_1);
        $this->createTicket($category, ['date' => '2024-02-10 10:00:00'], $child_1);
        $this->createTicket($category, ['date' => '2026-03-01 00:00:00'], $child_1);

        $this->setEntity('_test_child_1', false);

        $count = static fn(string $start): array
            => NativeDataService::getTicketCountsByCategoryInDateRange([$category], $start, '2026-03-01 00:00:00');
        $this->assertSame([$category => 1], $count('2026-02-01'));
        $this->assertSame([$category => 1], $count('2025-03-01'));
        $this->assertSame([$category => 3], NativeDataService::getTicketCountsByCategory([$category]));
    }

    public function testGroupCountsOnlySolvedOrClosedAssignedTickets(): void
    {
        $this->login();
        $category = $this->createCategory('CM groups');
        $group = $this->createAssignableGroup('CM group');
        $in_range = ['solvedate' => '2026-02-10 10:00:00'];

        $solved = $this->createTicket($category, ['status' => CommonITILObject::SOLVED] + $in_range);
        $this->linkGroup($solved, $group);

        $closed = $this->createTicket($category, ['status' => CommonITILObject::CLOSED] + $in_range);
        $this->linkGroup($closed, $group);

        $reopened = $this->createTicket($category, ['status' => CommonITILObject::ASSIGNED] + $in_range);
        $this->linkGroup($reopened, $group);

        $requester_only = $this->createTicket($category, ['status' => CommonITILObject::CLOSED] + $in_range);
        $this->linkGroup($requester_only, $group, CommonITILActor::REQUESTER);

        $too_old = $this->createTicket(
            $category,
            ['status' => CommonITILObject::CLOSED, 'solvedate' => '2026-01-10 10:00:00'],
        );
        $this->linkGroup($too_old, $group);

        $this->assertSame(
            [$group => 2],
            NativeDataService::getTicketSolvedOrClosedCountsForGroupsInDateRange(
                [$group],
                '2026-02-01',
                '2026-03-01',
            ),
        );
    }
}

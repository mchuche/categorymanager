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

use GlpiPlugin\Categorymanager\Controller\NativeApiController;
use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class NativeApiControllerTest extends VisualizerTestCase
{
    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function call(string $method, string $action, string $body = ''): array
    {
        $request = Request::create('/native?action=' . $action, $method, content: $body);
        $response = (new NativeApiController())($request);

        return [$response->getStatusCode(), json_decode((string) $response->getContent(), true)];
    }

    public function testCountsAreReturnedById(): void
    {
        $this->login();
        $category = $this->createCategory('CM api');
        $this->createTicket($category);

        [$status, $data] = $this->call('POST', 'ticket_counts', json_encode(['ids' => [$category, 0, -1, 'x']]));

        $this->assertSame(200, $status);
        $this->assertSame(['ok' => true, 'counts' => [$category => 1]], $data);
    }

    public function testEmptyCountsStayAJsonObject(): void
    {
        $this->login();
        $request = Request::create('/native?action=ticket_counts', 'POST', content: '{"ids": []}');

        $this->assertSame(
            '{"ok":true,"counts":{}}',
            (new NativeApiController())($request)->getContent(),
        );
    }

    /**
     * @return iterable<string, array{string, string, string, int}>
     */
    public static function invalidRequestsProvider(): iterable
    {
        yield 'unknown action' => ['GET', 'nope', '', 400];
        yield 'GET on a POST action' => ['GET', 'ticket_counts', '', 405];
        yield 'invalid JSON' => ['POST', 'ticket_counts', '{', 400];
        yield 'missing ids' => ['POST', 'ticket_counts', '{}', 400];
        yield 'missing dates' => ['POST', 'ticket_counts_range', '{"ids": [1]}', 400];
        yield 'invalid date' => ['POST', 'ticket_counts_range', '{"ids": [1], "start": "abc", "end": "2026-01-01"}', 400];
        yield 'missing groups' => ['POST', 'group_counts_range', '{"start": "2026-01-01", "end": "2026-02-01"}', 400];
    }

    #[DataProvider('invalidRequestsProvider')]
    public function testInvalidRequestsAreRejected(string $method, string $action, string $body, int $expected): void
    {
        $this->login();

        [$status, $data] = $this->call($method, $action, $body);

        $this->assertSame($expected, $status);
        $this->assertFalse($data['ok']);
        $this->assertNotEmpty($data['error']);
    }

    public function testAccessIsDeniedWithoutTheRight(): void
    {
        $this->login();
        $_SESSION['glpiactiveprofile'][VisualizerMenu::$rightname] = 0;

        [$status, $data] = $this->call('GET', 'categories');

        $this->assertSame(403, $status);
        $this->assertArrayNotHasKey('categories', $data);
    }
}

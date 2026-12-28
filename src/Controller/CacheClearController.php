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

namespace GlpiPlugin\Categorymanager\Controller;

use Glpi\Controller\AbstractController;
use Glpi\Http\Firewall;
use Glpi\Security\Attribute\SecurityStrategy;
use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Invalidation du « cache serveur » : sans effet dans GLPI, où les données sont toujours lues en base.
 * La route existe pour que l'interface Vue soit identique en mode développement (cache FastAPI).
 * URL : /plugins/categorymanager/cache/clear
 */
final class CacheClearController extends AbstractController
{
    #[Route('/cache/clear', name: 'categorymanager_cache_clear', methods: ['POST'])]
    #[SecurityStrategy(Firewall::STRATEGY_CENTRAL_ACCESS)]
    public function __invoke(): JsonResponse
    {
        VisualizerMenu::checkVisualizerAccess();

        return new JsonResponse(['cleared' => true, 'rows_deleted' => 0]);
    }
}

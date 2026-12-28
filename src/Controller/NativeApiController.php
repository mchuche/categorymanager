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
use Glpi\Exception\Http\AccessDeniedHttpException;
use Glpi\Exception\SessionExpiredException;
use Glpi\Http\Firewall;
use Glpi\Security\Attribute\SecurityStrategy;
use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use GlpiPlugin\Categorymanager\Service\NativeDataService;
use InvalidArgumentException;
use Safe\Exceptions\InfoException;
use Safe\Exceptions\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use Toolbox;

use function Safe\json_decode;
use function Safe\preg_match;
use function Safe\session_write_close;
use function Safe\set_time_limit;

/**
 * API JSON du visualiseur (session GLPI, sans jetons REST).
 * Protection CSRF : assurée par le noyau GLPI 12 (en-têtes Sec-Fetch-Site / Origin).
 * URL : /plugins/categorymanager/native?action=…
 */
final class NativeApiController extends AbstractController
{
    private const array POST_ACTIONS = ['ticket_counts', 'ticket_counts_range', 'group_counts_range'];

    #[Route('/native', name: 'categorymanager_native_api', methods: ['GET', 'POST'])]
    #[SecurityStrategy(Firewall::STRATEGY_CENTRAL_ACCESS)]
    public function __invoke(Request $request): Response
    {
        try {
            VisualizerMenu::checkVisualizerAccess();

            return $this->handle($request);
        } catch (AccessDeniedHttpException) {
            return $this->jsonError(
                Response::HTTP_FORBIDDEN,
                __('CategoryManager access denied: your profile lacks the read right.', 'categorymanager'),
            );
        } catch (SessionExpiredException) {
            return $this->jsonError(
                Response::HTTP_UNAUTHORIZED,
                __('Session expired — log in to GLPI again and reload the visualizer.', 'categorymanager'),
            );
        } catch (InvalidArgumentException $e) {
            return $this->jsonError(Response::HTTP_BAD_REQUEST, $e->getMessage());
        } catch (Throwable $e) {
            // Le détail reste dans le journal : il peut contenir du SQL ou des chemins serveur
            Toolbox::logInFile(
                'php-errors',
                'categorymanager native API: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n",
            );

            return $this->jsonError(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                __('Server error — see the GLPI logs (php-errors) for details.', 'categorymanager'),
            );
        }
    }

    private function handle(Request $request): JsonResponse
    {
        $action = $request->query->getString('action');

        if (in_array($action, self::POST_ACTIONS, true) && !$request->isMethod('POST')) {
            return $this->jsonError(
                Response::HTTP_METHOD_NOT_ALLOWED,
                __('POST method expected.', 'categorymanager'),
            );
        }

        // Les droits sont vérifiés et la session n'est plus modifiée : libérer son verrou évite de
        // bloquer les autres pages GLPI de l'utilisateur pendant les comptages
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        // Les agrégations peuvent être longues sur de gros volumes de tickets
        try {
            set_time_limit(300);
        } catch (InfoException) {
            // Interdit par la configuration PHP : on garde la limite par défaut
        }

        return match ($action) {
            'categories' => new JsonResponse([
                'ok'         => true,
                'categories' => NativeDataService::getItilCategories(),
            ]),
            'groups' => new JsonResponse([
                'ok'     => true,
                'groups' => NativeDataService::getAssignableGroups(),
            ]),
            'ticket_counts' => $this->handleTicketCounts($request),
            'ticket_counts_range' => $this->handleTicketCountsInRange($request),
            'group_counts_range' => $this->handleGroupCountsInRange($request),
            default => $this->jsonError(Response::HTTP_BAD_REQUEST, __('Unknown action.', 'categorymanager')),
        };
    }

    private function handleTicketCounts(Request $request): JsonResponse
    {
        $input = $this->getJsonInput($request);

        return $this->jsonCounts(
            NativeDataService::getTicketCountsByCategory($this->getIds($input, 'ids')),
        );
    }

    private function handleTicketCountsInRange(Request $request): JsonResponse
    {
        $input = $this->getJsonInput($request);

        return $this->jsonCounts(
            NativeDataService::getTicketCountsByCategoryInDateRange(
                $this->getIds($input, 'ids'),
                $this->getDate($input, 'start'),
                $this->getDate($input, 'end'),
            ),
        );
    }

    private function handleGroupCountsInRange(Request $request): JsonResponse
    {
        $input = $this->getJsonInput($request);

        return $this->jsonCounts(
            NativeDataService::getTicketSolvedOrClosedCountsForGroupsInDateRange(
                $this->getIds($input, 'group_ids'),
                $this->getDate($input, 'start'),
                $this->getDate($input, 'end'),
            ),
        );
    }

    /**
     * @return array<mixed>
     */
    private function getJsonInput(Request $request): array
    {
        try {
            $input = json_decode($request->getContent(), true);
        } catch (JsonException) {
            $input = null;
        }

        if (!is_array($input)) {
            throw new InvalidArgumentException(__('Invalid JSON body.', 'categorymanager'));
        }

        return $input;
    }

    /**
     * Identifiants strictement positifs, sans doublon.
     *
     * @param array<mixed> $input
     *
     * @return list<int>
     */
    private function getIds(array $input, string $key): array
    {
        $values = $input[$key] ?? null;
        if (!is_array($values)) {
            throw new InvalidArgumentException($this->invalidParameterMessage($key));
        }

        $ids = [];
        foreach ($values as $value) {
            if (is_numeric($value) && (int) $value > 0) {
                $ids[(int) $value] = (int) $value;
            }
        }

        return array_values($ids);
    }

    /**
     * Date « AAAA-MM-JJ » ou « AAAA-MM-JJ hh:mm:ss ».
     *
     * @param array<mixed> $input
     */
    private function getDate(array $input, string $key): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/D', $value) !== 1) {
            throw new InvalidArgumentException($this->invalidParameterMessage($key));
        }

        return $value;
    }

    private function invalidParameterMessage(string $key): string
    {
        return sprintf(__('Invalid "%s" parameter.', 'categorymanager'), $key);
    }

    /**
     * @param array<int, int> $counts id => nombre de tickets
     */
    private function jsonCounts(array $counts): JsonResponse
    {
        // (object) : un tableau vide doit rester un objet JSON, pas une liste
        return new JsonResponse(['ok' => true, 'counts' => (object) $counts]);
    }

    private function jsonError(int $code, string $message): JsonResponse
    {
        return new JsonResponse(['ok' => false, 'error' => $message], $code);
    }
}

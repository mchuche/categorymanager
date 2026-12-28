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

namespace GlpiPlugin\Categorymanager\Service;

use CommonITILActor;
use CommonITILObject;
use DBmysql;
use Glpi\DBAL\QueryExpression;
use Glpi\DBAL\QuerySubQuery;
use Glpi\DBAL\QueryUnion;
use Group;
use Group_Ticket;
use ITILCategory;
use Ticket;

use function Safe\strtotime;

/**
 * Données du visualiseur, lues dans la session web courante : elles sont limitées aux entités
 * actives de l'utilisateur connecté.
 *
 * Les comptages sont des agrégations SQL directes (GROUP BY) et non des appels au moteur de
 * recherche par catégorie, trop lourds quand il y a des centaines de catégories. Chaque comptage
 * parcourt les tickets une seule fois pour tous les ids : une requête par lot d'ids (IN) relirait
 * la table à chaque lot, jusqu'au 504 du serveur web sur de gros volumes.
 */
final class NativeDataService
{
    /**
     * Jusqu'à cette durée, lire les tickets de la période coûte moins cher que croiser les index.
     */
    private const int DIRECT_READ_MAX_DAYS = 62;

    /**
     * Catégories ITIL visibles, au format attendu par l'interface Vue.
     *
     * @return list<array{
     *     id: int,
     *     name: string,
     *     completename: string,
     *     itilcategories_id: int,
     *     level: int,
     *     entities_id: int,
     *     comment: string
     * }>
     */
    public static function getItilCategories(): array
    {
        $table = ITILCategory::getTable();

        $categories = [];
        foreach (self::fetch([
            'SELECT' => ['id', 'name', 'completename', 'itilcategories_id', 'level', 'entities_id', 'comment'],
            'FROM'   => $table,
            'WHERE'  => getEntitiesRestrictCriteria($table, '', '', 'auto'),
            'ORDER'  => ['completename ASC'],
            'LIMIT'  => 2000,
        ]) as $row) {
            $categories[] = [
                'id'                => self::toInt($row['id']),
                'name'              => self::toString($row['name']),
                'completename'      => self::toString($row['completename']),
                'itilcategories_id' => self::toInt($row['itilcategories_id']),
                'level'             => self::toInt($row['level']),
                'entities_id'       => self::toInt($row['entities_id']),
                'comment'           => self::toString($row['comment']),
            ];
        }

        return $categories;
    }

    /**
     * Groupes assignables aux tickets, visibles pour l'utilisateur.
     *
     * @return list<array{id: int, name: string}>
     */
    public static function getAssignableGroups(): array
    {
        $table = Group::getTable();

        $groups = [];
        foreach (self::fetch([
            'SELECT' => ['id', 'completename'],
            'FROM'   => $table,
            'WHERE'  => array_merge(['is_assign' => 1], getEntitiesRestrictCriteria($table, '', '', 'auto')),
            'ORDER'  => ['completename ASC'],
            'LIMIT'  => 8000,
        ]) as $row) {
            $id = self::toInt($row['id']);
            $name = trim(self::toString($row['completename']));

            $groups[] = [
                'id'   => $id,
                'name' => $name !== '' ? $name : sprintf('%s %d', Group::getTypeName(1), $id),
            ];
        }

        return $groups;
    }

    /**
     * Nombre de tickets par catégorie (catégorie exacte du ticket, sans les sous-catégories).
     *
     * @param list<int> $ids
     *
     * @return array<int, int> id de catégorie => nombre
     */
    public static function getTicketCountsByCategory(array $ids): array
    {
        // En « voir tout », l'index de itilcategories_id suffit à compter tous les tickets, sans lire
        // la table. Les tickets supprimés, en principe peu nombreux, sont déduits à part.
        if (($_SESSION['glpishowallentities'] ?? false) && $ids !== []) {
            $field = Ticket::getTable() . '.itilcategories_id';
            $all = self::countByGroup($ids, $field, ['FROM' => Ticket::getTable()]);
            $deleted = self::countByGroup(
                $ids,
                $field,
                ['FROM' => Ticket::getTable(), 'WHERE' => [Ticket::getTable() . '.is_deleted' => 1]],
            );
            foreach ($all as $id => $nb) {
                $all[$id] = max(0, $nb - $deleted[$id]);
            }

            return $all;
        }

        return self::countByCategoryFromIndexes($ids, []);
    }

    /**
     * Idem, pour les tickets ouverts dans l'intervalle [start, end[.
     *
     * @param list<int> $ids
     *
     * @return array<int, int> id de catégorie => nombre
     */
    public static function getTicketCountsByCategoryInDateRange(array $ids, string $start, string $end): array
    {
        $range = self::dateRangeCriteria('date', $start, $end);
        $days = (strtotime($end) - strtotime($start)) / DAY_TIMESTAMP;

        return $days > self::DIRECT_READ_MAX_DAYS
            ? self::countByCategoryFromIndexes($ids, $range)
            : self::countTicketsByCategory($ids, $range);
    }

    /**
     * Nombre de tickets résolus ou clos par groupe assigné, avec une date de résolution dans [start, end[.
     *
     * @param list<int> $ids
     *
     * @return array<int, int> id de groupe => nombre
     */
    public static function getTicketSolvedOrClosedCountsForGroupsInDateRange(
        array $ids,
        string $start,
        string $end,
    ): array {
        $tickets = Ticket::getTable();
        $links = Group_Ticket::getTable();

        return self::countVisibleTickets(
            $ids,
            $links . '.groups_id',
            [
                'FROM'       => $links,
                'INNER JOIN' => [
                    $tickets => [
                        'ON' => [
                            $links   => 'tickets_id',
                            $tickets => 'id',
                        ],
                    ],
                ],
                'WHERE'      => array_merge(
                    [
                        $links . '.type'     => CommonITILActor::ASSIGN,
                        $tickets . '.status' => [CommonITILObject::SOLVED, CommonITILObject::CLOSED],
                    ],
                    self::dateRangeCriteria('solvedate', $start, $end),
                ),
            ],
        );
    }

    /**
     * @param list<int> $ids
     * @param array<mixed> $where critères supplémentaires
     *
     * @return array<int, int>
     */
    private static function countTicketsByCategory(array $ids, array $where): array
    {
        $tickets = Ticket::getTable();

        return self::countVisibleTickets(
            $ids,
            $tickets . '.itilcategories_id',
            ['FROM' => $tickets, 'WHERE' => $where],
        );
    }

    /**
     * Même résultat que countTicketsByCategory(), sans lire les lignes de la table : elles contiennent
     * la description des tickets, et les parcourir toutes peut dépasser la minute.
     *
     * Chaque sous-requête ne lit qu'un index (InnoDB y ajoute l'id du ticket). Un ticket est retenu
     * s'il figure dans tous les filtres et pas parmi les tickets supprimés.
     *
     * @param list<int> $ids
     * @param array<mixed> $range critères sur la date d'ouverture
     *
     * @return array<int, int>
     */
    private static function countByCategoryFromIndexes(array $ids, array $range): array
    {
        $tickets = Ticket::getTable();
        $filters = [getEntitiesRestrictCriteria($tickets)];
        if ($range !== []) {
            $filters[] = $range;
        }

        $select = static fn(string $category, int $matches): array => [
            'id',
            new QueryExpression($category, 'category_id'),
            new QueryExpression((string) $matches, 'matches'),
        ];

        $queries = [
            ['SELECT' => $select(DBmysql::quoteName('itilcategories_id'), 0), 'FROM' => $tickets],
            [
                'SELECT' => $select('0', -count($filters) - 1),
                'FROM'   => $tickets,
                'WHERE'  => ['is_deleted' => 1],
            ],
        ];
        foreach ($filters as $filter) {
            $queries[] = ['SELECT' => $select('0', 1), 'FROM' => $tickets, 'WHERE' => $filter];
        }

        $visible = new QuerySubQuery([
            'SELECT'  => ['id', 'MAX' => 'category_id AS category_id'],
            'FROM'    => new QueryUnion($queries, false, 'indexes'),
            'GROUPBY' => ['id'],
            'HAVING'  => [new QueryExpression('SUM(' . DBmysql::quoteName('matches') . ') = ' . count($filters))],
        ], 'visible');

        return self::countByGroup($ids, 'visible.category_id', ['FROM' => $visible]);
    }

    /**
     * Compte les tickets non supprimés des entités actives, regroupés par $field.
     *
     * @param list<int> $ids
     * @param array{FROM: string, WHERE: array<mixed>, ...} $criteria
     *
     * @return array<int, int> chaque id demandé => nombre (0 si aucun ticket)
     */
    private static function countVisibleTickets(array $ids, string $field, array $criteria): array
    {
        $tickets = Ticket::getTable();
        // array_merge et non « + » : les critères à clé numérique s'écraseraient entre eux
        $criteria['WHERE'] = array_merge(
            $criteria['WHERE'],
            [$tickets . '.is_deleted' => 0],
            getEntitiesRestrictCriteria($tickets),
        );

        return self::countByGroup($ids, $field, $criteria);
    }

    /**
     * @param list<int> $ids
     * @param array<string, mixed> $criteria
     *
     * @return array<int, int> chaque id demandé => nombre de lignes (0 si aucune)
     */
    private static function countByGroup(array $ids, string $field, array $criteria): array
    {
        $counts = array_fill_keys($ids, 0);
        if ($ids === []) {
            return $counts;
        }

        $criteria['SELECT'] = [$field . ' AS group_id', 'COUNT' => '* AS nb'];
        $criteria['GROUPBY'] = [$field];

        foreach (self::fetch($criteria) as $row) {
            $id = self::toInt($row['group_id']);
            if (isset($counts[$id])) {
                $counts[$id] = self::toInt($row['nb']);
            }
        }

        return $counts;
    }

    /**
     * @return array<mixed>
     */
    private static function dateRangeCriteria(string $field, string $start, string $end): array
    {
        $column = Ticket::getTable() . '.' . $field;

        return [
            [$column => ['>=', $start]],
            [$column => ['<', $end]],
        ];
    }

    /**
     * @param array<mixed> $criteria
     *
     * @return iterable<array<mixed>>
     */
    private static function fetch(array $criteria): iterable
    {
        /** @var DBmysql $DB */
        global $DB;

        foreach ($DB->request($criteria) as $row) {
            if (is_array($row)) {
                yield $row;
            }
        }
    }

    private static function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private static function toString(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

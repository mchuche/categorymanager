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
use Group;
use Group_Ticket;
use ITILCategory;
use Ticket;

/**
 * Données du visualiseur, lues dans la session web courante : elles sont limitées aux entités
 * actives de l'utilisateur connecté.
 *
 * Les comptages sont des agrégations SQL directes (GROUP BY) et non des appels au moteur de
 * recherche par catégorie, trop lourds quand il y a des centaines de catégories.
 */
final class NativeDataService
{
    /**
     * Taille maximale d'une clause IN : au-delà, les agrégations peuvent être très lentes sur de
     * grosses tables, jusqu'au 504 du serveur web.
     */
    private const int ID_CHUNK_SIZE = 80;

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
        return self::countTicketsByCategory($ids, []);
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
        return self::countTicketsByCategory($ids, self::dateRangeCriteria('date', $start, $end));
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

        return self::countByChunk(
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

        return self::countByChunk(
            $ids,
            $tickets . '.itilcategories_id',
            ['FROM' => $tickets, 'WHERE' => $where],
        );
    }

    /**
     * Compte les tickets non supprimés des entités actives, regroupés par $field, par lots d'ids.
     *
     * @param list<int> $ids
     * @param array{FROM: string, WHERE: array<mixed>, ...} $criteria
     *
     * @return array<int, int> chaque id demandé => nombre (0 si aucun ticket)
     */
    private static function countByChunk(array $ids, string $field, array $criteria): array
    {
        $tickets = Ticket::getTable();
        $counts = array_fill_keys($ids, 0);

        foreach (array_chunk($ids, self::ID_CHUNK_SIZE) as $chunk) {
            $query = $criteria;
            // DISTINCT : un ticket peut avoir plusieurs liens vers un même groupe
            $query['SELECT'] = [
                $field . ' AS group_id',
                'COUNT DISTINCT' => [$tickets . '.id AS nb'],
            ];
            // array_merge et non « + » : les critères à clé numérique s'écraseraient entre eux
            $query['WHERE'] = array_merge(
                $criteria['WHERE'],
                [$field => $chunk, $tickets . '.is_deleted' => 0],
                getEntitiesRestrictCriteria($tickets),
            );
            $query['GROUPBY'] = [$field];

            foreach (self::fetch($query) as $row) {
                $counts[self::toInt($row['group_id'])] = self::toInt($row['nb']);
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

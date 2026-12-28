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

import { describe, expect, it } from 'vitest'
import {
  addDirectTicketLeavesForSunburst,
  computeBranchTicketTotalsByCategoryId,
  flattenTree,
  transformFlatToTree
} from '../src/services/treeTransform.js'

const categories = [
  { id: 1, name: 'Infra', itilcategories_id: 0 },
  { id: 2, name: 'Réseau', itilcategories_id: 1 },
  { id: 3, name: 'Wi-Fi', itilcategories_id: 2 },
  { id: 4, name: 'RH', itilcategories_id: 0 }
]

describe('treeTransform', () => {
  it('additionne les tickets de toute la branche', () => {
    expect(computeBranchTicketTotalsByCategoryId(categories, { 1: 1, 2: 2, 3: 4 })).toEqual({
      1: 7,
      2: 6,
      3: 4,
      4: 0
    })
  })

  it('additionne aussi les comptages reçus sous forme de texte', () => {
    expect(computeBranchTicketTotalsByCategoryId(categories, { 1: '5', 2: '10' })[1]).toBe(15)
  })

  it('conserve chaque catégorie une seule fois', () => {
    const ids = flattenTree(transformFlatToTree(categories))
      .map((node) => node.id)
      .filter((id) => id !== 'root' && id != null)
    expect(ids.sort()).toEqual([1, 2, 3, 4])
  })

  it('ajoute une part pour les tickets portés directement par un parent', () => {
    const tree = transformFlatToTree(categories, { 1: 3, 2: 2 })
    addDirectTicketLeavesForSunburst(tree)
    expect(flattenTree(tree).map((node) => node.id)).toContain('__direct__1')
  })
})

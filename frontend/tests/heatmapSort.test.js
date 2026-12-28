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
import { HEATMAP_SORT, sortHeatmapMatrix } from '../src/services/heatmapSort.js'

const matrix = {
  rowLabels: ['B', 'A', 'C'],
  columnLabels: ['janv.', 'févr.'],
  values: [
    [1, 9],
    [5, 0],
    [2, 1]
  ]
}
const labels = (mode, month = 0) => sortHeatmapMatrix(matrix, mode, month, 'fr').rowLabels

describe('sortHeatmapMatrix', () => {
  it('trie par total, par mois et par nom', () => {
    expect(labels(HEATMAP_SORT.TOTAL_DESC)).toEqual(['B', 'A', 'C'])
    expect(labels(HEATMAP_SORT.MONTH_DESC, 0)).toEqual(['A', 'C', 'B'])
    expect(labels(HEATMAP_SORT.ALPHA_ASC)).toEqual(['A', 'B', 'C'])
  })

  it('garde les valeurs alignées avec leur ligne', () => {
    expect(sortHeatmapMatrix(matrix, HEATMAP_SORT.ALPHA_ASC, 0, 'fr').values).toEqual([
      [5, 0],
      [1, 9],
      [2, 1]
    ])
  })
})

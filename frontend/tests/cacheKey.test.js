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

import { afterEach, describe, expect, it, vi } from 'vitest'
import { categoriesCacheKey } from '../src/services/categoriesCache.js'
import { getInstanceCacheKey } from '../src/stores/auth.js'

describe('clé des caches navigateur', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('change avec le contexte GLPI (utilisateur, profil, entités)', () => {
    vi.stubGlobal('window', { __CM_CACHE_CONTEXT__: 'racine' })
    const root = categoriesCacheKey(getInstanceCacheKey())
    vi.stubGlobal('window', { __CM_CACHE_CONTEXT__: 'dlsi' })

    expect(categoriesCacheKey(getInstanceCacheKey())).not.toBe(root)
  })
})

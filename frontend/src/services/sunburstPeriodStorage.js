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

/**
 * Mémorisation de l’index du curseur « période Sunburst » (sessionStorage, par URL GLPI).
 * Les compteurs filtrés ne sont pas stockés ici — seulement la préférence utilisateur.
 *
 * Accès disque : `browserLocalCache.js` (variantes `*Session*` pour sessionStorage).
 */

import { getSessionString, setSessionString, removeSessionItem } from './browserLocalCache'

const KEY_PREFIX = 'categorie_manager_sunburst_period_idx_v1_'

/**
 * @param {string} glpiBaseUrl
 */
export function sunburstPeriodIndexStorageKey(glpiBaseUrl) {
  const u = (glpiBaseUrl || '').trim().replace(/\/$/, '')
  return `${KEY_PREFIX}${encodeURIComponent(u)}`
}

/**
 * @param {string} glpiBaseUrl
 * @returns {number|null} index valide ou null
 */
export function readSunburstPeriodIndex(glpiBaseUrl) {
  const raw = getSessionString(sunburstPeriodIndexStorageKey(glpiBaseUrl))
  if (raw == null || raw === '') return null
  const n = Number.parseInt(raw, 10)
  return Number.isFinite(n) ? n : null
}

/**
 * @param {string} glpiBaseUrl
 * @param {number} index
 */
export function writeSunburstPeriodIndex(glpiBaseUrl, index) {
  setSessionString(sunburstPeriodIndexStorageKey(glpiBaseUrl), String(index))
}

export function clearSunburstPeriodIndexStorage(glpiBaseUrl) {
  removeSessionItem(sunburstPeriodIndexStorageKey(glpiBaseUrl))
}

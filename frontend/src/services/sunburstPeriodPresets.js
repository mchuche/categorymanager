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
 * Ordre des paliers Sunburst « Tickets » (IDs stables ; libellés via gettext côté PHP → window.__CM_I18N__).
 */

/** @typedef {{ id: string, shortLabel: string, hint: string }} SunburstPeriodStep */

/** Identifiants dans l’ordre affiché (boutons chips). */
export const SUNBURST_PERIOD_IDS = ['all', '90d', '6m', '1y', '2y', '3y']

/**
 * @param {number} index — index du palier (0 à SUNBURST_PERIOD_IDS.length - 1)
 * @returns {string} id de période (ex. 'all', '90d')
 */
export function sunburstPeriodIdFromIndex(index) {
  const i = Number(index)
  if (!Number.isFinite(i) || i < 0 || i >= SUNBURST_PERIOD_IDS.length) {
    return 'all'
  }
  return SUNBURST_PERIOD_IDS[i]
}

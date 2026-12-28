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
 * Invalidation du cache HTTP côté backend (SQLite), distinct du cache navigateur.
 * Appelé lors des actions « actualiser » pour forcer de nouveaux allers-retours GLPI.
 */

/**
 * Vide le cache SQLite du serveur FastAPI.
 * @returns {Promise<boolean>} true si la requête a réussi
 */
export async function clearServerHttpCache() {
  try {
    // Plugin GLPI : no-op côté PHP ; dev : cache SQLite FastAPI
    const url =
      typeof window !== 'undefined' && window.__CM_PLUGIN_WEB__
        ? `${String(window.__CM_PLUGIN_WEB__).replace(/\/?$/, '')}/cache/clear`
        : '/api/cache/clear'
    const r = await fetch(url, { method: 'POST' })
    return r.ok
  } catch (e) {
    console.warn('[serverCache] clearServerHttpCache:', e)
    return false
  }
}

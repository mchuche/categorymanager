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

import { defineStore } from 'pinia'

/**
 * Clé stable pour les caches localStorage (même valeur que VITE_GLPI_PUBLIC_BASE_URL sans slash final).
 * En mode plugin GLPI, `__CM_CACHE_CONTEXT__` (fourni par PHP) isole en plus les caches par utilisateur,
 * profil et entités actives : les compteurs en dépendent.
 */
export function getInstanceCacheKey() {
  const instance = (import.meta.env.VITE_GLPI_PUBLIC_BASE_URL || 'default').replace(/\/$/, '')
  const context = typeof window !== 'undefined' ? window.__CM_CACHE_CONTEXT__ : ''
  return context ? `${instance}#${context}` : instance
}

/**
 * Store minimal : fournit l’identifiant d’instance pour les caches navigateur (catégories, heatmaps, etc.).
 * L’authentification est gérée par la session GLPI (plugin) ou FastAPI (dev).
 */
export const useAuthStore = defineStore('auth', () => {
  function getApiUrl() {
    return getInstanceCacheKey()
  }

  return {
    getApiUrl,
  }
})

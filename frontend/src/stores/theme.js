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
import { ref } from 'vue'
import { getString, setString } from '../services/browserLocalCache'

/** Clé localStorage pour persister le choix utilisateur (survit aux rechargements). Lecture/écriture via `browserLocalCache`. */
const STORAGE_KEY = 'categorie-manager-theme'

/**
 * Applique immédiatement le thème sur <html> (attribut data-theme + color-scheme).
 * Exportée pour être réutilisée depuis main.js avant le premier rendu (évite un flash clair).
 *
 * @param {boolean} dark - true = mode sombre
 */
export function applyThemeToDocument(dark) {
  document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light')
  document.documentElement.style.colorScheme = dark ? 'dark' : 'light'
}

/**
 * Déduit le thème initial : préférence sauvegardée, sinon préférence système (prefers-color-scheme).
 * @returns {boolean}
 */
function readInitialDark() {
  const stored = getString(STORAGE_KEY)
  if (stored === 'dark') return true
  if (stored === 'light') return false
  return window.matchMedia('(prefers-color-scheme: dark)').matches
}

/**
 * Lit le thème initial et met à jour le document sans attendre Pinia (appel depuis main.js).
 */
export function initThemeBeforeApp() {
  const dark = readInitialDark()
  applyThemeToDocument(dark)
  return dark
}

/**
 * Store Pinia : mode sombre / clair, persistance et application sur document.documentElement.
 */
export const useThemeStore = defineStore('theme', () => {
  /** true = interface en mode sombre */
  const isDark = ref(false)

  /**
   * Synchronise le store avec la valeur déjà appliquée au chargement (main.js) ou relit le stockage.
   */
  function init() {
    isDark.value = readInitialDark()
    applyThemeToDocument(isDark.value)
  }

  /**
   * Bascule clair ↔ sombre et enregistre le choix.
   */
  function toggle() {
    isDark.value = !isDark.value
    setString(STORAGE_KEY, isDark.value ? 'dark' : 'light')
    applyThemeToDocument(isDark.value)
  }

  /**
   * Force un état (usage rare, tests).
   * @param {boolean} dark
   */
  function setDark(dark) {
    isDark.value = !!dark
    setString(STORAGE_KEY, isDark.value ? 'dark' : 'light')
    applyThemeToDocument(isDark.value)
  }

  return { isDark, init, toggle, setDark }
})

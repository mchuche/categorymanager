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
 * Traductions CategoryManager injectées par PHP ({@see GlpiPlugin\\Categorymanager\\I18n\\JsCatalog::getJsMessages()})
 * dans window.__CM_I18N__ selon la langue GLPI active.
 */

/**
 * Chaîne traduite pour une clé stable (fallback : clé affichée).
 *
 * @param {string} key
 * @returns {string}
 */
export function cmT(key) {
  const d =
    typeof window !== 'undefined' &&
    window.__CM_I18N__ &&
    typeof window.__CM_I18N__ === 'object'
      ? window.__CM_I18N__
      : {}
  const v = d[key]
  return typeof v === 'string' && v !== '' ? v : key
}

/**
 * Chaîne gettext avec placeholders %s (substitution gauche à droite).
 *
 * @param {string} key
 * @param {...string} replacements
 * @returns {string}
 */
export function cmTf(key, ...replacements) {
  let s = cmT(key)
  for (const r of replacements) {
    s = s.replace('%s', String(r))
  }
  return s
}

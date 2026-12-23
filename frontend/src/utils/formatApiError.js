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

import { cmT } from '../i18n.js'

/**
 * Message lisible à partir d’une erreur Axios / fetch.
 * - FastAPI : souvent `{ detail: "..." }`.
 * - Plugin GLPI CategoryManager (`route /native`) : `{ ok: false, error: "..." }`.
 * @param {unknown} error
 * @returns {string}
 */
export function formatApiError(error) {
  const res = error && typeof error === 'object' && 'response' in error ? error.response : null
  const data = res && typeof res === 'object' && 'data' in res ? res.data : null
  const status = res && typeof res === 'object' && 'status' in res ? res.status : null

  // Page d’erreur du serveur web (nginx, Apache) : son HTML n’est pas affichable tel quel
  if (status === 504) return cmT('error_gateway_timeout')
  if (typeof data === 'string' && /^\s*<(!doctype|html)/i.test(data)) return `HTTP ${status ?? '?'}`

  if (data != null) {
    if (typeof data === 'string') return data.trim() || `HTTP ${status ?? '?'}`
    if (typeof data === 'object' && data !== null) {
      // JSON du ErrorController GLPI (Symfony) : error = true, title + message souvent génériques, trace si mode debug.
      if (data.error === true) {
        const title =
          typeof data.title === 'string' && data.title.trim() !== '' ? data.title.trim() : 'Erreur GLPI'
        const msg =
          typeof data.message === 'string' && data.message.trim() !== '' ? data.message.trim() : ''
        const trace =
          typeof data.trace === 'string' && data.trace.trim() !== '' ? `\n${data.trace.trim()}` : ''
        if (msg !== '') {
          return `${title} — ${msg}${trace}`
        }
        return `${title}${trace}`.trim() || `HTTP ${status ?? '?'}`
      }
      // Réponses JSON du visualiseur (native.php) : { ok: false, error: "…" } — "error" est une chaîne ici.
      if (typeof data.error === 'string' && data.error.trim() !== '') {
        return data.error.trim()
      }
      if (typeof data.message === 'string' && data.message.trim() !== '') {
        return data.message.trim()
      }
      if (typeof data.detail === 'string') return data.detail
      if (Array.isArray(data.detail)) {
        return data.detail
          .map((x) => (x && typeof x === 'object' && 'msg' in x ? x.msg : String(x)))
          .join('; ')
      }
    }
  }
  if (status != null) {
    const msg = error && typeof error === 'object' && 'message' in error ? error.message : ''
    return `HTTP ${status}${msg ? ` — ${msg}` : ''}`
  }
  if (error instanceof Error) return error.message
  return String(error ?? 'erreur inconnue')
}

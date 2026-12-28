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
import { formatApiError } from '../src/utils/formatApiError.js'

const httpError = (status, data) => ({ response: { status, data } })

describe('formatApiError', () => {
  it("n'affiche jamais le HTML d'une page d'erreur du serveur web", () => {
    const html = '<html>\r\n<head><title>Error</title></head></html>'

    expect(formatApiError(httpError(504, html))).not.toContain('<')
    expect(formatApiError(httpError(502, html))).toBe('HTTP 502')
  })

  it("garde le message de l'API du plugin", () => {
    expect(formatApiError(httpError(400, { ok: false, error: 'Refusé' }))).toBe('Refusé')
  })
})

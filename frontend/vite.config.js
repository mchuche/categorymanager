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

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath } from 'url'
import { resolve, dirname } from 'path'

// Répertoire du fichier de config (évite les chemins relatifs ambigus)
const __filename = fileURLToPath(import.meta.url)
const __dirname = dirname(__filename)

// Sortie du build : racine du plugin GLPI (public/ servi par GLPI sous /plugins/categorymanager/)
// frontend/ est à la racine du plugin → un seul niveau au-dessus pour atteindre public/
const pluginPublicDir = resolve(__dirname, '../public')

export default defineConfig({
  plugins: [vue()],

  // Chemins relatifs : l’URL finale (racine GLPI comprise) est construite par VisualizerPageBuilder
  base: './',

  build: {
    outDir: pluginPublicDir,
    // Convention GLPI pour les fichiers générés (exclus des contrôles d’en-têtes de licence)
    assetsDir: 'lib',
    emptyOutDir: true,
  },

  preview: {
    port: 4174,
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },

  server: {
    port: 5174,
    open: true,
    // Dev : proxy vers le backend FastAPI (jetons GLPI côté serveur)
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
})

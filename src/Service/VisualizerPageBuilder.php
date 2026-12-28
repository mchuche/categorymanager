<?php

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

declare(strict_types=1);

namespace GlpiPlugin\Categorymanager\Service;

use GlpiPlugin\Categorymanager\I18n\JsCatalog;
use GlpiPlugin\Categorymanager\Itemtype\VisualizerMenu;
use Html;
use Plugin;
use Session;

use function Safe\file_get_contents;
use function Safe\json_encode;
use function Safe\preg_match_all;
use function Safe\preg_replace;

/**
 * Prépare les variables Twig de la page du visualiseur.
 */
final class VisualizerPageBuilder
{
    private const string PLUGIN_PATH = '/plugins/categorymanager';

    /**
     * Sans JSON_HEX_TAG, une séquence « </script> » dans une traduction fermerait la balise trop tôt.
     */
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_INVALID_UTF8_SUBSTITUTE;

    /**
     * @return array<string, mixed>
     */
    public static function build(): array
    {
        $assets = self::getBuildAssets();

        return [
            'title'          => VisualizerMenu::getTypeName(1),
            'menu'           => ['tools', VisualizerMenu::class],
            'icon'           => VisualizerMenu::getIcon(),
            'has_vue_build'  => $assets['scripts'] !== [],
            'globals_script' => self::getGlobalsScript(),
            'vue_styles'     => array_map(
                static fn(string $path): string => VisualizerMenu::getRootDoc() . self::PLUGIN_PATH . $path,
                $assets['styles'],
            ),
            // Html::script() ajoute root_doc, la version (cache navigateur) et le nonce CSP
            'vue_scripts'    => array_map(
                static fn(string $path): string => Html::script(
                    self::PLUGIN_PATH . $path,
                    ['type' => 'module', 'version' => PLUGIN_CATEGORYMANAGER_VERSION],
                    false,
                ),
                $assets['scripts'],
            ),
        ];
    }

    /**
     * Variables lues par l'interface Vue.
     */
    private static function getGlobalsScript(): string
    {
        $plugin_url = VisualizerMenu::getRootDoc() . self::PLUGIN_PATH;

        $globals = [
            '__CM_NATIVE_API__' => $plugin_url . '/native',
            '__CM_PLUGIN_WEB__' => $plugin_url,
            '__CM_CACHE_CONTEXT__' => self::getCacheContext(),
            '__CM_LOCALE__'     => Session::getLanguage() ?? 'en_GB',
            '__CM_I18N__'       => JsCatalog::getJsMessages(),
        ];

        $script = '';
        foreach ($globals as $name => $value) {
            $script .= sprintf('window.%s=%s;', $name, json_encode($value, self::JSON_FLAGS));
        }

        return Html::scriptBlock($script);
    }

    /**
     * Identifie ce que l'utilisateur a le droit de voir. L'interface garde ses comptages dans le
     * navigateur : ils ne doivent pas resservir après un changement d'utilisateur, de profil ou d'entité.
     */
    private static function getCacheContext(): string
    {
        $entities = $_SESSION['glpiactiveentities'] ?? [];
        if (!is_array($entities)) {
            $entities = [];
        }

        sort($entities);
        $profile = $_SESSION['glpiactiveprofile'] ?? null;

        return hash('sha256', json_encode([
            Session::getLoginUserID(),
            is_array($profile) ? $profile['id'] ?? 0 : 0,
            $entities,
        ]));
    }

    /**
     * Fichiers générés par Vite, lus dans public/index.html (leur nom change à chaque build).
     *
     * @return array{styles: list<string>, scripts: list<string>} chemins « /lib/… »
     */
    private static function getBuildAssets(): array
    {
        $index = Plugin::getPhpDir('categorymanager') . '/public/index.html';
        if (!is_readable($index)) {
            return ['styles' => [], 'scripts' => []];
        }

        $html = file_get_contents($index);

        return [
            'styles'  => self::matchPaths('/<link[^>]+rel="stylesheet"[^>]+href="([^"]+)"/i', $html),
            'scripts' => self::matchPaths('/<script[^>]+src="([^"]+)"/i', $html),
        ];
    }

    /**
     * @return list<string>
     */
    private static function matchPaths(string $pattern, string $html): array
    {
        $matches = [];
        preg_match_all($pattern, $html, $matches);

        $paths = [];
        foreach (is_array($matches[1] ?? null) ? $matches[1] : [] as $path) {
            if (is_string($path)) {
                $paths[] = '/' . preg_replace('#^\./#', '', $path);
            }
        }

        return $paths;
    }
}

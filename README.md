# CategoryManager — plugin GLPI

Visualiseur des **catégories ITIL** (Sunburst, métriques, comptages tickets) dans l’interface GLPI. La version publiée dans **Configuration → Plugins** est définie dans [`setup.php`](setup.php) (`PLUGIN_CATEGORYMANAGER_VERSION`).

## Prérequis

- **GLPI** 12.0.x — pour GLPI 11, utiliser la version 0.2.0 du plugin (bornes min/max : [`plugin_version_categorymanager()`](setup.php) dans `setup.php`).
- **PHP** ≥ 8.3 (idem `requirements` dans `setup.php`).

## Installation côté GLPI

1. Déposer le dossier du plugin sous `plugins/categorymanager/` (comme tout plugin GLPI).
2. Vérifier que les **fichiers du build** sont présents dans [`public/`](public/) (`index.html`, dossier `lib/`). Sans eux, la page du visualiseur affiche un message invitant à lancer le build.
3. Dans GLPI : **Configuration → Plugins** → installer / activer **CategoryManager**.
4. Menu utilisateur : **Outils → Visualiseur catégories** (libellé selon la langue).
5. **Droits** : **Configuration → Profils** → onglet **CategoryManager** → **Lecture** (`plugin_categorymanager`). Détails dans [`frontend/README.md`](frontend/README.md) (section plugin GLPI).

### Mise à jour depuis GLPI 11

1. Sauvegarder la base, puis mettre à jour GLPI et remplacer le dossier du plugin par la version 0.3.0 ou suivante.
2. GLPI 12 suspend les plugins pendant sa propre mise à jour. Relancer leur exécution depuis **Configuration → Plugins**, ou en ligne de commande, à la racine de GLPI :

```bash
php bin/console plugin:resume_execution
php bin/console plugin:install categorymanager -u glpi
php bin/console plugin:activate categorymanager
```

Les droits déjà réglés par profil sont conservés.

La page est rendue par un contrôleur et un template **Twig** (`templates/visualizer_page.html.twig`) basé sur le gabarit de page de GLPI ; le build **Vue** est chargé dans ce cadre.

## Exemple — vue Sunburst : Structure et Tickets

Sur l’onglet **Sunburst**, la ligne **Affichage** permet de basculer entre deux lectures du même graphe circulaire :

| Mode | Ce que représente le disque |
|------|------------------------------|
| **Structure** | Hiérarchie uniquement : les angles des secteurs suivent la répartition « branches / feuilles » dans l’arbre GLPI, **sans** pondération par volume de tickets. Utile pour visualiser la forme de l’organisation des catégories. |
| **Tickets** | Les surfaces des secteurs sont **proportionnelles au nombre de tickets ouverts par branche** (catégorie + sous-catégories), comme la colonne « Total branche » du tableau. Une branche avec beaucoup de tickets occupe une part angulaire plus grande. |

**Exemple fictif :** trois racines métier *Infrastructure*, *Applications* et *RH*. En mode **Tickets**, si *Infrastructure* concentre 70 % des tickets ouverts sur son arbre et *RH* très peu, le secteur *Infrastructure* domine visuellement le Sunburst. En mode **Structure**, avec les mêmes données ticket, les parts angulaires reflètent surtout la **profondeur et la ramification** de chaque sous-arbre (nombre de niveaux et de feuilles), pas le volume de tickets.

Lorsque **Tickets** est actif, vous pouvez en plus choisir une **période** (filtre sur la date d’ouverture du ticket) ; ce choix **ne s’applique pas** au tableau ni à l’arbre (historique complet), comme rappelé sous les pastilles de période dans l’interface.

### Captures d’écran (exemple)

![Sunburst — mode Structure (hiérarchie des catégories)](docs/images/sunburst-structure.png)

*Mode **Structure** : angles des secteurs selon l’arbre des catégories (profondeur / ramification), sans pondération par nombre de tickets.*

![Sunburst — mode Tickets (parts proportionnelles au volume par branche)](docs/images/sunburst-tickets.png)

*Mode **Tickets** : surfaces des secteurs proportionnelles aux tickets ouverts par branche (catégorie + sous-arborescence).*

Les fichiers sources des captures sont versionnés sous [`docs/images/`](docs/images/).

## Langues (français / anglais)

Les libellés **PHP / Twig** passent par gettext (domaine `categorymanager`). Les chaînes du **bundle Vue** sont injectées dans `window.__CM_I18N__` depuis [`src/I18n/JsCatalog.php`](src/I18n/JsCatalog.php), selon la langue GLPI (`Session::getLanguage()`).

- **Catalogues** : [`locales/fr_FR.po`](locales/fr_FR.po), [`locales/en_GB.po`](locales/en_GB.po) → fichiers binaires `.mo` compilés au même endroit.
- **Regénérer les `.po` / `.mo`** après modification des msgid dans le PHP ou des traductions dans le script :

```bash
cd plugins/categorymanager   # racine du plugin
python3 scripts/build_locales.py
```

(`msgfmt` doit être installé.) Pour ajouter une nouvelle chaîne côté JS : ajouter une entrée dans `JsCatalog::getJsMessages()`, puis compléter les dictionnaires du script [`scripts/build_locales.py`](scripts/build_locales.py) et relancer la commande ci-dessus.

## Reconstruire l’interface (assets Vue)

Les sources de l’interface sont dans [`frontend/`](frontend/). Pour régénérer `public/` :

```bash
cd frontend
npm ci    # ou npm install
npm run build
```

Le build Vite écrit directement dans `plugins/categorymanager/public/` (voir [`frontend/vite.config.js`](frontend/vite.config.js)).

**Sur le serveur GLPI**, Node.js n’est nécessaire que si vous compilez **sur cette machine**. Sinon, compilez ailleurs (CI, poste dev) et déployez le dossier `public/` avec le plugin.

## Documentation détaillée

| Document | Contenu |
|----------|---------|
| [`frontend/README.md`](frontend/README.md) | Deux modes (dev avec FastAPI vs plugin GLPI route `/native`), variables d’environnement, architecture |
| [`docs/STACK_ET_PROFESSIONNALISATION.md`](docs/STACK_ET_PROFESSIONNALISATION.md) | Stack technique, pistes de qualité (lint, tests, CI) |
| [`docs/PRD  CategorieManager - Visualiseur.md`](<docs/PRD  CategorieManager - Visualiseur.md>) | Exigences fonctionnelles (PRD) |
| [`docs/images/`](docs/images/) | Captures d’écran pour la documentation (Sunburst Structure / Tickets) |
| [`docs/GITHUB_PUSH.md`](docs/GITHUB_PUSH.md) | Pousser le dépôt sur GitHub (HTTPS / PAT, SSH, erreur de permission) |

## Arborescence utile (aperçu)

```
categorymanager/
├── setup.php, hook.php      # Point d'entrée GLPI, installation / droits
├── composer.json            # Métadonnées et autoload des tests (src/ est chargé par GLPI)
├── categorymanager.xml      # Métadonnées catalogue plugins GLPI
├── src/                     # Architecture GLPI 12 (contrôleurs Symfony, services)
│   ├── Controller/          # /visualizer, /native, /cache/clear
│   ├── Service/               # NativeDataService, VisualizerPageBuilder
│   ├── I18n/                  # JsCatalog (window.__CM_I18N__)
│   ├── Itemtype/              # VisualizerMenu (menu Outils)
│   └── Profile/               # ProfileTab (onglet profils)
├── templates/               # Twig (@categorymanager/…) — enveloppe « corporate » du visualiseur
├── public/                  # Build de production (généré par npm run build)
├── frontend/                # Sources Vue + serveur FastAPI de développement
├── tests/                   # Tests PHPUnit
├── tools/HEADER             # En-tête de licence des fichiers sources
└── docs/                    # PRD, stack, références API, images README (docs/images/)
```

### URLs (version 0.3.0)

| Rôle | URL |
|------|-----|
| Page visualiseur | `/plugins/categorymanager/visualizer` |
| API JSON | `/plugins/categorymanager/native?action=…` |
| Vidage cache (no-op) | `POST /plugins/categorymanager/cache/clear` |

## Développement

Les outils et leur configuration viennent du [modèle officiel de plugin](https://github.com/pluginsGLPI/empty). Ils s’exécutent depuis `plugins/categorymanager/`, dans une installation de **développement** de GLPI :

```bash
composer install                       # autoload des tests
../../vendor/bin/phpunit               # tests PHP (plugin installé avec --env=testing)
../../vendor/bin/phpstan analyse       # analyse statique
../../vendor/bin/php-cs-fixer fix      # style
../../vendor/bin/rector process        # modernisation
cd frontend && npm test                # tests JavaScript
```

GitHub Actions lance ces contrôles à chaque pull request.

## Publier une version

1. Mettre à jour `PLUGIN_CATEGORYMANAGER_VERSION` (`setup.php`), `categorymanager.xml` et `CHANGELOG.md`.
2. Après fusion dans `main`, ouvrir l’onglet **Actions** du dépôt, choisir **Publish release**, puis **Run workflow** : le tag, l’archive et la release sont créés automatiquement.

## Licence

[GPLv3 ou ultérieure](LICENSE).

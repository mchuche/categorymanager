# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/). Versions : [SemVer](https://semver.org/lang/fr/).

## [0.3.0] - Non publié

### Ajouté
- Compatibilité GLPI 12.0.
- Compatibilité avec la Content Security Policy de GLPI (≥ 12.0.4) : `csp_compliant`.
- Fichiers `LICENSE` et `CHANGELOG.md`.

### Modifié
- PHP 8.3 minimum.
- Chemins du build Vue relatifs, servis sans le préfixe `/public` déprécié.
- À l'installation, seuls les profils de l'interface centrale reçoivent le droit de lecture.
- Dépendances JavaScript mises à jour (axios, Vue…).

### Supprimé
- Compatibilité GLPI 11 : utiliser la version 0.2.0.
- Jetons CSRF : GLPI 12 contrôle les en-têtes `Sec-Fetch-Site` / `Origin`.

### Sécurité
- `/native` et `/cache/clear` sont réservés à l'interface centrale.
- Les erreurs internes ne sont plus détaillées au navigateur, seulement dans `php-errors.log`.

## [0.2.0]

- Modernisation GLPI 11 : PSR-4, contrôleurs Symfony, nettoyage du front.

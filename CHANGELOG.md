# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/). Versions : [SemVer](https://semver.org/lang/fr/).

## [0.3.0] - Non publié

### Ajouté
- Compatibilité GLPI 12.0.
- Compatibilité avec la Content Security Policy de GLPI (≥ 12.0.4) : `csp_compliant`.
- Tests PHPUnit et Vitest, intégration continue, publication automatique des releases.
- Icône dans l’onglet Profil et fil d’Ariane complet sur la page du visualiseur.
- Logo, `LICENSE` et `CHANGELOG.md`.

### Modifié
- PHP 8.3 minimum.
- Chemins du build Vue relatifs, servis sans le préfixe `/public` déprécié.
- À l'installation, seuls les profils de l'interface centrale reçoivent le droit de lecture.
- Dépendances JavaScript mises à jour (axios, Vue…), build avec Vite 8 (Node.js 20.19+).
- Les dates et identifiants invalides envoyés à l’API sont refusés (erreur 400).

### Corrigé
- Erreur 504 au chargement avec beaucoup de tickets : chaque comptage parcourt les tickets une seule fois au lieu d'une fois par lot de catégories, et les totaux comme les longues périodes sont calculés à partir des index.
- Après un changement d'entité, de profil ou d'utilisateur, les chiffres gardés par le navigateur ne sont plus réutilisés.
- Les comptages ne bloquent plus les autres pages GLPI de l'utilisateur.

### Supprimé
- Compatibilité GLPI 11 : utiliser la version 0.2.0.
- Dossier `vendor/` : GLPI charge lui-même les classes de `src/`.
- Migration des droits des versions antérieures à 0.1.2.
- Jetons CSRF : GLPI 12 contrôle les en-têtes `Sec-Fetch-Site` / `Origin`.

### Sécurité
- `/native` et `/cache/clear` sont réservés à l'interface centrale.
- Les erreurs internes ne sont plus détaillées au navigateur, seulement dans `php-errors.log`.

## [0.2.0]

- Modernisation GLPI 11 : PSR-4, contrôleurs Symfony, nettoyage du front.

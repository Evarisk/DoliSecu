# [DoliSecu] [23.2.0] - Installation de modules ouverte une heure, sur code

Description : Sur un Dolibarr où l'installation de modules est fermée par sécurité, une personne désignée peut désormais l'ouvrir elle-même pendant une heure, avec un code sur son téléphone.

## Nouvelles fonctionnalités et innovations

### Installation de modules

* Nouvel onglet « Installation de modules » dans la configuration de DoliSecu : la personne désignée saisit le code à 6 chiffres de son application d'authentification, et l'installation s'ouvre pour elle seule.

![Saisie du code](https://raw.githubusercontent.com/nicolas-eoxia/DoliSecu/refs/heads/assets/release-23.2.0/1-code.png)

* L'installation se referme au bout d'une heure, ou tout de suite avec « Fermer maintenant ». Personne d'autre ne peut installer de module pendant ce temps, pas même un autre administrateur.

![Installation ouverte](https://raw.githubusercontent.com/nicolas-eoxia/DoliSecu/refs/heads/assets/release-23.2.0/2-ouverte.png)

* Avant chaque installation, la version en place du module est sauvegardée : les cinq dernières sont gardées.
* Chaque ouverture, chaque refus et chaque installation est noté dans l'historique. Un mail d'alerte peut aussi être envoyé.
* Les personnes autorisées sont désignées sur le serveur, dans `conf.php` : le mode d'emploi est dans le README.

## Améliorations & corrections

### Sécurité

* Le générateur de modules est fermé sur les Dolibarr où l'installation de modules est fermée.

## Testez les nouveautés maintenant

**Retrouvez DoliSecu sur la démo : https://demodoli.digirisk.com/**

## Comparaison des versions [23.1.0](https://github.com/Evarisk/DoliSecu/compare/23.1.0...23.2.0) et 23.2.0

* [#48] [Security] feat: ouvrir l'installation de modules une heure à une personne nommée [`af421554`](https://github.com/Evarisk/DoliSecu/commit/af421554)
* [#46] [CI] ci: actions GitHub en Node 24 (checkout@v7, cache@v6) [`a94f8e6b`](https://github.com/Evarisk/DoliSecu/commit/a94f8e6b)
* [#44] [CI] ci: retrait du workflow Generate Auto Changelog [`ea527283`](https://github.com/Evarisk/DoliSecu/commit/ea527283)
* [#42] [CI] ci: ajouter le workflow release.yml (Release + zip au tag) [`e10302fc`](https://github.com/Evarisk/DoliSecu/commit/e10302fc)

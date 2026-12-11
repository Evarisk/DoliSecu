# DoliSecu sur [DOLIBARR ERP CRM](https://dolibarr.org)

## Informations

- Numéro du module : 436311
- Dernière mise à jour : 27/10/2026
- Éditeur : [Evarisk](https://evarisk.com)
- Thème : Eldy Menu
- Licence : GPLv3
- Disponible sur : Windows - MacOS - Linux

### Version

- Version : 23.1.0
- PHP : 7.4.33
- Compatibilité : Dolibarr 23.0 - 24.0

## Liens

- Support & Assistance : [Forum dolibarr.fr](https://dolibarr.fr) / Par mail à technique@evarisk.com
- Demo : [Demo DoliSecu](https://demodoli.digirisk.com) - ID: demo - Password: demo
- Documentation : [Wiki DoliSecu](https://wiki.dolibarr.org/index.php/Module_DoliSecu)
- Projet Github : [Projet DoliSecu](https://github.com/Evarisk/DoliSecu/projects?query=is%3Aopen)
- D'autres modules développés par Evarisk disponible sur [Dolistore.com](https://dolistore.com)

## Fonctionnalités

Corrigez vos problèmes de sécurité facilement et rapidement.

### Installation de modules sur une instance fermée

Quand le fichier `installmodules.lock` ferme l'installation de modules, DoliSecu permet à une personne nommée de l'ouvrir **une heure**, avec le code à 6 chiffres de son application d'authentification. Le fichier reste en place : personne d'autre ne peut installer.

1. Sur le serveur, créer la clé de la personne : `php htdocs/custom/dolisecu/scripts/module_deployer_key.php <login> "<nom du Dolibarr>"`
2. Ajouter à `conf.php` la ligne affichée, et l'adresse à prévenir : `$dolisecu_module_alert_email = 'securite@exemple.fr';`
3. Faire lire le QR code à la personne avec son application d'authentification.
4. Elle ouvre l'installation depuis « Déployer/Installer un module externe », ou depuis l'onglet « Installation de modules » de la configuration de DoliSecu.

La personne doit être administratrice de ce Dolibarr. Avant chaque installation, la version en place du module est sauvegardée dans `documents/admin/dolisecu_modules` (les 5 dernières). Un module suivi par git ne peut pas être remplacé. Pour retirer l'accès, retirer la ligne de `conf.php`.

## Traductions

- Français
- Anglais

## Installation

### Méthode 1 :

- Depuis le menu "Déployer/Installer un module externe" de Dolibarr :
- Glisser l'archive ZIP 'module_dolisecu-X.Y.Z' et cliquer sur "ENVOYER FICHIER"
- Activer le module dans la liste des Modules/Applications installés

### Méthode 2 :

- Dans le dossier "dolibarr/htdocs/custom" copier la ligne suivante :
``` 
git clone https://github.com/Evarisk/dolisecu.git
```

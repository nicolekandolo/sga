# SGA — Systeme de Gestion des Auditoires

Mini application web en **PHP** (procedural) pour:
- gerer des donnees (salles, promotions, cours, options),
- generer un planning hebdomadaire (contraintes: capacite, collisions),
- modifier manuellement une affectation,
- produire un rapport d'occupation des salles.

## Lancer en local

Depuis la racine du projet:

```bash
php -S localhost:8000
```

Puis ouvrir `http://localhost:8000/index.php`.

## Donnees

Les fichiers sont dans `data/`:
- `salles.json`
- `promotions.json`
- `cours.json`
- `options.json`
- `planning.json` (cree/maj automatiquement)
- `rapport_occupation.txt` (genere)

Les IDs sont **normalises** (majuscules, sans espaces, caracteres autorises: A-Z 0-9 `._-`).

## Administration (/admin)

Les pages d'admin sont protegees par une connexion simple:
- login: `admin/login.php`
- mot de passe par defaut: `admin`

Pour changer le mot de passe sans committer de secret, creer `admin/config.local.php`:

```php
<?php
define('SGA_ADMIN_PASSWORD', 'mon-super-mdp');
```

Les formulaires POST sont proteges par un token CSRF.

## Serveur web (protection de data/)

Le dossier `data/` contient un `.htaccess` pour Apache afin de refuser l'acces direct.
Si tu es sous Nginx, ajoute une regle equivalente, par exemple:

```nginx
location /data/ { deny all; }
```


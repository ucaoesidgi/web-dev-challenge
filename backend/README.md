# Backend PHP / MySQL

Prérequis : PHP 8.1+, extensions PDO MySQL et mbstring, MySQL 8+ ou MariaDB.

## Installation
1. Importez `database/schema.sql` dans MySQL/phpMyAdmin.
2. Copiez `.env.example` vers `.env`, puis renseignez les identifiants.
3. Configurez `FRONTEND_ORIGIN` avec l'origine exacte de votre frontend.
4. Servez `public/` comme racine web. En local : `php -S localhost:8000 -t public`.
5. Dans `frontend/js/config.js`, définissez `API_BASE` à `http://localhost:8000/api/index.php`.
6. Créez l'administrateur dans un terminal : `php bin/create_admin.php`.

## API
GET : `me`, `weeks`, `projects`, `results`, `overall`.
POST : `register` `{name,email,password}`, `login` `{email,password}`, `logout`, `vote` `{project_id}`.
Admin POST : `admin_create_project` `{group_id,week_id,title,description,technologies,image_url,demo_url,github_url}` ; `admin_set_week` `{week_id,status}`.
Statuts semaine : `scheduled`, `open`, `closed`.

## Sécurité et limites
- La base impose un vote maximum par compte et par semaine.
- Vote accepté uniquement pour un projet publié d'une semaine ouverte.
- Résultats et nombres de votes masqués jusqu'à clôture.
- Une seule semaine ouverte à la fois.
- Cette version ne vérifie pas les e-mails et ne comprend pas de CAPTCHA. Avant une ouverture publique, ajoutez validation d'e-mail, protection anti-robot, politique de confidentialité, modération, sauvegardes et tests de charge.
- Un compte par personne n'est pas garanti : les protections réduisent les abus sans éliminer toute fraude.
- Images via URL uniquement, pas d'upload intégré.
- En production HTTPS obligatoire : `SESSION_SECURE=true`; le cookie utilise alors `SameSite=None`.
- Ne rendez jamais `.env` ou `bin/create_admin.php` accessibles publiquement.

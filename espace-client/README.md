# Espace client (PHP + MySQL)

Ce dossier n'est **pas** publié sur GitHub Pages (qui ne peut pas exécuter de PHP) : il se déploie sur un hébergement PHP/MySQL comme Hostinger.

## Installation
1. Dans phpMyAdmin, créez une base (ex. `espace_client`) puis importez `schema.sql`.
2. Copiez `inc/config.example.php` en `inc/config.php` et renseignez la base, une `setup_key` aléatoire (30 caractères min.) et `secure_cookies => true` en HTTPS.
3. Envoyez le dossier sur l'hébergement (sans `inc/config.php` dans Git), ainsi que les fichiers du site public à la racine : l'en-tête utilise notamment `header.css`, `header.js` et `images/logo-ducdev.svg`.
4. Le compte administrateur a été créé à l'installation (script de création retiré du dépôt).
5. Connectez-vous sur `/espace-client/login.php`, ajoutez vos tarifs et invitez vos clients : un lien d'activation (7 jours, usage unique) est généré à leur transmettre.
6. Le HTTPS est forcé par `.htaccess` ; pour un test local en HTTP, retirez temporairement ces lignes.

## Test local (XAMPP)
`php -S 127.0.0.1:8000 -t <racine du projet>` puis ouvrir `http://127.0.0.1:8000/espace-client/`.

## Sécurité en place
Mots de passe hachés (`password_hash`), requêtes préparées PDO, jetons CSRF, session `HttpOnly`/`SameSite=Strict` régénérée à la connexion, expiration après 30 min d'inactivité, verrouillage après 5 échecs par e-mail / 20 par IP (15 min), invitations à jeton aléatoire haché, rôles contrôlés côté serveur, échappement HTML, en-têtes CSP et `noindex`.


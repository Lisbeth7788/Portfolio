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

## Formulaire de contact public
Le formulaire public envoie les demandes à l'adresse de contact DUC DEV via `mail()` sur l'hébergement PHP, y compris depuis le miroir GitHub Pages. L'envoi n'est confirmé que si le serveur accepte le message ; cela ne garantit pas sa livraison dans la boîte de réception. L'hébergement doit autoriser `mail()` et l'utilisateur MySQL doit pouvoir créer la table `contact_rate_limits`. Celle-ci limite les demandes par empreinte IP ; les entrées de plus de 24 heures sont supprimées lors d'une demande ultérieure. Le contenu des messages n'est pas enregistré dans la base. Vérifier la réception des e-mails après déploiement.

## Projets et messages
Chaque projet permet au client d'enregistrer ses précisions et d'échanger avec l'administration dans une conversation séparée. Les anciens messages restent dans la conversation générale, accessible avec les avis. Les messages d'un projet supprimé ou réattribué sont conservés dans la conversation générale de leur ancien propriétaire.

Les messages liés à un compte client supprimé restent conservés dans la base, mais ne figurent plus dans les compteurs ou la liste des conversations à traiter.

Dans « Offres et tarifs », un prix vide signifie « sur devis ». Les montants invalides sont refusés ; si un prix d'option est invalide, aucun des prix d'options soumis n'est modifié.

Pour réattribuer un projet à un autre compte, l'administration doit d'abord retirer les précisions de l'ancien client afin de ne pas les communiquer au nouveau.

Si les tarifs choisis ne permettent pas de calculer un prix, le client envoie une demande de devis. L'administration renseigne le prix proposé et sélectionne « Paiement en attente » ; le client peut alors payer le montant intégral. Les statuts « Accepté », « Payé », « En cours » et « Terminé » nécessitent un paiement intégral confirmé pour le même client et le même prix. Les statuts des anciens projets sont conservés sans supposer que leur paiement a été vérifié : ils sont signalés et leur passage à un autre de ces statuts nécessite une confirmation.

Sans clé Stripe, le paiement est une simulation explicitement signalée, sans saisie de carte et sans argent réel ; elle permet de tester les statuts mais ne prouve aucun encaissement. Avec une clé Stripe de test, les paiements de test restent identifiés comme tels. Un ancien paiement simulé ne valide pas les projets lorsque Stripe est configuré. Seul un paiement Stripe live est accepté pour les commandes réelles, sans confirmation manuelle de virement. Avant l'ouverture réelle, configurer Stripe en mode live et faire vérifier les conditions générales. Une session Checkout en cours ou terminée empêche la modification du prix ou du client et la suppression du projet jusqu'à expiration ou vérification, pour éviter de perdre la trace d'un paiement.

Le tableau de bord administratif distingue les devis à préparer des projets acceptés, payés ou en cours. Le chiffre d'affaires potentiel additionne les prix renseignés des projets acceptés, payés, en cours ou terminés, y compris les projets de test ; il ne représente pas les paiements effectivement encaissés. Les projets sans prix sont signalés et exclus de la somme.

La rubrique « À faire » donne accès aux demandes de devis, aux projets dont le paiement est enregistré et aux conversations avec des messages non lus. Elle distingue les simulations des paiements Stripe et signale les anciens statuts « Payé » sans confirmation enregistrée. Un paiement Stripe doit toujours être vérifié avant de démarrer le projet.

L'administration peut définir une date d'échéance interne facultative pour chaque projet, distincte du délai indicatif communiqué au client. La rubrique « À faire » signale les échéances dépassées et celles des trois prochains jours, selon la date à Paris. Les projets terminés ou refusés ne déclenchent plus d'alerte ; les autres statuts sont inclus, même avant le paiement. Aucun e-mail n'est envoyé et la date interne n'est pas visible par le client.

Les encaissements confirmés concernent uniquement les projets actuellement au statut « Terminé » et les paiements Stripe live effectués depuis cet espace. Ils additionnent les sommes capturées, moins les remboursements et avant les frais Stripe ; les paiements de démonstration, les paiements de test et les paiements hors Stripe ne sont pas inclus. Ce n'est pas une comptabilité exhaustive : supprimer un projet ou changer son statut le retire du calcul. La vérification nécessite une clé Stripe live dans `inc/config.php`, autorisée à lire les sessions Checkout, leurs PaymentIntents et leurs charges. Si elle échoue, si une charge est contestée ou si plus de 2 500 sessions doivent être vérifiées, le montant est indiqué comme indisponible plutôt que partiel.

Dans « Clients et projets », le total comprend tous les projets, tandis que le badge indique les nouveautés non consultées. Ouvrir un client marque ses projets comme consultés. L'administration peut supprimer un projet quel que soit son statut après confirmation ; ses messages restent dans la conversation générale.

Les colonnes `messages.project_id`, `projects.due_date` et les colonnes de confirmation de paiement de `projects` sont ajoutées automatiquement à la première utilisation sur les installations existantes. L'utilisateur MySQL doit disposer du droit `ALTER` sur ces tables.

## Sécurité en place
Mots de passe hachés (`password_hash`), requêtes préparées PDO, jetons CSRF, session `HttpOnly`/`SameSite=Strict` régénérée à la connexion, expiration après 30 min d'inactivité, verrouillage après 5 échecs par e-mail / 20 par IP (15 min), invitations à jeton aléatoire haché, rôles contrôlés côté serveur, échappement HTML, en-têtes CSP et `noindex`.


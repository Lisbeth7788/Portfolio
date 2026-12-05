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
Le formulaire public enregistre les demandes dans la base, y compris depuis le miroir GitHub Pages. Consulter régulièrement « Contacts publics » dans l'administration, répondre par e-mail puis marquer la demande comme traitée. Une notification est également envoyée via `mail()` ; son échec est journalisé mais ne supprime pas la demande. L'acceptation d'un e-mail par le serveur ne garantit pas sa livraison. Vérifier la réception et les indésirables après déploiement ; consulter aussi les journaux de l'hébergeur.

L'utilisateur MySQL doit pouvoir créer les tables `contact_rate_limits` et `public_contacts`. La première limite les demandes par empreinte IP ; les entrées de plus de 24 heures sont supprimées lors d'une demande ultérieure. Si la base est indisponible, le formulaire signale l'échec au visiteur.

## Projets et messages
Chaque projet permet au client d'enregistrer ses précisions et d'échanger avec l'administration dans une conversation séparée. Les anciens messages restent dans la conversation générale, accessible avec les avis. Les messages d'un projet supprimé ou réattribué sont conservés dans la conversation générale de leur ancien propriétaire.

La suppression d'un compte dans l'administration efface ses projets, messages, avis et son historique d'activité. Elle ne supprime pas automatiquement les demandes publiques, les e-mails, les documents externes ni les sauvegardes. Les anciens messages orphelins issus de suppressions antérieures restent à inventorier et traiter manuellement.

Une réponse de l'administration, l'attribution d'un projet et les changements de statut, prix ou délai d'un projet associé à un client actif déclenchent une notification e-mail sans contenu du projet. Si le serveur refuse l'envoi, l'administration est avertie et doit prévenir le client autrement. Un e-mail accepté peut néanmoins ne pas être livré. Les notifications administrateur et les réinitialisations utilisent aussi `mail()` ; leurs échecs sont journalisés, et la réponse de réinitialisation reste volontairement identique pour protéger l'existence des comptes.

Dans « Offres et tarifs », un prix vide signifie « sur devis ». Les montants invalides sont refusés ; si un prix d'option est invalide, aucun des prix d'options soumis n'est modifié.

Pour réattribuer un projet à un autre compte, l'administration doit d'abord retirer les précisions de l'ancien client afin de ne pas les communiquer au nouveau.

Si les tarifs choisis ne permettent pas de calculer un prix, le client envoie une demande de devis. Préparer et transmettre le devis hors application, recueillir son acceptation écrite et conserver les documents, puis renseigner le prix et sélectionner « Paiement en attente ». Préparer et transmettre également les factures séparément. L'application ne génère ni ne signe ces documents. Les statuts « Accepté », « Payé », « En cours » et « Terminé » nécessitent un paiement intégral confirmé pour le même client et le même prix. Les statuts des anciens projets sont conservés sans supposer que leur paiement a été vérifié : ils sont signalés et leur passage à un autre de ces statuts nécessite une confirmation.

Sans clé Stripe, le paiement est une simulation explicitement signalée, sans saisie de carte et sans argent réel ; elle permet de tester les statuts mais ne prouve aucun encaissement. Avec une clé Stripe de test, les paiements de test restent identifiés comme tels. Un ancien paiement simulé ne valide pas les projets lorsque Stripe est configuré. Seul un paiement Stripe live est accepté pour les commandes réelles, sans confirmation manuelle de virement. Avant l'ouverture réelle, configurer Stripe en mode live, mettre à jour le texte de simulation dans les CGV et faire vérifier les conditions générales. Une session Checkout en cours ou terminée empêche la modification du prix ou du client et la suppression du projet jusqu'à expiration ou vérification, pour éviter de perdre la trace d'un paiement.

Le tableau de bord administratif distingue les devis à préparer des projets acceptés, payés ou en cours. Le chiffre d'affaires potentiel additionne les prix renseignés des projets acceptés, payés, en cours ou terminés, y compris les projets de test ; il ne représente pas les paiements effectivement encaissés. Les projets sans prix sont signalés et exclus de la somme.

La rubrique « À faire » donne accès aux demandes de devis, aux projets dont le paiement est enregistré et aux conversations avec des messages non lus. Elle distingue les simulations des paiements Stripe et signale les anciens statuts « Payé » sans confirmation enregistrée. Un paiement Stripe doit toujours être vérifié avant de démarrer le projet.

L'administration peut définir une date d'échéance interne facultative pour chaque projet, distincte du délai indicatif communiqué au client. La rubrique « À faire » signale les échéances dépassées et celles des trois prochains jours, selon la date à Paris. Les projets terminés ou refusés ne déclenchent plus d'alerte ; les autres statuts sont inclus, même avant le paiement. Aucun e-mail n'est envoyé et la date interne n'est pas visible par le client.

Les encaissements confirmés concernent uniquement les projets actuellement au statut « Terminé » et les paiements Stripe live effectués depuis cet espace. Ils additionnent les sommes capturées, moins les remboursements et avant les frais Stripe ; les paiements de démonstration, les paiements de test et les paiements hors Stripe ne sont pas inclus. Ce n'est pas une comptabilité exhaustive : supprimer un projet ou changer son statut le retire du calcul. La vérification nécessite une clé Stripe live dans `inc/config.php`, autorisée à lire les sessions Checkout, leurs PaymentIntents et leurs charges. Si elle échoue, si une charge est contestée ou si plus de 2 500 sessions doivent être vérifiées, le montant est indiqué comme indisponible plutôt que partiel.

Dans « Clients et projets », le total comprend tous les projets, tandis que le badge indique les nouveautés non consultées. Ouvrir un client marque ses projets comme consultés. L'administration peut supprimer un projet quel que soit son statut après confirmation ; ses messages restent dans la conversation générale.

Les colonnes `messages.project_id`, `projects.due_date` et les colonnes de confirmation de paiement de `projects` sont ajoutées automatiquement à la première utilisation sur les installations existantes. L'utilisateur MySQL doit disposer du droit `ALTER` sur ces tables.

## Conservation et sauvegardes
La suppression après trois ans est manuelle, pas automatique. Planifier un contrôle régulier des comptes, contacts, conversations et e-mails, en tenant compte du dernier échange y compris hors application. Supprimer les données arrivées à échéance ou répondre aux demandes d'effacement après vérification des obligations légales et contractuelles. Utiliser « Contacts publics » pour les demandes du formulaire et la fiche client pour les données du compte ; examiner séparément les copies externes et les anciens messages orphelins. Conserver les pièces comptables selon les obligations applicables. Tenir un registre des contrôles et, lorsque la dernière activité n'est pas connue, la vérifier avant toute suppression.

Configurer chez l'hébergeur des sauvegardes régulières de la base et des fichiers, stockées avec accès restreint et durée limitée. Tester périodiquement une restauration dans un environnement isolé sans écraser la production ; vérifier les comptes, projets, messages et contacts. Prévoir aussi l'expiration des sauvegardes et la prise en compte des suppressions après restauration. Ces opérations nécessitent l'accès à l'hébergement et ne sont pas effectuées automatiquement par ce dépôt.

## Sécurité en place
Mots de passe hachés (`password_hash`), requêtes préparées PDO, jetons CSRF, session `HttpOnly`/`SameSite=Strict` régénérée à la connexion, expiration après 30 min d'inactivité, verrouillage après 5 échecs par e-mail / 20 par IP (15 min), invitations à jeton aléatoire haché, rôles contrôlés côté serveur, échappement HTML, en-têtes CSP et `noindex`.


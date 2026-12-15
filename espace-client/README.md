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

Les nouveaux comptes enregistrent leur adresse dans `users` et leur langue et consentement facultatif dans `client_preferences`. Les préférences sont modifiables dans l'espace client. Les e-mails de réinitialisation et notifications client sont disponibles en français, anglais et espagnol ; les comptes existants utilisent le français par défaut. Aucun outil marketing n'est connecté : toute future synchronisation devra tenir compte des retraits de consentement, pas seulement des inscriptions.

Le choix de langue dans le menu traduit les textes fixes disponibles du site et de l'espace client. Il est conservé dans le stockage local du navigateur ; le passage du miroir GitHub Pages vers l'espace client transmet uniquement le code de langue dans le lien. Pour un client connecté, ce choix est également enregistré pour ses e-mails sans modifier son consentement commercial. Le consentement peut toujours être retiré dans l'espace client. Les contenus saisis par les clients et les offres modifiables restent dans leur langue d'origine.

Protection antibot : déployez ensemble le site public et l'espace PHP, puis créez des clés Cloudflare Turnstile autorisées pour `ducdev.fr` et le miroir `lisbeth7788.github.io`. Dans `inc/config.php` sur l'hébergement, renseignez `turnstile_site_key` et `turnstile_secret`, puis activez `turnstile_enabled`. Ne publiez jamais la clé secrète. L'extension PHP cURL est nécessaire. La protection est désactivée tant que cette configuration n'est pas activée ; une fois activée, une erreur de vérification bloque l'envoi. Vérifiez les deux formulaires sur les domaines autorisés après déploiement. Le code PHP n'est pas déployé par GitHub Pages et doit être envoyé sur l'hébergement PHP.

Les notifications et les liens de compte utilisent `ducdev.fr`. Vérifier auprès de l'hébergeur que l'expéditeur `no-reply@ducdev.fr` est autorisé et que les notifications et liens de réinitialisation sont bien reçus ; consulter également les demandes enregistrées dans l'administration.

L'utilisateur MySQL doit pouvoir créer les tables `contact_rate_limits` et `public_contacts`. La première limite les demandes par empreinte IP ; les entrées de plus de 24 heures sont supprimées lors d'une demande ultérieure. Si la base est indisponible, le formulaire signale l'échec au visiteur.

## Projets et messages
Chaque projet apparaît dans une carte compacte indiquant son nom, sa date de création et son statut ; les cartes se placent côte à côte lorsque la largeur de l'écran le permet. Le client peut l'ouvrir pour consulter son récapitulatif et modifier ses précisions. La messagerie n'est plus affichée aux clients ; l'administration consulte les messages conservés et contacte les clients par e-mail. Les messages d'un projet supprimé ou réattribué sont conservés dans la conversation générale de leur ancien propriétaire.

Chaque enregistrement des précisions met immédiatement à jour le projet et le marque comme nouveau pour l'administration. Un e-mail de notification contenant un lien vers la fiche est envoyé aux administrateurs actifs, sans reprendre les précisions dans l'e-mail. Une page d'administration déjà ouverte doit être rechargée pour afficher les nouvelles données ; la réception de l'e-mail dépend du serveur de messagerie.

Sur une estimation enregistrée au statut brouillon ou demande, le client peut décocher des options dans sa carte, et l'administration peut modifier les options dans la fiche projet. L'estimation est recalculée à partir des prix enregistrés pour les options conservées ; les nouvelles options ajoutées par l'administration utilisent les tarifs actuels. Une proposition de prix modifiée manuellement reste distincte de l'estimation et doit être vérifiée. Après transmission d'un devis ou confirmation d'un paiement, contactez l'administration pour toute modification.

Depuis les tarifs, le client peut enregistrer une estimation indicative avec son offre et ses options, puis est redirigé vers son espace. Les choix et montants affichés au moment de l'enregistrement sont conservés dans le projet, même si les tarifs changent ensuite ; ils ne constituent ni un devis définitif ni une commande. Le client peut ajouter des précisions facultatives puis envoyer sa demande : l'administration retrouve l'estimation et les précisions, qui restent également conservées dans la conversation administrative du projet.

Le test d'intégration `node tests/client-workflow.js` nécessite un serveur et une base isolés, deux clients et un administrateur fictifs en `@example.invalid`, ainsi qu'une offre de test. Renseignez `WORKFLOW_BASE_URL` (URL locale de l'espace client avec barre finale), `WORKFLOW_CLIENT`, `WORKFLOW_OTHER_CLIENT`, `WORKFLOW_ADMIN`, `WORKFLOW_PASSWORD` (mot de passe commun), `WORKFLOW_CLIENT_ID`, `WORKFLOW_OFFER_ID` et `WORKFLOW_OFFER_TITLE`. Le test crée des projets et des messages dans cette base.

La suppression d'un compte dans l'administration efface ses projets, messages, avis et son historique d'activité. Elle ne supprime pas automatiquement les demandes publiques, les e-mails, les documents externes ni les sauvegardes. Les anciens messages orphelins issus de suppressions antérieures restent à inventorier et traiter manuellement.

Une réponse de l'administration, l'attribution d'un projet et les changements de statut, prix ou délai d'un projet associé à un client actif déclenchent une notification e-mail sans contenu du projet. Si le serveur refuse l'envoi, l'administration est avertie et doit prévenir le client autrement. Un e-mail accepté peut néanmoins ne pas être livré. Les notifications administrateur et les réinitialisations utilisent aussi `mail()` ; leurs échecs sont journalisés, et la réponse de réinitialisation reste volontairement identique pour protéger l'existence des comptes.

Dans « Offres et tarifs », un prix vide signifie « sur devis ». Les montants invalides sont refusés ; si un prix d'option est invalide, aucun des prix d'options soumis n'est modifié.

Pour réattribuer un projet à un autre compte, l'administration doit d'abord retirer les précisions de l'ancien client afin de ne pas les communiquer au nouveau.

Les tarifs détaillés sont accessibles aux clients connectés. L'enregistrement d'une estimation n'envoie pas de demande et ne crée pas de devis : le client doit ensuite choisir « Envoyer ma demande » dans son espace. Le paiement en ligne est désactivé pour le moment. Les paiements Stripe et simulés restent dans le code, mais l'accès est bloqué par `ONLINE_PAYMENTS_ENABLED = false` dans `inc/bootstrap.php`. Ne réactivez ce réglage qu'après avoir configuré un moyen de paiement opérationnel et fait vérifier les conditions applicables. L'application ne génère ni ne signe les devis ou factures.

Le code Stripe conserve les fonctions de paiement, de vérification et de simulation pour un éventuel usage futur. Tant que `ONLINE_PAYMENTS_ENABLED` est faux, l'endpoint de paiement redirige vers l'espace client et les retours de paiement ne sont pas traités.

Les comptes créés après le déploiement bénéficient d'une remise de 20 % sur leur première commande. Pour réserver automatiquement cette remise, saisissez le prix avant remise et placez le projet au statut « Paiement en attente » (affiché « Devis transmis » lorsque le paiement en ligne est désactivé). Le montant réduit apparaît dans le projet : reportez-le sur le devis préparé séparément. Un seul devis peut réserver la remise à la fois ; refusez ou supprimez le devis non retenu avant d'en transmettre un autre. Après réception de l'acceptation écrite, confirmez la première commande sur la fiche du projet : la remise est alors définitivement utilisée. Cette confirmation n'enregistre aucun paiement. Les comptes existants ne sont pas éligibles. La suppression d'un devis non confirmé libère la remise ; la suppression d'un devis confirmé ne la rétablit pas. Le compte client et l'historique de remise sont supprimés ensemble. L'éligibilité est suivie par compte, sans vérification d'identité entre plusieurs comptes : contrôlez manuellement les commandes hors application et les éventuels doublons. La table `first_order_promotions` est créée automatiquement : l'utilisateur MySQL doit disposer du droit `CREATE`.

Le tableau de bord administratif regroupe les accès aux devis à préparer, contacts, messages non lus et avis à valider. Les projets apparaissent sous forme de cartes indiquant le client, la date, le montant enregistré, l'échéance et le statut ; leur fiche, les changements de statut et la suppression confirmée restent accessibles. Les contacts publics et les anciens messages restent distincts et conservés. Le menu « Accès rapides » et la recherche donnent accès aux fiches clients et aux filtres.

Le tableau de bord administratif distingue les devis à préparer des projets acceptés, payés ou en cours. Le chiffre d'affaires potentiel additionne les prix renseignés des projets acceptés, payés, en cours ou terminés, y compris les projets de test ; il ne représente pas les paiements effectivement encaissés. Les projets sans prix sont signalés et exclus de la somme.

Le tableau de bord donne accès aux demandes de devis et aux conversations avec des messages non lus. Si le paiement en ligne est activé, il distingue les simulations des paiements Stripe et signale les anciens statuts « Payé » sans confirmation enregistrée. Un paiement Stripe doit toujours être vérifié avant de démarrer le projet.

L'administration peut définir une date d'échéance interne facultative pour chaque projet, distincte du délai indicatif communiqué au client. La rubrique « À faire » signale les échéances dépassées et celles des trois prochains jours, selon la date à Paris. Les projets terminés ou refusés ne déclenchent plus d'alerte ; les autres statuts sont inclus, même avant le paiement. Aucun e-mail n'est envoyé et la date interne n'est pas visible par le client.

Les encaissements confirmés concernent uniquement les projets actuellement au statut « Terminé » et les paiements Stripe live effectués depuis cet espace. Ils additionnent les sommes capturées, moins les remboursements et avant les frais Stripe ; les paiements de démonstration, les paiements de test et les paiements hors Stripe ne sont pas inclus. Ce n'est pas une comptabilité exhaustive : supprimer un projet ou changer son statut le retire du calcul. La vérification nécessite une clé Stripe live dans `inc/config.php`, autorisée à lire les sessions Checkout, leurs PaymentIntents et leurs charges. Si elle échoue, si une charge est contestée ou si plus de 2 500 sessions doivent être vérifiées, le montant est indiqué comme indisponible plutôt que partiel.

Dans « Clients et projets », le total comprend tous les projets, tandis que le badge indique les nouveautés non consultées. Ouvrir un client marque ses projets comme consultés. L'administration peut supprimer un projet quel que soit son statut après confirmation ; ses messages restent dans la conversation générale.

Les colonnes `messages.project_id`, `projects.due_date`, `projects.estimate_snapshot` et les colonnes de confirmation de paiement de `projects` sont ajoutées automatiquement à la première utilisation sur les installations existantes. L'utilisateur MySQL doit disposer du droit `ALTER` sur ces tables.

## Conservation et sauvegardes
La suppression après trois ans est manuelle, pas automatique. Planifier un contrôle régulier des comptes, contacts, conversations et e-mails, en tenant compte du dernier échange y compris hors application. Supprimer les données arrivées à échéance ou répondre aux demandes d'effacement après vérification des obligations légales et contractuelles. Utiliser « Contacts publics » pour les demandes du formulaire et la fiche client pour les données du compte ; examiner séparément les copies externes et les anciens messages orphelins. Conserver les pièces comptables selon les obligations applicables. Tenir un registre des contrôles et, lorsque la dernière activité n'est pas connue, la vérifier avant toute suppression.

Configurer chez l'hébergeur des sauvegardes régulières de la base et des fichiers, stockées avec accès restreint et durée limitée. Tester périodiquement une restauration dans un environnement isolé sans écraser la production ; vérifier les comptes, projets, messages et contacts. Prévoir aussi l'expiration des sauvegardes et la prise en compte des suppressions après restauration. Ces opérations nécessitent l'accès à l'hébergement et ne sont pas effectuées automatiquement par ce dépôt.

## Sécurité en place
Mots de passe hachés (`password_hash`), requêtes préparées PDO, jetons CSRF, session `HttpOnly`/`SameSite=Strict` régénérée à la connexion, expiration après 30 min d'inactivité, verrouillage après 5 échecs par e-mail / 20 par IP (15 min), invitations à jeton aléatoire haché, rôles contrôlés côté serveur, échappement HTML, en-têtes CSP et `noindex`.


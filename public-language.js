'use strict';

(() => {
  const translations = {
    "DUC DEV — Développement web, SEO et sécurité": ["DUC DEV — Web development, SEO and security", "DUC DEV — Desarrollo web, SEO y seguridad"],
    "Aller au contenu": ["Skip to content", "Ir al contenido"],
    "DUC DEV, retour à l'accueil": ["DUC DEV, back to home", "DUC DEV, volver al inicio"],
    "Navigation principale": ["Main navigation", "Navegación principal"],
    "Menu": ["Menu", "Menú"],
    "Accueil": ["Home", "Inicio"],
    "Services": ["Services", "Servicios"],
    "Contact": ["Contact", "Contacto"],
    "Contact — DUC DEV": ["Contact — DUC DEV", "Contacto — DUC DEV"],
    "Tarifs": ["Pricing", "Precios"],
    "Méthode": ["Approach", "Método"],
    "Projets": ["Projects", "Proyectos"],
    "Connexion": ["Sign in", "Iniciar sesión"],
    "Mon espace": ["My account", "Mi cuenta"],
    "Déconnexion": ["Sign out", "Cerrar sesión"],
    "Administration": ["Administration", "Administración"],
    "Portfolio · Contact ouvert": ["Portfolio · Open for enquiries", "Portafolio · Contacto abierto"],
    "Votre présence digitale doit": ["Your digital presence should", "Su presencia digital debe"],
    "faire avancer votre activité.": ["move your business forward.", "impulsar su actividad."],
    "Je présente mes projets et mes compétences en développement web et mobile. Les tarifs sont indicatifs et aucune commande ni paiement n'est possible en ligne pour le moment.": ["I present my projects and web and mobile development skills. Prices are indicative, and orders and payments cannot currently be made online.", "Presento mis proyectos y competencias en desarrollo web y móvil. Los precios son orientativos y, por el momento, no se pueden realizar pedidos ni pagos en línea."],
    "Je présente mes projets et mes compétences en développement web et mobile. Aucune commande ni paiement n'est possible en ligne pour le moment.": ["I present my projects and web and mobile development skills. Orders and payments cannot currently be made online.", "Presento mis proyectos y competencias en desarrollo web y móvil. Por el momento, no se pueden realizar pedidos ni pagos en línea."],
    "Parler de mon projet, sans compte": ["Discuss my project without an account", "Hablar de mi proyecto sin cuenta"],
    "Parler de mon projet": ["Discuss my project", "Hablar de mi proyecto"],
    "Consulter les tarifs (compte requis)": ["View pricing (account required)", "Consultar precios (requiere cuenta)"],
    "Choisir mon forfait (compte requis)": ["Choose my package (account required)", "Elegir mi paquete (requiere cuenta)"],
    "Informations clés": ["Key information", "Información principal"],
    "Sécurité pensée dès la conception": ["Security considered from the outset", "Seguridad desde el diseño"],
    "SEO technique & mobile": ["Technical and mobile SEO", "SEO técnico y móvil"],
    "Mise en ligne & suivi": ["Launch and ongoing support", "Publicación y seguimiento"],
    "DUC DEV, développement web": ["DUC DEV, web development", "DUC DEV, desarrollo web"],
    "Développement web": ["Web development", "Desarrollo web"],
    "Votre partenaire web": ["Your web partner", "Su colaborador web"],
    "Des solutions web fiables, de la conception à la mise en ligne.": ["Reliable web solutions, from design to launch.", "Soluciones web fiables, desde el diseño hasta la publicación."],
    "Des projets et des compétences en développement, présentés à travers ce portfolio.": ["Projects and development skills presented in this portfolio.", "Proyectos y competencias de desarrollo presentados en este portafolio."],
    "Types de projets proposés": ["Types of projects offered", "Tipos de proyectos ofrecidos"],
    "Sites vitrines": ["Business websites", "Sitios web de presentación"],
    "E-commerce": ["E-commerce", "Comercio electrónico"],
    "Sur mesure": ["Custom-built", "A medida"],
    "Découvrir": ["Discover", "Descubrir"],
    "Mes services": ["My services", "Mis servicios"],
    "Un site visible, fiable et prêt à évoluer.": ["A visible, reliable website ready to grow.", "Un sitio visible, fiable y preparado para evolucionar."],
    "Choisissez les services utiles à votre activité : création, référencement, protection et accompagnement après la mise en ligne.": ["Choose the services your business needs: creation, search visibility, protection and support after launch.", "Elija los servicios que necesita su actividad: creación, posicionamiento, protección y acompañamiento después de la publicación."],
    "Création de site": ["Website creation", "Creación de sitios web"],
    "Une présence web claire et convaincante, pensée pour vos clients et vos objectifs commerciaux.": ["A clear and compelling web presence designed for your customers and business goals.", "Una presencia web clara y convincente, pensada para sus clientes y objetivos comerciales."],
    "Site vitrine": ["Business website", "Sitio web de presentación"],
    "Landing page": ["Landing page", "Página de aterrizaje"],
    "Portfolio": ["Portfolio", "Portafolio"],
    "Structure SEO de base": ["Basic SEO structure", "Estructura SEO básica"],
    "Refonte web": ["Website redesign", "Rediseño web"],
    "Modernisez votre image, votre expérience mobile et vos performances tout en préservant les contenus utiles.": ["Modernise your image, mobile experience and performance while preserving useful content.", "Modernice su imagen, experiencia móvil y rendimiento conservando los contenidos útiles."],
    "Audit du site existant": ["Existing website audit", "Auditoría del sitio existente"],
    "Nouveau design": ["New design", "Nuevo diseño"],
    "Vitesse & mobile": ["Speed and mobile", "Velocidad y móvil"],
    "Vérification des liens": ["Link checking", "Comprobación de enlaces"],
    "Proposez vos produits avec un parcours de commande simple et une configuration adaptée à votre activité.": ["Offer your products with a simple ordering journey and a setup suited to your business.", "Ofrezca sus productos con un proceso de pedido sencillo y una configuración adaptada a su actividad."],
    "Catalogue & fiches produits": ["Catalogue and product pages", "Catálogo y fichas de productos"],
    "Panier & paiement": ["Cart and payment", "Cesta y pago"],
    "Gestion des commandes": ["Order management", "Gestión de pedidos"],
    "Parcours mobile": ["Mobile journey", "Experiencia móvil"],
    "Outils métier": ["Business tools", "Herramientas profesionales"],
    "Simplifiez vos tâches avec des fonctionnalités conçues autour de vos processus et de vos utilisateurs.": ["Simplify your tasks with features designed around your processes and users.", "Simplifique sus tareas con funciones diseñadas para sus procesos y usuarios."],
    "Réservation": ["Booking", "Reserva"],
    "Espace client": ["Client area", "Área de clientes"],
    "Formulaires métier": ["Business forms", "Formularios profesionales"],
    "Tableau de bord": ["Dashboard", "Panel de control"],
    "Visibilité & performance": ["Visibility and performance", "Visibilidad y rendimiento"],
    "Posez des bases solides pour être compris par vos visiteurs et les moteurs de recherche.": ["Build a strong foundation that visitors and search engines can understand.", "Establezca bases sólidas para que sus visitantes y los motores de búsqueda comprendan su sitio."],
    "Balises title & description": ["Title and description tags", "Etiquetas de título y descripción"],
    "Structure des pages": ["Page structure", "Estructura de las páginas"],
    "Sitemap & indexation": ["Sitemap and indexing", "Mapa del sitio e indexación"],
    "Sécurité, mise en ligne & suivi": ["Security, launch and support", "Seguridad, publicación y seguimiento"],
    "Je vous accompagne pour publier votre site et choisir des protections adaptées à son hébergement et à son usage.": ["I help you publish your site and choose protections suited to its hosting and use.", "Le acompaño para publicar su sitio y elegir protecciones adaptadas a su alojamiento y uso."],
    "HTTPS & hébergement adapté": ["HTTPS and suitable hosting", "HTTPS y alojamiento adecuado"],
    "Droits d’accès maîtrisés": ["Controlled access rights", "Permisos de acceso controlados"],
    "Validation & anti-spam": ["Validation and anti-spam", "Validación y protección contra el spam"],
    "Mises à jour & sauvegardes": ["Updates and backups", "Actualizaciones y copias de seguridad"],
    "Prestations & accès client": ["Services and client access", "Servicios y acceso de clientes"],
    "Voir les prestations": ["View what's included", "Ver los servicios incluidos"],
    "Applications sur mesure": ["Custom applications", "Aplicaciones a medida"],
    "Accompagnement": ["Support", "Acompañamiento"],
    "Accompagnement stratégique": ["Strategic guidance", "Asesoramiento estratégico"],
    "Clarifions ensemble vos objectifs et les étapes de votre transformation numérique.": ["Let's clarify your goals and the steps in your digital transformation together.", "Definamos juntos sus objetivos y las etapas de su transformación digital."],
    "Analyse de vos besoins": ["Analysis of your needs", "Análisis de sus necesidades"],
    "Objectifs et priorités": ["Goals and priorities", "Objetivos y prioridades"],
    "Conseils personnalisés": ["Personalised advice", "Asesoramiento personalizado"],
    "Suivi du projet": ["Project follow-up", "Seguimiento del proyecto"],
    "Application sur mesure": ["Custom application", "Aplicación a medida"],
    "Complétez votre site vitrine par une application adaptée aux besoins de vos clients et de votre équipe.": ["Add an application tailored to your customers' and team's needs to your website.", "Complete su sitio web con una aplicación adaptada a las necesidades de sus clientes y su equipo."],
    "Fonctionnalités sur mesure": ["Custom features", "Funcionalidades a medida"],
    "Parcours adaptés": ["Tailored user journeys", "Experiencias adaptadas"],
    "Outils de gestion": ["Management tools", "Herramientas de gestión"],
    "Tests et mise en ligne": ["Testing and launch", "Pruebas y publicación"],
    "Mes deux forfaits principaux": ["My two main packages", "Mis dos paquetes principales"],
    "Votre présence digitale, pensée pour faire grandir votre activité.": ["A digital presence designed to grow your business.", "Una presencia digital diseñada para hacer crecer su actividad."],
    "Du premier échange à la mise en ligne, je vous accompagne à chaque étape de votre transformation numérique.": ["From our first conversation to launch, I support you at every stage of your digital transformation.", "Desde la primera conversación hasta la publicación, le acompaño en cada etapa de su transformación digital."],
    "Forfait 1 · Développer votre visibilité": ["Package 1 · Grow your visibility", "Paquete 1 · Aumente su visibilidad"],
    "Forfait 2 · Digitaliser votre activité": ["Package 2 · Digitise your business", "Paquete 2 · Digitalice su actividad"],
    "Site vitrine sur mesure": ["Custom business website", "Sitio web de presentación a medida"],
    "Site vitrine et application sur mesure": ["Business website and custom application", "Sitio web de presentación y aplicación a medida"],
    "De 1 200 € à 1 500 €": ["From €1,200 to €1,500", "De 1.200 € a 1.500 €"],
    "De 2 500 € à 3 000 €": ["From €2,500 to €3,000", "De 2.500 € a 3.000 €"],
    "1 500 €": ["€1,500", "1.500 €"],
    "3 000 €": ["€3,000", "3.000 €"],
    "Une présence en ligne claire, moderne et conçue pour présenter vos offres, rassurer vos visiteurs et transformer leurs visites en prises de contact.": ["A clear, modern online presence designed to present your services, reassure visitors and encourage enquiries.", "Una presencia en línea clara y moderna, diseñada para presentar sus servicios, generar confianza y facilitar el contacto."],
    "Une présence en ligne claire et moderne pour présenter votre activité et favoriser la prise de contact.": ["A clear, modern online presence to present your business and encourage enquiries.", "Una presencia en línea clara y moderna para presentar su actividad y facilitar el contacto."],
    "Un site vitrine et une application adaptés à vos besoins pour développer votre visibilité et digitaliser votre activité.": ["A website and application tailored to your needs to increase your visibility and digitise your business.", "Un sitio web y una aplicación adaptados a sus necesidades para aumentar su visibilidad y digitalizar su actividad."],
    "Accompagnement stratégique dès le cadrage": ["Strategic guidance from the initial planning stage", "Asesoramiento estratégico desde la planificación inicial"],
    "Accompagnement stratégique tout au long du projet": ["Strategic guidance throughout the project", "Asesoramiento estratégico durante todo el proyecto"],
    "Analyse de vos objectifs et de votre cible": ["Analysis of your goals and target audience", "Análisis de sus objetivos y público"],
    "Arborescence et design sur mesure": ["Custom structure and design", "Estructura y diseño a medida"],
    "Site responsive, de 3 à 5 pages": ["Responsive website with 3 to 5 pages", "Sitio adaptable de 3 a 5 páginas"],
    "Contenus, formulaire, SEO technique et sécurité": ["Content, form, technical SEO and security", "Contenidos, formulario, SEO técnico y seguridad"],
    "Mise en ligne, formation et accompagnement": ["Launch, training and support", "Publicación, formación y acompañamiento"],
    "Mise en ligne et formation": ["Launch and training", "Publicación y formación"],
    "Cadrage fonctionnel et maquettes": ["Functional planning and mock-ups", "Planificación funcional y maquetas"],
    "Comptes, droits d’accès et données sécurisés": ["Secure accounts, access rights and data", "Cuentas, permisos de acceso y datos protegidos"],
    "Tableaux de bord, formulaires et automatisations": ["Dashboards, forms and automation", "Paneles, formularios y automatizaciones"],
    "Connexion à vos outils existants si nécessaire": ["Connection to existing tools when needed", "Conexión con sus herramientas existentes si es necesario"],
    "Tests, mise en ligne, formation et suivi": ["Testing, launch, training and follow-up", "Pruebas, publicación, formación y seguimiento"],
    "Fonctionnalités adaptées à vos processus": ["Features tailored to your processes", "Funcionalidades adaptadas a sus procesos"],
    "Tests, mise en ligne et formation": ["Testing, launch and training", "Pruebas, publicación y formación"],
    "Site vitrine responsive de 3 à 5 pages": ["Responsive business website with 3 to 5 pages", "Sitio web de presentación adaptable de 3 a 5 páginas"],
    "Application web simple : jusqu’à 3 écrans et 1 fonctionnalité métier": ["Simple web application: up to 3 screens and 1 business feature", "Aplicación web sencilla: hasta 3 pantallas y 1 funcionalidad de negocio"],
    "Connexion sécurisée si nécessaire": ["Secure sign-in if needed", "Inicio de sesión seguro si es necesario"],
    "Un projet adapté à vos besoins": ["A project tailored to your needs", "Un proyecto adaptado a sus necesidades"],
    "Nous définissons ensemble le périmètre et les priorités de votre projet.": ["Together we define your project's scope and priorities.", "Definimos juntos el alcance y las prioridades de su proyecto."],
    "Maintenance & suivi mensuel en option — sur devis": ["Optional monthly maintenance and support — quoted separately", "Mantenimiento y seguimiento mensual opcional — bajo presupuesto"],
    "Maintenance & suivi mensuel en option — 100 € / mois": ["Optional monthly maintenance and support — €100 / month", "Mantenimiento y seguimiento mensual opcional — 100 € / mes"],
    "100 € / mois": ["€100 / month", "100 € / mes"],
    "mois": ["month", "mes"],
    "Total ponctuel estimé": ["Estimated one-off total", "Total puntual estimado"],
    "Jusqu’à 1 heure par mois : mises à jour techniques, vérification du fonctionnement et des sauvegardes disponibles, petites corrections de contenu. Temps non reportable ; pas de surveillance permanente.": ["Up to 1 hour per month: technical updates, checks of operation and available backups, and minor content corrections. Unused time does not roll over; no continuous monitoring.", "Hasta 1 hora al mes: actualizaciones técnicas, comprobación del funcionamiento y de las copias disponibles, y pequeñas correcciones de contenido. El tiempo no utilizado no se acumula; sin vigilancia permanente."],
    "Les nouvelles fonctionnalités ne sont pas incluses.": ["New features are not included.", "Las nuevas funcionalidades no están incluidas."],
    "Un besoin ponctuel ?": ["Need one-off help?", "¿Necesita ayuda puntual?"],
    "Intervention ponctuelle": ["One-off work", "Intervención puntual"],
    "Pour une correction, une amélioration ou une nouvelle fonctionnalité.": ["For a fix, an improvement or a new feature.", "Para una corrección, una mejora o una nueva funcionalidad."],
    "400 € par journée de 7 heures": ["€400 per 7-hour day", "400 € por jornada de 7 horas"],
    "Accessible sans forfait ni maintenance mensuelle, après accord préalable.": ["Available without a package or monthly maintenance, subject to prior agreement.", "Disponible sin paquete ni mantenimiento mensual, previo acuerdo."],
    "Demander une intervention": ["Request one-off work", "Solicitar una intervención"],
    "Autres prestations": ["Other services", "Otros servicios"],
    "Les prix des forfaits et de la maintenance sont présentés ci-dessus. Dans votre espace client, vous pouvez sélectionner un forfait et préciser votre projet.": ["Package and maintenance prices are shown above. In your client area, you can select a package and add project details.", "Los precios de los paquetes y del mantenimiento se muestran arriba. En su área de cliente puede elegir un paquete y añadir detalles del proyecto."],
    "Choisissez votre forfait et, si vous le souhaitez, la maintenance mensuelle. Aucun paiement ni commande ne peut être effectué en ligne.": ["Choose your package and, if you wish, monthly maintenance. No payment or order can be made online.", "Elija su paquete y, si lo desea, el mantenimiento mensual. No se pueden realizar pagos ni pedidos en línea."],
    "Vous pouvez aussi": ["You can also", "También puede"],
    "Les fourchettes indicatives sont présentées ci-dessus. Dans votre espace client, vous pouvez sélectionner un forfait et préciser votre projet. Le montant définitif sera indiqué dans votre devis.": ["Indicative price ranges are shown above. In your client area, you can select a package and add project details. The final amount will be stated in your quote.", "Los rangos de precios orientativos se muestran arriba. En su área de cliente puede seleccionar un paquete y añadir detalles del proyecto. El importe final se indicará en su presupuesto."],
    "Choisissez le forfait adapté à votre projet. Les prix sont indicatifs : le montant définitif sera précisé dans votre devis. Aucun paiement ni commande ne peut être effectué en ligne.": ["Choose the package suited to your project. Prices are indicative; the final amount will be stated in your quote. No payment or order can be made online.", "Elija el paquete adecuado para su proyecto. Los precios son orientativos; el importe final se indicará en su presupuesto. No se pueden realizar pagos ni pedidos en línea."],
    "1. Choisissez votre forfait": ["1. Choose your package", "1. Elija su paquete"],
    "2. Maintenance mensuelle (facultative)": ["2. Monthly maintenance (optional)", "2. Mantenimiento mensual (opcional)"],
    "Maintenance et suivi mensuel": ["Monthly maintenance and support", "Mantenimiento y seguimiento mensual"],
    "Maintenance en option": ["Optional maintenance", "Mantenimiento opcional"],
    "Ces fourchettes sont indicatives. Vous pouvez aussi": ["These price ranges are indicative. You can also", "Estos rangos de precios son orientativos. También puede"],
    "Je vérifie les pages essentielles, configure la mise en ligne et vous accompagne pour la prise en main. La maintenance est disponible en option.": ["I check the essential pages, configure the launch and help you get started. Maintenance is available as an option.", "Compruebo las páginas esenciales, configuro la publicación y le ayudo a comenzar. El mantenimiento está disponible como opción."],
    "est accessible sans compte. Un compte permet de sélectionner un forfait et de suivre votre projet.": ["is available without an account. An account lets you select a package and follow your project.", "está disponible sin cuenta. Una cuenta le permite elegir un paquete y seguir su proyecto."],
    "Des solutions adaptées à votre projet.": ["Solutions tailored to your project.", "Soluciones adaptadas a su proyecto."],
    "Les tarifs indicatifs sont réservés aux personnes connectées. Pour échanger sur votre projet, utilisez le formulaire de contact.": ["Indicative prices are available to signed-in users. To discuss your project, use the contact form.", "Los precios orientativos están reservados a las personas que hayan iniciado sesión. Para hablar de su proyecto, utilice el formulario de contacto."],
    "Pour présenter une activité ou une offre": ["To present a business or an offer", "Para presentar una actividad o una oferta"],
    "Page unique": ["Single-page website", "Sitio de una página"],
    "Une page claire et soignée pour expliquer votre activité et encourager la prise de contact.": ["A clear, polished page to explain your business and encourage enquiries.", "Una página clara y cuidada para explicar su actividad y facilitar el contacto."],
    "Design adapté à votre activité": ["Design suited to your business", "Diseño adaptado a su actividad"],
    "Version mobile": ["Mobile version", "Versión móvil"],
    "Formulaire ou appel à l'action": ["Form or call to action", "Formulario o llamada a la acción"],
    "SEO de base et bonnes pratiques de sécurité": ["Basic SEO and security best practices", "SEO básico y buenas prácticas de seguridad"],
    "Voir les tarifs": ["View pricing", "Ver precios"],
    "Pour présenter plusieurs services": ["To present several services", "Para presentar varios servicios"],
    "Un site de 3 à 5 pages pour présenter votre entreprise, vos offres et vos réalisations.": ["A 3-to-5-page website to present your business, offers and work.", "Un sitio de 3 a 5 páginas para presentar su empresa, sus ofertas y sus trabajos."],
    "Structure pensée pour vos visiteurs": ["Structure designed for your visitors", "Estructura pensada para sus visitantes"],
    "Design sur mesure et version mobile": ["Custom design and mobile version", "Diseño a medida y versión móvil"],
    "Formulaire de contact": ["Contact form", "Formulario de contacto"],
    "SEO technique et configuration HTTPS": ["Technical SEO and HTTPS setup", "SEO técnico y configuración HTTPS"],
    "Pour vendre vos produits en ligne": ["To sell your products online", "Para vender sus productos en línea"],
    "Boutique en ligne": ["Online shop", "Tienda en línea"],
    "Une boutique en ligne simple, conçue autour de votre catalogue et de votre parcours de commande.": ["A simple online shop built around your catalogue and ordering journey.", "Una tienda en línea sencilla, diseñada en torno a su catálogo y proceso de pedido."],
    "Catalogue et fiches produits": ["Catalogue and product pages", "Catálogo y fichas de productos"],
    "Panier et parcours de commande": ["Cart and ordering journey", "Cesta y proceso de pedido"],
    "Interface mobile et paiement via prestataire adapté": ["Mobile interface and payment through a suitable provider", "Interfaz móvil y pago mediante un proveedor adecuado"],
    "Prise en main de votre outil": ["Getting started with your tool", "Aprendizaje de su herramienta"],
    "Pour digitaliser un service ou un métier": ["To digitise a service or business", "Para digitalizar un servicio o una actividad"],
    "Application web ou mobile": ["Web or mobile application", "Aplicación web o móvil"],
    "Une application sur mesure, accessible depuis un navigateur ou un téléphone, adaptée à vos usages.": ["A custom application accessible from a browser or phone, tailored to your needs.", "Una aplicación a medida, accesible desde un navegador o teléfono y adaptada a sus necesidades."],
    "Comptes utilisateurs et espace sécurisé": ["User accounts and secure area", "Cuentas de usuario y área segura"],
    "Tableau de bord et notifications": ["Dashboard and notifications", "Panel de control y notificaciones"],
    "Connexion à vos outils existants": ["Connection to your existing tools", "Conexión con sus herramientas existentes"],
    "Version mobile iOS / Android en option": ["Optional iOS / Android mobile version", "Versión móvil iOS / Android opcional"],
    "Autres prestations et devis personnalisé": ["Other services and tailored quote", "Otros servicios y presupuesto personalizado"],
    "Un besoin spécifique ?": ["Have a specific need?", "¿Tiene una necesidad específica?"],
    "Refonte, outil métier, visibilité ou accompagnement": ["Redesign, business tools, visibility or support", "Rediseño, herramientas profesionales, visibilidad o acompañamiento"],
    "Chaque idée peut être discutée selon les objectifs et le périmètre envisagé.": ["Each idea can be discussed according to its goals and proposed scope.", "Cada idea puede tratarse según los objetivos y el alcance previsto."],
    "Maintenance & suivi": ["Maintenance and support", "Mantenimiento y seguimiento"],
    "Forfait défini selon la fréquence et le périmètre souhaités.": ["A package defined according to the desired frequency and scope.", "Un plan definido según la frecuencia y el alcance deseados."],
    "Parler de mon besoin sans compte": ["Discuss my needs without an account", "Hablar de mi necesidad sin cuenta"],
    "Les tarifs détaillés sont réservés aux personnes connectées. Vous pouvez aussi": ["Detailed prices are available to signed-in users. You can also", "Los precios detallados están reservados a las personas que hayan iniciado sesión. También puede"],
    "poser vos questions sans compte": ["ask questions without an account", "hacer sus preguntas sin cuenta"],
    "Ma démarche": ["My approach", "Mi método"],
    "Une méthode simple pour avancer sans perdre de temps.": ["A simple approach to move forward without wasting time.", "Un método sencillo para avanzar sin perder tiempo."],
    "Vous savez où nous en sommes, pourquoi chaque choix est fait et ce que votre site apporte à votre activité.": ["You know where we stand, why each choice is made and what your website brings to your business.", "Sabrá en qué punto estamos, por qué se toma cada decisión y qué aporta su sitio a su actividad."],
    "Échanger pour comprendre": ["Discuss to understand", "Dialogar para comprender"],
    "Nous clarifions votre activité, vos clients, vos objectifs et les fonctions réellement nécessaires.": ["We clarify your business, customers, goals and the features you really need.", "Definimos su actividad, sus clientes, sus objetivos y las funciones realmente necesarias."],
    "Concevoir pour convaincre": ["Design to persuade", "Diseñar para convencer"],
    "Je transforme vos besoins en une structure claire, accessible et pensée pour vos visiteurs comme pour les moteurs de recherche.": ["I turn your needs into a clear, accessible structure designed for visitors and search engines alike.", "Transformo sus necesidades en una estructura clara y accesible, pensada para sus visitantes y para los motores de búsqueda."],
    "Développer pour durer": ["Build to last", "Desarrollar para durar"],
    "Je construis une interface responsive et performante, avec des contrôles adaptés aux formulaires et aux fonctionnalités choisies.": ["I build a responsive, performant interface with checks suited to the forms and features chosen.", "Creo una interfaz adaptable y eficiente, con controles adecuados para los formularios y las funciones elegidas."],
    "Mettre en ligne et accompagner": ["Launch and support", "Publicar y acompañar"],
    "Je vérifie les pages essentielles, configure la mise en ligne et vous accompagne pour les mises à jour et les évolutions.": ["I check the essential pages, configure the launch and support you with updates and improvements.", "Compruebo las páginas esenciales, configuro la publicación y le acompaño con las actualizaciones y mejoras."],
    "Questions fréquentes": ["Frequently asked questions", "Preguntas frecuentes"],
    "Avant de commencer.": ["Before getting started.", "Antes de empezar."],
    "Les réponses essentielles pour avancer à votre rythme.": ["The essential answers to help you move forward at your own pace.", "Las respuestas esenciales para avanzar a su ritmo."],
    "Faut-il créer un compte pour poser une question ?": ["Do I need an account to ask a question?", "¿Necesito crear una cuenta para hacer una pregunta?"],
    "Non. Le": ["No. The", "No. El"],
    "formulaire de contact": ["contact form", "formulario de contacto"],
    "est accessible sans compte. Un compte est nécessaire uniquement pour consulter les tarifs détaillés.": ["is available without an account. An account is only needed to view detailed prices.", "está disponible sin cuenta. Solo necesita una cuenta para consultar los precios detallados."],
    "Le premier échange est-il gratuit ?": ["Is the first conversation free?", "¿La primera conversación es gratuita?"],
    "Oui, le premier échange pour présenter votre besoin est gratuit et sans engagement.": ["Yes, the first conversation to explain your needs is free and without obligation.", "Sí, la primera conversación para presentar su necesidad es gratuita y sin compromiso."],
    "Comment parler de mon projet ?": ["How can I discuss my project?", "¿Cómo puedo hablar de mi proyecto?"],
    "Décrivez votre idée via le": ["Describe your idea using the", "Describa su idea mediante el"],
    ". Aucune commande ne peut être passée sur le site pour le moment.": [". Orders cannot currently be placed on the site.", ". Por el momento no se pueden realizar pedidos en el sitio."],
    "Comment consulter les tarifs ?": ["How can I view the prices?", "¿Cómo puedo consultar los precios?"],
    "Les tarifs indicatifs sont visibles après connexion à un compte. Ils permettent de discuter de votre projet et ne constituent pas un devis. Aucun paiement ni commande ne peut être effectué en ligne sur ce site.": ["Indicative prices are visible after signing in. They help discuss your project and do not constitute a quote. No payment or order can be made online on this site.", "Los precios orientativos se pueden consultar tras iniciar sesión. Permiten hablar de su proyecto y no constituyen un presupuesto. No se pueden realizar pagos ni pedidos en línea en este sitio."],
    "Comment suivre mon projet ?": ["How can I follow my project?", "¿Cómo puedo seguir mi proyecto?"],
    "Dans votre espace client, vous pouvez consulter son statut, compléter vos précisions et échanger dans une conversation dédiée.": ["In your client area, you can check its status, add details and communicate in a dedicated conversation.", "En su área de cliente puede consultar su estado, añadir detalles y comunicarse en una conversación específica."],
    "Un projet en tête ?": ["Have a project in mind?", "¿Tiene un proyecto en mente?"],
    "Parlons de ce que votre présence digitale peut changer.": ["Let's discuss what your digital presence can change.", "Hablemos de lo que puede cambiar su presencia digital."],
    "Accéder au formulaire de contact": ["Go to the contact form", "Acceder al formulario de contacto"],
    "Réalisations": ["Selected work", "Trabajos realizados"],
    "Des projets web pensés pour des usages concrets.": ["Web projects designed for practical uses.", "Proyectos web pensados para usos concretos."],
    "De la commande de repas à l’entraînement à la répartie, ces projets sont présentés à titre de démonstration.": ["From meal ordering to practising responses, these projects are presented as demonstrations.", "Desde pedidos de comida hasta la práctica de respuestas, estos proyectos se presentan como demostraciones."],
    "Découvrir le site Vite et Gourmand dans un nouvel onglet": ["Explore the Vite et Gourmand website in a new tab", "Descubrir el sitio Vite et Gourmand en una nueva pestaña"],
    "Aperçu du site Vite et Gourmand": ["Preview of the Vite et Gourmand website", "Vista previa del sitio Vite et Gourmand"],
    "Commande traiteur": ["Catering orders", "Pedidos de catering"],
    "Des plats faits maison, des formules pour toutes les envies et une commande en ligne avec livraison à domicile.": ["Homemade dishes, meal options for every taste and online ordering with home delivery.", "Platos caseros, opciones para todos los gustos y pedidos en línea con entrega a domicilio."],
    "Fonctionnalités proposées": ["Features offered", "Funciones ofrecidas"],
    "Menus du jour": ["Daily menus", "Menús del día"],
    "Formules familiales": ["Family meal options", "Opciones familiares"],
    "Commande en ligne": ["Online ordering", "Pedido en línea"],
    "Livraison": ["Delivery", "Entrega"],
    "Voir le projet · nouvel onglet ↗": ["View project · new tab ↗", "Ver el proyecto · nueva pestaña ↗"],
    "Découvrir le site Quai Antique dans un nouvel onglet": ["Explore the Quai Antique website in a new tab", "Descubrir el sitio Quai Antique en una nueva pestaña"],
    "Aperçu du site Quai Antique": ["Preview of the Quai Antique website", "Vista previa del sitio Quai Antique"],
    "Restaurant gastronomique": ["Fine dining restaurant", "Restaurante gastronómico"],
    "Découvrez le chef, les produits de saison et les menus, puis réservez votre table en ligne.": ["Discover the chef, seasonal produce and menus, then book your table online.", "Descubra al chef, los productos de temporada y los menús, y reserve su mesa en línea."],
    "Le restaurant": ["The restaurant", "El restaurante"],
    "Menus": ["Menus", "Menús"],
    "Galerie": ["Gallery", "Galería"],
    "Découvrir l'application Bouclier verbal dans un nouvel onglet": ["Explore the Bouclier verbal application in a new tab", "Descubrir la aplicación Bouclier verbal en una nueva pestaña"],
    "Capture d’écran de l’application Bouclier verbal": ["Screenshot of the Bouclier verbal application", "Captura de pantalla de la aplicación Bouclier verbal"],
    "Application d’entraînement": ["Practice application", "Aplicación de entrenamiento"],
    "Entraînez-vous à répondre aux attaques verbales avec calme et assurance, selon différentes situations.": ["Practise responding to verbal attacks calmly and confidently in different situations.", "Practique cómo responder a ataques verbales con calma y seguridad en distintas situaciones."],
    "Points clés": ["Key points", "Puntos clave"],
    "Situations variées": ["Varied situations", "Situaciones variadas"],
    "Réponses sereines": ["Calm responses", "Respuestas tranquilas"],
    "À votre rythme": ["At your own pace", "A su ritmo"],
    "Informations légales": ["Legal information", "Información legal"],
    "Mentions légales": ["Legal notice", "Aviso legal"],
    "Conditions générales": ["Terms and conditions", "Condiciones generales"],
    "Confidentialité": ["Privacy", "Privacidad"],
    "Retour en haut": ["Back to top", "Volver arriba"],
    "Contactez DUC DEV, où que vous soyez, pour votre site web, e-commerce, SEO, sécurité ou projet digital. Premier échange gratuit.": ["Contact DUC DEV wherever you are about your website, e-commerce, SEO, security or digital project. First conversation free.", "Contacte con DUC DEV desde cualquier lugar para su sitio web, comercio electrónico, SEO, seguridad o proyecto digital. Primera conversación gratuita."],
    "Premier échange gratuit · Sans engagement": ["First conversation free · No obligation", "Primera conversación gratuita · Sin compromiso"],
    "Parlons de votre projet, de votre idée, de la suite.": ["Let's discuss your project, your idea and what comes next.", "Hablemos de su proyecto, su idea y los siguientes pasos."],
    "Décrivez-moi votre idée ou posez-moi une question : je vous répondrai par e-mail.": ["Describe your idea or ask me a question: I will reply by email.", "Describa su idea o hágame una pregunta: le responderé por correo electrónico."],
    "Votre idée": ["Your idea", "Su idea"],
    "Un projet utile": ["A useful project", "Un proyecto útil"],
    "Zone": ["Location", "Zona"],
    "International, 100 % à distance": ["International, 100% remote", "Internacional, 100 % a distancia"],
    "Délai de réponse": ["Response time", "Plazo de respuesta"],
    "Sous 2 jours ouvrés": ["Within 2 business days", "En un plazo de 2 días laborables"],
    "Votre nom": ["Your name", "Su nombre"],
    "Votre e-mail": ["Your email address", "Su correo electrónico"],
    "Quel est l’objet de votre demande ?": ["What is your enquiry about?", "¿Cuál es el asunto de su consulta?"],
    "Ex. : création de site web": ["E.g. website creation", "Ej.: creación de un sitio web"],
    "Parlez-moi de votre projet": ["Tell me about your project", "Hábleme de su proyecto"],
    "Votre activité, votre objectif, vos contraintes…": ["Your business, your goal, your constraints…", "Su actividad, su objetivo, sus limitaciones…"],
    "Site web": ["Website", "Sitio web"],
    "Envoyer mon message": ["Send my message", "Enviar mi mensaje"],
    "Consultez la": ["Read the", "Consulte la"],
    "politique de confidentialité": ["privacy policy", "política de privacidad"],
    "Retour au portfolio": ["Back to the portfolio", "Volver al portafolio"],
    "Merci de compléter les champs requis.": ["Please complete the required fields.", "Complete los campos obligatorios."],
    "Envoi en cours…": ["Sending…", "Enviando…"],
    "L’envoi a échoué. Réessayez plus tard.": ["Sending failed. Please try again later.", "No se pudo enviar. Vuelva a intentarlo más tarde."],
    "L’envoi n’a pas pu être confirmé. Votre message a peut-être été transmis.": ["Sending could not be confirmed. Your message may have been delivered.", "No se pudo confirmar el envío. Es posible que su mensaje se haya enviado."],
    "La vérification de sécurité est indisponible. Réessayez plus tard.": ["Security verification is unavailable. Please try again later.", "La verificación de seguridad no está disponible. Vuelva a intentarlo más tarde."],
    "Utilisez le formulaire de contact pour envoyer votre demande.": ["Use the contact form to send your enquiry.", "Utilice el formulario de contacto para enviar su consulta."],
    "Origine de la demande non autorisée.": ["The request origin is not authorised.", "El origen de la solicitud no está autorizado."],
    "Votre demande est trop volumineuse.": ["Your request is too large.", "Su solicitud es demasiado grande."],
    "La demande contient des données invalides.": ["The request contains invalid data.", "La solicitud contiene datos no válidos."],
    "La demande ne peut pas être envoyée.": ["The request cannot be sent.", "No se puede enviar la solicitud."],
    "Indiquez un nom valide (120 caractères maximum).": ["Enter a valid name (120 characters maximum).", "Indique un nombre válido (120 caracteres como máximo)."],
    "Indiquez une adresse e-mail valide.": ["Enter a valid email address.", "Indique una dirección de correo electrónico válida."],
    "Indiquez un objet de demande valide (120 caractères maximum).": ["Enter a valid subject (120 characters maximum).", "Indique un asunto válido (120 caracteres como máximo)."],
    "Décrivez votre projet en 20 à 3000 caractères.": ["Describe your project in 20 to 3,000 characters.", "Describa su proyecto en entre 20 y 3000 caracteres."],
    "Le formulaire est momentanément indisponible. Réessayez plus tard.": ["The form is temporarily unavailable. Please try again later.", "El formulario no está disponible temporalmente. Vuelva a intentarlo más tarde."],
    "Trop de demandes depuis cette connexion. Réessayez dans une heure.": ["Too many requests from this connection. Please try again in one hour.", "Se han enviado demasiadas solicitudes desde esta conexión. Vuelva a intentarlo dentro de una hora."],
    "La vérification de sécurité a échoué. Réessayez.": ["Security verification failed. Please try again.", "La verificación de seguridad ha fallado. Vuelva a intentarlo."],
    "Votre demande a bien été enregistrée. Nous vous répondrons par e-mail.": ["Your enquiry has been recorded. We will reply by email.", "Su solicitud se ha registrado correctamente. Le responderemos por correo electrónico."],
    "Conditions d'utilisation — DUC DEV": ["Terms of use — DUC DEV", "Condiciones de uso — DUC DEV"],
    "Mentions légales — DUC DEV": ["Legal notice — DUC DEV", "Aviso legal — DUC DEV"],
    "Politique de confidentialité — DUC DEV": ["Privacy policy — DUC DEV", "Política de privacidad — DUC DEV"],
    "Conditions d'utilisation": ["Terms of use", "Condiciones de uso"],
    "conditions d'utilisation": ["terms of use", "condiciones de uso"],
    "Politique de confidentialité": ["Privacy policy", "Política de privacidad"],
    "Dernière mise à jour : 15 décembre 2026": ["Last updated: 15 December 2026", "Última actualización: 15 de diciembre de 2026"],
    "Présentation du site": ["About the website", "Presentación del sitio"],
    "DUC DEV est un portfolio édité par Lisbeth Ducteil. Les descriptions, tarifs, estimations et délais sont présentés à titre indicatif et ne constituent pas un devis. Aucune commande ni aucun paiement, réel ou simulé, ne peut être effectué sur le site. Les conditions applicables à une activité commerciale devront être établies et vérifiées avant son ouverture.": ["DUC DEV is a portfolio published by Lisbeth Ducteil. Descriptions, prices, estimates and timeframes are indicative and do not constitute a quote. No order or payment, real or simulated, can be made on the site. The terms applicable to a commercial activity must be established and checked before it opens.", "DUC DEV es un portafolio publicado por Lisbeth Ducteil. Las descripciones, los precios, las estimaciones y los plazos son orientativos y no constituyen un presupuesto. No se pueden realizar pedidos ni pagos, reales o simulados, en el sitio. Las condiciones aplicables a una actividad comercial deberán establecerse y comprobarse antes de su apertura."],
    "DUC DEV est un portfolio édité par Lisbeth Ducteil. Les prix affichés correspondent aux forfaits décrits ; les estimations et délais sont donnés à titre indicatif. Aucune commande ni aucun paiement, réel ou simulé, ne peut être effectué sur le site. Les conditions applicables à une activité commerciale devront être établies et vérifiées avant son ouverture.": ["DUC DEV is a portfolio published by Lisbeth Ducteil. The prices shown apply to the packages described; estimates and timeframes are indicative. No order or payment, real or simulated, can be made on the site. The terms applicable to a commercial activity must be established and checked before it opens.", "DUC DEV es un portafolio publicado por Lisbeth Ducteil. Los precios mostrados corresponden a los paquetes descritos; las estimaciones y los plazos son orientativos. No se pueden realizar pedidos ni pagos, reales o simulados, en el sitio. Las condiciones aplicables a una actividad comercial deberán establecerse y comprobarse antes de su apertura."],
    "Pour toute question, vous pouvez utiliser le": ["For any questions, you can use the", "Para cualquier consulta, puede utilizar el"],
    "La création d'un compte est gratuite et réservée aux personnes majeures ou aux représentants d'une entreprise. Les informations fournies doivent être exactes.": ["Creating an account is free and restricted to adults or company representatives. The information provided must be accurate.", "La creación de una cuenta es gratuita y está reservada a personas mayores de edad o representantes de una empresa. La información facilitada debe ser exacta."],
    "Le client protège ses identifiants (mot de passe d'au moins 12 caractères) et signale sans délai toute utilisation suspecte. Il est responsable des actions réalisées depuis son compte.": ["Clients must protect their credentials (password of at least 12 characters) and promptly report any suspicious use. They are responsible for actions performed through their account.", "El cliente debe proteger sus credenciales (contraseña de al menos 12 caracteres) y comunicar sin demora cualquier uso sospechoso. Es responsable de las acciones realizadas desde su cuenta."],
    "Les tarifs affichés dans l'espace client sont indicatifs et ne constituent pas un devis.": ["Prices displayed in the client area are indicative and do not constitute a quote.", "Los precios mostrados en el área de clientes son orientativos y no constituyen un presupuesto."],
    "Il est interdit de tenter de contourner la sécurité du service, d'y déposer des contenus illicites ou injurieux, ou d'en perturber le fonctionnement.": ["Attempts to bypass the service's security, post unlawful or abusive content, or disrupt its operation are prohibited.", "Está prohibido intentar eludir la seguridad del servicio, publicar contenidos ilícitos o injuriosos o perturbar su funcionamiento."],
    "DUC DEV peut suspendre ou supprimer un compte en cas de non-respect de ces conditions. Le client peut demander la suppression de son compte à tout moment par e-mail.": ["DUC DEV may suspend or delete an account if these terms are not respected. Clients can request deletion of their account by email at any time.", "DUC DEV puede suspender o eliminar una cuenta en caso de incumplimiento de estas condiciones. El cliente puede solicitar la eliminación de su cuenta por correo electrónico en cualquier momento."],
    "Le service est fourni sans garantie de disponibilité continue ; des interruptions pour maintenance sont possibles.": ["The service is provided without a guarantee of continuous availability; maintenance interruptions may occur.", "El servicio se presta sin garantía de disponibilidad continua; pueden producirse interrupciones por mantenimiento."],
    "Données personnelles": ["Personal data", "Datos personales"],
    "Les données sont traitées conformément à la": ["Data is processed in accordance with the", "Los datos se tratan de conformidad con la"],
    "Éditrice du site": ["Website publisher", "Editora del sitio"],
    "Le site DUC DEV est un portfolio édité par": ["The DUC DEV website is a portfolio published by", "El sitio DUC DEV es un portafolio publicado por"],
    ", porteuse du projet": [", creator of the project", ", responsable del proyecto"],
    ". Aucune commande ni aucun paiement ne peut être effectué sur ce site.": [". No orders or payments can be made on this site.", ". No se pueden realizar pedidos ni pagos en este sitio."],
    "Activité : conception et développement de sites web et d'outils numériques, à distance.": ["Activity: remote design and development of websites and digital tools.", "Actividad: diseño y desarrollo a distancia de sitios web y herramientas digitales."],
    "Immatriculation : non encore effectuée.": ["Registration: not yet completed.", "Registro: aún no realizado."],
    "Régime de TVA : à vérifier avant toute commande réelle.": ["VAT status: to be checked before any real order.", "Régimen de IVA: debe verificarse antes de cualquier pedido real."],
    "Adresse et téléphone professionnels : à compléter avant toute commande réelle.": ["Business address and telephone: to be provided before any real order.", "Dirección y teléfono profesionales: deben completarse antes de cualquier pedido real."],
    "E-mail :": ["Email:", "Correo electrónico:"],
    "Directrice de la publication : Lisbeth Ducteil.": ["Publication director: Lisbeth Ducteil.", "Directora de la publicación: Lisbeth Ducteil."],
    "Hébergement": ["Hosting", "Alojamiento"],
    "Site et espace client : Hostinger International Ltd., 61 Lordou Vironos Street, 6023 Larnaca, Chypre —": ["Website and client area: Hostinger International Ltd., 61 Lordou Vironos Street, 6023 Larnaca, Cyprus —", "Sitio y área de clientes: Hostinger International Ltd., 61 Lordou Vironos Street, 6023 Larnaca, Chipre —"],
    "Version miroir du site : GitHub Pages, GitHub, Inc., 88 Colin P. Kelly Jr. Street, San Francisco, CA 94107, États-Unis.": ["Mirror version of the site: GitHub Pages, GitHub, Inc., 88 Colin P. Kelly Jr. Street, San Francisco, CA 94107, United States.", "Versión espejo del sitio: GitHub Pages, GitHub, Inc., 88 Colin P. Kelly Jr. Street, San Francisco, CA 94107, Estados Unidos."],
    "Propriété intellectuelle": ["Intellectual property", "Propiedad intelectual"],
    "Les textes, illustrations, logo, graphismes et le code du site sont la propriété de DUC DEV, sauf mention contraire. Toute reproduction, représentation ou adaptation, totale ou partielle, sans autorisation écrite préalable est interdite. Les marques et sites des clients présentés dans la rubrique « Projets » appartiennent à leurs propriétaires respectifs.": ["The site's text, illustrations, logo, graphics and code belong to DUC DEV unless otherwise stated. Any reproduction, representation or adaptation, in whole or in part, without prior written permission is prohibited. Client brands and websites presented in the “Projects” section belong to their respective owners.", "Los textos, ilustraciones, logotipo, elementos gráficos y código del sitio son propiedad de DUC DEV, salvo indicación contraria. Se prohíbe toda reproducción, representación o adaptación, total o parcial, sin autorización previa por escrito. Las marcas y los sitios de clientes presentados en la sección «Proyectos» pertenecen a sus respectivos propietarios."],
    "Responsabilité": ["Liability", "Responsabilidad"],
    "DUC DEV s'efforce de fournir des informations exactes et à jour, sans garantie d'exhaustivité. Les liens vers des sites tiers sont fournis à titre indicatif ; DUC DEV n'est pas responsable de leur contenu. Les indications du site ne constituent pas un devis ; aucune commande ne peut être passée sur ce site pour le moment.": ["DUC DEV strives to provide accurate and up-to-date information, without guaranteeing completeness. Links to third-party sites are provided for information; DUC DEV is not responsible for their content. Information on this site does not constitute a quote; no order can currently be placed on this site.", "DUC DEV procura ofrecer información exacta y actualizada, sin garantizar que sea exhaustiva. Los enlaces a sitios de terceros se facilitan a título informativo; DUC DEV no es responsable de su contenido. La información del sitio no constituye un presupuesto; por el momento no se pueden realizar pedidos en este sitio."],
    "Données personnelles et cookies": ["Personal data and cookies", "Datos personales y cookies"],
    "Le traitement des données personnelles est détaillé dans la": ["Personal data processing is detailed in the", "El tratamiento de los datos personales se detalla en la"],
    ". Les règles d'utilisation du site figurent dans les": [". The rules for using the site are set out in the", ". Las reglas de uso del sitio figuran en las"],
    "Droit applicable": ["Applicable law", "Derecho aplicable"],
    "Le site est soumis au droit français. En cas de litige, les tribunaux français sont compétents, sous réserve des règles impératives applicables aux consommateurs.": ["The site is subject to French law. In the event of a dispute, French courts have jurisdiction, subject to mandatory rules applicable to consumers.", "El sitio está sujeto al derecho francés. En caso de litigio, serán competentes los tribunales franceses, sin perjuicio de las normas imperativas aplicables a los consumidores."],
    "DUC DEV attache de l'importance à la protection de vos données personnelles, conformément au Règlement général sur la protection des données (RGPD) et à la loi Informatique et Libertés.": ["DUC DEV values the protection of your personal data, in accordance with the General Data Protection Regulation (GDPR) and the French Data Protection Act.", "DUC DEV da importancia a la protección de sus datos personales, de conformidad con el Reglamento General de Protección de Datos (RGPD) y la ley francesa de informática y libertades."],
    "Responsable du traitement": ["Data controller", "Responsable del tratamiento"],
    "Lisbeth Ducteil, porteuse du projet DUC DEV — contact :": ["Lisbeth Ducteil, creator of the DUC DEV project — contact:", "Lisbeth Ducteil, responsable del proyecto DUC DEV — contacto:"],
    ". Voir les": [". See the", ". Consulte el"],
    "mentions légales": ["legal notice", "aviso legal"],
    "Données collectées et finalités": ["Data collected and purposes", "Datos recogidos y finalidades"],
    "Création et gestion du compte client": ["Client account creation and management", "Creación y gestión de la cuenta de cliente"],
    "(nom, adresse e-mail, mot de passe) — pour vous donner accès à l'espace client et aux tarifs. Base légale : exécution de mesures précontractuelles ou du contrat. Le mot de passe est stocké sous forme chiffrée (hachée) et n'est jamais lisible.": ["(name, email address, password) — to give you access to the client area and prices. Legal basis: performance of pre-contractual measures or of the contract. The password is stored in encrypted (hashed) form and is never readable.", "(nombre, dirección de correo electrónico, contraseña) — para darle acceso al área de clientes y a los precios. Base jurídica: ejecución de medidas precontractuales o del contrato. La contraseña se almacena de forma cifrada (mediante hash) y nunca es legible."],
    "Préférences de communication": ["Communication preferences", "Preferencias de comunicación"],
    "(langue et consentement facultatif) — pour envoyer les notifications dans la langue choisie et, avec votre consentement, permettre l'envoi de communications commerciales. Vous pouvez retirer ce consentement dans votre espace client à tout moment. Aucune synchronisation avec un outil marketing n'est actuellement active.": ["(language and optional consent) — to send notifications in the chosen language and, with your consent, enable commercial communications. You can withdraw this consent in your client area at any time. No synchronisation with a marketing tool is currently active.", "(idioma y consentimiento facultativo) — para enviar notificaciones en el idioma elegido y, con su consentimiento, permitir el envío de comunicaciones comerciales. Puede retirar este consentimiento en su área de cliente en cualquier momento. Actualmente no hay ninguna sincronización activa con una herramienta de marketing."],
    "Messagerie et avis": ["Messages and reviews", "Mensajería y opiniones"],
    "(contenu de vos messages, note facultative de 1 à 5) — pour répondre à vos demandes et suivre votre projet. Base légale : exécution du contrat ou mesures précontractuelles.": ["(content of your messages, optional rating from 1 to 5) — to respond to your enquiries and follow your project. Legal basis: performance of the contract or pre-contractual measures.", "(contenido de sus mensajes, puntuación facultativa de 1 a 5) — para responder a sus solicitudes y hacer seguimiento de su proyecto. Base jurídica: ejecución del contrato o medidas precontractuales."],
    "Demandes de projet": ["Project requests", "Solicitudes de proyecto"],
    "(type de projet, options, budget et délai souhaités, précisions) — pour établir un devis et suivre votre projet. Base légale : mesures précontractuelles ou exécution du contrat.": ["(project type, options, desired budget and timeframe, details) — to prepare a quote and follow your project. Legal basis: pre-contractual measures or performance of the contract.", "(tipo de proyecto, opciones, presupuesto y plazo deseados, detalles) — para elaborar un presupuesto y hacer seguimiento de su proyecto. Base jurídica: medidas precontractuales o ejecución del contrato."],
    "Historique d'activité du compte": ["Account activity history", "Historial de actividad de la cuenta"],
    "(dates de connexion, adresse IP, type d'appareil et de navigateur, actions réalisées dans l'espace client) — pour la sécurité du compte et le suivi de la relation client. Base légale : intérêt légitime. Les entrées de plus de 12 mois sont supprimées lors d'une connexion ultérieure.": ["(sign-in dates, IP address, device and browser type, actions taken in the client area) — for account security and customer relationship management. Legal basis: legitimate interest. Entries older than 12 months are deleted during a later sign-in.", "(fechas de inicio de sesión, dirección IP, tipo de dispositivo y navegador, acciones realizadas en el área de clientes) — para la seguridad de la cuenta y el seguimiento de la relación con el cliente. Base jurídica: interés legítimo. Los registros de más de 12 meses se eliminan durante un inicio de sesión posterior."],
    "Sécurité de la connexion": ["Sign-in security", "Seguridad del inicio de sesión"],
    "(adresse IP, adresse e-mail saisie, date des tentatives) — pour limiter les tentatives frauduleuses et les créations abusives de comptes. Base légale : intérêt légitime (sécurité du service). Les entrées de plus de 24 heures sont supprimées lors d'une tentative de connexion ultérieure.": ["(IP address, email address entered, time of attempts) — to limit fraudulent attempts and abusive account creation. Legal basis: legitimate interest (service security). Entries older than 24 hours are deleted during a later sign-in attempt.", "(dirección IP, correo electrónico introducido, fecha de los intentos) — para limitar los intentos fraudulentos y la creación abusiva de cuentas. Base jurídica: interés legítimo (seguridad del servicio). Los registros de más de 24 horas se eliminan durante un intento posterior de inicio de sesión."],
    "(nom, adresse e-mail, objet et message) : votre demande est enregistrée dans l'administration afin de vous répondre, sans création de compte. Une notification est également transmise par e-mail à DUC DEV. Base légale : intérêt légitime ou mesures précontractuelles.": ["(name, email address, subject and message): your enquiry is recorded in the administration area so that we can reply, without creating an account. A notification is also emailed to DUC DEV. Legal basis: legitimate interest or pre-contractual measures.", "(nombre, correo electrónico, asunto y mensaje): su solicitud se registra en la administración para poder responderle, sin crear una cuenta. También se envía una notificación por correo electrónico a DUC DEV. Base jurídica: interés legítimo o medidas precontractuales."],
    "Sécurité du formulaire de contact": ["Contact form security", "Seguridad del formulario de contacto"],
    "(empreinte de l'adresse IP, date et nombre de demandes) : ces informations servent à limiter les envois abusifs. Les entrées de plus de 24 heures sont supprimées lors d'une demande ultérieure. Base légale : intérêt légitime (sécurité du service).": ["(IP address fingerprint, date and number of requests): this information is used to limit abusive submissions. Entries older than 24 hours are deleted during a later request. Legal basis: legitimate interest (service security).", "(huella de la dirección IP, fecha y número de solicitudes): esta información se utiliza para limitar los envíos abusivos. Los registros de más de 24 horas se eliminan durante una solicitud posterior. Base jurídica: interés legítimo (seguridad del servicio)."],
    "Protection antibot": ["Bot protection", "Protección contra bots"],
    ": lorsque Cloudflare Turnstile est activé, des données techniques, dont l'adresse IP et des informations sur le navigateur, sont traitées par Cloudflare pour vérifier les formulaires. Base légale : intérêt légitime à protéger le service.": [": when Cloudflare Turnstile is enabled, technical data, including the IP address and browser information, is processed by Cloudflare to verify forms. Legal basis: legitimate interest in protecting the service.", ": cuando Cloudflare Turnstile está activado, Cloudflare trata datos técnicos, incluida la dirección IP e información del navegador, para verificar los formularios. Base jurídica: interés legítimo en proteger el servicio."],
    "Facturation et comptabilité": ["Billing and accounting", "Facturación y contabilidad"],
    "(identité, coordonnées, montants) — pour respecter les obligations légales. Base légale : obligation légale.": ["(identity, contact details, amounts) — to comply with legal obligations. Legal basis: legal obligation.", "(identidad, datos de contacto, importes) — para cumplir las obligaciones legales. Base jurídica: obligación legal."],
    "Durées de conservation": ["Retention periods", "Plazos de conservación"],
    "Compte client : tant que le compte est actif, puis suppression sur demande ou après 3 ans d'inactivité, par un contrôle et une suppression manuels, sous réserve des obligations légales de conservation.": ["Client account: while the account is active, then deletion on request or after 3 years of inactivity, through manual review and deletion, subject to legal retention obligations.", "Cuenta de cliente: mientras la cuenta esté activa y, después, eliminación previa solicitud o tras 3 años de inactividad, mediante revisión y eliminación manuales, sin perjuicio de las obligaciones legales de conservación."],
    "Demandes de contact, messages et échanges commerciaux : jusqu'à 3 ans après le dernier contact, avec contrôle et suppression manuels, sous réserve des obligations légales de conservation.": ["Contact requests, messages and business correspondence: up to 3 years after the last contact, with manual review and deletion, subject to legal retention obligations.", "Solicitudes de contacto, mensajes y comunicaciones comerciales: hasta 3 años después del último contacto, con revisión y eliminación manuales, sin perjuicio de las obligaciones legales de conservación."],
    "Pièces comptables : 10 ans, conformément à la loi.": ["Accounting records: 10 years, in accordance with the law.", "Documentos contables: 10 años, de conformidad con la ley."],
    "Données de sécurité de connexion : 24 heures, puis suppression lors d'une tentative de connexion ultérieure.": ["Sign-in security data: 24 hours, then deletion during a later sign-in attempt.", "Datos de seguridad del inicio de sesión: 24 horas y eliminación durante un intento posterior de inicio de sesión."],
    "Historique d'activité du compte : 12 mois, puis suppression lors d'une connexion ultérieure.": ["Account activity history: 12 months, then deletion during a later sign-in.", "Historial de actividad de la cuenta: 12 meses y eliminación durante un inicio de sesión posterior."],
    "Destinataires et sous-traitants": ["Recipients and processors", "Destinatarios y encargados del tratamiento"],
    "Vos données ne sont ni vendues ni cédées à des fins commerciales. Elles sont accessibles uniquement à DUC DEV et à ses prestataires techniques :": ["Your data is neither sold nor transferred for commercial purposes. It is accessible only to DUC DEV and its technical providers:", "Sus datos no se venden ni se ceden con fines comerciales. Solo pueden acceder a ellos DUC DEV y sus proveedores técnicos:"],
    "Hostinger International Ltd. (Chypre, Union européenne) : hébergement du site, de l'espace client et de la base de données.": ["Hostinger International Ltd. (Cyprus, European Union): hosting of the website, client area and database.", "Hostinger International Ltd. (Chipre, Unión Europea): alojamiento del sitio, el área de clientes y la base de datos."],
    "GitHub, Inc. (États-Unis) : hébergement d'une version miroir du site (pages publiques uniquement, sans données de compte).": ["GitHub, Inc. (United States): hosting of a mirror version of the site (public pages only, without account data).", "GitHub, Inc. (Estados Unidos): alojamiento de una versión espejo del sitio (solo páginas públicas, sin datos de cuentas)."],
    "Google (Gmail) : réception et conservation des demandes envoyées à l'adresse e-mail de DUC DEV.": ["Google (Gmail): receipt and storage of enquiries sent to DUC DEV's email address.", "Google (Gmail): recepción y conservación de las solicitudes enviadas a la dirección de correo de DUC DEV."],
    "Google Fonts (Google Ireland Ltd.) : affichage des polices de caractères sur les pages publiques ; votre adresse IP peut être transmise à Google à cette occasion.": ["Google Fonts (Google Ireland Ltd.): display of fonts on public pages; your IP address may be sent to Google for this purpose.", "Google Fonts (Google Ireland Ltd.): visualización de fuentes en las páginas públicas; su dirección IP puede transmitirse a Google con este fin."],
    "Cloudflare : protection antibot des formulaires lorsque Turnstile est activé.": ["Cloudflare: bot protection for forms when Turnstile is enabled.", "Cloudflare: protección de los formularios contra bots cuando Turnstile está activado."],
    "Lorsqu'un transfert hors de l'Union européenne a lieu, il s'appuie sur les garanties prévues par le RGPD (clauses contractuelles types ou décision d'adéquation).": ["When a transfer outside the European Union occurs, it relies on the safeguards provided for by the GDPR (standard contractual clauses or an adequacy decision).", "Cuando se realiza una transferencia fuera de la Unión Europea, se basa en las garantías previstas por el RGPD (cláusulas contractuales tipo o decisión de adecuación)."],
    "Vos droits": ["Your rights", "Sus derechos"],
    "Vous disposez des droits d'accès, de rectification, d'effacement, de limitation, d'opposition et de portabilité de vos données, ainsi que du droit de définir des directives sur leur sort après votre décès. Pour les exercer, écrivez à": ["You have rights of access, rectification, erasure, restriction, objection and portability of your data, as well as the right to set instructions concerning your data after your death. To exercise them, write to", "Tiene derecho de acceso, rectificación, supresión, limitación, oposición y portabilidad de sus datos, así como derecho a establecer instrucciones sobre su destino después de su fallecimiento. Para ejercerlos, escriba a"],
    "; une réponse vous sera apportée dans un délai d'un mois. Si vous estimez, après nous avoir contactés, que vos droits ne sont pas respectés, vous pouvez introduire une réclamation auprès de la": ["; you will receive a response within one month. If, after contacting us, you believe your rights are not respected, you may lodge a complaint with the", "; recibirá una respuesta en el plazo de un mes. Si, después de contactarnos, considera que no se respetan sus derechos, puede presentar una reclamación ante la"],
    "Cookies et traceurs": ["Cookies and trackers", "Cookies y rastreadores"],
    "Le site public n'utilise aucun cookie publicitaire, de mesure d'audience ou de suivi. Le choix de langue du site et de l'espace client est enregistré dans le stockage local de votre navigateur pour être conservé lors de votre prochaine visite, séparément pour chaque domaine ; il peut être effacé dans les paramètres du navigateur. L'espace client utilise un": ["The public site uses no advertising, audience measurement or tracking cookies. The language choice for the site and client area is stored locally in your browser for your next visit, separately for each domain; it can be cleared in your browser settings. The client area uses a", "El sitio público no utiliza cookies de publicidad, medición de audiencia ni seguimiento. El idioma elegido para el sitio y el área de clientes se guarda en el almacenamiento local de su navegador para su próxima visita, por separado para cada dominio; puede borrarlo en la configuración del navegador. El área de clientes utiliza una"],
    "cookie de session strictement nécessaire": ["strictly necessary session cookie", "cookie de sesión estrictamente necesaria"],
    "à la connexion et à la sécurité. Il est exempté de consentement ; la session expire après une période d'inactivité et le cookie est un cookie de session du navigateur. Aucune bannière de consentement n'est donc requise pour ce cookie.": ["for sign-in and security. It is exempt from consent; the session expires after a period of inactivity and the cookie is a browser session cookie. No consent banner is therefore required for this cookie.", "para el inicio de sesión y la seguridad. Está exenta de consentimiento; la sesión caduca después de un período de inactividad y la cookie es una cookie de sesión del navegador. Por tanto, no se requiere ningún banner de consentimiento para esta cookie."],
    "Sécurité": ["Security", "Seguridad"],
    "Les échanges sont chiffrés (HTTPS), les mots de passe sont hachés, les formulaires sont protégés contre les attaques courantes et le nombre de tentatives de connexion est limité. Aucun système n'étant infaillible, DUC DEV s'engage à vous informer en cas de violation de données susceptible de vous affecter.": ["Communications are encrypted (HTTPS), passwords are hashed, forms are protected against common attacks and sign-in attempts are limited. As no system is infallible, DUC DEV undertakes to inform you in the event of a data breach likely to affect you.", "Las comunicaciones están cifradas (HTTPS), las contraseñas se almacenan mediante hash, los formularios están protegidos frente a ataques habituales y el número de intentos de inicio de sesión está limitado. Dado que ningún sistema es infalible, DUC DEV se compromete a informarle en caso de una violación de datos que pueda afectarle."],
    "Modification de la politique": ["Changes to this policy", "Modificación de la política"],
    "Cette politique peut être mise à jour ; la date de dernière mise à jour figure en haut de page.": ["This policy may be updated; the date of the last update appears at the top of the page.", "Esta política puede actualizarse; la fecha de la última actualización figura en la parte superior de la página."],
    "Connexion — Espace client": ["Sign in — Client area", "Iniciar sesión — Área de clientes"],
    "Créer un compte — Espace client": ["Create an account — Client area", "Crear una cuenta — Área de clientes"],
    "Mot de passe oublié — Espace client": ["Forgot password — Client area", "Contraseña olvidada — Área de clientes"],
    "Nouveau mot de passe — Espace client": ["New password — Client area", "Nueva contraseña — Área de clientes"],
    "Activer mon compte — Espace client": ["Activate my account — Client area", "Activar mi cuenta — Área de clientes"],
    "Mon espace — Espace client": ["My account — Client area", "Mi cuenta — Área de clientes"],
    "Messages — Espace client": ["Messages — Client area", "Mensajes — Área de clientes"],
    "Tarifs détaillés — Espace client": ["Detailed pricing — Client area", "Precios detallados — Área de clientes"],
    "Messages": ["Messages", "Mensajes"],
    "Connexion client": ["Client sign in", "Inicio de sesión de clientes"],
    "Adresse e-mail": ["Email address", "Dirección de correo electrónico"],
    "Mot de passe": ["Password", "Contraseña"],
    "Afficher le mot de passe": ["Show password", "Mostrar contraseña"],
    "Masquer le mot de passe": ["Hide password", "Ocultar contraseña"],
    "Se connecter": ["Sign in", "Iniciar sesión"],
    "Mot de passe oublié ?": ["Forgot your password?", "¿Ha olvidado su contraseña?"],
    "Pas encore de compte ?": ["Don't have an account yet?", "¿Aún no tiene cuenta?"],
    "Créer un compte": ["Create an account", "Crear una cuenta"],
    "Accès administrateur": ["Administrator access", "Acceso de administración"],
    "Identifiants incorrects.": ["Incorrect credentials.", "Credenciales incorrectas."],
    "Trop de tentatives. Réessayez dans 15 minutes.": ["Too many attempts. Please try again in 15 minutes.", "Demasiados intentos. Vuelva a intentarlo en 15 minutos."],
    "Nom": ["Name", "Nombre"],
    "Langue des e-mails": ["Email language", "Idioma de los correos"],
    "Je souhaite recevoir des communications commerciales par e-mail. Je peux retirer mon consentement dans mon espace client.": ["I would like to receive marketing communications by email. I can withdraw my consent in my client area.", "Deseo recibir comunicaciones comerciales por correo electrónico. Puedo retirar mi consentimiento en mi área de cliente."],
    "Mot de passe (12 caractères minimum)": ["Password (at least 12 characters)", "Contraseña (mínimo 12 caracteres)"],
    "Confirmer le mot de passe": ["Confirm password", "Confirmar contraseña"],
    "Créer mon compte": ["Create my account", "Crear mi cuenta"],
    "En créant un compte, vous acceptez les": ["By creating an account, you accept the", "Al crear una cuenta, acepta las"],
    "conditions générales": ["terms and conditions", "condiciones generales"],
    "et la": ["and the", "y la"],
    "Déjà un compte ?": ["Already have an account?", "¿Ya tiene una cuenta?"],
    "Trop de créations de compte depuis cette connexion. Réessayez plus tard.": ["Too many accounts have been created from this connection. Please try again later.", "Se han creado demasiadas cuentas desde esta conexión. Vuelva a intentarlo más tarde."],
    "Indiquez votre nom (120 caractères maximum).": ["Enter your name (120 characters maximum).", "Indique su nombre (120 caracteres como máximo)."],
    "Adresse e-mail invalide.": ["Invalid email address.", "Dirección de correo electrónico no válida."],
    "Vérifiez vos préférences.": ["Check your preferences.", "Compruebe sus preferencias."],
    "Les mots de passe ne correspondent pas.": ["The passwords do not match.", "Las contraseñas no coinciden."],
    "Le mot de passe doit contenir au moins 12 caractères.": ["The password must contain at least 12 characters.", "La contraseña debe contener al menos 12 caracteres."],
    "Le mot de passe est trop long.": ["The password is too long.", "La contraseña es demasiado larga."],
    "Impossible de créer un compte avec ces informations. Si vous en avez déjà un, connectez-vous.": ["An account cannot be created with these details. If you already have one, sign in.", "No se puede crear una cuenta con estos datos. Si ya tiene una, inicie sesión."],
    "Mot de passe oublié": ["Forgot password", "Contraseña olvidada"],
    "Trop de demandes. Réessayez plus tard.": ["Too many requests. Please try again later.", "Demasiadas solicitudes. Vuelva a intentarlo más tarde."],
    "Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé si le service de messagerie est disponible. Vérifiez vos courriers indésirables ; si rien n’arrive, contactez DUC DEV.": ["If an account matches this address, a reset link will be sent if the email service is available. Check your spam folder; if nothing arrives, contact DUC DEV.", "Si existe una cuenta con esta dirección, se enviará un enlace de restablecimiento si el servicio de correo está disponible. Revise el correo no deseado; si no recibe nada, contacte con DUC DEV."],
    "Recevoir le lien": ["Receive the link", "Recibir el enlace"],
    "Retour à la connexion": ["Back to sign in", "Volver al inicio de sesión"],
    "Lien invalide ou expiré": ["Invalid or expired link", "Enlace no válido o caducado"],
    "Ce lien n’est plus valable. Vous pouvez en demander un nouveau.": ["This link is no longer valid. You can request a new one.", "Este enlace ya no es válido. Puede solicitar uno nuevo."],
    "Nouveau mot de passe": ["New password", "Nueva contraseña"],
    "Nouveau mot de passe (12 caractères minimum)": ["New password (at least 12 characters)", "Nueva contraseña (mínimo 12 caracteres)"],
    "Confirmer": ["Confirm", "Confirmar"],
    "Enregistrer": ["Save", "Guardar"],
    "Demandez une nouvelle invitation via le": ["Request a new invitation using the", "Solicite una nueva invitación mediante el"],
    "Bienvenue": ["Welcome", "Bienvenido/a"],
    "Choisissez un mot de passe (12 caractères minimum) pour activer votre compte.": ["Choose a password (at least 12 characters) to activate your account.", "Elija una contraseña (mínimo 12 caracteres) para activar su cuenta."],
    "Activer mon compte": ["Activate my account", "Activar mi cuenta"],
    "Préférences enregistrées.": ["Preferences saved.", "Preferencias guardadas."],
    "Je souhaite recevoir des communications commerciales par e-mail.": ["I would like to receive marketing communications by email.", "Deseo recibir comunicaciones comerciales por correo electrónico."],
    "Enregistrer mes préférences": ["Save my preferences", "Guardar mis preferencias"],
    "Pour toute demande concernant votre projet, utilisez le formulaire de contact.": ["For any enquiry about your project, use the contact form.", "Para cualquier consulta sobre su proyecto, utilice el formulario de contacto."],
    "Les précisions sont limitées à 3000 caractères.": ["Details are limited to 3,000 characters.", "Los detalles están limitados a 3000 caracteres."],
    "Projet introuvable.": ["Project not found.", "Proyecto no encontrado."],
    "Vos précisions ont bien été enregistrées.": ["Your details have been saved.", "Sus detalles se han guardado correctamente."],
    "Projet introuvable ou déjà en cours de traitement.": ["Project not found or already being processed.", "Proyecto no encontrado o ya en curso de tramitación."],
    "Projet supprimé. Les messages restent dans la conversation générale.": ["Project deleted. Messages remain in the general conversation.", "Proyecto eliminado. Los mensajes permanecen en la conversación general."],
    "Projet introuvable ou déjà modifié.": ["Project not found or already changed.", "Proyecto no encontrado o ya modificado."],
    "Une estimation ne remplace pas un devis. Envoyez votre demande pour recevoir un devis séparément.": ["An estimate is not a quote. Send your request to receive a separate quote.", "Una estimación no sustituye a un presupuesto. Envíe su solicitud para recibir un presupuesto por separado."],
    "Vérifiez le budget et le délai.": ["Check the budget and timeframe.", "Compruebe el presupuesto y el plazo."],
    "Modifications enregistrées.": ["Changes saved.", "Cambios guardados."],
    "Impossible de vérifier le paiement en attente. Réessayez avant de modifier ce projet.": ["The pending payment could not be checked. Try again before changing this project.", "No se puede comprobar el pago pendiente. Vuelva a intentarlo antes de modificar este proyecto."],
    "Une session de paiement est en cours ou terminée. Faites vérifier le paiement ou attendez son expiration avant de modifier ce projet.": ["A payment session is in progress or completed. Have the payment checked or wait for it to expire before changing this project.", "Hay una sesión de pago en curso o finalizada. Solicite la verificación del pago o espere a que caduque antes de modificar este proyecto."],
    "Proposition tarifaire": ["Price proposal", "Propuesta de precio"],
    "Mon estimation": ["My estimate", "Mi estimación"],
    "Ma demande": ["My request", "Mi solicitud"],
    "Mon projet": ["My project", "Mi proyecto"],
    "Détails du projet": ["Project details", "Detalles del proyecto"],
    "Options choisies": ["Selected options", "Opciones seleccionadas"],
    "Décochez les options à retirer, puis enregistrez.": ["Uncheck the options you want to remove, then save.", "Desmarque las opciones que desea quitar y guarde los cambios."],
    "Mettre à jour les options": ["Update options", "Actualizar opciones"],
    "Vos précisions non enregistrées seront perdues. Continuer ?": ["Your unsaved details will be lost. Continue?", "Se perderán los detalles no guardados. ¿Continuar?"],
    "Options mises à jour.": ["Options updated.", "Opciones actualizadas."],
    "Les options ne peuvent pas être modifiées. Rechargez la page et vérifiez le statut du projet.": ["The options cannot be changed. Reload the page and check the project status.", "No se pueden modificar las opciones. Recargue la página y compruebe el estado del proyecto."],
    "Cette estimation ne peut pas être modifiée. Contactez-nous pour la vérifier.": ["This estimate cannot be changed. Contact us to check it.", "No se puede modificar esta estimación. Contáctenos para revisarla."],
    "Statut :": ["Status:", "Estado:"],
    "À finaliser": ["To be finalised", "Por finalizar"],
    "Devis à préparer": ["Quote to prepare", "Presupuesto por preparar"],
    "Devis transmis": ["Quote sent", "Presupuesto enviado"],
    "Accepté": ["Accepted", "Aceptado"],
    "Paiement en attente": ["Payment pending", "Pago pendiente"],
    "Payé": ["Paid", "Pagado"],
    "En cours": ["In progress", "En curso"],
    "Terminé": ["Completed", "Terminado"],
    "Refusé": ["Declined", "Rechazado"],
    "sur devis": ["by quote", "bajo presupuesto"],
    "Sur devis": ["By quote", "Bajo presupuesto"],
    "Total estimé": ["Estimated total", "Total estimado"],
    "Première commande : prix avant remise": ["First order: price before discount", "Primer pedido: precio antes del descuento"],
    ", remise de 20 % incluse dans le montant proposé.": [", 20% discount included in the proposed amount.", ", descuento del 20 % incluido en el importe propuesto."],
    "Commande confirmée ; paiement non confirmé.": ["Order confirmed; payment not confirmed.", "Pedido confirmado; pago no confirmado."],
    "Remise réservée à ce devis.": ["Discount reserved for this quote.", "Descuento reservado para este presupuesto."],
    "Montant proposé :": ["Proposed amount:", "Importe propuesto:"],
    ". Aucun paiement n’est proposé sur le site. Pour discuter de cette proposition, utilisez le formulaire de contact.": [". No payment is offered on the site. To discuss this proposal, use the contact form.", ". No se ofrecen pagos en el sitio. Para hablar de esta propuesta, utilice el formulario de contacto."],
    "Me contacter via le formulaire": ["Contact me using the form", "Contactar mediante el formulario"],
    "Modifier mon estimation": ["Edit my estimate", "Modificar mi estimación"],
    "Cette estimation est indicative. Pour discuter de votre besoin ou demander un devis, utilisez le formulaire de contact.": ["This estimate is indicative. To discuss your needs or request a quote, use the contact form.", "Esta estimación es orientativa. Para hablar de sus necesidades o solicitar un presupuesto, utilice el formulario de contacto."],
    "Votre demande est en attente d’une réponse. Pour ajouter une question, utilisez le formulaire de contact.": ["Your request is awaiting a response. To add a question, use the contact form.", "Su solicitud está pendiente de respuesta. Para añadir una pregunta, utilice el formulario de contacto."],
    "Supprimer ce projet": ["Delete this project", "Eliminar este proyecto"],
    "Confirmer la suppression": ["Confirm deletion", "Confirmar la eliminación"],
    "Précisions sur mon projet": ["My project details", "Detalles de mi proyecto"],
    "Décrivez votre activité, le thème, les couleurs souhaitées et tout autre besoin particulier. Enregistrez vos précisions avant de quitter cette page : elles seront visibles par DUC DEV.": ["Describe your business, theme, desired colours and any other specific needs. Save your details before leaving this page: they will be visible to DUC DEV.", "Describa su actividad, el tema, los colores deseados y cualquier otra necesidad particular. Guarde sus detalles antes de salir de esta página: serán visibles para DUC DEV."],
    "Vos besoins": ["Your needs", "Sus necesidades"],
    "Enregistrer mes précisions": ["Save my details", "Guardar mis detalles"],
    "Conversation de ce projet": ["Project conversation", "Conversación de este proyecto"],
    "Mes projets": ["My projects", "Mis proyectos"],
    "Aucun projet pour le moment.": ["No projects at the moment.", "No hay proyectos por el momento."],
    "Projet": ["Project", "Proyecto"],
    "Statut": ["Status", "Estado"],
    "Prix": ["Price", "Precio"],
    "Délai": ["Timeframe", "Plazo"],
    "Précisions": ["Details", "Detalles"],
    "Supprimer": ["Delete", "Eliminar"],
    "Tarifs détaillés": ["Detailed pricing", "Precios detallados"],
    "Ces tarifs indicatifs sont réservés aux personnes connectées. Les montants et estimations permettent de discuter de votre projet et ne constituent pas un devis. Pour toute question, utilisez le formulaire de contact. Aucun paiement ni commande ne peut être effectué en ligne.": ["These indicative prices are available to signed-in users. The amounts and estimates help discuss your project and do not constitute a quote. For any questions, use the contact form. No payment or order can be made online.", "Estos precios orientativos están reservados a las personas que hayan iniciado sesión. Los importes y estimaciones permiten hablar de su proyecto y no constituyen un presupuesto. Para cualquier consulta, utilice el formulario de contacto. No se pueden realizar pagos ni pedidos en línea."],
    "1. Choisissez une offre (facultatif)": ["1. Choose an offer (optional)", "1. Elija una oferta (opcional)"],
    "À la carte": ["À la carte", "A la carta"],
    "Sans offre de base : calculez une estimation avec les options ci-dessous.": ["No base offer: calculate an estimate using the options below.", "Sin oferta básica: calcule una estimación con las opciones siguientes."],
    "À partir de": ["From", "A partir de"],
    "Délai indicatif :": ["Indicative timeframe:", "Plazo orientativo:"],
    "2. Choisissez des options complémentaires": ["2. Choose additional options", "2. Elija opciones adicionales"],
    "Référencement (SEO)": ["Search engine optimisation (SEO)", "Posicionamiento (SEO)"],
    "Site multilingue": ["Multilingual website", "Sitio web multilingüe"],
    "Réservation / prise de rendez-vous": ["Booking / appointment scheduling", "Reservas / solicitud de citas"],
    "Paiement en ligne": ["Online payment", "Pago en línea"],
    "Rédaction des contenus": ["Content writing", "Redacción de contenidos"],
    "Logo / identité visuelle": ["Logo / visual identity", "Logotipo / identidad visual"],
    "Maintenance et suivi": ["Maintenance and support", "Mantenimiento y seguimiento"],
    "Formation à la gestion du site": ["Website management training", "Formación para la gestión del sitio"],
    "Notifications (e-mail, mobile)": ["Notifications (email, mobile)", "Notificaciones (correo, móvil)"],
    "Application mobile (iOS / Android)": ["Mobile application (iOS / Android)", "Aplicación móvil (iOS / Android)"],
    "Tableau de bord et statistiques": ["Dashboard and statistics", "Panel de control y estadísticas"],
    "Connexion à d’autres outils (API)": ["Connection to other tools (API)", "Conexión con otras herramientas (API)"],
    "L’option « Paiement en ligne » concerne une fonctionnalité à intégrer au site du client ; elle ne permet pas de régler une prestation DUC DEV.": ["The “Online payment” option is a feature to be integrated into the client's site; it cannot be used to pay for a DUC DEV service.", "La opción «Pago en línea» es una función que se integrará en el sitio del cliente; no permite pagar un servicio de DUC DEV."],
    "Votre estimation :": ["Your estimate:", "Su estimación:"],
    "à calculer": ["to be calculated", "por calcular"],
    "Messages et avis": ["Messages and reviews", "Mensajes y opiniones"],
    "Échangez avec DUC DEV au sujet de chacun de vos projets.": ["Communicate with DUC DEV about each of your projects.", "Comuníquese con DUC DEV sobre cada uno de sus proyectos."],
    "Vos conversations": ["Your conversations", "Sus conversaciones"],
    "Conversation générale": ["General conversation", "Conversación general"],
    "non lu(s)": ["unread", "sin leer"],
    "Projet :": ["Project:", "Proyecto:"],
    "Voir le projet et ses précisions": ["View the project and its details", "Ver el proyecto y sus detalles"],
    "Aucun message pour l’instant.": ["No messages yet.", "Todavía no hay mensajes."],
    "Votre message": ["Your message", "Su mensaje"],
    "Envoyer": ["Send", "Enviar"],
    "Laisser un avis": ["Leave a review", "Dejar una opinión"],
    "Après validation, votre avis pourra être publié sur le site, signé de votre prénom uniquement.": ["Once approved, your review may be published on the site, signed with your first name only.", "Tras su validación, su opinión podrá publicarse en el sitio, firmada únicamente con su nombre de pila."],
    "Merci ! Votre avis a été envoyé. Il sera publié après validation.": ["Thank you! Your review has been sent. It will be published after approval.", "¡Gracias! Su opinión se ha enviado. Se publicará tras su validación."],
    "Votre note (obligatoire)": ["Your rating (required)", "Su puntuación (obligatoria)"],
    "Votre avis": ["Your review", "Su opinión"],
    "Envoyer mon avis": ["Submit my review", "Enviar mi opinión"],
    "Vous pourrez laisser un avis après un paiement réel confirmé.": ["You can leave a review after a confirmed real payment.", "Podrá dejar una opinión después de un pago real confirmado."],
    "La vérification de votre paiement est momentanément indisponible. Réessayez plus tard.": ["Payment verification is temporarily unavailable. Please try again later.", "La verificación de su pago no está disponible temporalmente. Vuelva a intentarlo más tarde."],
    "Un paiement réel confirmé est nécessaire pour laisser un avis.": ["A confirmed real payment is required to leave a review.", "Es necesario un pago real confirmado para dejar una opinión."],
    "Merci de choisir une note de 1 à 5 et d’écrire un commentaire (1000 caractères maximum).": ["Please choose a rating from 1 to 5 and write a comment (1,000 characters maximum).", "Elija una puntuación de 1 a 5 y escriba un comentario (1000 caracteres como máximo)."],
    "Vous avez déjà plusieurs avis en attente de validation.": ["You already have several reviews awaiting approval.", "Ya tiene varias opiniones pendientes de validación."],
    "Client introuvable.": ["Client not found.", "Cliente no encontrado."],
    "Le message doit contenir entre 1 et 3000 caractères.": ["The message must contain between 1 and 3,000 characters.", "El mensaje debe contener entre 1 y 3000 caracteres."],
    "À valider": ["Awaiting approval", "Pendiente de validación"],
    "Publié": ["Published", "Publicado"],
    "Non publié": ["Not published", "No publicado"],
    "Enregistrer mon estimation": ["Save my estimate", "Guardar mi estimación"],
    "Enregistrer cette estimation ne constitue ni une commande ni une demande de devis.": ["Saving this estimate is not an order or a quote request.", "Guardar esta estimación no constituye un pedido ni una solicitud de presupuesto."],
    "Votre estimation a été enregistrée.": ["Your estimate has been saved.", "Su estimación se ha guardado."],
    "Inclus dans l’offre": ["Included in the offer", "Incluido en la oferta"],
    "Vous pourrez ensuite ajouter vos précisions et envoyer votre demande depuis votre espace client.": ["You can then add details and send your request from your client area.", "Después podrá añadir detalles y enviar su solicitud desde su área de cliente."],
    "Ajoutez vos précisions ci-dessous, puis envoyez votre demande à DUC DEV.": ["Add your details below, then send your request to DUC DEV.", "Añada sus detalles a continuación y envíe su solicitud a DUC DEV."],
    "Votre demande est en attente d’une réponse. Vous pouvez échanger dans la conversation de ce projet.": ["Your request is awaiting a response. You can continue the discussion in this project's conversation.", "Su solicitud está pendiente de respuesta. Puede continuar la conversación de este proyecto."],
    "Votre message est facultatif. Il sera ajouté à la conversation lorsque vous enverrez votre demande.": ["Your message is optional. It will be added to the conversation when you send your request.", "Su mensaje es opcional. Se añadirá a la conversación cuando envíe su solicitud."],
    "Envoyer ma demande": ["Send my request", "Enviar mi solicitud"],
    "Continuer vers mon espace": ["Continue to my account", "Continuar a mi área de cliente"],
    "Récapitulatif de mon devis estimatif": ["My estimate summary", "Resumen de mi presupuesto estimado"],
    "Date de création :": ["Created on:", "Fecha de creación:"],
    "Vos précisions sont facultatives et seront transmises avec votre demande.": ["Your details are optional and will be sent with your request.", "Sus detalles son opcionales y se enviarán con su solicitud."],
    "Votre demande est en attente d’une réponse. Nous vous contacterons par e-mail.": ["Your request is awaiting a response. We will contact you by email.", "Su solicitud está pendiente de respuesta. Nos pondremos en contacto con usted por correo electrónico."],
    "Aucun paiement n’est proposé sur le site. Nous vous contacterons pour discuter de cette proposition.": ["No payments are offered on this site. We will contact you to discuss this proposal.", "No se ofrecen pagos en este sitio. Nos pondremos en contacto con usted para hablar de esta propuesta."],
    "Projet supprimé. Les anciens messages ont été conservés.": ["Project deleted. Previous messages have been kept.", "Proyecto eliminado. Los mensajes anteriores se han conservado."],
    "La messagerie n’est plus disponible. Rechargez votre espace client.": ["Messaging is no longer available. Reload your client area.", "La mensajería ya no está disponible. Recargue su área de cliente."],
    "Estimation enregistrée à titre indicatif ; elle ne constitue ni une commande ni un devis définitif.": ["Saved indicative estimate; this is neither an order nor a final quotation.", "Estimación orientativa guardada; no constituye un pedido ni un presupuesto definitivo."],
    "Messages du projet :": ["Project messages:", "Mensajes del proyecto:"],
    "Montant proposé :": ["Proposed amount:", "Importe propuesto:"],
    "Aucun paiement n’est proposé sur le site. Vous pouvez discuter de cette proposition dans vos messages.": ["No payments are offered on this site. You can discuss this proposal in your messages.", "No se ofrecen pagos en este sitio. Puede hablar de esta propuesta en sus mensajes."],
    "Ces tarifs indicatifs sont réservés aux personnes connectées. Les montants et estimations permettent de discuter de votre projet et ne constituent pas un devis définitif. Aucun paiement ni commande ne peut être effectué en ligne.": ["These indicative prices are available to signed-in users. The amounts and estimates help you discuss your project and do not constitute a final quotation. No online payment or order is available.", "Estos precios orientativos están reservados a usuarios conectados. Los importes y estimaciones permiten hablar de su proyecto y no constituyen un presupuesto definitivo. No se pueden realizar pagos ni pedidos en línea."],
    "Votre demande a été envoyée à DUC DEV.": ["Your request has been sent to DUC DEV.", "Su solicitud se ha enviado a DUC DEV."],
    "Cette estimation ne peut pas être envoyée. Vérifiez son statut.": ["This estimate cannot be sent. Check its status.", "Esta estimación no se puede enviar. Compruebe su estado."],
    "Sélectionnez une offre ou au moins une option.": ["Select an offer or at least one option.", "Seleccione una oferta o al menos una opción."],
    "Vérifiez votre sélection et réessayez.": ["Check your selection and try again.", "Compruebe su selección y vuelva a intentarlo."],
    "Cette offre n’est plus disponible. Choisissez une autre offre.": ["This offer is no longer available. Choose another offer.", "Esta oferta ya no está disponible. Elija otra oferta."],
    "Estimation enregistrée à titre indicatif ; elle ne constitue ni une commande ni un devis.": ["Saved indicative estimate; this is neither an order nor a quote.", "Estimación orientativa guardada; no constituye un pedido ni un presupuesto."],
    "Cette estimation est momentanément indisponible. Contactez-nous pour la vérifier.": ["This estimate is temporarily unavailable. Contact us to check it.", "Esta estimación no está disponible temporalmente. Contáctenos para comprobarla."],
    "Mes messages": ["My messages", "Mis mensajes"]
  };

  for (const status of ['Accepté', 'Payé', 'En cours', 'Terminé']) {
    for (const [suffix, translated] of [
      [' (test, sans paiement réel)', [' (test, no real payment)', ' (prueba, sin pago real)']],
      [' (paiement à vérifier)', [' (payment to be verified)', ' (pago pendiente de verificación)']]
    ]) {
      translations[status + suffix] = translations[status].map((label, index) => label + translated[index]);
    }
  }

  const selector = document.querySelector('#home-language');
  const status = document.querySelector('#home-language-status');
  const clientPage = document.body.hasAttribute('data-client-language');
  const emailLanguage = clientPage ? document.querySelector('[data-language-default]') : null;
  const storageMessages = {
    fr: 'La langue ne peut pas être mémorisée dans ce navigateur.',
    en: 'The language cannot be saved in this browser.',
    es: 'No se puede guardar el idioma en este navegador.'
  };
  const syncMessages = {
    fr: 'La langue des e-mails n’a pas pu être enregistrée. Réessayez.',
    en: 'The email language could not be saved. Please try again.',
    es: 'No se pudo guardar el idioma de los correos. Vuelva a intentarlo.'
  };
  let syncFailed = false;
  let syncQueue = Promise.resolve();
  const textNodes = [];
  const attributes = [];
  const ratings = clientPage ? [...document.querySelectorAll('[data-i18n-rating]')].map((element) => [element, element.getAttribute('aria-label')]) : [];
  const capturedNodes = new WeakSet();
  function collectText(root) {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      const node = walker.currentNode;
      if (!capturedNodes.has(node)
        && !node.parentElement.closest('script, style, textarea, .home-language, #liste-avis, .auth-notice, [data-no-i18n]')
        && (!clientPage || node.parentElement.closest('[data-i18n]'))) {
        const source = node.nodeValue.trim();
        if (Object.prototype.hasOwnProperty.call(translations, source)) {
          textNodes.push([node, node.nodeValue, source]);
          capturedNodes.add(node);
        }
      }
    }
  }
  collectText(document.documentElement);
  document.querySelectorAll('[aria-label], img[alt], [placeholder], [title]').forEach((element) => {
    if (clientPage && (!element.closest('[data-i18n]') || element.closest('[data-no-i18n]'))) return;
    for (const name of ['aria-label', 'alt', 'placeholder', 'title']) {
      const source = element.getAttribute(name);
      if (source && Object.prototype.hasOwnProperty.call(translations, source)) {
        attributes.push([element, name, source]);
      }
    }
  });

  function applyLanguage(language, storageFailed = false) {
    const index = language === 'en' ? 0 : 1;
    for (const [node, original, source] of textNodes) {
      node.nodeValue = language === 'fr' ? original : original.replace(source, translations[source][index]);
    }
    for (const [element, name, source] of attributes) {
      element.setAttribute(name, language === 'fr' ? source : translations[source][index]);
    }
    for (const [element, original] of ratings) {
      const count = element.dataset.i18nRating;
      const score = element.dataset.i18nRatingKind === 'score';
      const label = language === 'fr' ? original : language === 'en'
        ? (score ? `Rating ${count} out of 5` : `${count} ${count === '1' ? 'star' : 'stars'} out of 5`)
        : (score ? `Puntuación ${count} de 5` : `${count} ${count === '1' ? 'estrella' : 'estrellas'} de 5`);
      element.setAttribute('aria-label', label);
    }
    document.documentElement.lang = language;
    selector.value = language;
    if (emailLanguage) emailLanguage.value = language;
    updateStatus(language, storageFailed);
    document.dispatchEvent(new Event('ducdev-language-change'));
    if (!clientPage && window.location.hostname !== 'ducdev.fr') {
      document.querySelectorAll('a[href]').forEach((link) => {
        const target = new URL(link.href, window.location.href);
        if (target.origin === 'https://ducdev.fr' && target.pathname.startsWith('/espace-client/')) {
          target.searchParams.set('site_lang', language);
          link.href = target.href;
        }
      });
    }
  }

  function updateStatus(language, storageFailed) {
    status.textContent = [storageFailed ? storageMessages[language] : '', syncFailed ? syncMessages[language] : ''].filter(Boolean).join(' ');
    status.hidden = !storageFailed && !syncFailed;
  }

  function syncEmailLanguage(language) {
    const url = clientPage ? 'language-preference.php' : '/espace-client/language-preference.php';
    syncQueue = syncQueue.then(async () => {
      const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) throw new Error('Unable to check the client session.');
      const session = await response.json();
      if (session.connected) {
        if (typeof session.csrf !== 'string') throw new Error('Missing language preference token.');
        const body = new URLSearchParams({ csrf: session.csrf, language });
        const saved = await fetch(url, { method: 'POST', credentials: 'same-origin', body });
        if (!saved.ok || (await saved.json()).saved !== true) throw new Error('Unable to save the email language.');
      }
      syncFailed = false;
    }).catch((error) => {
      console.error('Unable to synchronise the email language.', error);
      syncFailed = true;
    }).then(() => updateStatus(selector.value, storageFailed));
  }

  let storedLanguage = 'fr';
  let storageFailed = false;
  let hasSavedLanguage = false;
  try {
    const saved = localStorage.getItem('ducdev-public-language');
    if (['fr', 'en', 'es'].includes(saved)) {
      storedLanguage = saved;
      hasSavedLanguage = true;
    }
  } catch (error) {
    console.error('Unable to read the public language preference.', error);
    storageFailed = true;
  }
  if (clientPage) {
    const url = new URL(window.location.href);
    const incoming = url.searchParams.get('site_lang');
    if (['fr', 'en', 'es'].includes(incoming)) {
      storedLanguage = incoming;
      hasSavedLanguage = true;
      try {
        localStorage.setItem('ducdev-public-language', incoming);
      } catch (error) {
        console.error('Unable to save the public language preference.', error);
        storageFailed = true;
      }
      url.searchParams.delete('site_lang');
      history.replaceState(history.state, '', url.href);
    }
  }
  applyLanguage(storedLanguage, storageFailed);
  if (clientPage && document.body.hasAttribute('data-sync-language') && hasSavedLanguage) syncEmailLanguage(storedLanguage);
  selector.disabled = false;
  selector.addEventListener('change', () => {
    storageFailed = false;
    try {
      localStorage.setItem('ducdev-public-language', selector.value);
    } catch (error) {
      console.error('Unable to save the public language preference.', error);
      storageFailed = true;
    }
    applyLanguage(selector.value, storageFailed);
    if ((clientPage && document.body.hasAttribute('data-sync-language')) || (!clientPage && window.location.hostname === 'ducdev.fr')) {
      syncEmailLanguage(selector.value);
    }
  });
  for (const root of document.querySelectorAll('.navigation, .form-feedback, [data-turnstile-status], [data-i18n-status]')) {
    new MutationObserver(() => {
      collectText(root);
      applyLanguage(selector.value, storageFailed);
    }).observe(root, { childList: true, subtree: true });
  }
})();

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
    "Parler de mon projet, sans compte": ["Discuss my project without an account", "Hablar de mi proyecto sin cuenta"],
    "Consulter les tarifs (compte requis)": ["View pricing (account required)", "Consultar precios (requiere cuenta)"],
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
    "Votre demande a bien été enregistrée. Nous vous répondrons par e-mail.": ["Your enquiry has been recorded. We will reply by email.", "Su solicitud se ha registrado correctamente. Le responderemos por correo electrónico."]
  };

  const selector = document.querySelector('#home-language');
  const status = document.querySelector('#home-language-status');
  const statusMessages = {
    fr: "La traduction de l'accueil et du contact est en cours ; certains messages et les autres pages restent en français.",
    en: 'The home and contact page translations are in progress; some messages and other pages remain in French.',
    es: 'La traducción de las páginas de inicio y contacto está en curso; algunos mensajes y las demás páginas siguen en francés.'
  };
  const storageMessages = {
    fr: ' La langue ne peut pas être mémorisée dans ce navigateur.',
    en: ' The language cannot be saved in this browser.',
    es: ' No se puede guardar el idioma en este navegador.'
  };
  const textNodes = [];
  const attributes = [];
  const capturedNodes = new WeakSet();
  function collectText(root) {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      const node = walker.currentNode;
      if (!capturedNodes.has(node) && !node.parentElement.closest('script, style, .home-language, #liste-avis, .auth-notice')) {
        const source = node.nodeValue.trim();
        if (Object.prototype.hasOwnProperty.call(translations, source)) {
          textNodes.push([node, node.nodeValue, source]);
          capturedNodes.add(node);
        }
      }
    }
  }
  collectText(document.documentElement);
  document.querySelectorAll('[aria-label], img[alt], [placeholder]').forEach((element) => {
    for (const name of ['aria-label', 'alt', 'placeholder']) {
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
    document.documentElement.lang = language;
    selector.value = language;
    status.textContent = statusMessages[language] + (storageFailed ? storageMessages[language] : '');
    status.hidden = language === 'fr' && !storageFailed;
  }

  let storedLanguage = 'fr';
  let storageFailed = false;
  try {
    const saved = localStorage.getItem('ducdev-public-language');
    if (['fr', 'en', 'es'].includes(saved)) storedLanguage = saved;
  } catch (error) {
    console.error('Unable to read the public language preference.', error);
    storageFailed = true;
  }
  applyLanguage(storedLanguage, storageFailed);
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
  });
  for (const root of document.querySelectorAll('.navigation, .form-feedback, [data-turnstile-status]')) {
    new MutationObserver(() => {
      collectText(root);
      applyLanguage(selector.value, storageFailed);
    }).observe(root, { childList: true, subtree: true });
  }
})();

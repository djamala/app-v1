export default {
  common: {
    name: 'Nom',
    email: 'Adresse e-mail',
    password: 'Mot de passe',
    confirmPassword: 'Confirmer le mot de passe',
    currentPassword: 'Mot de passe actuel',
    newPassword: 'Nouveau mot de passe',
    save: 'Enregistrer',
    saved: 'Enregistré.',
    cancel: 'Annuler'
  },

  auth: {
    login: {
      pageTitle: 'Connexion',
      title: 'Se connecter',
      description: 'Connectez-vous avec vos identifiants pour continuer.',
      forgot: 'Mot de passe oublié ?',
      remember: 'Se souvenir de moi',
      submit: 'Se connecter',
      createAccount: 'Créer un compte'
    },

    register: {
      pageTitle: 'Créer un compte',
      title: 'Créer un compte',
      description: 'Renseignez les informations ci-dessous pour commencer.',
      submit: 'S’inscrire',
      alreadyRegistered: 'Vous avez déjà un compte ?',
      login: 'Se connecter'
    },

    forgotPassword: {
      pageTitle: 'Mot de passe oublié',
      title: 'Mot de passe oublié ?',
      description: 'Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation de votre mot de passe.',
      submit: 'Envoyer le lien de réinitialisation',
      remembered: 'Vous vous souvenez de votre mot de passe ?',
      login: 'Se connecter'
    },

    resetPassword: {
      pageTitle: 'Réinitialisation du mot de passe',
      title: 'Réinitialiser le mot de passe',
      description: 'Choisissez un nouveau mot de passe pour votre compte.',
      submit: 'Réinitialiser le mot de passe'
    },

    confirmPassword: {
      pageTitle: 'Confirmation du mot de passe',
      title: 'Confirmer le mot de passe',
      description: 'Cette section est sécurisée. Veuillez confirmer votre mot de passe avant de continuer.',
      submit: 'Confirmer'
    },

    verifyEmail: {
      pageTitle: 'Vérification de l’adresse e-mail',
      title: 'Vérifiez votre adresse e-mail',
      description:
        'Merci de vous être inscrit. Veuillez vérifier votre adresse e-mail avant de continuer. Si vous n’avez pas reçu l’e-mail, nous pouvons vous en envoyer un nouveau.',
      sent: 'Un nouveau lien de vérification a été envoyé.',
      resend: 'Renvoyer l’e-mail de vérification',
      logout: 'Se déconnecter'
    }
  },

  profile: {
    pageTitle: 'Mon profil',

    information: {
      menu: 'Profil',
      title: 'Informations du profil',
      unverifiedEmail: 'Votre adresse e-mail n’a pas été vérifiée.',
      resendVerification: 'Cliquez ici pour renvoyer l’e-mail de vérification.'
    },

    password: {
      menu: 'Mot de passe',
      title: 'Modifier le mot de passe'
    },

    delete: {
      menu: 'Supprimer le compte',
      title: 'Supprimer le compte',
      description: 'Une fois votre compte supprimé, toutes vos ressources et données seront définitivement effacées.',
      confirmation: 'Veuillez saisir votre mot de passe pour confirmer la suppression définitive de votre compte.',
      submit: 'Supprimer le compte'
    }
  },

  // ==============================================================
  // NAVIGATION
  // ==============================================================

  navigation: {
    // ==============================================================
    // TABLEAU DE BORD
    // ==============================================================
    dashboard: 'Tableaux de bord',
    main: 'Principal',

    // ==============================================================
    // CAISSE / VENTES
    // ==============================================================
    pos: 'Point de vente',
    pos_interface: 'Interface de caisse',
    ventes: 'Ventes',
    remboursements: 'Remboursements',

    // ==============================================================
    // GESTION (produits, stock, catégories)
    // ==============================================================
    gestion: 'Gestion commerciale',
    products: 'Produits',
    stock: 'Stock',
    stock_movements: 'Mouvements de stock',
    categories: 'Catégories',
    inventaire: 'Inventaires',
    unites: 'Unités',

    // ==============================================================
    // CLIENTS ET CRÉDITS
    // ==============================================================
    clients: 'Clients',
    client_list: 'Liste des clients',
    credits: 'Crédits',
    unpaid: 'Soldes impayés',

    // ==============================================================
    // FOURNISSEURS
    // ==============================================================
    suppliers: 'Fournisseurs',
    supplier_list: 'Liste des fournisseurs',
    purchases: 'Bons de commande',
    receptions: 'Réceptions',
    invoices: 'Factures fournisseurs',

    // ==============================================================
    // RAPPORTS
    // ==============================================================
    reports: 'Rapports',
    sales_report: 'Rapport des ventes',
    stock_report: 'Rapport des stocks',
    clients_report: 'Rapport des clients',
    financial_report: 'Rapport financier',
    suppliers_report: 'Rapport fournisseurs',

    // ==============================================================
    // UTILISATEURS
    // ==============================================================
    user_management: 'Gestion des utilisateurs',
    users: 'Utilisateurs',

    // ==============================================================
    // SÉCURITÉ
    // ==============================================================
    security: 'Sécurité et accès',
    roles: 'Rôles',
    permissions: 'Autorisations',

    // ==============================================================
    // PARAMÈTRES
    // ==============================================================
    settings: 'Paramètres',
    shop_settings: 'Paramètres de la boutique',
    payment_methods: 'Modes de paiement',
    printing: 'Impression',

    // ==============================================================
    // COMPTE
    // ==============================================================
    account: 'Compte',
    profile: 'Profil',
    logout: 'Déconnexion'
  },

  theme: {
    change: 'Changer de thème',
    system: 'Système',
    light: 'Clair',
    dark: 'Sombre'
  },

  layout: {
    toggleNavigation: 'Afficher ou masquer la navigation',

    pageTitles: {
      dashboard: 'Tableau de bord',
      profile: 'Profil'
    }
  }
}

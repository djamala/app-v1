export default {
  common: {
    name: 'Name',
    email: 'Email',
    password: 'Password',
    confirmPassword: 'Confirm password',
    currentPassword: 'Current password',
    newPassword: 'New password',
    save: 'Save',
    saved: 'Saved.',
    cancel: 'Cancel'
  },
  auth: {
    login: {
      pageTitle: 'Log in',
      title: 'Log in',
      description: 'Use your credentials to continue.',
      forgot: 'Forgot?',
      remember: 'Remember me',
      submit: 'Log in',
      createAccount: 'Create an account'
    },
    register: {
      pageTitle: 'Create account',
      title: 'Create account',
      description: 'Fill in the information below to get started.',
      submit: 'Register',
      alreadyRegistered: 'Already registered?',
      login: 'Log in'
    },
    forgotPassword: {
      pageTitle: 'Forgot password',
      title: 'Forgot password?',
      description: 'Enter your email and we will send you a password reset link.',
      submit: 'Email password reset link',
      remembered: 'Remembered your password?',
      login: 'Log in'
    },
    resetPassword: {
      pageTitle: 'Reset password',
      title: 'Reset password',
      description: 'Choose a new password for your account.',
      submit: 'Reset password'
    },
    confirmPassword: {
      pageTitle: 'Confirm password',
      title: 'Confirm password',
      description: 'This is a secure area. Please confirm your password before continuing.',
      submit: 'Confirm'
    },
    verifyEmail: {
      pageTitle: 'Email verification',
      title: 'Verify your email',
      description: 'Thanks for signing up. Please verify your email address before continuing. If you did not receive the email, we can send another one.',
      sent: 'A new verification link has been sent.',
      resend: 'Resend verification email',
      logout: 'Log out'
    }
  },
  profile: {
    pageTitle: 'Profile',
    information: {
      menu: 'Profile',
      title: 'Profile information',
      unverifiedEmail: 'Your email address is unverified.',
      resendVerification: 'Click here to resend the verification email.'
    },
    password: {
      menu: 'Password',
      title: 'Update password'
    },
    delete: {
      menu: 'Delete account',
      title: 'Delete account',
      description: 'Once your account is deleted, all of its resources and data will be permanently deleted.',
      confirmation: 'Please enter your password to confirm you would like to permanently delete your account.',
      submit: 'Delete account'
    }
  },
  // },
  navigation: {
    // ==============================================================
    // DASHBOARD
    // ==============================================================
    dashboard: 'Dashboards',
    main: 'Main',

    // ==============================================================
    // CAISSE / VENTES
    // ==============================================================
    pos: 'Point of Sale',
    pos_interface: 'Cash Register',
    ventes: 'Sales',
    remboursements: 'Refunds',

    // ==============================================================
    // GESTION (produits, stock, catégories)
    // ==============================================================
    gestion: 'Business Management',
    products: 'Products',
    stock: 'Stock',
    stock_movements: 'Stock Movements',
    categories: 'Categories',
    inventaire: 'Inventories',
    unites: 'Units',

    // ==============================================================
    // CLIENTS & CRÉDITS
    // ==============================================================
    clients: 'Customers',
    client_list: 'Customer list',
    credits: 'Credits',
    unpaid: 'Unpaid Balances',

    // ==============================================================
    // FOURNISSEURS
    // ==============================================================
    suppliers: 'Suppliers',
    supplier_list: 'Supplier List',
    purchases: 'Purchase Orders',
    receptions: 'Receptions',
    invoices: 'Supplier Invoices',

    // ==============================================================
    // RAPPORTS
    // ==============================================================
    reports: 'Reports',
    sales_report: 'Sales Report',
    stock_report: 'Stock Report',
    clients_report: 'Customers Report',
    financial_report: 'Financial Report',
    suppliers_report: 'Suppliers report',

    // ==============================================================
    // UTILISATEURS
    // ==============================================================
    user_management: 'User Management',
    users: 'Users',

    // ==============================================================
    // SÉCURITÉ
    // ==============================================================
    security: 'Security & Access',
    roles: 'Roles',
    permissions: 'Permissions',

    // ==============================================================
    // PARAMÈTRES
    // ==============================================================
    settings: 'Settings',
    shop_settings: 'Shop Settings',
    payment_methods: 'Payment Methods',
    printing: 'Printing',

    // ==============================================================
    // COMPTE
    // ==============================================================
    account: 'Account',
    profile: 'Profile',
    logout: 'Log out'
  },
  theme: {
    change: 'Change theme',
    system: 'System',
    light: 'Light',
    dark: 'Dark'
  },
  layout: {
    toggleNavigation: 'Toggle navigation',
    pageTitles: {
      dashboard: 'Dashboard',
      profile: 'Profile'
    }
  }
}

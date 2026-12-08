// export const nav = [
//   {
//     key: 'dashboard',
//     labelKey: 'navigation.dashboard',
//     icon: 'ri:dashboard-line',
//     features: [
//       {
//         key: 'dashboard.main',
//         labelKey: 'navigation.main',
//         icon: 'ri:bar-chart-box-line',
//         route: 'dashboard'
//       }
//     ]
//   },
//   {
//     key: 'account',
//     labelKey: 'navigation.account',
//     icon: 'ri:user-settings-line',
//     features: [
//       {
//         key: 'account.profile',
//         labelKey: 'navigation.profile',
//         icon: 'ri:user-3-line',
//         route: 'profile.edit'
//       }
//     ]
//   }
// ]

// export const nav = [
//   {
//     key: 'dashboard',
//     labelKey: 'navigation.dashboard',
//     icon: 'ri:dashboard-line',
//     features: [
//       {
//         key: 'dashboard.main',
//         labelKey: 'navigation.main',
//         icon: 'ri:bar-chart-box-line',
//         route: 'dashboard'
//       }
//     ]
//   },
//   {
//     key: 'account',
//     labelKey: 'navigation.account',
//     icon: 'ri:user-settings-line',
//     features: [
//       {
//         key: 'account.profile',
//         labelKey: 'navigation.profile',
//         icon: 'ri:user-3-line',
//         route: 'profile.edit'
//       }
//     ]
//   },
//   // --- NOUVELLE SECTION AJOUTÉE ICI ---
//   {
//     key: 'gestion',
//     labelKey: 'navigation.gestion',
//     icon: 'ri:app-store-line', // Icône principale de la section
//     features: [
//       {
//         key: 'gestion.users',
//         labelKey: 'navigation.users',
//         icon: 'ri:group-line',
//         route: 'users.index' // Assurez-vous que cette route existe dans web.php
//       },
//       {
//         key: 'gestion.roles',
//         labelKey: 'navigation.roles',
//         icon: 'ri:shield-user-line',
//         route: 'roles.index' // Assurez-vous que cette route existe
//       },
//       {
//         key: 'gestion.permissions',
//         labelKey: 'navigation.permissions',
//         icon: 'ri:lock-line',
//         route: 'permissions.index' // Assurez-vous que cette route existe
//       },
//       {
//         key: 'gestion.settings',
//         labelKey: 'navigation.settings',
//         icon: 'ri:settings-4-line',
//         route: 'settings.index' // Assurez-vous que cette route existe
//       }
//     ]
//   }
// ]

export const nav = [
  {
    key: 'dashboard',
    labelKey: 'navigation.dashboard',
    icon: 'ri:dashboard-line',
    features: [
      {
        key: 'dashboard.main',
        labelKey: 'navigation.main',
        icon: 'ri:bar-chart-box-line',
        route: 'dashboard'
      }
    ]
  },
  {
    key: 'account',
    labelKey: 'navigation.account',
    icon: 'ri:user-settings-line',
    features: [
      {
        key: 'account.profile',
        labelKey: 'navigation.profile',
        icon: 'ri:user-3-line',
        route: 'profile.edit'
      }
    ]
  },
  {
    key: 'gestion',
    labelKey: 'navigation.gestion',
    icon: 'ri:app-store-line',
    features: [
      {
        key: 'gestion.users',
        labelKey: 'navigation.users',
        icon: 'ri:group-line',
        route: 'users' // matche users.index, users.create, users.edit…
      },
      {
        key: 'gestion.roles',
        labelKey: 'navigation.roles',
        icon: 'ri:shield-user-line',
        route: 'roles' // matche roles.index, roles.create, roles.permissions…
      },
      {
        key: 'gestion.permissions',
        labelKey: 'navigation.permissions',
        icon: 'ri:lock-line',
        route: 'permissions' // matche permissions.index, permissions.create…
      },
      {
        key: 'gestion.settings',
        labelKey: 'navigation.settings',
        icon: 'ri:settings-4-line',
        route: 'settings' // matche settings.index, settings.edit…
      }
    ]
  }
]

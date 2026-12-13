<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
  public function index(Request $request)
  {
    $search = $request->input('search');
    $sortField = $request->input('sort', 'id');
    $sortDirection = $request->input('direction', 'desc');
    // On récupère le nombre de lignes par page (10 par défaut)
    $perPage = $request->input('per_page', 10);

    $roles = Role::query()
      ->withCount('users')
      ->when($search, function ($query, $search) {
        $query->where('name', 'like', "%{$search}%");
      })
      ->orderBy($sortField, $sortDirection)
      ->paginate($perPage) // On utilise la variable
      ->withQueryString();

    return Inertia::render('roles/Index', [
      'roles' => $roles,
      'filters' => $request->only(['search', 'sort', 'direction', 'per_page'])
    ]);
  }

  public function bulkDestroy(Request $request)
  {
    $ids = $request->input('ids');
    if ($ids && is_array($ids)) {
      Role::whereIn('id', $ids)->delete();
    }
    return redirect()->back();
  }

  public function create()
  {
    return Inertia::render('roles/Create');
  }

  public function store(Request $request)
  {
    $request->validate(['name' => 'required|unique:roles,name']);
    Role::create(['name' => $request->name]);
    return redirect()->route('roles.index');
  }

  public function edit(Role $role)
  {
    return Inertia::render('roles/Edit', ['role' => $role]);
  }

  public function update(Request $request, Role $role)
  {
    $request->validate(['name' => 'required|unique:roles,name,' . $role->id]);
    $role->update(['name' => $request->name]);
    return redirect()->route('roles.index');
  }

  public function destroy(Role $role)
  {
    $role->delete();
    return redirect()->route('roles.index');
  }

  // public function editPermissions(Role $role)
  // {
  //   // On récupère toutes les permissions triées
  //   $permissions = Permission::orderBy('name')->get(['id', 'name']);

  //   // On les regroupe par module (partie avant le point)
  //   $grouped = $permissions
  //     ->groupBy(function ($permission) {
  //       return explode('.', $permission->name)[0];
  //     })
  //     ->map(function ($items, $module) {
  //       return [
  //         'module' => $module,
  //         'permissions' => $items->map(fn($p) => [
  //           'id' => $p->id,
  //           'name' => $p->name,
  //           'action' => explode('.', $p->name)[1] ?? $p->name,
  //         ])->values(),
  //       ];
  //     })
  //     ->values();

  //   return Inertia::render('roles/EditPermissions', [
  //     'role' => $role->only(['id', 'name']),
  //     'groups' => $grouped,
  //     'assigned' => $role->permissions()->pluck('id')->toArray(),
  //   ]);
  // }

  public function editPermissions(Role $role)
  {
    // 1. Récupérer toutes les permissions
    $permissions = Permission::orderBy('name')->get(['id', 'name']);

    // 2. Grouper par module → feature → permissions
    $grouped = $permissions
      ->groupBy(function ($permission) {
        return explode('.', $permission->name)[0]; // module
      })
      ->map(function ($items, $module) {
        // Sous-grouper par feature (2e partie)
        $features = $items
          ->groupBy(function ($permission) {
            return explode('.', $permission->name)[1] ?? '_default';
          })
          ->map(function ($featureItems, $feature) use ($module) {
            return [
              'feature' => $feature,
              'feature_label' => $this->getFeatureLabel($module, $feature),
              'permissions' => $featureItems->map(function ($p) use ($module, $feature) {
                $action = explode('.', $p->name)[2] ?? 'view';
                return [
                  'id' => $p->id,
                  'name' => $p->name,
                  'action' => $action,
                  'action_label' => $this->getActionLabel($action),
                ];
              })->values(),
            ];
          })->values();

        return [
          'module' => $module,
          'module_label' => $this->getModuleLabel($module),
          'features' => $features,
        ];
      })
      ->values();

    // 3. Récupérer les permissions assignées
    $assigned = $role->permissions()->pluck('id')->toArray();

    return Inertia::render('roles/EditPermissions', [
      'role' => $role->only(['id', 'name']),
      'groups' => $grouped,
      'assigned' => $assigned,
    ]);
  }

  /**
   * Traduit un module en label lisible.
   */
  private function getModuleLabel(string $module): string
  {
    return match ($module) {
      'caisse' => 'Caisse / Ventes',
      'gestion' => 'Gestion (produits, stock, catégories)',
      'clients' => 'Clients & Crédits',
      'fournisseurs' => 'Fournisseurs',
      'rapports' => 'Rapports & Statistiques',
      'utilisateurs' => 'Utilisateurs',
      'securite' => 'Sécurité',
      'parametres' => 'Paramètres',
      default => ucfirst($module),
    };
  }

  /**
   * Traduit une feature en label lisible.
   */
  private function getFeatureLabel(string $module, string $feature): string
  {
    $labels = [
      // Caisse
      'caisse.interface' => 'Interface POS',
      'caisse.ventes' => 'Ventes',
      'caisse.remboursements' => 'Remboursements',

      // Gestion
      'gestion.produits' => 'Produits',
      'gestion.stock' => 'Stock',
      'gestion.mouvements' => 'Mouvements de stock',
      'gestion.inventaire' => 'Inventaire',
      'gestion.categories' => 'Catégories',
      'gestion.unites' => 'Unités',

      // Clients
      'clients.list' => 'Liste des clients',
      'clients.credits' => 'Crédits',
      'clients.debts' => 'Impayés / Dettes',

      // Fournisseurs
      'fournisseurs.index' => 'Liste des fournisseurs',
      'fournisseurs.commandes' => 'Commandes',

      // Rapports
      'rapports.ventes' => 'Rapport des ventes',
      'rapports.stock' => 'Rapport stock',
      'rapports.clients' => 'Rapport clients',
      'rapports.financier' => 'Rapport financier',

      // Utilisateurs
      'utilisateurs.users' => 'Utilisateurs',

      // Sécurité
      'securite.roles' => 'Rôles',
      'securite.permissions' => 'Permissions',

      // Paramètres
      'parametres.boutique' => 'Boutique',
      'parametres.paiement' => 'Moyens de paiement',
      'parametres.impression' => 'Impression',

      // Fallback
      '_default' => 'Général',
    ];

    return $labels["{$module}.{$feature}"] ?? ucfirst(str_replace('_', ' ', $feature));
  }

  /**
   * Traduit une action en label lisible.
   */
  private function getActionLabel(string $action): string
  {
    return match ($action) {
      'view' => 'Voir',
      'create' => 'Créer',
      'update' => 'Modifier',
      'delete' => 'Supprimer',
      'export' => 'Exporter',
      'import' => 'Importer',
      'print' => 'Imprimer',
      'validate' => 'Valider',
      'assign' => 'Assigner',
      'adjust' => 'Ajuster',
      'pay' => 'Payer',
      'relance' => 'Relancer',
      'receive' => 'Réceptionner',
      'reset_password' => 'Réinitialiser mot de passe',
      'toggle_status' => 'Activer/Désactiver',
      default => ucfirst(str_replace('_', ' ', $action)),
    };
  }

  // public function updatePermissions(Request $request, Role $role)
  // {
  //   $validated = $request->validate([
  //     'permissions'   => ['nullable', 'array'],
  //     'permissions.*' => ['integer', 'exists:permissions,id'],
  //   ]);

  //   $role->permissions()->sync($validated['permissions'] ?? []);

  //   // Recharge les données pour la même page
  //   $permissions = Permission::orderBy('name')->get(['id', 'name']);

  //   $grouped = $permissions
  //     ->groupBy(fn($p) => explode('.', $p->name)[0])
  //     ->map(fn($items, $module) => [
  //       'module'      => $module,
  //       'permissions' => $items->map(fn($p) => [
  //         'id'     => $p->id,
  //         'name'   => $p->name,
  //         'action' => explode('.', $p->name)[1] ?? $p->name,
  //       ])->values(),
  //     ])
  //     ->values();

  //   return Inertia::render('roles/EditPermissions', [
  //     'role'        => $role->only(['id', 'name']),
  //     'groups'      => $grouped,
  //     'assigned'    => $role->permissions()->pluck('id')->toArray(),
  //     'flash'       => ['success' => 'Permissions mises à jour avec succès.'],
  //   ]);
  // }

  public function updatePermissions(Request $request, Role $role)
  {
    $validated = $request->validate([
      'permissions' => ['array'],
      'permissions.*' => ['integer', 'exists:permissions,id'],
    ]);

    // Empêcher la modification du super-admin
    if ($role->name === 'super-admin') {
      return back()->withErrors([
        'error' => 'Le rôle super-admin ne peut pas être modifié.',
      ]);
    }

    // Synchroniser les permissions
    $role->syncPermissions($validated['permissions'] ?? []);

    // Nettoyer le cache
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    return redirect()
      ->route('roles.index')
      ->with('success', "Permissions du rôle « {$role->name} » mises à jour.");
  }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

  public function editPermissions(Role $role)
  {
    // On récupère toutes les permissions triées
    $permissions = Permission::orderBy('name')->get(['id', 'name']);

    // On les regroupe par module (partie avant le point)
    $grouped = $permissions
      ->groupBy(function ($permission) {
        return explode('.', $permission->name)[0];
      })
      ->map(function ($items, $module) {
        return [
          'module' => $module,
          'permissions' => $items->map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'action' => explode('.', $p->name)[1] ?? $p->name,
          ])->values(),
        ];
      })
      ->values();

    return Inertia::render('roles/EditPermissions', [
      'role' => $role->only(['id', 'name']),
      'groups' => $grouped,
      'assigned' => $role->permissions()->pluck('id')->toArray(),
    ]);
  }

  public function updatePermissions(Request $request, Role $role)
  {
    $validated = $request->validate([
      'permissions'   => ['nullable', 'array'],
      'permissions.*' => ['integer', 'exists:permissions,id'],
    ]);

    $role->permissions()->sync($validated['permissions'] ?? []);

    // Recharge les données pour la même page
    $permissions = Permission::orderBy('name')->get(['id', 'name']);

    $grouped = $permissions
      ->groupBy(fn($p) => explode('.', $p->name)[0])
      ->map(fn($items, $module) => [
        'module'      => $module,
        'permissions' => $items->map(fn($p) => [
          'id'     => $p->id,
          'name'   => $p->name,
          'action' => explode('.', $p->name)[1] ?? $p->name,
        ])->values(),
      ])
      ->values();

    return Inertia::render('roles/EditPermissions', [
      'role'        => $role->only(['id', 'name']),
      'groups'      => $grouped,
      'assigned'    => $role->permissions()->pluck('id')->toArray(),
      'flash'       => ['success' => 'Permissions mises à jour avec succès.'],
    ]);
  }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $search = $request->input('search');
    $sortField = $request->input('sort', 'id');
    $sortDirection = $request->input('direction', 'desc');
    // On récupère le nombre de lignes par page (10 par défaut)
    $perPage = $request->input('per_page', 10);

    $permissions = Permission::query()
      ->withCount('roles')
      ->when($search, function ($query, $search) {
        $query->where('name', 'like', "%{$search}%");
      })
      ->orderBy($sortField, $sortDirection)
      ->paginate($perPage) // On utilise la variable
      ->withQueryString();

    return Inertia::render('permissions/Index', [
      'permissions' => $permissions,
      'filters' => $request->only(['search', 'sort', 'direction', 'per_page'])
    ]);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    return Inertia::render('permissions/Create');
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    $request->validate(['name' => 'required|unique:permissions,name']);
    Permission::create(['name' => $request->name]);
    return redirect()->route('permissions.index');
  }

  /**
   * Display the specified resource.
   */
  public function show(Permission $permission)
  {
    return Inertia::render('permissions/Show', ['permission' => $permission]);
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Permission $permission)
  {
    return Inertia::render('permissions/Edit', ['permission' => $permission]);
  }


  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Permission $permission)
  {
    $request->validate(['name' => 'required|unique:permissions,name,' . $permission->id]);
    $permission->update(['name' => $request->name]);
    return redirect()->route('permissions.index');
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Permission $permission)
  {
    $permission->delete();
    return redirect()->route('permissions.index');
  }

}

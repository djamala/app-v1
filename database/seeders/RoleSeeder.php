<?php
// database/seeders/RoleSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // ============ SUPER ADMIN (toutes les permissions) ============
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        // ============ ADMIN ============
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(
            Permission::where('name', 'not like', 'securite.%')
                ->where('name', 'not like', 'utilisateurs.%')
                ->get()
        );

        // ============ CAISSIER ============
        $caissier = Role::firstOrCreate(['name' => 'caissier', 'guard_name' => 'web']);
        $caissier->syncPermissions([
            'caisse.interface.view',
            'caisse.interface.create',
            'caisse.ventes.view',
            'caisse.ventes.create',
            'caisse.ventes.print',
            'caisse.remboursements.view',
            'caisse.remboursements.create',
            'gestion.produits.view',
            'gestion.stock.view',
            'clients.list.view',
            'clients.list.create',
            'clients.credits.view',
            'clients.credits.create',
            'clients.credits.pay',
            'parametres.paiement.view',
        ]);

        // ============ GESTIONNAIRE DE STOCK ============
        $gestionnaire = Role::firstOrCreate(['name' => 'gestionnaire-stock', 'guard_name' => 'web']);
        $gestionnaire->syncPermissions([
            'gestion.produits.view',
            'gestion.produits.create',
            'gestion.produits.update',
            'gestion.produits.delete',
            'gestion.produits.import',
            'gestion.produits.export',
            'gestion.stock.view',
            'gestion.stock.update',
            'gestion.stock.adjust',
            'gestion.stock.alert',
            'gestion.mouvements.view',
            'gestion.mouvements.create',
            'gestion.mouvements.export',
            'gestion.inventaire.view',
            'gestion.inventaire.create',
            'gestion.inventaire.update',
            'gestion.inventaire.validate',
            'gestion.categories.view',
            'gestion.categories.create',
            'gestion.categories.update',
            'gestion.categories.delete',
            'gestion.unites.view',
            'gestion.unites.create',
            'gestion.unites.update',
            'gestion.unites.delete',
            'fournisseurs.index.view',
            'fournisseurs.commandes.view',
            'fournisseurs.commandes.create',
            'fournisseurs.commandes.receive',
            'rapports.stock.view',
            'rapports.stock.export',
        ]);

        // ============ COMPTABLE ============
        $comptable = Role::firstOrCreate(['name' => 'comptable', 'guard_name' => 'web']);
        $comptable->syncPermissions([
            'caisse.ventes.view',
            'caisse.ventes.export',
            'caisse.remboursements.view',
            'clients.credits.view',
            'clients.debts.view',
            'clients.debts.export',
            'fournisseurs.index.view',
            'fournisseurs.commandes.view',
            'rapports.ventes.view',
            'rapports.ventes.export',
            'rapports.stock.view',
            'rapports.stock.export',
            'rapports.clients.view',
            'rapports.clients.export',
            'rapports.financier.view',
            'rapports.financier.export',
            'rapports.fournisseurs.view',
            'rapports.fournisseurs.export',
        ]);

        // ============ LECTEUR (lecture seule) ============
        $lecteur = Role::firstOrCreate(['name' => 'lecteur', 'guard_name' => 'web']);
        $lecteur->syncPermissions(
            Permission::where('name', 'like', '%.view')->get()
        );
    }
}

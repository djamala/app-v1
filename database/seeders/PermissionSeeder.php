<?php
// database/seeders/PermissionSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Réinitialiser le cache des permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = $this->getPermissions();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }
    }

    private function getPermissions(): array
    {
        return [
            // ==============================================================
            // CAISSE / VENTES
            // ==============================================================
            // POS
            'caisse.interface.view',
            'caisse.interface.create',

            // Ventes
            'caisse.ventes.view',
            'caisse.ventes.create',
            'caisse.ventes.update',
            'caisse.ventes.delete',
            'caisse.ventes.export',
            'caisse.ventes.print',

            // Remboursements
            'caisse.remboursements.view',
            'caisse.remboursements.create',
            'caisse.remboursements.update',
            'caisse.remboursements.delete',
            'caisse.remboursements.validate',

            // ==============================================================
            // GESTION (produits, stock, catégories)
            // ==============================================================
            // Produits
            'gestion.produits.view',
            'gestion.produits.create',
            'gestion.produits.update',
            'gestion.produits.delete',
            'gestion.produits.import',
            'gestion.produits.export',

            // Stock
            'gestion.stock.view',
            'gestion.stock.update',
            'gestion.stock.adjust',
            'gestion.stock.alert',

            // Mouvements de stock
            'gestion.mouvements.view',
            'gestion.mouvements.create',
            'gestion.mouvements.delete',
            'gestion.mouvements.export',

            // Inventaire
            'gestion.inventaire.view',
            'gestion.inventaire.create',
            'gestion.inventaire.update',
            'gestion.inventaire.delete',
            'gestion.inventaire.validate',
            'gestion.inventaire.export',

            // Catégories
            'gestion.categories.view',
            'gestion.categories.create',
            'gestion.categories.update',
            'gestion.categories.delete',

            // Unités
            'gestion.unites.view',
            'gestion.unites.create',
            'gestion.unites.update',
            'gestion.unites.delete',

            // ==============================================================
            // CLIENTS & CRÉDITS
            // ==============================================================
            // Clients
            'clients.list.view',
            'clients.list.create',
            'clients.list.update',
            'clients.list.delete',
            'clients.list.export',

            // Crédits
            'clients.credits.view',
            'clients.credits.create',
            'clients.credits.update',
            'clients.credits.delete',
            'clients.credits.pay',

            // Dettes / impayés
            'clients.debts.view',
            'clients.debts.export',
            'clients.debts.relance',

            // ==============================================================
            // FOURNISSEURS
            // ==============================================================
            // Liste fournisseurs
            'fournisseurs.index.view',
            'fournisseurs.index.create',
            'fournisseurs.index.update',
            'fournisseurs.index.delete',

            // Commandes
            'fournisseurs.commandes.view',
            'fournisseurs.commandes.create',
            'fournisseurs.commandes.update',
            'fournisseurs.commandes.delete',
            'fournisseurs.commandes.validate',
            'fournisseurs.commandes.receive',

            // ==============================================================
            // RAPPORTS & STATISTIQUES
            // ==============================================================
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

            // ==============================================================
            // UTILISATEURS
            // ==============================================================
            'utilisateurs.users.view',
            'utilisateurs.users.create',
            'utilisateurs.users.update',
            'utilisateurs.users.delete',
            'utilisateurs.users.reset_password',
            'utilisateurs.users.toggle_status',

            // ==============================================================
            // SÉCURITÉ
            // ==============================================================
            // Rôles
            'securite.roles.view',
            'securite.roles.create',
            'securite.roles.update',
            'securite.roles.delete',
            'securite.roles.assign',

            // Permissions
            'securite.permissions.view',
            'securite.permissions.create',
            'securite.permissions.update',
            'securite.permissions.delete',
            'securite.permissions.assign',

            // ==============================================================
            // PARAMÈTRES
            // ==============================================================
            'parametres.boutique.view',
            'parametres.boutique.update',

            'parametres.paiement.view',
            'parametres.paiement.create',
            'parametres.paiement.update',
            'parametres.paiement.delete',

            'parametres.impression.view',
            'parametres.impression.update',
        ];
    }
}

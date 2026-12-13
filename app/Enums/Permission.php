<?php

namespace App\Enums;

enum Permission: string
{
    // CAISSE
    case CAISSE_INTERFACE_VIEW = 'caisse.interface.view';
    case CAISSE_INTERFACE_CREATE = 'caisse.interface.create';

    case CAISSE_VENTES_VIEW = 'caisse.ventes.view';
    case CAISSE_VENTES_CREATE = 'caisse.ventes.create';
    case CAISSE_VENTES_UPDATE = 'caisse.ventes.update';
    case CAISSE_VENTES_DELETE = 'caisse.ventes.delete';

    case CAISSE_REMBOURSEMENTS_VIEW = 'caisse.remboursements.view';
    case CAISSE_REMBOURSEMENTS_CREATE = 'caisse.remboursements.create';

    // GESTION
    case GESTION_PRODUITS_VIEW = 'gestion.produits.view';
    case GESTION_PRODUITS_CREATE = 'gestion.produits.create';
    case GESTION_PRODUITS_UPDATE = 'gestion.produits.update';
    case GESTION_PRODUITS_DELETE = 'gestion.produits.delete';
}

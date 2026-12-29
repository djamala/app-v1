<?php

use App\Http\Controllers\CaisseController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommandeFournisseurController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactureFournisseurController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\MailPreviewController;
use App\Http\Controllers\MouvementController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RapportClientController;
use App\Http\Controllers\RapportFinancierController;
use App\Http\Controllers\RapportFournisseurController;
use App\Http\Controllers\RapportStockController;
use App\Http\Controllers\RapportVenteController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\RecuController;
use App\Http\Controllers\RemboursementController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\UniteController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserLocaleController;
use App\Http\Controllers\VenteController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
  return Inertia::render('Welcome', [
    'canLogin' => Route::has('login'),
    'canRegister' => Route::has('register'),
    'laravelVersion' => Application::VERSION,
    'phpVersion' => PHP_VERSION,
  ]);
});

Route::get('/_mail-preview/{type}', MailPreviewController::class)
  ->whereIn('type', ['verification', 'reset-password'])
  ->name('mail.preview');
// Esta é uma rota de exemplo para exibir páginas de erro personalizadas durante o desenvolvimento. Ela só será registrada se o ambiente for de teste (por exemplo, quando o domínio termina com ".test").
if (str_ends_with((string) parse_url(env('APP_URL'), PHP_URL_HOST), '.test')) {
  Route::get('/_errors/{status}', function (int $status) {
    return Inertia::render('Error', ['status' => $status])
      ->toResponse(request())
      ->setStatusCode($status);
  })->whereIn('status', [403, 404, 500, 503])->name('errors.preview');
}

// Route::get('/dashboard', function () {
//   return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::post('/notify/{type}', function (string $type) {
  return back()->toast('Notificação do servidor =)', $type);
})
  ->middleware(['auth', 'verified'])
  ->whereIn('type', ['success', 'warning', 'error', 'info'])
  ->name('notifications.preview');

Route::middleware('auth')->group(function () {
  Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
  Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
  Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

  Route::resource('users', UserController::class);
  Route::resource('roles', RoleController::class);
  Route::resource('permissions', \App\Http\Controllers\PermissionController::class);
  Route::get('settings', [SettingController::class, 'index'])->name('settings.index');

  Route::get('roles/{role}/permissions', [RoleController::class, 'editPermissions'])->name('roles.permissions.edit');
  Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');

  Route::get('/pos', [CaisseController::class, 'index'])->name('pos');

  Route::post('/pos/ventes', [VenteController::class, 'store'])->name('pos.ventes.store');
  Route::post('/pos/sync', [SyncController::class, 'synchroniser'])->name('pos.sync');
  Route::get('/ventes', [VenteController::class, 'index'])->name('ventes.index');
  Route::get('/ventes/{vente}', [VenteController::class, 'show'])->name('ventes.show');
  Route::post('/caisse/ventes/{vente}/annuler', [VenteController::class, 'annuler'])->name('caisse.ventes.annuler');
  Route::post('/ventes/{vente}/rembourser', [VenteController::class, 'rembourser'])->name('caisse.ventes.rembourser');

  Route::get('/ventes/{vente}/recu', [RecuController::class, 'afficher'])->name('ventes.recu');
  Route::get('/ventes/{vente}/recu/telecharger', [RecuController::class, 'telecharger'])->name('ventes.recu.telecharger');
  Route::get('/ventes/{vente}/recu/html', [RecuController::class, 'html'])->name('ventes.recu.html');


  Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
  Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
  Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
  Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
  Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');


  Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
  // Impayés (vue par vente)
  Route::get('/credits/impayes', [CreditController::class, 'unpaid'])->name('credits.unpaid');
  Route::get('/credits/{client}', [CreditController::class, 'show'])->name('credits.show');
  Route::post('/credits/{client}/rembourser', [CreditController::class, 'rembourser'])->name('credits.rembourser');


  // ================================================================
  // FOURNISSEURS
  // ================================================================
  Route::get('/fournisseurs', [FournisseurController::class, 'index'])->name('fournisseurs.index');
  Route::get('/fournisseurs/create', [FournisseurController::class, 'create'])->name('fournisseurs.create');
  Route::post('/fournisseurs', [FournisseurController::class, 'store'])->name('fournisseurs.store');
  Route::get('/fournisseurs/{fournisseur}', [FournisseurController::class, 'show'])->name('fournisseurs.show');
  Route::get('/fournisseurs/{fournisseur}/edit', [FournisseurController::class, 'edit'])->name('fournisseurs.edit');
  Route::put('/fournisseurs/{fournisseur}', [FournisseurController::class, 'update'])->name('fournisseurs.update');
  Route::delete('/fournisseurs/{fournisseur}', [FournisseurController::class, 'destroy'])->name('fournisseurs.destroy');
  Route::post('/fournisseurs/{fournisseur}/paiement', [FournisseurController::class, 'paiement'])->name('fournisseurs.paiement');

  // ================================================================
  // COMMANDES FOURNISSEURS
  // ================================================================
  Route::get('/commandes', [CommandeFournisseurController::class, 'index'])->name('commandes.index');
  Route::get('/commandes/create', [CommandeFournisseurController::class, 'create'])->name('commandes.create');
  Route::post('/commandes', [CommandeFournisseurController::class, 'store'])->name('commandes.store');
  Route::get('/commandes/{commande}', [CommandeFournisseurController::class, 'show'])->name('commandes.show');
  Route::post('/commandes/{commande}/valider', [CommandeFournisseurController::class, 'valider'])->name('commandes.valider');
  Route::post('/commandes/{commande}/receptionner', [CommandeFournisseurController::class, 'receptionner'])->name('commandes.receptionner');
  Route::post('/commandes/{commande}/annuler', [CommandeFournisseurController::class, 'annuler'])->name('commandes.annuler');
  Route::get('commandes/{commande}/reception', [CommandeFournisseurController::class, 'reception'])->name('commandes.reception');
  Route::post('/commandes/{commande}/cloturer', [CommandeFournisseurController::class, 'cloturer'])->name('commandes.cloturer');

  // ================================================================
  // INVENTAIRES
  // ================================================================
  Route::get('/inventaires', [InventaireController::class, 'index'])->name('inventaires.index');
  Route::get('/inventaires/create', [InventaireController::class, 'create'])->name('inventaires.create');
  Route::post('/inventaires', [InventaireController::class, 'store'])->name('inventaires.store');
  Route::get('/inventaires/{inventaire}', [InventaireController::class, 'show'])->name('inventaires.show');
  Route::post('/inventaires/{inventaire}/demarrer', [InventaireController::class, 'demarrer'])->name('inventaires.demarrer');
  Route::post('/inventaires/{inventaire}/lignes/{ligneId}/saisir', [InventaireController::class, 'saisirLigne'])->name('inventaires.saisir');
  Route::post('/inventaires/{inventaire}/valider', [InventaireController::class, 'valider'])->name('inventaires.valider');
  Route::post('/inventaires/{inventaire}/annuler', [InventaireController::class, 'annuler'])->name('inventaires.annuler');
  Route::post('/inventaires/{inventaire}/lignes/saisir-lot', [InventaireController::class, 'saisirLignes'])->name('inventaires.lignes.saisir-lot');

  // ================================================================
  // CATÉGORIES
  // ================================================================
  Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
  Route::get('/categories/create', [CategorieController::class, 'create'])->name('categories.create');
  Route::post('/categories', [CategorieController::class, 'store'])->name('categories.store');
  Route::get('/categories/{categorie}', [CategorieController::class, 'show'])->name('categories.show');
  Route::get('/categories/{categorie}/edit', [CategorieController::class, 'edit'])->name('categories.edit');
  Route::put('/categories/{categorie}', [CategorieController::class, 'update'])->name('categories.update');
  Route::delete('/categories/{categorie}', [CategorieController::class, 'destroy'])->name('categories.destroy');


  // ================================================================
  // UNITÉS
  // ================================================================
  Route::get('/unites', [UniteController::class, 'index'])->name('unites.index');
  Route::get('/unites/create', [UniteController::class, 'create'])->name('unites.create');
  Route::post('/unites', [UniteController::class, 'store'])->name('unites.store');
  Route::get('/unites/{unite}', [UniteController::class, 'show'])->name('unites.show');
  Route::get('/unites/{unite}/edit', [UniteController::class, 'edit'])->name('unites.edit');
  Route::put('/unites/{unite}', [UniteController::class, 'update'])->name('unites.update');
  Route::delete('/unites/{unite}', [UniteController::class, 'destroy'])->name('unites.destroy');


  // ===============================================================
  // MOUVEMENTS DE STOCK
  // ===============================================================
  Route::get('/mouvements', [MouvementController::class, 'index'])->name('mouvements.index');

  // ===============================================================
  // STOCK DE PRODUITS
  // ===============================================================
  Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
  Route::get('/stocks/{produit}', [StockController::class, 'show'])->name('stocks.show');
  Route::post('/stocks/{produit}/ajuster', [StockController::class, 'ajuster'])->name('stocks.ajuster');

  // ================================================================
  // PRODUITS
  // ================================================================

  Route::get('/produits', [ProduitController::class, 'index'])->name('produits.index');
  Route::get('/produits/create', [ProduitController::class, 'create'])->name('produits.create');
  Route::post('/produits', [ProduitController::class, 'store'])->name('produits.store');
  Route::get('/produits/{produit}', [ProduitController::class, 'show'])->name('produits.show');
  Route::get('/produits/{produit}/edit', [ProduitController::class, 'edit'])->name('produits.edit');
  Route::put('/produits/{produit}', [ProduitController::class, 'update'])->name('produits.update');
  Route::delete('/produits/{produit}', [ProduitController::class, 'destroy'])->name('produits.destroy');

  // ================================================================
  // PARAMÈTRES — BOUTIQUE
  // ================================================================
  Route::get('/settings/boutique', [SettingsController::class, 'boutique'])->name('settings.boutique');
  Route::post('/settings/boutique', [SettingsController::class, 'updateBoutique'])->name('settings.boutique.update');
  Route::delete('/settings/boutique/logo', [SettingsController::class, 'destroyLogo'])->name('settings.boutique.logo.destroy');

  // ================================================================
  // PARAMÈTRES — MOYENS DE PAIEMENT
  // ================================================================
  Route::get('/settings/paiement', [SettingsController::class, 'paiement'])->name('settings.paiement');
  Route::post('/settings/paiement', [SettingsController::class, 'storePaiement'])->name('settings.paiement.store');
  Route::put('/settings/paiement/{moyen}', [SettingsController::class, 'updatePaiement'])->name('settings.paiement.update');
  Route::delete('/settings/paiement/{moyen}', [SettingsController::class, 'destroyPaiement'])->name('settings.paiement.destroy');

  // ================================================================
  // PARAMÈTRES — IMPRESSION
  // ================================================================
  Route::get('/settings/impression', [SettingsController::class, 'impression'])->name('settings.impression');
  Route::put('/settings/impression/{parametre}', [SettingsController::class, 'updateImpression'])->name('settings.impression.update');


  Route::get('/rapports/ventes',    [RapportVenteController::class, 'index'])->name('rapports.ventes');
  Route::get('/rapports/stock',     [RapportStockController::class, 'index'])->name('rapports.stock');
  Route::get('/rapports/clients',   [RapportClientController::class, 'index'])->name('rapports.clients');
  Route::get('/rapports/financier', [RapportFinancierController::class, 'index'])->name('rapports.financier');
  Route::get('/rapports/fournisseurs', [RapportFournisseurController::class, 'index'])->name('rapports.fournisseurs');

  Route::get('/rapports/ventes/export',    [RapportVenteController::class, 'export'])->name('rapports.ventes.export');
  Route::get('/rapports/stock/export',     [RapportStockController::class, 'export'])->name('rapports.stock.export');
  Route::get('/rapports/clients/export',   [RapportClientController::class, 'export'])->name('rapports.clients.export');
  Route::get('/rapports/financier/export', [RapportFinancierController::class, 'export'])->name('rapports.financier.export');

  // ================================================================
  // CHANGER DE LANGUE
  // ================================================================
  Route::put('/user/locale', [UserLocaleController::class, 'update'])->name('user.locale.update');

  // ================================================================
  // PAIEMENTS CLIENT
  // ================================================================
  Route::get('/remboursements', [RemboursementController::class, 'index'])->name('remboursements.index');

  // ================================================================
  // RÉCEPTION COMMANDES
  // ================================================================
  Route::get('/receptions', [ReceptionController::class, 'index'])->name('receptions.index');
  Route::get('/receptions/{reception}', [ReceptionController::class, 'show'])->name('receptions.show');

  // ================================================================
  // FACTURES  COMMANDES
  // ================================================================
  Route::resource('factures-fournisseurs', FactureFournisseurController::class)->parameters(['factures-fournisseurs' => 'facture'])->only(['index', 'create', 'store', 'show']);
  Route::post('factures-fournisseurs/{facture}/paiements',[FactureFournisseurController::class, 'storePaiement'])->name('factures-fournisseurs.paiements.store');
  Route::post('factures-fournisseurs/{facture}/annuler', [FactureFournisseurController::class, 'annuler'])->name('factures-fournisseurs.annuler');

});

require __DIR__ . '/auth.php';

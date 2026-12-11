<?php

namespace App\Http\Controllers;

use App\Models\Logo;
use App\Models\MoyenPaiement;
use App\Models\ParametreImpression;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SettingsController extends Controller
{
  /* ============================================================
       BOUTIQUE
       ============================================================ */

  public function boutique()
  {
    return Inertia::render('settings/Boutique', [
      'settings' => Setting::group('boutique'),
      'logo'     => Logo::urlDe('logo_principal'),
    ]);
  }

  public function updateBoutique(Request $request)
  {
    $validated = $request->validate([
      'nom'       => 'required|string|max:255',
      'adresse'   => 'nullable|string|max:255',
      'telephone' => 'nullable|string|max:50',
      'email'     => 'nullable|email|max:255',
      'devise'    => 'required|string|max:10',
      'if'        => 'nullable|string|max:50',
      'ninea'     => 'nullable|string|max:50',
      'site_web'  => 'nullable|url|max:255',
      'logo'      => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
    ]);

    // Enregistrer les paramètres texte
    $champs = ['nom', 'adresse', 'telephone', 'email', 'devise', 'if', 'ninea', 'site_web'];
    foreach ($champs as $champ) {
      if (array_key_exists($champ, $validated)) {
        Setting::set("boutique.{$champ}", $validated[$champ], 'string', 'boutique');
      }
    }

    // Upload du logo
    if ($request->hasFile('logo')) {
      $this->enregistrerLogo($request->file('logo'));
    }

    return redirect()
      ->route('settings.boutique')
      ->with('success', 'Paramètres de la boutique mis à jour.');
  }

  /* ============================================================
       MOYENS DE PAIEMENT
       ============================================================ */

  public function paiement(Request $request)
  {

    $allowedSorts = ['id', 'nom',  'created_at'];

    $request->validate([
      'per_page'  => 'nullable|integer|in:10,25,50,100',
      'sort'      => ['nullable', Rule::in($allowedSorts)],
      'direction' => 'nullable|in:asc,desc',
      'search'    => 'nullable|string|max:255',
    ]);

    $query = MoyenPaiement::query();

    // -----------------------------------------------------------
    // Recherche (nom + téléphone via le scope du modèle)
    // -----------------------------------------------------------
    if ($request->filled('search')) {
      $query->recherche($request->input('search'));
    }

    // -----------------------------------------------------------
    // Tri
    // -----------------------------------------------------------
    $sort      = in_array($request->sort, $allowedSorts, true) ? $request->sort : 'created_at';
    $direction = $request->direction === 'asc' ? 'asc' : 'desc';

    // -----------------------------------------------------------
    // Pagination (page 1 si filtres appliqués)
    // -----------------------------------------------------------
    $page = $request->hasAny(['search'])
      ? 1
      : $request->integer('page', 1);

    $moyens = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25), ['*'], 'page', $page)
      ->withQueryString()
      ->through(fn(MoyenPaiement $m) => [
        'id'                    => $m->id,
        'nom'                   => $m->nom,
        'code'                  => $m->code,
        'icone'                 => $m->icone,
        'actif'                 => (bool) $m->actif,
        'necessite_reference'   => (bool) $m->necessite_reference,
        'ordre'                 => (int) $m->ordre,
        'note'                  => $m->note,
        'created_at'   => $m->created_at?->toIso8601String(),
      ]);

    return Inertia::render('settings/Paiement', [
      'moyens' => $moyens,
      'filters' => [
        'search'      => $request->search,
        'sort'        => $sort,
        'direction'   => $direction,
        'per_page'    => $request->integer('per_page', 25),
      ],
    ]);
  }

  public function storePaiement(Request $request)
  {
    $validated = $request->validate([
      'nom'                  => 'required|string|max:100',
      'code'                 => 'required|string|max:50|unique:moyens_paiement,code|alpha_dash',
      'icone'                => 'nullable|string|max:100',
      'necessite_reference'  => 'boolean',
      'ordre'                => 'nullable|integer|min:0',
      'note'                 => 'nullable|string|max:500',
    ]);

    MoyenPaiement::create([
      'uuid'                 => (string) Str::uuid(),
      'nom'                  => $validated['nom'],
      'code'                 => $validated['code'],
      'icone'                => $validated['icone'] ?? null,
      'actif'                => true,
      'necessite_reference'  => $validated['necessite_reference'] ?? false,
      'ordre'                => $validated['ordre'] ?? 0,
      'note'                 => $validated['note'] ?? null,
    ]);

    return redirect()
      ->route('settings.paiement')
      ->with('success', 'Moyen de paiement créé.');
  }

  public function updatePaiement(Request $request, MoyenPaiement $moyen)
  {
    $validated = $request->validate([
      'nom'                  => 'required|string|max:100',
      'code'                 => 'required|string|max:50|alpha_dash|unique:moyens_paiement,code,' . $moyen->id,
      'icone'                => 'nullable|string|max:100',
      'actif'                => 'boolean',
      'necessite_reference'  => 'boolean',
      'ordre'                => 'nullable|integer|min:0',
      'note'                 => 'nullable|string|max:500',
    ]);

    $moyen->update($validated);

    return redirect()
      ->route('settings.paiement')
      ->with('success', 'Moyen de paiement mis à jour.');
  }

  public function destroyPaiement(MoyenPaiement $moyen)
  {
    // Vérifier qu'aucun paiement n'utilise ce moyen
    $utilise = \App\Models\PaiementFournisseur::where('mode_paiement', $moyen->code)->exists();
    if ($utilise) {
      return back()->withErrors([
        'moyen' => 'Ce moyen de paiement est utilisé par des paiements existants.',
      ]);
    }

    $moyen->delete();

    return redirect()
      ->route('settings.paiement')
      ->with('success', 'Moyen de paiement supprimé.');
  }

  /* ============================================================
       IMPRESSION
       ============================================================ */

  public function impression()
  {
    // S'assurer que les 3 documents par défaut existent
    foreach (['recu_vente', 'recu_remboursement', 'bon_commande'] as $doc) {
      ParametreImpression::pour($doc);
    }

    return Inertia::render('settings/Impression', [
      'parametres' => ParametreImpression::orderBy('nom_document')->get()->map(fn($p) => [
        'id'                    => $p->id,
        'nom_document'          => $p->nom_document,
        'largeur_papier'        => $p->largeur_papier,
        'marge_gauche'          => (int) $p->marge_gauche,
        'marge_droite'          => (int) $p->marge_droite,
        'marge_haut'            => (int) $p->marge_haut,
        'marge_bas'             => (int) $p->marge_bas,
        'afficher_logo'         => (bool) $p->afficher_logo,
        'afficher_nom_boutique' => (bool) $p->afficher_nom_boutique,
        'afficher_adresse'      => (bool) $p->afficher_adresse,
        'afficher_telephone'    => (bool) $p->afficher_telephone,
        'afficher_numero_recu'  => (bool) $p->afficher_numero_recu,
        'afficher_vendeur'      => (bool) $p->afficher_vendeur,
        'afficher_client'       => (bool) $p->afficher_client,
        'afficher_qr_code'      => (bool) $p->afficher_qr_code,
        'pied_de_page'          => $p->pied_de_page,
      ]),
    ]);
  }

  public function updateImpression(Request $request, ParametreImpression $parametre)
  {
    $validated = $request->validate([
      'largeur_papier'        => 'required|in:58mm,80mm,a4',
      'marge_gauche'          => 'nullable|integer|min:0|max:50',
      'marge_droite'          => 'nullable|integer|min:0|max:50',
      'marge_haut'            => 'nullable|integer|min:0|max:50',
      'marge_bas'             => 'nullable|integer|min:0|max:50',
      'afficher_logo'         => 'boolean',
      'afficher_nom_boutique' => 'boolean',
      'afficher_adresse'      => 'boolean',
      'afficher_telephone'    => 'boolean',
      'afficher_numero_recu'  => 'boolean',
      'afficher_vendeur'      => 'boolean',
      'afficher_client'       => 'boolean',
      'afficher_qr_code'      => 'boolean',
      'pied_de_page'          => 'nullable|string|max:500',
    ]);

    $parametre->update($validated);

    return redirect()
      ->route('settings.impression')
      ->with('success', "Paramètres d'impression mis à jour.");
  }

  /* ============================================================
       LOGO — helper privé
       ============================================================ */

  private function enregistrerLogo($file): void
  {
    // Supprimer l'ancien logo
    $ancien = Logo::parNom('logo_principal');
    if ($ancien) {
      $ancien->supprimer();
    }

    // Enregistrer le nouveau
    $chemin = $file->store('logos', 'public');

    Logo::create([
      'nom'       => 'logo_principal',
      'chemin'    => $chemin,
      'mime_type' => $file->getMimeType(),
      'taille'    => $file->getSize(),
    ]);
  }

  /* ============================================================
       SUPPRESSION LOGO
       ============================================================ */

  public function destroyLogo()
  {
    $logo = Logo::parNom('logo_principal');
    if ($logo) {
      $logo->supprimer();
    }

    return redirect()
      ->route('settings.boutique')
      ->with('success', 'Logo supprimé.');
  }
}

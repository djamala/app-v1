<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $vente->numero_recu }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans Mono', 'Courier New', monospace;
            font-size: 10px;
            color: #000;
            width: {{ $largeurPx }}px;
            padding: {{ $parametres->marge_haut }}px {{ $parametres->marge_droite }}px {{ $parametres->marge_bas }}px {{ $parametres->marge_gauche }}px;
            line-height: 1.3;
        }

        .center { text-align: center; }
        .right  { text-align: right; }
        .bold   { font-weight: bold; }
        .small  { font-size: 9px; }
        .muted  { color: #555; }

        hr {
            border: none;
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        /* ===== En-tête ===== */
        .logo {
            text-align: center;
            margin-bottom: 6px;
        }
        .logo img {
            max-width: 80px;
            max-height: 80px;
            object-fit: contain;
        }
        .boutique-nom {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .boutique-info {
            text-align: center;
            font-size: 9px;
            color: #333;
            margin-bottom: 2px;
        }

        /* ===== Infos reçu ===== */
        .recu-info {
            margin: 8px 0;
        }
        .recu-info table {
            width: 100%;
            font-size: 9px;
        }
        .recu-info td {
            padding: 1px 0;
        }
        .recu-info .label { width: 40%; }
        .recu-info .value { text-align: right; font-weight: bold; }

        /* ===== Table articles ===== */
        .articles {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
            font-size: 9px;
        }
        .articles thead th {
            border-bottom: 1px solid #000;
            padding: 3px 2px;
            text-align: left;
            font-size: 9px;
        }
        .articles tbody td {
            padding: 3px 2px;
            vertical-align: top;
        }
        .articles .qte { width: 12%; }
        .articles .prix { width: 25%; text-align: right; }
        .articles .total { width: 25%; text-align: right; }
        .articles .nom { width: 38%; }

        /* ===== Totaux ===== */
        .totaux {
            margin: 6px 0;
        }
        .totaux table {
            width: 100%;
            font-size: 10px;
        }
        .totaux td {
            padding: 2px 0;
        }
        .totaux .label { width: 60%; }
        .totaux .value { text-align: right; }
        .totaux .grand-total {
            font-size: 12px;
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 4px;
        }
        .totaux .reste {
            color: #c00;
            font-weight: bold;
        }
        .totaux .soldee {
            color: #060;
            font-weight: bold;
        }

        /* ===== Pied de page ===== */
        .pied {
            text-align: center;
            font-size: 9px;
            margin-top: 8px;
            color: #333;
        }
        .pied .merci {
            font-weight: bold;
            margin-bottom: 4px;
        }
        .pied .qr {
            margin-top: 6px;
        }
        .pied .qr img {
            max-width: 80px;
        }

        /* ===== Statut annulée ===== */
        .annulee-badge {
            text-align: center;
            color: #c00;
            font-weight: bold;
            font-size: 12px;
            border: 2px solid #c00;
            padding: 4px;
            margin: 6px 0;
            transform: rotate(-3deg);
        }

        @media print {
            body { width: auto; }
            @page { margin: 0; }
        }
    </style>
</head>
<body>

    {{-- ============================================================
         EN-TÊTE — LOGO + INFOS BOUTIQUE
         ============================================================ --}}
    @if($parametres->afficher_logo && $logo)
        <div class="logo">
            <img src="{{ $logo }}" alt="Logo">
        </div>
    @endif

    @if($parametres->afficher_nom_boutique && !empty($boutique['nom']))
        <div class="boutique-nom">{{ $boutique['nom'] }}</div>
    @endif

    @if($parametres->afficher_adresse && !empty($boutique['adresse']))
        <div class="boutique-info">{{ $boutique['adresse'] }}</div>
    @endif

    @if($parametres->afficher_telephone && !empty($boutique['telephone']))
        <div class="boutique-info">Tél : {{ $boutique['telephone'] }}</div>
    @endif

    @if(!empty($boutique['email']))
        <div class="boutique-info">{{ $boutique['email'] }}</div>
    @endif

    @if(!empty($boutique['if']) || !empty($boutique['ninea']))
        <div class="boutique-info small">
            @if(!empty($boutique['if'])) IF : {{ $boutique['if'] }} @endif
            @if(!empty($boutique['ninea'])) · NINEA : {{ $boutique['ninea'] }} @endif
        </div>
    @endif

    <hr>

    {{-- ============================================================
         BADGE ANNULÉE
         ============================================================ --}}
    @if($vente->annulee_at)
        <div class="annulee-badge">★ VENTE ANNULÉE ★</div>
    @endif

    {{-- ============================================================
         INFOS DU REÇU
         ============================================================ --}}
    <div class="recu-info">
        <table>
            @if($parametres->afficher_numero_recu)
                <tr>
                    <td class="label">N° Reçu :</td>
                    <td class="value">{{ $vente->numero_recu }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Date :</td>
                <td class="value">{{ $vente->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            @if($parametres->afficher_client && $vente->client)
                <tr>
                    <td class="label">Client :</td>
                    <td class="value">{{ $vente->client->nom }}</td>
                </tr>
            @endif
            @if($parametres->afficher_vendeur && $vente->user)
                <tr>
                    <td class="label">Vendeur :</td>
                    <td class="value">{{ $vente->user->name }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Type :</td>
                <td class="value">{{ $vente->type_vente === 'gros' ? 'Gros' : 'Détail' }}</td>
            </tr>
        </table>
    </div>

    <hr>

    {{-- ============================================================
         ARTICLES
         ============================================================ --}}
    <table class="articles">
        <thead>
            <tr>
                <th class="qte">Qté</th>
                <th class="nom">Article</th>
                <th class="prix">P.U.</th>
                <th class="total">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($vente->lignes as $ligne)
                <tr>
                    <td class="qte">{{ $ligne->quantite }}</td>
                    <td class="nom">
                        {{ $ligne->produit->nom }}
                        @if($ligne->type_prix === 'gros')
                            <span class="small">(gros)</span>
                        @endif
                    </td>
                    <td class="prix">{{ number_format($ligne->prix_unitaire, 0, ',', ' ') }} F</td>
                    <td class="total">{{ number_format($ligne->sous_total, 0, ',', ' ') }} F</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr>

    {{-- ============================================================
         TOTAUX
         ============================================================ --}}
    <div class="totaux">
        <table>
            <tr>
                <td class="label">Sous-total :</td>
                <td class="value">{{ number_format($vente->total, 0, ',', ' ') }} F</td>
            </tr>
            <tr>
                <td class="label">Montant payé :</td>
                <td class="value">{{ number_format($vente->montant_paye, 0, ',', ' ') }} F</td>
            </tr>
            @if($vente->reste_a_payer > 0)
                <tr>
                    <td class="label reste">Reste à payer :</td>
                    <td class="value reste">{{ number_format($vente->reste_a_payer, 0, ',', ' ') }} F</td>
                </tr>
            @else
                <tr>
                    <td class="label soldee">✓ Soldée</td>
                    <td class="value soldee">—</td>
                </tr>
            @endif
            <tr>
                <td class="label grand-total">TOTAL :</td>
                <td class="value grand-total">{{ number_format($vente->total, 0, ',', ' ') }} F</td>
            </tr>
        </table>
    </div>

    <hr>

    {{-- ============================================================
         PIED DE PAGE
         ============================================================ --}}
    <div class="pied">
        @if(!empty($parametres->pied_de_page))
            <div class="merci">{{ $parametres->pied_de_page }}</div>
        @endif

        @if($parametres->afficher_qr_code)
            <div class="qr">
                {{-- QR code généré côté serveur (nécessite simplesoftwareio/simple-qrcode) --}}
                <img src="data:image/svg+xml;base64,{{ base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate($vente->numero_recu)) }}" alt="QR">
            </div>
        @endif

        <div class="small muted" style="margin-top: 6px;">
            Édité le {{ now()->format('d/m/Y à H:i') }}
        </div>
    </div>

</body>
</html>
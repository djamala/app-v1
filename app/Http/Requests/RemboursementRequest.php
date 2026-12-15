<?php

namespace App\Http\Requests;

use App\Models\Vente;
use Illuminate\Foundation\Http\FormRequest;

class RemboursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'montant'           => ['required', 'numeric', 'min:1'],
            'moyen_paiement_id' => ['required', 'integer', 'exists:moyens_paiement,id'],
            'note'              => ['nullable', 'string', 'max:200'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Vente|null $vente */
            $vente = $this->route('vente');

            if (! $vente instanceof Vente) {
                return;
            }

            if ($vente->annulee_at) {
                $validator->errors()->add('montant', 'Impossible de rembourser une vente annulée.');
            }

            if ((float) $vente->reste_a_payer <= 0) {
                $validator->errors()->add('montant', 'Cette vente est déjà soldée.');
            }

            if (! $vente->client_id) {
                $validator->errors()->add('montant', 'Aucun client associé à cette vente.');
            }

            if ((float) $this->input('montant') > (float) $vente->reste_a_payer) {
                $validator->errors()->add(
                    'montant',
                    "Le montant dépasse le reste à payer ({$vente->reste_a_payer} FCFA)."
                );
            }
        });
    }
}
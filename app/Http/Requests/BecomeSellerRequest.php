<?php

namespace App\Http\Requests;

/**
 * Wizard "Jadi Freelancer": aturan sama dengan ubah profil, tapi keahlian
 * selalu divalidasi karena pengguna baru akan menjadi freelancer.
 */
class BecomeSellerRequest extends UpdateProfileRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['skills'] = ['nullable', 'array', 'max:8'];
        $rules['skills.*'] = ['string', 'max:30'];
        // Pendaftar baru wajib mengisi tujuan pencairan dana
        $rules += $this->payoutRules();

        return $rules;
    }
}

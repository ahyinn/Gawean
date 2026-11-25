<?php

namespace App\Http\Controllers;

use App\Http\Requests\BecomeSellerRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OnboardingController extends Controller
{
    /** Layar "Apa tujuanmu di Gawean?" (boleh pilih client, freelancer, atau keduanya). */
    public function role(Request $request)
    {
        return view('onboarding.role', ['user' => $request->user()]);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['in:client,freelancer'],
        ], [
            'roles.required' => 'Pilih minimal satu peran.',
            'roles.min' => 'Pilih minimal satu peran.',
        ]);

        $user = $request->user();
        // Peran yang sudah dimiliki tidak pernah dicopot lewat layar ini (hanya menambah),
        // supaya freelancer tidak kehilangan profil dan jasanya secara tidak sengaja.
        $user->is_client = $user->is_client || in_array('client', $data['roles']);
        $user->is_freelancer = $user->is_freelancer || in_array('freelancer', $data['roles']);
        $user->save();

        // Freelancer baru diarahkan melengkapi profil lewat wizard
        if ($user->is_freelancer && ! $user->bio && ! $user->skills) {
            return redirect()->route('seller.create');
        }

        return redirect()->route('home')->with('success', 'Peran berhasil disimpan. Selamat datang di Gawean!');
    }

    /** Wizard "Jadi Freelancer". Tamu diarahkan ke pendaftaran dulu. */
    public function sellerCreate(Request $request)
    {
        if (! $request->user()) {
            return redirect()->route('register')->with('error', 'Daftar atau masuk dulu untuk menawarkan jasa.');
        }

        return view('onboarding.seller', ['user' => $request->user()]);
    }

    public function sellerStore(BecomeSellerRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $user->name = $data['name'];
        $user->bio = $data['bio'] ?? null;
        $jurusan = $data['jurusan'] ?? null;
        $kampus = $data['kampus'] ?? null;
        $user->campus = ($jurusan && $kampus) ? $jurusan.' · '.$kampus : null;
        $user->skills = ! empty($data['skills']) ? array_values($data['skills']) : null;
        $user->is_freelancer = true;

        if ($request->hasFile('photo')) {
            $newPath = $request->file('photo')->store('avatars', 'public');
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
            $user->photo = $newPath;
        }
        $user->save();

        return redirect()->route('services.create')
            ->with('success', 'Profil freelancer siap. Sekarang tambahkan jasa pertamamu.');
    }
}

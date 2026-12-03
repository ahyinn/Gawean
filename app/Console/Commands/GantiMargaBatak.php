<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GantiMargaBatak extends Command
{
    protected $signature = 'users:ganti-marga {--dry-run : Hanya tampilkan perubahan, jangan simpan}';

    protected $description = 'Ganti marga Batak pada nama pengguna contoh (@gawean.test) dengan nama belakang lain';

    // Marga yang diganti (huruf kecil)
    private const MARGA = [
        'siregar', 'nasution', 'hasibuan', 'lubis', 'ginting', 'hutapea', 'tanjung', 'marpaung', 'sembiring',
        'harahap', 'simanjuntak', 'sitompul', 'pane', 'silalahi', 'manurung', 'sihombing', 'panjaitan',
        'tampubolon', 'napitupulu', 'situmorang', 'hutagalung', 'purba', 'sinaga', 'girsang', 'saragih',
        'siahaan', 'pardede', 'simatupang', 'siagian', 'nainggolan', 'tarigan', 'barus', 'pasaribu',
        'matondang', 'daulay', 'rambe', 'hutabarat', 'simbolon', 'sirait', 'gultom', 'sihite', 'limbong',
        'sitorus', 'aritonang', 'batubara', 'rajagukguk', 'munthe', 'sebayang', 'surbakti', 'nababan',
        'tambunan', 'hutasoit', 'manalu', 'sidabutar', 'pakpahan', 'damanik', 'dalimunthe', 'rangkuti',
        'pulungan', 'lumbantobing', 'lumbangaol', 'perangin-angin', 'karokaro', 'kaban', 'bangun',
    ];

    // Nama belakang pengganti
    private const PENGGANTI = [
        'Anggraini', 'Cahyono', 'Hartono', 'Kusumawati', 'Laksana', 'Mulyadi', 'Wahyudi', 'Suryadi', 'Fauzi',
        'Pramesti', 'Rahardjo', 'Septiani', 'Hermawan', 'Prabowo', 'Sulistyo', 'Yuliana', 'Zulkarnain',
        'Ramli', 'Maulidya', 'Nugraheni', 'Wardhana', 'Pertiwi', 'Kusnadi', 'Andriani', 'Basuki', 'Cahyani',
    ];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $taken = User::pluck('email')->map(fn ($e) => strtolower($e))->flip()->all();
        $takenNames = User::pluck('name')->map(fn ($n) => strtolower($n))->flip()->all();
        $i = 0;
        $changed = 0;

        foreach (User::orderBy('id')->get() as $user) {
            $parts = preg_split('/\s+/', trim($user->name));
            $hit = false;

            foreach ($parts as $k => $part) {
                // Nama depan tidak disentuh; hanya nama belakang (kata ke-2 dst.)
                if ($k > 0 && in_array(strtolower($part), self::MARGA, true)) {
                    $hit = true;
                    do {
                        $new = self::PENGGANTI[$i++ % count(self::PENGGANTI)];
                        $candidate = strtolower(implode(' ', array_replace($parts, [$k => $new])));
                    } while (isset($takenNames[$candidate]) && $i < 500);
                    $parts[$k] = $new;
                }
            }

            if (! $hit) {
                continue;
            }

            $newName = implode(' ', $parts);
            $updates = ['name' => $newName];

            // Akun contoh: email mengikuti nama (klien.nama.belakang@gawean.test / nama.belakang@gawean.test)
            if (str_ends_with(strtolower($user->email), '@gawean.test')) {
                $prefix = str_starts_with($user->email, 'klien.') ? 'klien.' : '';
                $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '.', $newName), '.'));
                $email = $prefix.$slug.'@gawean.test';
                if (! isset($taken[strtolower($email)])) {
                    unset($taken[strtolower($user->email)]);
                    $taken[strtolower($email)] = true;
                    $updates['email'] = $email;
                }
            }

            $takenNames[strtolower($newName)] = true;
            $this->line("#{$user->id}  {$user->name}  ->  {$newName}".(isset($updates['email']) ? "  ({$updates['email']})" : ''));

            if (! $dry) {
                $user->forceFill($updates)->save();
            }
            $changed++;
        }

        $this->info($changed === 0
            ? 'Tidak ada nama dengan marga Batak.'
            : ($dry ? "{$changed} nama akan diganti (dry-run, belum disimpan)." : "{$changed} nama berhasil diganti."));

        return self::SUCCESS;
    }
}

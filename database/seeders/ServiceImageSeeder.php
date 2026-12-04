<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Memasang gambar cover pada jasa yang belum punya gambar.
 * Gambar diambil dari storage/app/public/services/<slug-kategori>/ (dg1.jpg, pv1.jpg, dst.).
 */
class ServiceImageSeeder extends Seeder
{
    private const PREFIX = [
        'desain-grafis'        => 'dg',
        'penyuntingan-video'   => 'pv',
        'fotografi'            => 'fg',
        'pembuatan-presentasi' => 'ppt',
        'pengembangan-web'     => 'pw',
    ];

    public function run(): void
    {
        $dipasang = 0;

        foreach (Category::all() as $cat) {
            $prefix = self::PREFIX[$cat->slug] ?? null;
            if (! $prefix) {
                continue;
            }

            foreach (Service::where('category_id', $cat->id)->orderBy('id')->get() as $i => $service) {
                if ($service->image) {
                    continue; // jangan timpa gambar yang sudah ada
                }

                $path = "services/{$cat->slug}/{$prefix}" . (($i % 20) + 1) . '.jpg';

                if (is_file(storage_path('app/public/' . $path))) {
                    $service->image = $path;
                    $service->save();
                    $dipasang++;
                }
            }
        }

        $this->command?->info("Gambar dipasang pada {$dipasang} jasa.");
    }
}
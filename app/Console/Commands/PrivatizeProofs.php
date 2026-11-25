<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrivatizeProofs extends Command
{
    protected $signature = 'proofs:privatize';

    protected $description = 'Pindahkan bukti pembayaran lama dari disk publik ke disk privat';

    public function handle(): int
    {
        $moved = 0;

        Order::whereNotNull('payment_proof')->each(function (Order $order) use (&$moved) {
            $path = $order->payment_proof;
            $public = Storage::disk('public');
            $private = Storage::disk('local');

            if (! $public->exists($path)) {
                return;
            }

            if (! $private->exists($path)) {
                $private->put($path, $public->get($path));
            }
            $public->delete($path);
            $moved++;
        });

        $this->info("Selesai. {$moved} bukti pembayaran dipindahkan ke penyimpanan privat.");

        return self::SUCCESS;
    }
}

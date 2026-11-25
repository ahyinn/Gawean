<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Service;
use App\Notifications\GaweanNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    // Daftar metode + tujuan pembayaran ada di config/payment.php
    private function paymentMethods(): array
    {
        return config('payment.methods', []);
    }

    // Buat pesanan baru -> lanjut ke halaman pembayaran
    public function store(Request $request, Service $service)
    {
        abort_if($service->user_id === auth()->id(), 403, 'Kamu tidak bisa memesan jasamu sendiri.');

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = Order::create([
            'service_id' => $service->id,
            'buyer_id' => auth()->id(),
            'price' => $service->price,
            'note' => $data['note'] ?? null,
            'status' => 'menunggu',
            'payment_status' => Order::PAY_BELUM_BAYAR,
        ]);

        // Pesanan baru -> kabari freelancer pemilik jasa
        $service->user->notify(new GaweanNotification(
            'Pesanan baru',
            auth()->user()->name.' memesan jasa "'.$service->title.'". Menunggu pembayaran dan verifikasi admin.',
            route('orders.incoming', [], false),
            'bi-bag-plus'
        ));

        return redirect()->route('orders.pay', $order)
            ->with('success', 'Pesanan dibuat. Silakan lakukan pembayaran dan unggah bukti transfer.');
    }

    // Halaman pembayaran: form upload bukti / status menunggu verifikasi
    public function pay(Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);

        if (in_array($order->payment_status, [Order::PAY_HELD, Order::PAY_DICAIRKAN, Order::PAY_REFUNDED])) {
            return redirect()->route('orders.mine')->with('success', 'Pesanan ini sudah diproses lebih lanjut.');
        }

        return view('orders.pay', [
            'order' => $order->load('service'),
            'methods' => $this->paymentMethods(),
        ]);
    }

    // Kirim bukti pembayaran -> masuk antrean verifikasi admin
    public function confirmPayment(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->canUploadProof(), 403, 'Bukti pembayaran sudah dikirim dan sedang diproses.');

        $data = $request->validate([
            'payment_method' => ['required', 'in:' . implode(',', array_keys($this->paymentMethods()))],
            'proof' => ['required', 'image', 'max:4096'],
        ]);

        // Hapus bukti lama kalau ini upload ulang (setelah sebelumnya ditolak admin)
        Order::deleteProofFile($order->payment_proof);

        // Disk 'local' = privat (storage/app/private), tidak bisa dibuka lewat URL publik
        $path = $request->file('proof')->store('payment-proofs', 'local');

        $order->update([
            'payment_method' => $data['payment_method'],
            'payment_proof' => $path,
            'payment_status' => Order::PAY_MENUNGGU_VERIFIKASI,
            'verification_note' => null,
        ]);

        return redirect()->route('orders.mine')->with('success', 'Bukti pembayaran terkirim. Menunggu verifikasi admin.');
    }

    // Pembeli memeriksa hasil: konfirmasi selesai (dana cair ke freelancer) atau minta revisi
    public function confirmDelivery(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->status === 'dikirim' && $order->isHeld(), 403, 'Pesanan ini belum menunggu konfirmasimu.');

        $data = $request->validate([
            'action' => ['required', 'in:selesai,revisi'],
        ]);

        $order->loadMissing('service.user');
        $title = $order->service->title;

        if ($data['action'] === 'selesai') {
            $order->update(['status' => 'selesai', 'payment_status' => Order::PAY_DICAIRKAN]);

            $order->service->user->notify(new GaweanNotification(
                'Pesanan selesai',
                auth()->user()->name.' mengonfirmasi pesanan "'.$title.'" selesai. Dana diteruskan kepadamu.',
                route('orders.incoming', [], false),
                'bi-check2-all'
            ));

            return back()->with('success', 'Pesanan dikonfirmasi selesai. Jangan lupa beri ulasan untuk freelancer.');
        }

        $order->update(['status' => 'diterima']);

        $order->service->user->notify(new GaweanNotification(
            'Pembeli meminta revisi',
            auth()->user()->name.' meminta revisi untuk pesanan "'.$title.'". Silakan perbaiki lalu kirim hasil lagi.',
            route('orders.incoming', [], false),
            'bi-arrow-repeat'
        ));

        return back()->with('success', 'Permintaan revisi dikirim ke freelancer.');
    }

    // Bukti pembayaran: hanya pembeli pemilik pesanan dan admin
    public function proof(Order $order)
    {
        $isAdmin = Auth::guard('admin')->check();
        $isBuyer = auth()->check() && $order->buyer_id === auth()->id();
        abort_unless($isAdmin || $isBuyer, 403);
        abort_unless($order->payment_proof, 404);

        // 'local' = lokasi baru (privat); 'public' = data lama sebelum dipindah (lihat: php artisan proofs:privatize)
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($order->payment_proof)) {
                return Storage::disk($disk)->response($order->payment_proof, null, [
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }

    // Daftar pesanan yang saya buat (sebagai pembeli)
    public function mine()
    {
        $orders = auth()->user()->orders()->with(['service.user', 'review'])->latest()->get();
        return view('orders.mine', compact('orders'));
    }

    // Daftar pesanan masuk ke jasa milik saya (sebagai freelancer)
    public function incoming()
    {
        abort_unless(auth()->user()->is_freelancer, 403, 'Hanya freelancer yang punya pesanan masuk.');

        $orders = Order::whereHas('service', fn ($q) => $q->where('user_id', auth()->id()))
            ->with(['service', 'buyer'])
            ->latest()
            ->get();

        return view('orders.incoming', compact('orders'));
    }

    // Freelancer terima/tolak pesanan -> HANYA boleh kalau dana sudah "held" (diverifikasi admin)
    public function updateStatus(Request $request, Order $order)
    {
        abort_unless($order->service->user_id === auth()->id(), 403);
        abort_unless($order->isHeld(), 403, 'Pesanan belum diverifikasi pembayarannya oleh admin.');

        $data = $request->validate([
            'status' => ['required', 'in:diterima,ditolak,dikirim,selesai'],
        ]);

        // Alur freelancer: menunggu -> (diterima | ditolak); diterima -> dikirim (kirim hasil).
        // "selesai" HANYA lewat konfirmasi pembeli (confirmDelivery), jadi selalu ditolak di sini.
        $allowed = [
            'menunggu' => ['diterima', 'ditolak'],
            'diterima' => ['dikirim'],
        ];
        abort_unless(
            in_array($data['status'], $allowed[$order->status] ?? [], true),
            403,
            'Perubahan status tidak valid untuk pesanan ini.'
        );

        $order->status = $data['status'];

        // Efek ke status pembayaran mengikuti keputusan freelancer
        if ($data['status'] === 'ditolak') {
            $order->payment_status = Order::PAY_REFUNDED; // dana dikembalikan ke pembeli
        }

        $order->save();

        // Keputusan freelancer -> kabari pembeli
        $title = $order->service->title;
        [$notifTitle, $notifMessage, $notifIcon] = match ($order->status) {
            'diterima' => ['Pesanan diterima', 'Freelancer menerima pesanan "'.$title.'" dan mulai mengerjakannya.', 'bi-check2-circle'],
            'ditolak' => ['Pesanan ditolak', 'Pesanan "'.$title.'" ditolak freelancer. Dana akan dikembalikan.', 'bi-x-circle'],
            'dikirim' => ['Hasil pesanan dikirim', 'Freelancer mengirim hasil pesanan "'.$title.'". Periksa lalu konfirmasi selesai atau minta revisi.', 'bi-box-seam'],
        };
        $order->buyer->notify(new GaweanNotification(
            $notifTitle,
            $notifMessage,
            route('orders.mine', [], false),
            $notifIcon
        ));

        return back()->with('success', 'Status pesanan diperbarui.');
    }
}
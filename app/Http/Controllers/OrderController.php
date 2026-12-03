<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDeliveryFile;
use App\Models\Service;
use App\Notifications\GaweanNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    // Format file hasil kerja yang boleh diunggah freelancer (tanpa file yang bisa dijalankan seperti .php/.exe)
    private const DELIVERY_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'pdf', 'psd', 'ai', 'eps', 'fig', 'xd', 'sketch', 'indd', 'cdr',
        'zip', 'rar', '7z', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'mp4', 'mov', 'mp3',
    ];
    private const DELIVERY_MAX_KB = 10240; // 10 MB per file
    private const DELIVERY_MAX_FILES = 10;

    // Daftar metode + tujuan pembayaran ada di config/payment.php
    private function paymentMethods(): array
    {
        return config('payment.methods', []);
    }

    // Buat pesanan baru -> lanjut ke halaman pembayaran
    public function store(Request $request, Service $service)
    {
        abort_if($service->user_id === auth()->id(), 403, 'Kamu tidak bisa memesan jasamu sendiri.');

        // Pembeli harus punya tujuan refund dulu, supaya admin tahu ke mana mengembalikan dana kalau pesanan ditolak
        if (! auth()->user()->hasPayoutAccount()) {
            return redirect()->route('profile.edit')
                ->with('error', 'Isi rekening / e-wallet dulu sebelum memesan, supaya dana bisa dikembalikan kalau pesanan ditolak freelancer.');
        }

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

        if (in_array($order->payment_status, [Order::PAY_HELD, Order::PAY_SIAP_CAIR, Order::PAY_DICAIRKAN, Order::PAY_SIAP_REFUND, Order::PAY_REFUNDED, Order::PAY_DIBATALKAN])) {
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

    // Pembeli membatalkan pesanan: hanya saat belum bayar atau bukti ditolak admin
    public function cancel(Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->canBeCancelled(), 403, 'Pesanan hanya bisa dibatalkan sebelum pembayaran dikirim atau saat bukti ditolak admin.');

        $order->loadMissing('service.user');

        // Bukti yang ditolak tidak perlu disimpan lagi
        Order::deleteProofFile($order->payment_proof);

        $order->update([
            'status' => 'dibatalkan',
            'payment_status' => Order::PAY_DIBATALKAN,
            'payment_proof' => null,
            'verification_note' => null,
        ]);

        $order->service->user->notify(new GaweanNotification(
            'Pesanan dibatalkan',
            auth()->user()->name.' membatalkan pesanan "'.$order->service->title.'" sebelum membayar.',
            route('orders.show', $order, false),
            'bi-x-circle'
        ));

        return redirect()->route('orders.mine')->with('success', 'Pesanan #'.$order->id.' dibatalkan.');
    }

    // Pembeli memeriksa hasil: konfirmasi selesai (dana cair ke freelancer) atau minta revisi (wajib dengan catatan)
    public function confirmDelivery(Request $request, Order $order)
    {
        abort_unless($order->buyer_id === auth()->id(), 403);
        abort_unless($order->canBeConfirmed(), 403, 'Pesanan ini belum menunggu konfirmasimu.');

        $data = $request->validate([
            'action' => ['required', 'in:selesai,revisi'],
            'revision_note' => ['required_if:action,revisi', 'nullable', 'string', 'min:10', 'max:1000'],
        ], [
            'revision_note.required_if' => 'Tulis catatan revisi supaya freelancer tahu bagian mana yang perlu diperbaiki.',
            'revision_note.min' => 'Catatan revisi terlalu singkat. Jelaskan minimal 10 karakter.',
            'revision_note.max' => 'Catatan revisi maksimal 1000 karakter.',
        ]);

        $order->loadMissing('service.user');
        $title = $order->service->title;

        if ($data['action'] === 'selesai') {
            // Dana belum langsung cair: admin yang mentransfer ke rekening freelancer (lihat halaman Pencairan admin)
            $order->update(['status' => 'selesai', 'payment_status' => Order::PAY_SIAP_CAIR]);

            $order->service->user->notify(new GaweanNotification(
                'Pesanan selesai',
                auth()->user()->name.' mengonfirmasi pesanan "'.$title.'" selesai. Admin akan mentransfer dana ke rekening/e-wallet pencairanmu.',
                route('orders.show', $order, false),
                'bi-check2-all'
            ));

            return back()->with('success', 'Pesanan dikonfirmasi selesai. Admin akan meneruskan dana ke freelancer. Jangan lupa beri ulasan.');
        }

        DB::transaction(function () use ($order, $data) {
            $order->revisions()->create(['note' => trim($data['revision_note'])]);
            $order->update(['status' => 'revisi']);
        });

        $order->service->user->notify(new GaweanNotification(
            'Pembeli meminta revisi',
            auth()->user()->name.' meminta revisi untuk pesanan "'.$title.'". Baca catatannya lalu kirim hasil terbaru.',
            route('orders.show', $order, false),
            'bi-arrow-repeat'
        ));

        return back()->with('success', 'Permintaan revisi beserta catatanmu sudah dikirim ke freelancer.');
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
        $orders = auth()->user()->orders()->with(['service.user', 'review', 'deliveries.files', 'revisions'])->latest()->get();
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
            'status' => ['required', 'in:diterima,ditolak'],
        ]);

        // Alur freelancer: menunggu -> (diterima | ditolak).
        // Mengirim hasil (-> dikirim) HANYA lewat deliver() karena wajib melampirkan file.
        // "selesai" HANYA lewat konfirmasi pembeli (confirmDelivery).
        $allowed = [
            'menunggu' => ['diterima', 'ditolak'],
        ];
        abort_unless(
            in_array($data['status'], $allowed[$order->status] ?? [], true),
            403,
            'Perubahan status tidak valid untuk pesanan ini.'
        );

        // Freelancer harus punya tujuan pencairan dulu, supaya admin tahu ke mana mentransfer
        if ($data['status'] === 'diterima' && ! auth()->user()->hasPayoutAccount()) {
            return redirect()->route('profile.edit')
                ->with('error', 'Isi rekening / e-wallet pencairan dulu sebelum menerima pesanan, supaya admin bisa mentransfer pembayaranmu.');
        }

        $order->status = $data['status'];

        // Efek ke status pembayaran mengikuti keputusan freelancer
        if ($data['status'] === 'ditolak') {
            $order->payment_status = Order::PAY_SIAP_REFUND; // admin yang mengembalikan dana ke rekening pembeli
        }

        $order->save();

        // Keputusan freelancer -> kabari pembeli
        $title = $order->service->title;
        [$notifTitle, $notifMessage, $notifIcon] = match ($order->status) {
            'diterima' => ['Pesanan diterima', 'Freelancer menerima pesanan "'.$title.'" dan mulai mengerjakannya.', 'bi-check2-circle'],
            'ditolak' => ['Pesanan ditolak', 'Pesanan "'.$title.'" ditolak freelancer. Admin akan mengembalikan dana ke rekening/e-wallet yang kamu isi di profil.', 'bi-x-circle'],
        };
        $order->buyer->notify(new GaweanNotification(
            $notifTitle,
            $notifMessage,
            route('orders.show', $order, false),
            $notifIcon
        ));

        return back()->with('success', 'Status pesanan diperbarui.');
    }

    // Halaman detail pesanan: bisa dibuka pembeli maupun freelancer pemilik jasa
    public function show(Order $order)
    {
        $order->load(['service.user', 'service.category', 'buyer', 'deliveries.files', 'revisions', 'review']);

        $isBuyer = $order->buyer_id === auth()->id();
        $isSeller = $order->service->user_id === auth()->id();
        abort_unless($isBuyer || $isSeller, 403);

        // Gabungkan pengiriman hasil & permintaan revisi jadi satu riwayat berurutan
        $events = collect();
        foreach ($order->deliveries as $i => $delivery) {
            $events->push(['type' => 'delivery', 'at' => $delivery->created_at, 'round' => $i + 1, 'item' => $delivery]);
        }
        foreach ($order->revisions as $i => $revision) {
            $events->push(['type' => 'revision', 'at' => $revision->created_at, 'round' => $i + 1, 'item' => $revision]);
        }
        $events = $events->sortBy(fn ($e) => $e['at']->getTimestamp() * 10 + ($e['type'] === 'delivery' ? 0 : 1))->values();

        return view('orders.show', [
            'order' => $order,
            'isBuyer' => $isBuyer,
            'isSeller' => $isSeller,
            'events' => $events,
            'latestRevision' => $order->revisions->last(),
            'maxFiles' => self::DELIVERY_MAX_FILES,
            'maxMb' => self::DELIVERY_MAX_KB / 1024,
            'extensions' => self::DELIVERY_EXTENSIONS,
        ]);
    }

    // Freelancer mengunggah file hasil kerja -> status "dikirim", pembeli dikabari
    public function deliver(Request $request, Order $order)
    {
        $order->loadMissing('service.user');
        abort_unless($order->service->user_id === auth()->id(), 403);
        abort_unless($order->canDeliver(), 403, 'Hasil hanya bisa dikirim untuk pesanan yang sedang dikerjakan.');

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.self::DELIVERY_MAX_FILES],
            'files.*' => ['file', 'max:'.self::DELIVERY_MAX_KB, 'extensions:'.implode(',', self::DELIVERY_EXTENSIONS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'files.required' => 'Pilih minimal satu file hasil kerja.',
            'files.max' => 'Maksimal '.self::DELIVERY_MAX_FILES.' file per pengiriman.',
            'files.*.uploaded' => 'Salah satu file gagal diunggah. Ukuran maksimal '.(self::DELIVERY_MAX_KB / 1024).' MB per file (cek juga batas upload_max_filesize di php.ini).',
            'files.*.max' => 'Ukuran tiap file maksimal '.(self::DELIVERY_MAX_KB / 1024).' MB.',
            'files.*.extensions' => 'Format file tidak didukung. Gunakan gambar, PDF, PSD/AI/Figma, atau ZIP.',
            'note.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $stored = [];
        try {
            DB::transaction(function () use ($request, $order, $data, &$stored) {
                $delivery = $order->deliveries()->create(['note' => $data['note'] ?? null]);

                foreach ($request->file('files') as $file) {
                    // Nama file di disk diacak; nama asli disimpan di database untuk ditampilkan/diunduh
                    $path = $file->store('deliveries/'.$order->id, 'local');
                    $stored[] = $path;

                    $delivery->files()->create([
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }

                $order->update(['status' => 'dikirim']);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        $order->buyer->notify(new GaweanNotification(
            'Hasil pesanan dikirim',
            'Freelancer mengirim hasil pesanan "'.$order->service->title.'". Lihat dan unduh filenya, lalu konfirmasi selesai atau minta revisi.',
            route('orders.show', $order, false),
            'bi-box-seam'
        ));

        return redirect()->route('orders.show', $order)->with('success', 'Hasil kerja terkirim. Menunggu pembeli memeriksa.');
    }

    // Lihat (gambar) atau unduh file hasil kerja: hanya pembeli & freelancer pemilik pesanan
    public function file(Request $request, Order $order, OrderDeliveryFile $file)
    {
        $order->loadMissing('service');
        abort_unless($order->buyer_id === auth()->id() || $order->service->user_id === auth()->id(), 403);

        // File harus benar-benar milik pesanan ini (cegah menebak id file pesanan lain)
        abort_unless($file->delivery && $file->delivery->order_id === $order->id, 404);
        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File tidak ditemukan di server.');

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Pratinjau inline hanya untuk gambar aman; selain itu selalu diunduh
        if ($request->boolean('lihat') && $file->isPreviewable()) {
            return Storage::disk('local')->response($file->path, $file->original_name, $headers + ['Content-Type' => $file->mime]);
        }

        return Storage::disk('local')->download($file->path, $file->original_name, $headers);
    }
}

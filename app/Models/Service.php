<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Service extends Model
{
    protected $fillable = ['user_id', 'category_id', 'title', 'description', 'price', 'image'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // BARU: satu jasa bisa dipesan berkali-kali
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Sudah ada pesanan yang menyentuh uang (menunggu verifikasi, ditahan, dicairkan, dikembalikan)?
    public function hasFinancialOrders(): bool
    {
        return $this->orders()->financial()->exists();
    }

    // Hapus jasa beserta gambar dan bukti pembayaran dari pesanan yang ikut terhapus (cascade)
    public function deleteWithFiles(): void
    {
        $this->orders()->whereNotNull('payment_proof')->pluck('payment_proof')
            ->each(fn ($path) => Order::deleteProofFile($path));

        $this->orders->each->deleteDeliveryFiles();

        if ($this->image) {
            Storage::disk('public')->delete($this->image);
        }

        $this->delete();
    }
}

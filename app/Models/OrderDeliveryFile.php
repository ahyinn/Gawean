<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDeliveryFile extends Model
{
    // Hanya format gambar ini yang boleh ditampilkan langsung di halaman (SVG sengaja tidak, bisa memuat script)
    const PREVIEW_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    protected $fillable = ['order_delivery_id', 'path', 'original_name', 'mime', 'size'];

    public function delivery()
    {
        return $this->belongsTo(OrderDelivery::class, 'order_delivery_id');
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime, self::PREVIEW_MIMES, true);
    }

    // Ikon Bootstrap Icons sesuai jenis file
    public function icon(): string
    {
        $ext = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));

        return match (true) {
            $this->isPreviewable() => 'bi-file-earmark-image',
            $ext === 'pdf' => 'bi-file-earmark-pdf',
            in_array($ext, ['zip', 'rar', '7z']) => 'bi-file-earmark-zip',
            in_array($ext, ['mp4', 'mov']) => 'bi-file-earmark-play',
            in_array($ext, ['doc', 'docx', 'txt']) => 'bi-file-earmark-text',
            in_array($ext, ['ppt', 'pptx']) => 'bi-file-earmark-slides',
            in_array($ext, ['xls', 'xlsx']) => 'bi-file-earmark-spreadsheet',
            default => 'bi-file-earmark-richtext',
        };
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}

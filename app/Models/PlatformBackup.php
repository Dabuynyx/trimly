<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PlatformBackup extends Model
{
    use HasFactory;

    protected $fillable = [
        'filename',
        'disk',
        'file_path',
        'type',
        'driver',
        'size_bytes',
        'status',
        'checksum_sha256',
        'metadata',
        'created_by',
        'last_restored_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_restored_at' => 'datetime',
        'size_bytes' => 'integer',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->size_bytes;

        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2).' '.$units[$i];
    }

    public function existsInStorage(): bool
    {
        return Storage::disk($this->disk)->exists($this->file_path);
    }

    public function verifyChecksum(): bool
    {
        if (! $this->existsInStorage() || empty($this->checksum_sha256)) {
            return false;
        }

        $fullPath = Storage::disk($this->disk)->path($this->file_path);
        if (! file_exists($fullPath)) {
            return false;
        }

        return hash_file('sha256', $fullPath) === $this->checksum_sha256;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['tenant_id', 'collection', 'file_path', 'file_name', 'mime_type', 'file_size', 'caption', 'alt_text', 'sort_order'])]
class TenantMedia extends Model
{
    use HasFactory;

    protected $table = 'tenant_media';

    protected $fillable = [
        'tenant_id',
        'collection',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'caption',
        'alt_text',
        'sort_order',
    ];

    protected $appends = [
        'url',
        'human_size',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function getUrlAttribute(): string
    {
        if (empty($this->file_path)) {
            return '';
        }

        return Storage::disk('public')->url($this->file_path);
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes, 1024));
        return round($bytes / pow(1024, $i), 1) . ' ' . ($units[$i] ?? 'B');
    }

    /**
     * Determine all website placements currently using this media file.
     */
    public function getActivePlacements(): array
    {
        $url = $this->url;
        if (! $url) {
            return [];
        }

        $placements = [];
        $settings = WebsiteSetting::query()
            ->where('tenant_id', $this->tenant_id)
            ->whereIn('key', ['logo_url', 'favicon_url', 'hero_image_url', 'banner_image_url', 'about_image_url'])
            ->get();

        foreach ($settings as $setting) {
            if ($setting->value === $url) {
                $labels = [
                    'logo_url' => 'Logo',
                    'favicon_url' => 'Favicon',
                    'hero_image_url' => 'Hero',
                    'banner_image_url' => 'Banner',
                    'about_image_url' => 'About Section',
                ];
                $placements[] = $labels[$setting->key] ?? $setting->key;
            }
        }

        if ($this->collection === 'gallery') {
            $placements[] = 'Photo Gallery';
        }

        return array_unique($placements);
    }
}

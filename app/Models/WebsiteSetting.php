<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'key', 'value'])]
class WebsiteSetting extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'key', 'value'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function newCollection(array $models = []): \Illuminate\Database\Eloquent\Collection
    {
        return new class($models) extends \Illuminate\Database\Eloquent\Collection {
            public function get($key, $default = null)
            {
                if (is_string($key) && ! is_numeric($key)) {
                    $item = $this->firstWhere('key', $key);
                    if ($item !== null && $item->value !== null && $item->value !== '') {
                        return $item->value;
                    }
                    return value($default);
                }

                return parent::get($key, $default);
            }
        };
    }
}

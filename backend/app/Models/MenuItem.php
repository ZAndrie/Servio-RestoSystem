<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasFactory;

    public const ARTWORKS = ['bowl', 'plate', 'glass', 'dessert'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'is_available',
        'is_popular',
        'daily_stock',
        'default_daily_stock',
        'low_stock_threshold',
        'image',
        'artwork',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_popular' => 'boolean',
            'daily_stock' => 'integer',
            'default_daily_stock' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function getImageAttribute(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Uploaded files stored under /storage/menu/... are served by Laravel,
        // so return an absolute URL matching the current LAN host when handling HTTP requests.
        if (str_starts_with($value, '/storage/')) {
            $baseUrl = (! app()->runningInConsole() && app()->bound('request'))
                ? request()->getSchemeAndHttpHost()
                : (string) config('app.url', 'http://localhost:8000');

            if ($baseUrl === '') {
                $baseUrl = (string) config('app.url', 'http://localhost:8000');
            }

            return rtrim($baseUrl, '/').$value;
        }

        return $value;
    }

    public function getRawImagePath(): ?string
    {
        return $this->attributes['image'] ?? null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function branchOverrides(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class, 'menu_item_id');
    }
}

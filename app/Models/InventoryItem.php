<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $code
 * @property string $name
 * @property string $category
 * @property string $unit
 * @property bool $active
 */
#[Fillable(['code', 'name', 'category', 'unit', 'active'])]
class InventoryItem extends Model
{
    public const CATEGORIES = [
        'computers' => 'Computers',
        'projectors' => 'Projectors',
        'furniture' => 'Furniture',
        'laboratory-equipment' => 'Laboratory Equipment',
        'supplies' => 'Other inventory',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $clear = fn (self $item) => Cache::forget('users:'.$item->user_id.':inventory-items:options');
        static::saved($clear);
        static::deleted($clear);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(InventoryAssignment::class);
    }

    public function stockBalance(): int
    {
        return (int) $this->movements()->whereIn('type', ['purchase', 'stock'])->sum('quantity')
            - (int) $this->movements()->where('type', 'consumption')->sum('quantity');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $inventory_item_id
 * @property string $type
 * @property int $quantity
 */
#[Fillable(['inventory_item_id', 'type', 'quantity', 'occurred_on', 'supplier', 'unit_cost', 'reference', 'notes'])]
class InventoryMovement extends Model
{
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}

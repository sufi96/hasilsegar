<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    public const REASONS = ['Damaged or wilted', 'Short weight', 'Wrong item', 'Not delivered'];

    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}

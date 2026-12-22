<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buyer extends Model
{
    public const AREAS = ['SA' => 'Shah Alam', 'PJ' => 'Petaling Jaya'];

    public const TYPES = ['Wet-market trader', 'Grocer', 'Mini-market', 'Caterer', 'Café'];

    protected $guarded = [];

    protected $casts = ['subscribed_since' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}

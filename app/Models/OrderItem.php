<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'float', 'backup' => 'boolean'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class)->orderBy('stage');
    }

    public function complaint(): HasOne
    {
        return $this->hasOne(Complaint::class);
    }

    public function value(): float
    {
        return round($this->kg * $this->price, 2);
    }

    public function codeText(): string
    {
        return $this->code ? substr($this->code, 0, 5).'-'.substr($this->code, 5) : '';
    }
}

<?php

namespace App\Enums;

enum Role: string
{
    case Farm = 'farm';
    case Buyer = 'buyer';
    case Logistics = 'logistics';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Farm => 'Farm',
            self::Buyer => 'Business buyer',
            self::Logistics => 'Logistics partner',
            self::Admin => 'HasilSegar admin',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Farm => 'farm.today',
            self::Buyer => 'buyer.shop',
            self::Logistics => 'logistics.run',
            self::Admin => 'admin.overview',
        };
    }
}

<?php

namespace App\Enum;

final class ReservationStatus
{
    public const PENDING = 'Pendiente';
    public const COMPLETED = 'Completada';
    public const CANCELLED = 'Cancelada';

    public const ACTIVE_STATUSES = [
        self::PENDING,
        self::COMPLETED,
    ];

    public static function choices(): array
    {
        return [
            'Pendiente' => self::PENDING,
            'Completada' => self::COMPLETED,
            'Cancelada' => self::CANCELLED,
        ];
    }
}

<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';
    case Damaged = 'damaged';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Rented => 'Alquilado',
            self::Maintenance => 'Mantenimiento',
            self::Damaged => 'Dañado',
            self::Inactive => 'Inactivo',
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Available => [self::Rented, self::Maintenance, self::Inactive],
            self::Rented => [self::Available, self::Damaged, self::Maintenance],
            self::Maintenance => [self::Available, self::Inactive],
            self::Damaged => [self::Maintenance, self::Inactive],
            self::Inactive => [self::Available],
        };
    }

    public function manualTransitions(): array
    {
        return match ($this) {
            self::Available => [self::Maintenance, self::Inactive],
            self::Maintenance => [self::Available, self::Inactive],
            self::Damaged => [self::Inactive],
            self::Inactive => [self::Available],
            self::Rented => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function canTransitionManuallyTo(self $target): bool
    {
        return in_array($target, $this->manualTransitions(), true);
    }

    public function requiresReasonOnEntry(): bool
    {
        return in_array($this, [self::Maintenance, self::Inactive], true);
    }

    public function blocksRental(): bool
    {
        return in_array($this, [self::Maintenance, self::Damaged, self::Inactive], true);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

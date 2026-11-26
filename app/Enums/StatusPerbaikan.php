<?php

namespace App\Enums;

enum StatusPerbaikan: string
{
    case Dilaporkan = 'dilaporkan';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Dilaporkan => 'Dilaporkan',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Selesai, self::Ditolak], true);
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Dilaporkan => in_array($target, [self::Diproses, self::Selesai, self::Ditolak], true),
            self::Diproses => in_array($target, [self::Selesai, self::Ditolak], true),
            self::Selesai, self::Ditolak => false,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}

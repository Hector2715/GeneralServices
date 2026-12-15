<?php

namespace App\Enums;

enum DiagnosticStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de Revisión',
            self::Assigned => 'Técnico Asignado',
            self::InProgress => 'En Proceso / Visita',
            self::Completed => 'Completado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Assigned => 'bg-sky-100 text-sky-800 border-sky-200',
            self::InProgress => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Completed => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Cancelled => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }
}
@props(['status'])

<span @class([
    'rounded-full px-2 py-0.5 text-xs font-medium',
    'bg-gray-100 text-gray-700' => $status === App\Enums\DueStatus::Upcoming,
    'bg-amber-50 text-amber-700' => $status === App\Enums\DueStatus::Partial,
    'bg-emerald-50 text-emerald-700' => $status === App\Enums\DueStatus::Paid,
    'bg-red-50 text-red-700' => $status === App\Enums\DueStatus::Overdue,
])>{{ $status->label() }}</span>

@props(['status'])

<span @class([
    'whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold',
    'bg-gray-100 text-gray-700' => $status === App\Enums\DueStatus::Upcoming,
    'bg-amber-50 text-amber-700' => $status === App\Enums\DueStatus::Partial,
    'bg-paid-soft text-paid-dark' => $status === App\Enums\DueStatus::Paid,
    'bg-late-soft text-late-dark' => $status === App\Enums\DueStatus::Overdue,
])>{{ $status->label() }}</span>

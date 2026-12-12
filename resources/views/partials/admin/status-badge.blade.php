@php
    $color = match ($status ?? null) {
        'published' => 'green',
        'approved' => 'blue',
        'in_review' => 'amber',
        'archived' => 'zinc',
        default => 'zinc',
    };
    $label = match ($status ?? null) {
        'published' => __('Published'),
        'approved' => __('Approved'),
        'in_review' => __('In review'),
        'archived' => __('Archived'),
        'draft' => __('Draft'),
        default => __('Missing'),
    };
@endphp
<flux:badge size="sm" :color="$color">{{ strtoupper($code ?? '') }} · {{ $label }}</flux:badge>

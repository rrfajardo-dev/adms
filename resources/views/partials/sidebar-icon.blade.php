@if ($level === 0)
    @if (! empty($item['icon']))
        <i class="{{ $item['icon'] }} menu-icon" aria-hidden="true"></i>
    @elseif (! empty($item['image']))
        <img src="{{ asset($item['image']) }}" alt="" width="18" height="18">
    @endif
@endif

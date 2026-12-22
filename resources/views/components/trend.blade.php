@props(['value'])
<span class="tag {{ $value > 10 ? 'tag-good' : ($value < -10 ? 'tag-warn' : '') }}">@if (abs($value) > 10)<x-icon :name="$value > 0 ? 'trend-up' : 'trend-down'" class="size-4" />@endif{{ $value > 10 ? "Up {$value}%" : ($value < -10 ? 'Down '.abs($value).'%' : 'Steady') }}</span>

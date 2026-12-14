@props(['status'])
<span {{ $attributes->merge(['class' => 'badge '.$status->badge()]) }}>
    <span class="size-1.5 rounded-full {{ $status->dot() }}"></span>
    {{ $status->label() }}
</span>

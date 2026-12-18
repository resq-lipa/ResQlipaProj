{{-- Profile picture, or the person's initials when there is none (or it fails to load). --}}
@props(['user'])
@php $photo = $user?->profilePhotoUrl(); @endphp
<span {{ $attributes->merge(['class' => 'avatar relative flex shrink-0 select-none items-center justify-center overflow-hidden font-extrabold text-white']) }}
      style="background: {{ $user?->avatarColor() ?? '#475569' }}" title="{{ $user?->full_name }}">
    <span aria-hidden="true">{{ $user?->initials() ?? '?' }}</span>
    @if($photo)
        <img src="{{ $photo }}" alt="{{ $user->full_name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
    @endif
</span>

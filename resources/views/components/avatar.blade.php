@props([
    'user' => null,
    'name' => '',
    'size' => 38,
    'class' => '',
    'fontSize' => null,
    'manager' => false,
])

@php
    $userName = $user ? $user->name : $name;
    $avatarUrl = $user ? $user->avatar_url : null;
    $initials = $user ? $user->initials : null;

    if (! $initials && ! empty($userName)) {
        $parts = preg_split('/\s+/', trim($userName));
        if (count($parts) === 1) {
            $initials = strtoupper(mb_substr($parts[0], 0, 1));
        } else {
            $initials = strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
        }
    }

    $initials = $initials ?: '?';
    $calcFontSize = $fontSize ?? max(11, round($size * 0.38));
    $isManager = $manager || ($user && $user->role === 'manager');
@endphp

<div class="avatar-unified {{ $isManager ? 'avatar-manager' : '' }} {{ $class }}"
     style="width: {{ $size }}px; height: {{ $size }}px; min-width: {{ $size }}px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: {{ $calcFontSize }}px; overflow: hidden; flex-shrink: 0; text-transform: uppercase; user-select: none; position: relative;">
    @if ($avatarUrl)
        <img src="{{ $avatarUrl }}" alt="{{ $userName }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; border-radius: 50%;">
            {{ $initials }}
        </div>
    @else
        {{ $initials }}
    @endif
</div>

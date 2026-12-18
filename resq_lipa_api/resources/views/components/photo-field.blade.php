{{-- Profile picture picker with a live preview (script in layouts/app). --}}
@props(['user' => null])
<div data-photo-field class="flex flex-wrap items-center gap-4">
    <span class="relative h-20 w-20 shrink-0">
        @if($user)
            <x-avatar :user="$user" class="h-20 w-20 rounded-full text-2xl" />
        @else
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
        @endif
        <img data-photo-preview alt="" class="absolute inset-0 hidden h-20 w-20 rounded-full object-cover">
    </span>
    <div class="min-w-0">
        <input type="file" name="profile_photo" accept="image/jpeg,image/png" data-photo-input class="hidden">
        <div class="flex flex-wrap gap-2">
            <button type="button" data-photo-choose class="cursor-pointer rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">{{ $user?->profile_photo_path ? 'Change photo' : 'Upload photo' }}</button>
            @if($user?->profile_photo_path)
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    <input type="checkbox" name="remove_photo" value="1" data-photo-remove> Remove photo
                </label>
            @endif
        </div>
        <p data-photo-note class="mt-1.5 text-xs text-slate-400">JPG or PNG. Without a photo, the initials are shown.</p>
    </div>
</div>

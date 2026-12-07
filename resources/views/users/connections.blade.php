<x-app-layout>
    <x-slot name="title">{{ $list === 'followers' ? __('Followers of') : __('Followed by') }} {{ $profile->name }} · Bookworm</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="'@' . $profile->username" :title="$list === 'followers' ? __('Followers') : __('Following')">
            <x-slot name="actions"><a href="{{ route('users.show', $profile->username) }}" class="btn-ghost">{{ __('← Back to :name', ['name' => $profile->name]) }}</a></x-slot>
        </x-page-header>
    </x-slot>
    <div class="page-section">
        <nav class="mb-5 flex gap-2" aria-label="{{ __('Lists') }}">
            <a href="{{ route('users.followers', $profile->username) }}" class="bw-chip {{ $list === 'followers' ? '!border-burgundy !bg-burgundy !text-[#FFF8EF]' : '' }}" @if ($list === 'followers') aria-current="page" @endif>{{ __('Followers') }}</a>
            <a href="{{ route('users.following', $profile->username) }}" class="bw-chip {{ $list === 'following' ? '!border-burgundy !bg-burgundy !text-[#FFF8EF]' : '' }}" @if ($list === 'following') aria-current="page" @endif>{{ __('Following') }}</a>
        </nav>
        @if ($people->isEmpty())
            <x-empty-state :title="$list === 'followers' ? __('No followers yet') : __('Not following anyone yet')" :message="__('Readers will show up here.')" />
        @else
            <ul class="bw-card mx-auto max-w-2xl divide-y divide-warmborder/60 p-2 dark:divide-white/10">
                @foreach ($people as $person)
                    <li class="flex items-center gap-3 px-3 py-2.5">
                        <x-avatar :src="$person->profile_photo_url" :name="$person->name" size="sm" />
                        <a href="{{ route('users.show', $person->username) }}" class="min-w-0 flex-1">
                            <b class="block truncate text-ink dark:text-[#F4E9E2]">{{ $person->name }}</b>
                            <span class="block truncate text-xs text-tan">{{ '@' . $person->username }}</span>
                        </a>
                        @if ($person->isNot(auth()->user()) && ! $myFollowing->contains($person->id))
                            <form method="POST" action="{{ route('users.follow', $person->username) }}">@csrf<button class="btn-ghost min-h-0 py-1.5 text-xs">{{ __('Follow') }}</button></form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $people->links() }}</div>
        @endif
    </div>
</x-app-layout>

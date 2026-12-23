<x-app-layout>
    <x-slot name="title">{{ __('Book clubs · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Read together')" :title="__('Book clubs')" :subtitle="__('One book at a time, on a schedule, with a spoiler-safe chat for every part.')">
            <x-slot name="actions">
                <button type="button" class="btn-primary" x-data @click="$dispatch('open-club-wizard')">{{ __('+ Start a club') }}</button>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="page-section space-y-10">
        @if ($invites->isNotEmpty())
            <section aria-labelledby="club-invites">
                <h2 id="club-invites" class="mb-3 font-display text-3xl font-bold text-ink dark:text-[#f4e9e2]">{{ __('Invitations') }}</h2>
                <div class="space-y-3">
                    @foreach ($invites as $club)
                        <div class="bw-card flex flex-wrap items-center gap-4 p-4">
                            <span class="club-emoji" aria-hidden="true">{{ $club->emoji }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-serif text-lg font-semibold text-ink dark:text-[#f4e9e2]">{{ $club->name }}</p>
                                <p class="text-sm text-tan">{{ trans_choice(':count member|:count members', $club->joined_members_count) }}{{ $club->currentRound ? ' · ' . __('reading “:title”', ['title' => $club->currentRound->book->title]) : '' }}</p>
                            </div>
                            <form method="POST" action="{{ route('clubs.join', $club) }}">@csrf<button class="btn-primary min-h-0 py-2">{{ __('Join') }}</button></form>
                            <form method="POST" action="{{ route('clubs.leave', $club) }}">@csrf @method('DELETE')<input type="hidden" name="decline" value="1"><button class="text-sm font-semibold text-tan hover:text-burgundy hover:underline">{{ __('Not now') }}</button></form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="my-clubs">
            <h2 id="my-clubs" class="mb-4 font-display text-3xl font-bold text-ink dark:text-[#f4e9e2]">{{ __('Your clubs') }}</h2>
            @if ($clubs->isEmpty())
                <div class="bw-card flex flex-wrap items-center gap-4 p-5">
                    <p class="min-w-0 flex-1 text-walnut dark:text-[#d4c2b9]">{{ __('You’re not in a club yet. Join one below, or start your own with friends — it takes a minute.') }}</p>
                    <button type="button" class="btn-primary" x-data @click="$dispatch('open-club-wizard')">{{ __('Start a club') }}</button>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($clubs as $club)
                        @include('clubs.partials.card', ['club' => $club])
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-labelledby="discover-clubs">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <h2 id="discover-clubs" class="font-display text-3xl font-bold text-ink dark:text-[#f4e9e2]">{{ __('Discover clubs') }}</h2>
                <form method="GET" class="flex gap-2">
                    <label for="club-search" class="sr-only">{{ __('Search clubs') }}</label>
                    <input id="club-search" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search clubs…') }}" class="bw-input w-56 py-2">
                    <button class="btn-ghost min-h-0 py-2">{{ __('Search') }}</button>
                </form>
            </div>
            @if ($discover->isEmpty())
                <p class="text-walnut dark:text-[#d4c2b9]">{{ $search !== '' ? __('No clubs match “:search”.', ['search' => $search]) : __('No open clubs yet — be the first to start one!') }}</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($discover as $club)
                        @include('clubs.partials.card', ['club' => $club, 'discover' => true])
                    @endforeach
                </div>
            @endif
        </section>

    </div>
    {{-- Start a club: 1) name → 2) first book → 3) pace → 4) friends --}}
    <div x-data="clubWizard(@js(['books' => $shelfBooks, 'friends' => $friends, 'old' => $errors->any() ? ['name' => old('name', ''), 'emoji' => old('emoji', '📚'), 'description' => old('description', ''), 'private' => (bool) old('is_private'), 'book' => (int) old('book_id'), 'invitees' => array_map('intval', old('invitees', []))] : null]))"
         x-on:open-club-wizard.window="open()" x-on:keydown.escape.window="isOpen = false" x-cloak>
        <div x-show="isOpen" x-transition.opacity class="fixed inset-0 z-[70] bg-black/60 backdrop-blur-sm" @click="isOpen = false" aria-hidden="true"></div>
        <section x-show="isOpen" x-transition.scale.95 role="dialog" aria-modal="true" aria-labelledby="club-wizard-title"
                 class="fixed inset-x-2 bottom-2 top-16 z-[71] mx-auto flex max-w-xl flex-col overflow-hidden rounded-3xl bg-paper shadow-2xl dark:bg-raised sm:inset-x-6 sm:bottom-8 sm:top-24">
            <form method="POST" action="{{ route('clubs.store') }}" class="flex min-h-0 flex-1 flex-col">
                @csrf
                <input type="hidden" name="emoji" :value="emoji">
                <template x-if="bookId">
                    <div>
                        <input type="hidden" name="book_id" :value="bookId">
                        <input type="hidden" name="pages" :value="pages">
                        <input type="hidden" name="sections" :value="sections">
                        <input type="hidden" name="every_days" :value="every">
                    </div>
                </template>
                <template x-for="id in invitees" :key="id"><input type="hidden" name="invitees[]" :value="id"></template>

                <header class="flex items-center gap-2 border-b border-warmborder px-3 py-2.5 dark:border-[#4B3035]">
                    <button type="button" class="ig-icon !h-10 !w-10" @click="back()" :aria-label="step > 1 ? @js(__('Back')) : @js(__('Close'))">
                        <svg x-show="step > 1" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                        <svg x-show="step === 1" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                    <div class="flex-1 text-center">
                        <h2 id="club-wizard-title" class="font-semibold text-ink dark:text-[#F4E9E2]" x-text="[@js(__('Name your club')), @js(__('The first book')), @js(__('Reading pace')), @js(__('Invite friends'))][step - 1]"></h2>
                        <p class="text-xs text-tan">{{ __('Step') }} <span x-text="step"></span> {{ __('of 4') }}</p>
                    </div>
                    <button type="button" x-show="step < 4" @click="next()" :disabled="step === 1 && !name.trim()" class="min-h-10 rounded-full px-3 text-sm font-semibold text-burgundy disabled:opacity-40 dark:text-[#E9A2AE]">{{ __('Next') }}</button>
                    <button type="submit" x-show="step === 4" class="min-h-10 rounded-full bg-burgundy px-4 text-sm font-semibold text-[#FFF8EF] dark:bg-burgundy-dark">{{ __('Create') }}</button>
                </header>
                <div class="h-1 bg-parchment dark:bg-white/10"><div class="h-full bg-burgundy transition-all dark:bg-burgundy-dark" :style="`width: ${step / 4 * 100}%`"></div></div>

                @if ($errors->any())
                    <div class="border-b border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">{{ $errors->first() }}</div>
                @endif

                {{-- 1. Name --}}
                <div x-show="step === 1" class="flex-1 space-y-5 overflow-y-auto p-5">
                    <div>
                        <label for="club-name" class="eyebrow">{{ __('Club name') }}</label>
                        <input id="club-name" name="name" x-model="name" required maxlength="80" class="bw-input mt-2 w-full" placeholder="{{ __('The Midnight Readers') }}" @keydown.enter.prevent="name.trim() && next()">
                    </div>
                    <div>
                        <span class="eyebrow">{{ __('Club sign') }}</span>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($emojis as $emoji)
                                <button type="button" class="club-emoji-pick" :class="emoji === @js($emoji) && 'is-picked'" @click="emoji = @js($emoji)" :aria-pressed="emoji === @js($emoji)">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="club-description" class="eyebrow">{{ __('What’s it about? (optional)') }}</label>
                        <textarea id="club-description" name="description" x-model="description" rows="2" maxlength="500" class="bw-input mt-2 w-full" placeholder="{{ __('Cozy mysteries, one a month, with tea.') }}"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="{{ __('Who can join') }}">
                        <input type="hidden" name="is_private" :value="isPrivate ? 1 : 0">
                        <button type="button" role="radio" :aria-checked="!isPrivate" @click="isPrivate = false" class="rounded-2xl border-2 p-3 text-left transition" :class="!isPrivate ? 'border-burgundy bg-burgundy/5' : 'border-warmborder dark:border-[#4B3035]'">
                            <span class="block text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Open') }}</span>
                            <span class="block text-xs text-tan">{{ __('Anyone can find and join it') }}</span>
                        </button>
                        <button type="button" role="radio" :aria-checked="isPrivate" @click="isPrivate = true" class="rounded-2xl border-2 p-3 text-left transition" :class="isPrivate ? 'border-burgundy bg-burgundy/5' : 'border-warmborder dark:border-[#4B3035]'">
                            <span class="block text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Invite only') }}</span>
                            <span class="block text-xs text-tan">{{ __('Only friends you invite') }}</span>
                        </button>
                    </div>
                    <button type="button" class="btn-primary w-full" :disabled="!name.trim()" @click="next()">{{ __('Next: pick a book') }}</button>
                </div>

                {{-- 2. First book --}}
                <div x-show="step === 2" class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-center gap-2 border-b border-warmborder p-3 dark:border-[#4B3035]">
                        <label for="club-book-search" class="sr-only">{{ __('Search your books') }}</label>
                        <input id="club-book-search" type="search" x-model="bookSearch" placeholder="{{ __('Search your shelf…') }}" autocomplete="off" class="bw-input min-w-0 flex-1 text-sm">
                        <button type="button" @click="bookId = null; step = 4" class="shrink-0 rounded-full px-3 py-2 text-sm font-semibold text-tan hover:text-burgundy">{{ __('Choose later') }}</button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-4">
                        <template x-if="books.length === 0">
                            <div class="py-10 text-center">
                                <p class="font-serif text-xl text-ink dark:text-[#F4E9E2]">{{ __('Your shelf is empty') }}</p>
                                <p class="mt-1 text-sm text-tan">{{ __('That’s fine: create the club now and pick a book later.') }}</p>
                                <button type="button" class="btn-primary mt-4" @click="step = 4">{{ __('Skip for now') }}</button>
                            </div>
                        </template>
                        <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                            <template x-for="book in filteredBooks()" :key="book.id">
                                <li>
                                    <button type="button" @click="pick(book)" class="group w-full text-left" :aria-pressed="bookId === book.id">
                                        <span class="relative block aspect-[2/3] overflow-hidden rounded-lg shadow-md transition group-hover:-translate-y-0.5" :class="bookId === book.id && 'ring-4 ring-burgundy ring-offset-2 ring-offset-paper dark:ring-offset-raised'">
                                            <template x-if="book.cover"><img :src="book.cover" alt="" class="h-full w-full object-cover" loading="lazy"></template>
                                            <template x-if="!book.cover"><span class="flex h-full items-center justify-center bg-gradient-to-br from-burgundy to-burgundy-deep p-2 text-center font-serif text-xs text-[#FFF8EF]" x-text="book.title"></span></template>
                                        </span>
                                        <span class="mt-1.5 line-clamp-2 block text-xs font-semibold leading-tight text-ink dark:text-[#F4E9E2]" x-text="book.title"></span>
                                        <span class="block truncate text-[11px] text-tan" x-text="book.status"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <p x-show="books.length && filteredBooks().length === 0" class="py-8 text-center text-sm text-tan">{{ __('No books on your shelf match that.') }}</p>
                        <p x-show="books.length" class="mt-5 text-center text-xs text-tan">{{ __('Not here?') }} <a href="{{ route('books.index') }}" class="font-semibold text-burgundy underline dark:text-[#F0A8B4]">{{ __('Add it to your shelf') }}</a> {{ __('and come back, or choose later.') }}</p>
                    </div>
                </div>

                {{-- 3. Pace --}}
                <div x-show="step === 3" class="flex-1 space-y-5 overflow-y-auto p-5">
                    <div class="flex items-center gap-4 rounded-2xl bg-parchment/60 p-3 dark:bg-white/5">
                        <template x-if="selectedBook()?.cover"><img :src="selectedBook()?.cover" alt="" class="w-12 rounded-md shadow-md"></template>
                        <div class="min-w-0">
                            <p class="truncate font-serif text-lg font-semibold leading-tight text-ink dark:text-[#F4E9E2]" x-text="selectedBook()?.title"></p>
                            <label class="mt-1 flex items-center gap-2 text-xs text-tan">{{ __('Pages') }}
                                <input type="number" min="10" max="5000" x-model.number="pages" class="bw-input w-20 py-1 text-center text-sm">
                            </label>
                        </div>
                    </div>
                    <div>
                        <p class="eyebrow">{{ __('How fast?') }}</p>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            <template x-for="pace in paces" :key="pace.days">
                                <button type="button" @click="every = pace.days" class="rounded-2xl border-2 p-3 text-center transition" :class="every === pace.days ? 'border-burgundy bg-burgundy/5' : 'border-warmborder dark:border-[#4B3035]'" :aria-pressed="every === pace.days">
                                    <span class="block text-sm font-semibold text-ink dark:text-[#F4E9E2]" x-text="pace.label"></span>
                                    <span class="block text-xs text-tan" x-text="pace.hint"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <p class="eyebrow">{{ __('Split the book into parts') }}</p>
                        <p class="mt-1 text-xs text-tan">{{ __('Each part gets its own chat, opened when you reach it — no spoilers.') }}</p>
                        <div class="mt-2 flex items-center gap-3">
                            <button type="button" class="ig-icon !h-11 !w-11 rounded-full border border-warmborder dark:border-[#4B3035]" @click="sections = Math.max(1, sections - 1)" aria-label="{{ __('Fewer parts') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg></button>
                            <span class="min-w-[5rem] text-center"><b class="font-display text-3xl text-ink dark:text-[#F4E9E2]" x-text="sections"></b> <span class="text-sm text-tan">{{ __('parts') }}</span></span>
                            <button type="button" class="ig-icon !h-11 !w-11 rounded-full border border-warmborder dark:border-[#4B3035]" @click="sections = Math.min(20, sections + 1)" aria-label="{{ __('More parts') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6v12M6 12h12"/></svg></button>
                        </div>
                    </div>
                    <p class="rounded-2xl bg-parchment/60 p-3 text-sm text-walnut dark:bg-white/5 dark:text-[#d4c2b9]" x-text="summary()"></p>
                    <button type="button" class="btn-primary w-full" @click="next()">{{ __('Next: invite friends') }}</button>
                </div>

                {{-- 4. Friends --}}
                <div x-show="step === 4" class="flex min-h-0 flex-1 flex-col">
                    <div class="space-y-2 border-b border-warmborder p-3 dark:border-[#4B3035]">
                        <label for="club-friend-search" class="sr-only">{{ __('Search readers you follow') }}</label>
                        <input id="club-friend-search" type="search" x-model="friendSearch" placeholder="{{ __('Search readers you follow…') }}" autocomplete="off" class="bw-input w-full text-sm">
                        <div class="flex flex-wrap gap-1.5" x-show="invitees.length">
                            <template x-for="friend in selectedFriends()" :key="friend.id">
                                <button type="button" @click="toggle(friend.id)" class="inline-flex items-center gap-1 rounded-full bg-burgundy py-1 pl-3 pr-2 text-xs font-semibold text-[#FFF8EF]" :aria-label="@js(__('Remove :name')).replace(':name', friend.name)">
                                    <span x-text="friend.name"></span><span aria-hidden="true">×</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto p-2">
                        <template x-if="friends.length === 0">
                            <p class="px-4 py-10 text-center text-sm text-tan">{{ __('Follow a few readers to invite them. You can also share the club later.') }}</p>
                        </template>
                        <template x-for="friend in filteredFriends()" :key="friend.id">
                            <button type="button" @click="toggle(friend.id)" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-parchment/70 dark:hover:bg-white/5" :aria-pressed="invitees.includes(friend.id)">
                                <template x-if="friend.photo"><img :src="friend.photo" alt="" class="h-11 w-11 rounded-full object-cover"></template>
                                <template x-if="!friend.photo"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-parchment font-serif font-semibold text-burgundy dark:bg-[#493536] dark:text-[#F4E9E2]" x-text="friend.name.charAt(0).toUpperCase()"></span></template>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-ink dark:text-[#F4E9E2]" x-text="friend.name"></span>
                                    <span class="block truncate text-xs text-tan" x-text="'@' + friend.username"></span>
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-full border-2 transition" :class="invitees.includes(friend.id) ? 'border-burgundy bg-burgundy text-white' : 'border-warmborder dark:border-[#594749]'" aria-hidden="true">
                                    <svg x-show="invitees.includes(friend.id)" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5 9-10"/></svg>
                                </span>
                            </button>
                        </template>
                    </div>
                    <div class="border-t border-warmborder p-3 dark:border-[#4B3035]">
                        <button type="submit" class="btn-primary w-full" x-text="invitees.length ? @js(__('Create club and invite :n')).replace(':n', invitees.length) : @js(__('Create club'))"></button>
                    </div>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>

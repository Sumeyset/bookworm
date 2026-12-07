@php($editing = $book->exists)
<x-app-layout>
    <x-slot name="title">{{ $editing ? __('Edit “:title”', ['title' => $book->title]) : __('Add a book yourself') }} · Bookworm</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="$editing ? __('A book you added') : __('Not in the search?')" :title="$editing ? __('Edit book details') : __('Add a book yourself')"
            :subtitle="$editing ? __('Fix a typo, add a cover or more details. Changes show for every reader.') : __('Self-published, very new, or a local edition? Add it here and it joins Bookworm for every reader.')" />
    </x-slot>

    <div class="page-section">
        <form method="POST" action="{{ $editing ? route('books.update', $book) : route('books.store') }}" enctype="multipart/form-data"
              class="bw-card book-entry mx-auto grid max-w-4xl gap-8 p-6 sm:p-8 md:grid-cols-[13rem_minmax(0,1fr)]"
              x-data="{ preview: @js($book->cover_url ? $book->cover_src : null), title: @js(old('title', $book->title)), author: @js(old('author_name', $book->author_name)), removed: false }">
            @csrf
            @if ($editing) @method('PUT') @endif

            {{-- Cover --}}
            <div>
                <p class="text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Cover') }}</p>
                <label class="book-entry__cover mt-2" :class="preview && ! removed ? 'has-image' : ''">
                    <img x-show="preview && ! removed" :src="preview" alt="{{ __('Cover preview') }}" x-cloak>
                    <span class="book-entry__blank" x-show="! preview || removed">
                        <b x-text="title || @js(__('Your book'))"></b>
                        <small x-text="author || ''"></small>
                        <em>{{ __('📷 Add a cover photo') }}</em>
                    </span>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); removed = false; }">
                </label>
                <p class="mt-2 text-xs text-tan dark:text-[#c7a491]">{{ __('Optional. A photo of the front cover, JPG, PNG or WebP, up to 5 MB.') }}</p>
                @if ($editing && $book->cover_url)
                    <label class="mt-2 flex items-center gap-2 text-xs text-walnut dark:text-[#d4c2b9]">
                        <input type="checkbox" name="remove_cover" value="1" x-model="removed" class="rounded border-warmborder text-burgundy focus:ring-burgundy"> {{ __('Remove the cover') }}
                    </label>
                @endif
                <x-input-error :messages="$errors->get('cover')" class="mt-2" />
            </div>

            {{-- Details --}}
            <div class="space-y-5">
                <div>
                    <x-input-label for="title" :value="__('Title')" />
                    <x-text-input id="title" name="title" class="mt-1 block w-full" required maxlength="250" x-model="title" autofocus />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="author_name" :value="__('Author')" />
                    <x-text-input id="author_name" name="author_name" class="mt-1 block w-full" maxlength="250" x-model="author" :placeholder="__('First and last name')" />
                    <x-input-error :messages="$errors->get('author_name')" class="mt-2" />
                </div>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <x-input-label for="first_publish_year" :value="__('Year published')" />
                        <x-text-input id="first_publish_year" name="first_publish_year" type="number" inputmode="numeric" min="1" max="{{ now()->year + 2 }}" class="mt-1 block w-full" :value="old('first_publish_year', $book->first_publish_year)" />
                        <x-input-error :messages="$errors->get('first_publish_year')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="page_count" :value="__('Pages')" />
                        <x-text-input id="page_count" name="page_count" type="number" inputmode="numeric" min="1" max="20000" class="mt-1 block w-full" :value="old('page_count', $book->page_count)" />
                        <x-input-error :messages="$errors->get('page_count')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="isbn" :value="__('ISBN')" />
                        <x-text-input id="isbn" name="isbn" inputmode="numeric" class="mt-1 block w-full" :value="old('isbn', $book->isbn)" :placeholder="__('10 or 13 digits')" />
                        <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="description" :value="__('About the book')" />
                    <textarea id="description" name="description" rows="4" maxlength="2000" class="bw-input mt-1 block w-full" placeholder="{{ __('A sentence or two, no spoilers.') }}">{{ old('description', $book->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>

                @unless ($editing)
                    <fieldset>
                        <legend class="text-sm font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Put it on my shelf as') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($statuses as $key => $label)
                                <label class="book-entry__status">
                                    <input type="radio" name="status" value="{{ $key }}" class="sr-only" @checked(old('status', 'want_to_read') === $key)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </fieldset>
                @endunless

                <div class="flex flex-wrap items-center gap-3 border-t border-warmborder/60 pt-5 dark:border-white/10">
                    <button class="btn-primary">{{ $editing ? __('Save changes') : __('Add the book') }}</button>
                    <a href="{{ $editing ? route('books.show', $book) : route('books.index') }}" class="btn-ghost">{{ __('Cancel') }}</a>
                    @unless ($editing)
                        <p class="w-full text-xs text-tan dark:text-[#c7a491]">{{ __('Please add real books only. If it’s already on Bookworm, we’ll put that one on your shelf instead of making a copy.') }}</p>
                    @endunless
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

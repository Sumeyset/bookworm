<x-app-layout>
    <x-slot name="title">{{ __('Import your books · Bookworm') }}</x-slot>
    <x-slot name="header">
        <x-page-header :eyebrow="__('Bring your library')" :title="__('Import your books')" :subtitle="__('Move your shelves from Goodreads, StoryGraph, LibraryThing or any spreadsheet — statuses, ratings, reviews and finish dates included. You’ll see a preview before anything changes.')">
            <x-slot name="actions"><a href="{{ route('export') }}" class="btn-ghost" data-no-prefetch>{{ __('⬇ Download my books') }}</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="page-section grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="bw-card space-y-5 p-6 sm:p-8"
              x-data="{ name: '', over: false }">
            @csrf
            <label for="import-file"
                   class="flex cursor-pointer flex-col items-center justify-center rounded-3xl border-2 border-dashed px-6 py-14 text-center transition"
                   :class="over ? 'border-burgundy bg-rosetint/50' : 'border-warmborder hover:border-burgundy/40 dark:border-[#4B3035]'"
                   @dragover.prevent="over = true" @dragleave="over = false"
                   @drop.prevent="over = false; $refs.file.files = $event.dataTransfer.files; name = $event.dataTransfer.files[0]?.name || ''">
                <span class="text-5xl" aria-hidden="true">📚</span>
                <span class="mt-4 font-display text-3xl font-bold text-ink dark:text-[#F4E9E2]" x-text="name || @js(__('Drop your file here'))">{{ __('Drop your file here') }}</span>
                <span class="mt-1 text-sm text-tan">{{ __('CSV or tab-separated · or click to choose · up to 5 MB') }}</span>
                <input id="import-file" x-ref="file" type="file" name="file" accept=".csv,.tsv,.txt,text/csv,text/tab-separated-values" required class="sr-only" @change="name = $event.target.files[0]?.name || ''">
            </label>
            <x-input-error :messages="$errors->get('file')" />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-tan">{{ __('Nothing is saved until you confirm. Books already on your shelf are skipped.') }}</p>
                <button type="submit" class="btn-primary">{{ __('Preview import') }}</button>
            </div>
        </form>

        <aside class="space-y-5">
            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('From Goodreads') }}</h2>
                <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">
                    <li>{{ __('Open') }} <b>{{ __('My Books') }}</b> {{ __('on goodreads.com.') }}</li>
                    <li>{{ __('Choose') }} <b>{{ __('Import and export') }}</b> {{ __('(left side, under Tools).') }}</li>
                    <li>{{ __('Click') }} <b>{{ __('Export Library') }}</b>{{ __(', then download the CSV.') }}</li>
                </ol>
            </div>
            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('From StoryGraph') }}</h2>
                <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">
                    <li>{{ __('Open your') }} <b>{{ __('Preferences') }}</b> {{ __('on thestorygraph.com.') }}</li>
                    <li>{{ __('Under') }} <b>{{ __('Manage your data') }}</b>{{ __(', choose') }} <b>{{ __('Export StoryGraph library') }}</b>.</li>
                    <li>{{ __('Download the CSV from the email or page.') }}</li>
                </ol>
            </div>
            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('From LibraryThing') }}</h2>
                <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">
                    <li>{{ __('Go to') }} <b>{{ __('More → Import/Export') }}</b> {{ __('on librarything.com.') }}</li>
                    <li>{{ __('Choose') }} <b>{{ __('Export') }}</b> {{ __('and download the CSV or tab-delimited file.') }}</li>
                </ol>
            </div>
            <div class="bw-card p-5">
                <h2 class="font-serif text-xl font-semibold text-ink dark:text-[#F4E9E2]">{{ __('Your own spreadsheet') }}</h2>
                <p class="mt-2 text-sm leading-6 text-walnut dark:text-[#d4c2b9]">{{ __('Save it as CSV with a') }} <b>{{ __('Title') }}</b> {{ __('column. We also understand') }} <b>{{ __('Author') }}</b>, <b>ISBN</b>, <b>{{ __('Pages') }}</b>, <b>{{ __('Rating') }}</b> {{ __('(out of 5 or 10),') }} <b>{{ __('Status') }}</b> {{ __('(read, reading, to read),') }} <b>{{ __('Date read') }}</b> {{ __('and') }} <b>{{ __('Review') }}</b>.</p>
            </div>
        </aside>
    </div>
</x-app-layout>

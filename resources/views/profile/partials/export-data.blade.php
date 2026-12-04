<section class="space-y-4">
    <p class="text-sm leading-6 text-walnut dark:text-[#d4c2b9]">
        {{ __('Your reading belongs to you. Download every book on your shelves — with statuses, ratings, reviews, notes and dates — as a spreadsheet that other reading apps can import too. Or download everything: your shelf, reviews, reading days, highlights, posts, comments, badges and photos.') }}
    </p>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('export') }}" class="btn-primary" data-no-prefetch>{{ __('⬇ Download my books (CSV)') }}</a>
        <a href="{{ route('export.everything') }}" class="btn-ghost" data-no-prefetch>{{ __('⬇ Download everything (ZIP)') }}</a>
        <a href="{{ route('import.show') }}" class="btn-ghost">{{ __('Import books') }}</a>
    </div>
</section>

<div class="mt-3 grid gap-3 sm:grid-cols-[4rem_minmax(0,1fr)_9rem]">
    <label class="text-xs font-semibold text-tan">{{ __('Emoji') }}<input name="emoji" value="{{ $shop->emoji }}" maxlength="8" class="bw-input mt-1 w-full py-2 text-sm"></label>
    <label class="text-xs font-semibold text-tan">{{ __('Name') }}<input name="name" value="{{ $shop->name }}" required maxlength="80" class="bw-input mt-1 w-full py-2 text-sm"></label>
    <label class="text-xs font-semibold text-tan">{{ __('Type') }}
        <select name="kind" class="bw-input mt-1 w-full py-2 text-sm">
            @foreach (\App\Models\Bookshop::KINDS as $key => $label)<option value="{{ $key }}" @selected($shop->kind === $key)>{{ __($label) }}</option>@endforeach
        </select>
    </label>
</div>
<label class="mt-3 block text-xs font-semibold text-tan">{{ __('Link (use {query}, {isbn}, {title}, {author}, {code})') }}<input name="url" value="{{ $shop->url }}" required maxlength="500" placeholder="{{ __('https://shop.example/search?q={query}') }}" class="bw-input mt-1 w-full py-2 text-sm font-mono"></label>
<div class="mt-3 grid gap-3 sm:grid-cols-3">
    <label class="text-xs font-semibold text-tan">{{ __('Search link if no ISBN / code') }}<input name="search_url" value="{{ $shop->search_url }}" maxlength="500" class="bw-input mt-1 w-full py-2 text-sm font-mono"></label>
    <label class="text-xs font-semibold text-tan">{{ __('Affiliate code') }}<input name="affiliate_code" value="{{ $shop->affiliate_code }}" maxlength="120" placeholder="{{ __('e.g. yourtag-20') }}" class="bw-input mt-1 w-full py-2 text-sm"></label>
    <label class="text-xs font-semibold text-tan">{{ __('Countries (empty = everywhere)') }}<input name="countries" value="{{ implode(', ', $shop->countries ?? []) }}" placeholder="{{ __('AZ, TR') }}" class="bw-input mt-1 w-full py-2 text-sm"></label>
</div>
<div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-walnut dark:text-[#d4c2b9]">
    <label class="flex items-center gap-2"><input type="checkbox" name="is_partner" value="1" @checked($shop->is_partner) class="rounded border-warmborder text-burgundy"> {{ __('Partner (shown first)') }}</label>
    <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($shop->active) class="rounded border-warmborder text-burgundy"> {{ __('Shown to readers') }}</label>
    <label class="flex items-center gap-2">{{ __('Order') }} <input name="sort" type="number" min="0" max="1000" value="{{ $shop->sort }}" class="bw-input w-20 py-1.5 text-sm"></label>
</div>

<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Bookshop;
use App\Models\BookshopClick;
use App\Support\AdminLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookshopController extends Controller
{
    /** /go/{shop}/{book}: count the click (no reader stored), then send the reader to the shop. */
    public function go(Request $request, Bookshop $bookshop, Book $book): RedirectResponse
    {
        abort_unless(config('bookworm.bookshop_links') && $bookshop->active, 404);
        BookshopClick::create(['bookshop_id' => $bookshop->id, 'book_id' => $book->id, 'country' => Bookshop::countryOf($request->user())]);

        return redirect()->away($bookshop->linkFor($book));
    }

    /* ---------------- admin ---------------- */

    public function index(): View
    {
        $since = now()->subDays(30);

        return view('admin.bookshops', [
            'shops' => Bookshop::withCount(['clicks', 'clicks as recent_clicks' => fn ($q) => $q->where('created_at', '>=', $since)])
                ->orderByDesc('is_partner')->orderBy('sort')->get(),
            'topCountries' => BookshopClick::where('created_at', '>=', $since)->whereNotNull('country')
                ->selectRaw('country, count(*) as total')->groupBy('country')->orderByDesc('total')->limit(5)->pluck('total', 'country'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $shop = Bookshop::create($this->validated($request));
        AdminLog::record('add shop', $shop->name);

        return back()->with('status', __('Shop added.'));
    }

    public function update(Request $request, Bookshop $bookshop): RedirectResponse
    {
        $bookshop->update($this->validated($request));
        AdminLog::record('edit shop', $bookshop->name);

        return back()->with('status', '“' . $bookshop->name . '” saved.');
    }

    public function destroy(Bookshop $bookshop): RedirectResponse
    {
        $bookshop->delete();
        AdminLog::record('remove shop', $bookshop->name);

        return back()->with('status', __('Shop removed.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'emoji' => ['nullable', 'string', 'max:8'],
            'kind' => ['required', Rule::in(array_keys(Bookshop::KINDS))],
            'url' => ['required', 'string', 'max:500', 'starts_with:https://'],
            'search_url' => ['nullable', 'string', 'max:500', 'starts_with:https://'],
            'affiliate_code' => ['nullable', 'string', 'max:120'],
            'countries' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z]{2}(\s*,\s*[A-Za-z]{2})*$/'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], ['countries.regex' => __('Countries are two-letter codes separated by commas, like AZ, TR.'), 'url.starts_with' => __('Links must start with https://')]);
        $data['countries'] = filled($data['countries'] ?? null) ? array_values(array_unique(array_map(fn ($c) => strtoupper(trim($c)), explode(',', $data['countries'])))) : null;
        $data['emoji'] = ($data['emoji'] ?? null) ?: '🛍️';
        $data['sort'] = $data['sort'] ?? 100;
        $data['is_partner'] = $request->boolean('is_partner');
        $data['active'] = $request->boolean('active');

        return $data;
    }
}

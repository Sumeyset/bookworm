<?php

namespace App\Http\Controllers;

use App\Models\SponsoredBook;
use App\Support\AdminLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Sponsored book picks: the click-through, and the admin page to manage them. */
class SponsoredBookController extends Controller
{
    /** Count the click (no reader stored) and go on to the book. */
    public function go(SponsoredBook $sponsoredBook): RedirectResponse
    {
        abort_unless($sponsoredBook->isLive(), 404);
        $sponsoredBook->increment('clicks');

        return $sponsoredBook->url ? redirect()->away($sponsoredBook->url) : redirect()->route('books.show', $sponsoredBook->book_id);
    }

    public function index(): View
    {
        return view('admin.sponsored', [
            'picks' => SponsoredBook::with('book')->orderByDesc('ends_on')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pick = SponsoredBook::create($this->validated($request));
        AdminLog::record('add sponsored book', $pick->sponsor, $pick->book?->title);

        return back()->with('status', __('Sponsored book added.'));
    }

    public function update(Request $request, SponsoredBook $sponsoredBook): RedirectResponse
    {
        $sponsoredBook->update($this->validated($request));
        AdminLog::record('edit sponsored book', $sponsoredBook->sponsor, $sponsoredBook->book?->title);

        return back()->with('status', __('Saved.'));
    }

    public function destroy(SponsoredBook $sponsoredBook): RedirectResponse
    {
        $sponsoredBook->delete();
        AdminLog::record('remove sponsored book', $sponsoredBook->sponsor);

        return back()->with('status', __('Sponsored book removed.'));
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'sponsor' => ['required', 'string', 'max:120'],
            'blurb' => ['nullable', 'string', 'max:240'],
            'url' => ['nullable', 'url:https', 'max:500'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        return $validated + ['active' => $request->boolean('active')];
    }
}

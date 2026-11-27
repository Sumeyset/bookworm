<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Download my books": your whole shelf as a CSV that other reading apps (and Bookworm's import) understand. */
class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();
        $reviews = Review::where('user_id', $user->id)->get()->keyBy('book_id');
        $statuses = ['read' => 'read', 'reading' => 'currently-reading', 'want_to_read' => 'to-read'];

        return response()->streamDownload(function () use ($user, $reviews, $statuses) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Title', 'Author', 'ISBN13', 'My Rating', 'Exclusive Shelf', 'Date Read', 'Date Added', 'My Review', 'Private Notes', 'Bookshelves', 'Number of Pages', 'Current Page', 'Year Published', 'Format']);
            $user->shelfItems()->with('book')->orderBy('id')->chunk(200, function ($items) use ($out, $reviews, $statuses) {
                foreach ($items as $item) {
                    if (! $item->book) {
                        continue;
                    }
                    $review = $reviews[$item->book_id] ?? null;
                    fputcsv($out, array_map(fn ($v) => self::safe($v), [
                        $item->book->title,
                        $item->book->author_name,
                        $item->book->isbn,
                        $review?->rating,
                        $statuses[$item->status] ?? $item->status,
                        $item->read_at?->format('Y/m/d'),
                        $item->created_at?->format('Y/m/d'),
                        $review?->body,
                        $item->note,
                        $item->shelf_name,
                        $item->total_pages ?: $item->book->page_count,
                        $item->current_page,
                        $item->book->first_publish_year,
                        $item->format,
                    ]));
                }
            });
            fclose($out);
        }, 'bookworm-' . $user->username . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stop spreadsheet apps from running a cell as a formula. */
    private static function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'" . $value : $value;
    }
}

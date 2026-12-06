<?php

namespace App\Http\Controllers;

use App\Models\BookPdfHighlight;
use App\Models\Comment;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Download my books": your whole shelf as a CSV that other reading apps (and Bookworm's import) understand. */
class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            self::writeShelfCsv($out, $user);
            fclose($out);
        }, 'bookworm-' . $user->username . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** "Download everything": one ZIP with the shelf, reviews, reading days, highlights, posts, comments, badges and photos. */
    public function everything(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $path = tempnam(sys_get_temp_dir(), 'bw-export');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::OVERWRITE);

        $csv = fopen('php://temp', 'w+');
        self::writeShelfCsv($csv, $user);
        rewind($csv);
        $zip->addFromString('shelf.csv', stream_get_contents($csv));
        fclose($csv);

        $json = fn (string $name, $data) => $zip->addFromString($name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $json('account.json', [
            'name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'bio' => $user->bio,
            'joined' => $user->created_at?->toIso8601String(), 'timezone' => $user->timezone,
            'private_account' => (bool) $user->is_private, 'yearly_goal' => $user->yearly_reading_goal,
            'acorns' => $user->acorns, 'pro_until' => $user->pro_until?->toIso8601String(),
        ]);
        $json('reviews.json', Review::with('book:id,title,author_name')->where('user_id', $user->id)->get()
            ->map(fn ($r) => ['book' => $r->book?->title, 'author' => $r->book?->author_name, 'rating' => $r->rating, 'review' => $r->body, 'moods' => $r->moods, 'pace' => $r->pace, 'date' => $r->created_at?->toIso8601String()]));
        $json('reading-days.json', $user->readingSessions()->with('book:id,title')->orderBy('read_on')->get()
            ->map(fn ($s) => ['date' => $s->read_on?->toDateString(), 'book' => $s->book?->title, 'pages' => $s->pages_read, 'minutes' => $s->minutes]));
        $json('highlights.json', BookPdfHighlight::with('bookPdf.book:id,title')->where('user_id', $user->id)->orderBy('id')->get()
            ->map(fn ($h) => ['book' => $h->bookPdf?->book?->title, 'page' => $h->page_number, 'text' => $h->text, 'date' => $h->created_at?->toIso8601String()]));
        $json('posts.json', $user->posts()->with(['book:id,title', 'photos'])->orderBy('id')->get()
            ->map(fn ($p) => ['type' => $p->type, 'text' => $p->body, 'quote' => $p->quote_text, 'quote_page' => $p->quote_page, 'book' => $p->book?->title,
                'photos' => $p->photos->map(fn ($photo) => 'photos/' . basename($photo->path))->all(), 'date' => $p->created_at?->toIso8601String()]));
        $json('comments.json', Comment::where('user_id', $user->id)->orderBy('id')->get()
            ->map(fn ($c) => ['text' => $c->body, 'date' => $c->created_at?->toIso8601String()]));
        $json('badges.json', $user->badges()->orderBy('id')->get()->map(fn ($b) => ['badge' => $b->name, 'emoji' => $b->emoji, 'about' => $b->description, 'date' => $b->created_at?->toIso8601String()]));

        $public = Storage::disk('public');
        if ($user->profile_photo_path && $public->exists($user->profile_photo_path)) {
            $zip->addFile($public->path($user->profile_photo_path), 'photos/profile-' . basename($user->profile_photo_path));
        }
        foreach ($user->posts()->with('photos')->get()->flatMap->photos as $photo) {
            if ($public->exists($photo->path)) {
                $zip->addFile($public->path($photo->path), 'photos/' . basename($photo->path));
            }
        }
        $zip->addFromString('README.txt', 'Your Bookworm data, downloaded ' . now()->toDayDateTimeString() . ".\n\nshelf.csv works in spreadsheets and can be imported into Bookworm or other reading apps.\nThe .json files hold your reviews, reading days, highlights, posts, comments and badges.\nPDFs and EPUBs you uploaded are not included; download them from each book's page.\n");
        $zip->close();

        return response()->download($path, 'bookworm-' . $user->username . '-everything-' . now()->format('Y-m-d') . '.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /** The shelf as a CSV that other reading apps (and Bookworm's import) understand. */
    private static function writeShelfCsv($out, $user): void
    {
        $reviews = Review::where('user_id', $user->id)->get()->keyBy('book_id');
        $statuses = ['read' => 'read', 'reading' => 'currently-reading', 'want_to_read' => 'to-read'];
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
    }

    /** Stop spreadsheet apps from running a cell as a formula. */
    private static function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'" . $value : $value;
    }
}

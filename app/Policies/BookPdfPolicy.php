<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\BookPdf;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * A reader's uploaded PDF/EPUB is private: only its owner can open, annotate or delete it.
 * Anyone else gets a 404, so they can't even tell the file exists.
 */
class BookPdfPolicy
{
    public function open(User $user, BookPdf $bookPdf, Book $book): Response
    {
        return $bookPdf->book_id === $book->id && $bookPdf->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

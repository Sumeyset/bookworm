<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One click from a book page to a shop (no reader is stored: just the shop, the book and the country). */
class BookshopClick extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['bookshop_id', 'book_id', 'country'];
}

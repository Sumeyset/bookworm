<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReaderDrawing extends Model
{
    protected $fillable = ['user_id', 'book_pdf_id', 'page_key', 'stroke'];

    protected function casts(): array
    {
        return ['stroke' => 'array'];
    }

    public function bookPdf(): BelongsTo
    {
        return $this->belongsTo(BookPdf::class);
    }
}

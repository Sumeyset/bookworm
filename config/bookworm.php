<?php

return [

    /*
    | The Christmas season (month+day, MMDD). While it's on, the site dresses up for Christmas and
    | the Christmas things (the Christmas tree shelf, the Christmas set in the Acorn shop) are out;
    | the rest of the year they're packed away. BOOKWORM_CHRISTMAS=on|off forces it (e.g. to preview it).
    */
    'christmas' => [
        'from' => env('BOOKWORM_CHRISTMAS_FROM', '1201'),
        'to' => env('BOOKWORM_CHRISTMAS_TO', '0110'),
        'force' => env('BOOKWORM_CHRISTMAS'),
    ],

    /*
    | "Find a copy" shop links on book pages (Amazon, Libraff…) and their click tracking.
    | Off until the shop agreements are sorted out; BOOKSHOP_LINKS=true turns them back on.
    */
    'bookshop_links' => (bool) env('BOOKSHOP_LINKS', false),

    /*
    | The English daily quote from the ZenQuotes API. Off until its licence is checked;
    | Bookworm's own quote shelf is used instead.
    */
    'zenquotes' => (bool) env('BOOKWORM_ZENQUOTES', false),

];

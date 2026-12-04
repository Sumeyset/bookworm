<?php

namespace App\Http\Controllers;

use App\Support\ReadingInsights;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsightsController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('insights.show', [
            'insights' => ReadingInsights::for($request->user()),
            'pro' => $request->user()->isPro(),
        ]);
    }
}

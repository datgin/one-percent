<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ArticleExtractorService;

class ArticleController extends Controller
{
    protected $extractor;

    public function __construct(ArticleExtractorService $extractor)
    {
        $this->extractor = $extractor;
    }

    public function extract(Request $request)
    {
        $url = $request->query('url');

        if (!$url) {
            return view('articles.show');
        }

        try {
            $article = $this->extractor->extract($url);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return view('articles.show', $article);
    }
}

<?php

namespace App\Modules\SeoContent\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SeoContent\Services\SeoContentService;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function __construct(
        private readonly SeoContentService $seoContent,
    ) {}

    public function sitemap(): Response
    {
        return response($this->seoContent->buildSitemapXml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    public function robots(): Response
    {
        return response($this->seoContent->buildRobotsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

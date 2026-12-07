<?php

namespace App\Http\Controllers;

use App\Models\Affiliation;
use App\Models\Faq;
use App\Models\Page;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\ContentEnhancer;

class PageController extends Controller
{
    public function show(Page $page, ContentEnhancer $enhancer)
    {
        $seo = $this->seo()->forModel($page, $page->url())
            ->breadcrumbs(['Home' => url('/'), $page->title => null]);

        $data = ['page' => $page, 'body' => $enhancer->enhance($page->body, false)];

        switch ($page->template) {
            case 'about':
                $data['team'] = TeamMember::orderBy('sort')->get();
                $data['affiliations'] = Affiliation::orderBy('sort')->get();
                $data['testimonials'] = Testimonial::orderBy('sort')->take(3)->get();
                break;
            case 'faq':
                $data['faqs'] = Faq::orderBy('group')->orderBy('sort')->get()->groupBy('group');
                $seo->schema([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => Faq::orderBy('sort')->get()->map(fn ($f) => [
                        '@type' => 'Question', 'name' => $f->question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer],
                    ])->all(),
                ]);
                break;
        }

        $view = view()->exists('pages.templates.'.$page->template) ? 'pages.templates.'.$page->template : 'pages.templates.default';

        return view($view, $data);
    }
}

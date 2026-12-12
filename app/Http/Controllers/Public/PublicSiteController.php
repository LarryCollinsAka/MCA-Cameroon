<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Cms\Page;
use App\Services\Cms\ContentResolver;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;

/**
 * Renders the public website from CMS content.
 *
 * Controllers only look content up and pick a template. All wording,
 * menus, blocks and settings come from the database.
 */
class PublicSiteController extends Controller
{
    public function __construct(private readonly ContentResolver $content) {}

    public function home(string $locale): View|Response
    {
        $translation = $this->content->pageByKey('home', $locale);

        if ($translation === null) {
            $home = Page::query()->where('key', 'home')->first();

            return $this->unavailable($locale, $home ? $this->content->pageAlternates($home) : []);
        }

        return view('pages.public.home', $this->pageData($translation->page, $translation, $locale));
    }

    public function page(string $locale, string $path): View|Response|RedirectResponse
    {
        $translation = $this->content->pageBySlug(trim($path, '/'), $locale);

        if ($translation === null) {
            abort(404);
        }

        if ($translation->page->key === 'home') {
            return redirect()->route('public.home', ['locale' => $locale]);
        }

        return view('pages.public.page', $this->pageData($translation->page, $translation, $locale));
    }

    public function sitemap(string $locale): View
    {
        return view('pages.public.sitemap', [
            'locale' => $locale,
            'pages' => $this->content->publishedPages($locale),
            'alternates' => collect(Locales::codes())
                ->mapWithKeys(fn (string $code) => [$code => route('public.sitemap', ['locale' => $code])])
                ->all(),
        ]);
    }

    public function newsIndex(Request $request, string $locale): View
    {
        return $this->postIndex($request, $locale, 'news', ContentResolver::NEWS_TYPES);
    }

    public function newsShow(string $locale, string $slug): View
    {
        return $this->postShow($locale, $slug, 'news', ContentResolver::NEWS_TYPES, 'public.news.show');
    }

    public function blogIndex(Request $request, string $locale): View
    {
        return $this->postIndex($request, $locale, 'blog', ContentResolver::BLOG_TYPES);
    }

    public function blogShow(string $locale, string $slug): View
    {
        return $this->postShow($locale, $slug, 'blog', ContentResolver::BLOG_TYPES, 'public.blog.show');
    }

    /** @param list<string> $types */
    private function postIndex(Request $request, string $locale, string $section, array $types): View
    {
        $filter = $request->query('type');
        $activeTypes = in_array($filter, $types, true) ? [$filter] : $types;

        return view('pages.public.posts-index', [
            'locale' => $locale,
            'section' => $section,
            'filter' => in_array($filter, $types, true) ? $filter : null,
            'types' => $types,
            'posts' => $this->content->paginatePosts($locale, $activeTypes),
            'alternates' => collect(Locales::codes())
                ->mapWithKeys(fn (string $code) => [$code => route("public.{$section}.index", ['locale' => $code])])
                ->all(),
        ]);
    }

    /** @param list<string> $types */
    private function postShow(string $locale, string $slug, string $section, array $types, string $routeName): View
    {
        $translation = $this->content->post($slug, $locale, $types);

        if ($translation === null) {
            abort(404);
        }

        return view('pages.public.post', [
            'locale' => $locale,
            'section' => $section,
            'translation' => $translation,
            'post' => $translation->post,
            'alternates' => $this->content->postAlternates($translation->post, $routeName),
        ]);
    }

    /** @return array<string, mixed> */
    private function pageData(Page $page, $translation, string $locale): array
    {
        return [
            'locale' => $locale,
            'page' => $page,
            'translation' => $translation,
            'blocks' => $this->content->blocksFor($page, $locale),
            'alternates' => $this->content->pageAlternates($page),
            'content' => $this->content,
        ];
    }

    /** A language has no published version of this page: say so, never fall back. */
    /** @param array<string, string> $alternates */
    private function unavailable(string $locale, array $alternates): Response
    {
        return response()->view('pages.public.unavailable', [
            'locale' => $locale,
            'alternates' => $alternates,
        ], 404);
    }
}

<?php

namespace App\Modules\Help\Http\Controllers;

use App\Modules\Archive\Services\DocumentManager;
use App\Modules\Help\Models\HelpArticle;
use App\Modules\Help\Models\HelpArticleStep;
use App\Modules\Help\Models\HelpCategory;
use App\Modules\Help\Models\HelpTutorialProgress;
use App\Modules\Help\Services\HelpManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class HelpController
{
    public function __construct(private HelpManager $manager, private DocumentManager $documents)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $type = array_key_exists($type, HelpArticle::typeLabels()) ? $type : '';

        $query = HelpArticle::visibleTo($user)->with('category')->where('status', HelpArticle::PUBLISHED);

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('body', 'like', $like)
                    ->orWhereHas('steps', fn ($s) => $s->where('title', 'like', $like)->orWhere('body', 'like', $like));
            });
        }

        $articles = $query->orderBy('sort_order')->orderBy('title')->get();

        $progress = HelpTutorialProgress::where('user_id', $user->id)->where('tutorial_key', HelpArticle::TOUR)->value('status');
        $tour = HelpArticle::visibleTo($user)->where('tour_key', HelpArticle::TOUR)->where('status', HelpArticle::PUBLISHED)->first();

        return view('help.index', [
            'search' => $search, 'type' => $type,
            'articles' => $articles,
            'grouped' => $articles->groupBy('category_id'),
            'categories' => HelpCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'tour' => $tour, 'tourStatus' => $progress,
        ]);
    }

    public function show(Request $request, HelpArticle $article): View
    {
        abort_unless($article->canBeSeenBy($request->user()), 404);

        $article->load(['category', 'steps']);

        return view('help.show', [
            'article' => $article,
            'isTour' => $article->tour_key === HelpArticle::TOUR,
            'tourStatus' => HelpTutorialProgress::where('user_id', $request->user()->id)->where('tutorial_key', HelpArticle::TOUR)->value('status'),
        ]);
    }

    /** Gambar langkah. Tidak dicatat di log akses arsip supaya log tidak penuh oleh tampilan gambar. */
    public function stepImage(Request $request, HelpArticle $article, HelpArticleStep $step): Response
    {
        abort_unless($article->canBeSeenBy($request->user()), 404);
        abort_unless((int) $step->article_id === (int) $article->id, 404);

        $version = $step->document?->currentVersion;
        abort_if($version === null || ! $version->canPreview(), 404);

        $disk = $this->documents->disk();
        abort_unless($disk->exists($version->storage_key), 404);

        return $disk->response($version->storage_key, 'langkah-'.$step->id.'.'.pathinfo($version->storage_key, PATHINFO_EXTENSION), [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ], 'inline');
    }

    /** Tautan tetap untuk tur pengenalan (dipakai banner). */
    public function tour(Request $request): RedirectResponse
    {
        $tour = HelpArticle::visibleTo($request->user())->where('tour_key', HelpArticle::TOUR)->where('status', HelpArticle::PUBLISHED)->first();

        return $tour ? redirect()->route('help.show', $tour) : redirect()->route('help.index');
    }

    public function completeTour(Request $request): RedirectResponse
    {
        $this->manager->markTour($request->user(), 'completed');

        return redirect()->route('help.index')->with('success', __('Tur pengenalan selesai. Kamu bisa membukanya lagi kapan saja dari Pusat Bantuan.'));
    }

    public function skipTour(Request $request): RedirectResponse
    {
        $this->manager->markTour($request->user(), 'skipped');

        return back()->with('success', __('Tur pengenalan dilewati. Kamu bisa membukanya lagi dari Pusat Bantuan.'));
    }
}

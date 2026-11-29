<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Modules\Reviews\Models\ServiceReview;
use App\Modules\Reviews\Services\ReviewManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController
{
    public function __construct(private ReviewManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $category = (string) $request->query('category', '');
        $rating = (int) $request->query('rating', 0);
        $filter = (string) $request->query('filter', '');

        // Statistik hanya menghitung ulasan yang terbit.
        $published = ServiceReview::where('status', ServiceReview::PUBLISHED);

        $overall = (clone $published)->selectRaw('COUNT(*) AS n, AVG(rating) AS avg_rating')->first();
        $distribution = (clone $published)->selectRaw('rating, COUNT(*) AS n')->groupBy('rating')->pluck('n', 'rating');
        $byCategory = (clone $published)->selectRaw('service_category, COUNT(*) AS n, AVG(rating) AS avg_rating')->groupBy('service_category')->get()->keyBy('service_category');
        $byMonth = (clone $published)
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(5))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n, AVG(rating) AS avg_rating")
            ->groupBy('ym')->orderBy('ym')->get();
        $needFollowUp = (clone $published)->where('rating', '<=', ServiceReview::LOW)->whereNull('follow_up_note')->count();

        $query = ServiceReview::with(['customer', 'recorder', 'moderator', 'followUpBy']);

        if (array_key_exists($category, ServiceReview::categoryLabels())) {
            $query->where('service_category', $category);
        } else {
            $category = '';
        }

        if ($rating >= 1 && $rating <= 5) {
            $query->where('rating', $rating);
        } else {
            $rating = 0;
        }

        if ($filter === 'followup') {
            $query->where('status', ServiceReview::PUBLISHED)->where('rating', '<=', ServiceReview::LOW)->whereNull('follow_up_note');
        } elseif ($filter === 'hidden') {
            $query->where('status', ServiceReview::HIDDEN);
        } else {
            $filter = '';
        }

        return view('reviews.index', [
            'reviews' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'overall' => $overall, 'distribution' => $distribution, 'byCategory' => $byCategory, 'byMonth' => $byMonth,
            'needFollowUp' => $needFollowUp,
            'category' => $category, 'rating' => $rating, 'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        return view('reviews.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_code' => ['required', 'string', 'max:30'],
            'service_category' => ['required', Rule::in(array_keys(ServiceReview::categoryLabels()))],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'intake_code' => ['nullable', 'string', 'max:30'],
        ], [
            'member_code.required' => __('Kode nasabah wajib diisi.'),
            'service_category.required' => __('Kategori layanan wajib dipilih.'),
            'rating.required' => __('Nilai wajib dipilih.'),
            'rating.between' => __('Nilai harus 1 sampai 5.'),
        ]);

        $this->manager->create($request->user(), $data);

        $next = $request->user()->hasPermission('reviews.view') ? 'reviews.index' : 'reviews.create';

        return redirect()->route($next)->with('success', __('Ulasan tersimpan.'));
    }

    public function hide(Request $request, ServiceReview $review): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->hide($review, $request->user(), $data['reason']);

        return back()->with('success', __('Ulasan disembunyikan.'));
    }

    public function restore(Request $request, ServiceReview $review): RedirectResponse
    {
        $this->manager->restore($review, $request->user());

        return back()->with('success', __('Ulasan ditampilkan kembali.'));
    }

    public function followUp(Request $request, ServiceReview $review): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']], ['note.required' => __('Catatan tindak lanjut wajib diisi.')]);

        $this->manager->followUp($review, $request->user(), $data['note']);

        return back()->with('success', __('Tindak lanjut dicatat.'));
    }
}

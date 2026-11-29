<?php

namespace App\Modules\Search\Http\Controllers;

use App\Modules\Search\Models\SearchHistory;
use App\Modules\Search\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController
{
    public function __construct(private SearchService $search)
    {
    }

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $group = (string) $request->query('group', '');
        $group = array_key_exists($group, SearchService::groupLabels()) ? $group : '';
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $results = [];
        $tooShort = $term !== '' && mb_strlen($term) < SearchService::MIN_LENGTH;

        if ($term !== '' && ! $tooShort) {
            $results = $this->search->search($request->user(), $term, $group ?: null, $from ?: null, $to ?: null);
            SearchHistory::remember($request->user()->id, mb_substr($term, 0, 120));
        }

        return view('search.index', [
            'term' => $term, 'group' => $group, 'from' => $from, 'to' => $to,
            'results' => $results, 'tooShort' => $tooShort,
            'history' => SearchHistory::recent($request->user()->id),
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        return response()->json(['items' => mb_strlen($term) < SearchService::MIN_LENGTH ? [] : $this->search->suggest($request->user(), $term)]);
    }

    public function clearHistory(Request $request): RedirectResponse
    {
        SearchHistory::where('user_id', $request->user()->id)->delete();

        return redirect()->route('search.index')->with('success', __('Riwayat pencarian dihapus.'));
    }
}

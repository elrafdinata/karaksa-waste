<?php

namespace App\Modules\SystemAdministration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemAdministration\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Halaman baca-saja untuk Audit Log (Spesifikasi 10.3). Tidak ada aksi ubah/hapus.
 * Akses dijaga di route: can:audit.view.
 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'action' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', 'string', 'max:50'],
            'actor' => ['nullable', 'string', 'max:100'],
        ], [
            'from.date_format' => 'Format tanggal awal tidak valid.',
            'to.date_format' => 'Format tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $query = AuditLog::query()->with('actor:id,name,username')->orderByDesc('id');

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', Carbon::createFromFormat('Y-m-d', $filters['from'])->startOfDay());
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', Carbon::createFromFormat('Y-m-d', $filters['to'])->endOfDay());
        }

        if (! empty($filters['module'])) {
            $query->where('module', $filters['module']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', 'like', '%'.$this->escapeLike($filters['action']).'%');
        }

        if (! empty($filters['actor'])) {
            $term = '%'.$this->escapeLike($filters['actor']).'%';
            $query->whereHas('actor', fn ($a) => $a->where('username', 'like', $term)->orWhere('name', 'like', $term));
        }

        return view('audit.index', [
            'logs' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'filters' => $filters,
        ]);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}

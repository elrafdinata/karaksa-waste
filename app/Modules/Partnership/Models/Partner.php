<?php

namespace App\Modules\Partnership\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['partner_code', 'name', 'type', 'contact_phone', 'contact_email', 'pic_name', 'address', 'status', 'created_by'])]
class Partner extends Model
{
    public function partnerships(): HasMany
    {
        return $this->hasMany(Partnership::class);
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return [
            'pemerintah' => __('Instansi pemerintah'),
            'perusahaan' => __('Perusahaan'),
            'lembaga' => __('Lembaga atau organisasi'),
            'kampus' => __('Kampus atau DPL'),
            'perorangan' => __('Perorangan'),
            'lainnya' => __('Lainnya'),
        ];
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? (string) $this->type;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}

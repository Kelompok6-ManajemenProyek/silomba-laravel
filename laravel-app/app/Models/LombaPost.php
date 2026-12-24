<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LombaPost extends Model
{
    use SoftDeletes;

    protected $table = 'lomba_post';

    protected $guarded = ['id'];

    public const JENIS = [
        'pengumuman' => 'Pengumuman',
        'hasil_seleksi' => 'Hasil Seleksi',
        'pemenang' => 'Pemenang',
        'sertifikat' => 'Sertifikat',
        'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'disembunyikan' => 'boolean',
            'tinjau_diminta' => 'boolean',
            'diperbarui_at' => 'datetime',
            'disembunyikan_at' => 'datetime',
        ];
    }

    public function lomba(): BelongsTo
    {
        return $this->belongsTo(Lomba::class, 'lomba_id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PostItem::class, 'post_id')->orderBy('urutan');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(PostLampiran::class, 'post_id');
    }

    public function scopePublik(Builder $query): Builder
    {
        return $query->where('disembunyikan', false);
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}

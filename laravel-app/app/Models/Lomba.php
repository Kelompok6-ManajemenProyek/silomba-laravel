<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lomba extends Model
{
    protected $table = 'lomba';

    protected $guarded = ['id'];

    public const STATUS = [
        'menunggu' => 'Menunggu Verifikasi',
        'ditolak' => 'Ditolak',
        'disetujui' => 'Disetujui - Perlu Dilengkapi',
        'siap_publikasi' => 'Menunggu Publikasi AKAMA',
        'dipublikasikan' => 'Dipublikasikan',
        'selesai' => 'Selesai',
    ];

    /** Kolom isi halaman utama yang boleh diubah (dipakai untuk riwayat perubahan). */
    public const FIELD_ISI = [
        'judul' => 'Judul', 'penyelenggara' => 'Penyelenggara', 'kategori' => 'Kategori',
        'tingkat' => 'Tingkat', 'deskripsi' => 'Deskripsi', 'persyaratan' => 'Persyaratan',
        'lokasi' => 'Lokasi', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai',
        'deadline_pendaftaran' => 'Deadline pendaftaran', 'tanggal_pengumuman' => 'Tanggal pengumuman hasil',
        'link_pendaftaran' => 'Link pendaftaran', 'link_panduan' => 'Link panduan',
        'kontak_person' => 'Kontak person',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'deadline_pendaftaran' => 'date',
            'tanggal_pengumuman' => 'date',
            'disembunyikan' => 'boolean',
            'pendaftar_diunggah_at' => 'datetime',
            'dipublikasikan_at' => 'datetime',
            'selesai_at' => 'datetime',
            'diperbarui_at' => 'datetime',
            'pengingat_selesai_at' => 'datetime',
        ];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(LombaLampiran::class, 'lomba_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(LombaPost::class, 'lomba_id');
    }

    /** Lomba yang boleh dilihat publik. */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->whereIn('status', ['dipublikasikan', 'selesai'])->where('disembunyikan', false);
    }

    public function isTampil(): bool
    {
        return in_array($this->status, ['dipublikasikan', 'selesai'], true) && ! $this->disembunyikan;
    }

    /** Publik hanya melihat lomba tayang; AKAMA dan PIC pemilik boleh melihat (pratinjau) kapan saja. */
    public function bisaDilihatOleh(?User $user): bool
    {
        return $this->isTampil() || ($user && ($user->isAkama() || $user->id === $this->pic_id));
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'ditolak' => 'badge-ditolak',
            'dipublikasikan', 'selesai' => 'badge-success',
            'siap_publikasi' => 'badge-info',
            default => 'badge-menunggu',
        };
    }

    /** dibuka | berlangsung | selesai */
    public function fase(): string
    {
        if ($this->status === 'selesai') {
            return 'selesai';
        }

        return today()->lte($this->deadline_pendaftaran) ? 'dibuka' : 'berlangsung';
    }

    public function faseLabel(): string
    {
        return ['dibuka' => 'Pendaftaran Dibuka', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai'][$this->fase()];
    }

    public function pendaftaranDibuka(): bool
    {
        return $this->status === 'dipublikasikan'
            && filled($this->link_pendaftaran)
            && today()->lte($this->deadline_pendaftaran);
    }

    public function punyaPostHasil(): bool
    {
        return $this->posts()->where('jenis', 'hasil_seleksi')->where('disembunyikan', false)->exists();
    }

    /** Kondisi pengumuman hasil: null | menunggu | terlambat | tersedia */
    public function kondisiPengumuman(): ?string
    {
        if (! $this->tanggal_pengumuman) {
            return null;
        }
        if ($this->punyaPostHasil()) {
            return 'tersedia';
        }

        return today()->lte($this->tanggal_pengumuman) ? 'menunggu' : 'terlambat';
    }

    public function bisaDitandaiSelesai(): ?string
    {
        if ($this->status !== 'dipublikasikan') {
            return 'Lomba harus berstatus dipublikasikan.';
        }
        if (today()->lte($this->tanggal_selesai)) {
            return 'Lomba baru bisa ditandai selesai setelah tanggal selesai ('.$this->tanggal_selesai->format('d/m/Y').') lewat.';
        }
        if (! \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $this->id)->exists()) {
            return 'Unggah daftar peserta lolos terlebih dahulu.';
        }

        return null;
    }
}

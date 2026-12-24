<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Satu-satunya sumber struktur database SILOMBA.
 * Jalankan: php artisan migrate --seed
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('username', 50)->unique();
            $table->string('email', 150)->unique();
            $table->string('no_whatsapp', 25)->nullable();
            $table->string('organisasi', 200)->nullable();
            $table->text('alasan')->nullable();
            $table->string('nim', 30)->nullable();
            $table->string('foto')->nullable();
            $table->string('password');
            $table->string('role', 10)->default('pic');                 // akama | pic
            $table->string('status', 15)->default('menunggu');          // menunggu | aktif | ditolak | nonaktif
            $table->text('catatan_status')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('lomba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pic_id')->constrained('users');
            $table->string('judul', 200);
            $table->string('penyelenggara', 200);
            $table->string('kategori', 100)->nullable();
            $table->string('tingkat', 50)->nullable();
            $table->text('deskripsi');
            $table->text('persyaratan')->nullable();
            $table->string('lokasi', 255)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('deadline_pendaftaran');
            $table->date('tanggal_pengumuman')->nullable();
            $table->string('poster')->nullable();
            $table->string('link_pendaftaran', 500)->nullable();
            $table->string('link_panduan', 500)->nullable();
            $table->string('kontak_person', 255)->nullable();
            // menunggu | ditolak | disetujui | siap_publikasi | dipublikasikan | selesai
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan_verifikasi')->nullable();
            $table->unsignedInteger('jumlah_pendaftar')->nullable();
            $table->timestamp('pendaftar_diunggah_at')->nullable();
            $table->boolean('disembunyikan')->default(false);
            $table->text('alasan_disembunyikan')->nullable();
            $table->foreignId('disembunyikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dipublikasikan_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('diperbarui_at')->nullable();
            $table->timestamp('pengingat_selesai_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'disembunyikan']);
        });

        Schema::create('lomba_lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lomba_id')->constrained('lomba')->cascadeOnDelete();
            $table->string('nama_asli', 200);
            $table->string('path');
            $table->unsignedInteger('ukuran')->default(0);
            $table->timestamps();
        });

        Schema::create('lomba_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lomba_id')->constrained('lomba')->cascadeOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            // pengumuman | hasil_seleksi | pemenang | sertifikat | lainnya
            $table->string('jenis', 20)->default('pengumuman');
            $table->string('judul', 200);
            $table->text('isi')->nullable();
            $table->timestamp('diperbarui_at')->nullable();
            $table->boolean('disembunyikan')->default(false);
            $table->text('alasan_disembunyikan')->nullable();
            $table->foreignId('disembunyikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disembunyikan_at')->nullable();
            $table->boolean('tinjau_diminta')->default(false);
            $table->text('catatan_tinjau')->nullable();
            $table->text('jawaban_tinjau')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['lomba_id', 'jenis']);
        });

        Schema::create('post_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('lomba_post')->cascadeOnDelete();
            $table->unsignedInteger('urutan')->default(0);
            $table->string('nama', 200);
            $table->string('prodi', 200)->nullable();
            $table->string('peringkat', 100)->nullable();
        });

        Schema::create('post_lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('lomba_post')->cascadeOnDelete();
            $table->string('tipe', 5)->default('file');                  // file | link
            $table->string('judul', 200);
            $table->string('path')->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedInteger('ukuran')->default(0);
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 200);
            $table->text('pesan');
            $table->string('tautan', 255)->nullable();
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'dibaca_at']);
        });

        Schema::create('riwayat_tindakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('objek_tipe', 30)->nullable();
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['objek_tipe', 'objek_id']);
            $table->index('created_at');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->text('nilai')->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        foreach ([
            'sessions', 'password_reset_tokens', 'pengaturan', 'riwayat_tindakan', 'notifikasi',
            'post_lampiran', 'post_item', 'lomba_post', 'lomba_lampiran', 'lomba', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

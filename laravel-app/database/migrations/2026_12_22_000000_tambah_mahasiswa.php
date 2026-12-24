<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['peserta', 'sertifikat', 'lomba_simpan'] as $nama) {
            Schema::create($nama, function (Blueprint $t) use ($nama) {
                $t->id();
                $t->foreignId('lomba_id')->constrained('lomba')->cascadeOnDelete();
                if ($nama === 'peserta') {
                    $t->string('nim', 30)->nullable()->index();
                    $t->string('email', 150)->nullable()->index();
                    $t->string('nama', 200);
                    $t->string('prodi', 200)->nullable();
                } elseif ($nama === 'sertifikat') {
                    $t->string('kunci', 150)->index();   // NIM atau email (dari nama file)
                    $t->string('path');
                    $t->unique(['lomba_id', 'kunci']);
                } else {
                    $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                    $t->unique(['lomba_id', 'user_id']);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta');
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('lomba_simpan');
    }
};

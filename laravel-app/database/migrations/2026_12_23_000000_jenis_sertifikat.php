<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $t) {
            $t->string('jenis', 20)->default('peserta');
            $t->unique(['lomba_id', 'kunci', 'jenis']);
        });
        Schema::table('sertifikat', fn (Blueprint $t) => $t->dropUnique(['lomba_id', 'kunci']));
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $t) {
            $t->unique(['lomba_id', 'kunci']);
            $t->dropUnique(['lomba_id', 'kunci', 'jenis']);
            $t->dropColumn('jenis');
        });
    }
};

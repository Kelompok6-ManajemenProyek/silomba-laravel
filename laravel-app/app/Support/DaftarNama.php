<?php

namespace App\Support;

/**
 * Daftar nama dalam bentuk teks, satu baris satu orang:
 *   Nama | Prodi | Peringkat      (prodi dan peringkat boleh kosong)
 */
class DaftarNama
{
    public static function parse(?string $teks): array
    {
        $hasil = [];
        foreach (preg_split('/\R/u', (string) $teks) as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }
            $bagian = array_map('trim', explode('|', $baris));
            $nama = mb_substr($bagian[0] ?? '', 0, 200);
            if ($nama === '') {
                continue;
            }
            $hasil[] = [
                'nama' => $nama,
                'prodi' => ($bagian[1] ?? '') !== '' ? mb_substr($bagian[1], 0, 200) : null,
                'peringkat' => ($bagian[2] ?? '') !== '' ? mb_substr($bagian[2], 0, 100) : null,
            ];
        }

        return $hasil;
    }

    public static function keTeks(iterable $items): string
    {
        $baris = [];
        foreach ($items as $item) {
            $item = (object) $item;
            $kolom = [$item->nama, $item->prodi ?? '', $item->peringkat ?? ''];
            while (count($kolom) > 1 && end($kolom) === '') {
                array_pop($kolom);
            }
            $baris[] = implode(' | ', $kolom);
        }

        return implode("\n", $baris);
    }
}

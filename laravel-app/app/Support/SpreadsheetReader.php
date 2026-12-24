<?php

namespace App\Support;

use RuntimeException;
use XMLReader;
use ZipArchive;

/** Pembaca CSV dan XLSX sederhana tanpa pustaka tambahan. */
class SpreadsheetReader
{
    public const MAKS_BARIS = 5000;

    public static function namaSheet(string $path, string $ext): array
    {
        if ($ext !== 'xlsx') {
            return ['CSV'];
        }

        $zip = self::bukaZip($path);
        $sheets = self::daftarSheet($zip);
        $zip->close();

        return array_column($sheets, 'nama');
    }

    /** Mengembalikan daftar baris (baris pertama = judul kolom), paling banyak MAKS_BARIS + 1 baris. */
    public static function baca(string $path, string $ext, int $sheet = 0): array
    {
        return $ext === 'xlsx' ? self::bacaXlsx($path, $sheet) : self::bacaCsv($path);
    }

    private static function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }
        if (str_starts_with($isi, "\xEF\xBB\xBF")) {
            $isi = substr($isi, 3);
        }
        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }

        $barisPertama = strtok($isi, "\n") ?: '';
        $pemisah = ',';
        $terbanyak = -1;
        foreach ([',', ';', "\t"] as $kandidat) {
            $jumlah = substr_count($barisPertama, $kandidat);
            if ($jumlah > $terbanyak) {
                $terbanyak = $jumlah;
                $pemisah = $kandidat;
            }
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $isi);
        rewind($stream);

        $baris = [];
        while (($row = fgetcsv($stream, 0, $pemisah, '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $baris[] = array_map(fn ($sel) => trim((string) $sel), $row);
            if (count($baris) > self::MAKS_BARIS + 1) {
                break;
            }
        }
        fclose($stream);

        return $baris;
    }

    private static function bukaZip(string $path): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif, sehingga file Excel tidak bisa dibaca. Gunakan file CSV.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true || $zip->locateName('xl/workbook.xml') === false) {
            throw new RuntimeException('File bukan berkas Excel (.xlsx) yang valid.');
        }

        return $zip;
    }

    private static function daftarSheet(ZipArchive $zip): array
    {
        $workbook = @simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
        $rels = @simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
        if (! $workbook || ! $rels) {
            throw new RuntimeException('Struktur file Excel tidak dapat dibaca.');
        }

        $target = [];
        foreach ($rels->Relationship as $rel) {
            $target[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $hasil = [];
        foreach ($workbook->sheets->sheet as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $file = $target[$rid] ?? null;
            if ($file === null) {
                continue;
            }
            $file = ltrim($file, '/');
            $hasil[] = [
                'nama' => (string) $sheet['name'],
                'file' => str_starts_with($file, 'xl/') ? $file : 'xl/'.$file,
            ];
        }

        return $hasil;
    }

    private static function bacaXlsx(string $path, int $indeksSheet): array
    {
        $zip = self::bukaZip($path);
        $sheets = self::daftarSheet($zip);
        $sheet = $sheets[$indeksSheet] ?? $sheets[0] ?? null;
        if ($sheet === null || $zip->locateName($sheet['file']) === false) {
            $zip->close();
            throw new RuntimeException('Sheet tidak ditemukan di file Excel.');
        }

        $batas = 60 * 1024 * 1024;
        if (($zip->statName($sheet['file'])['size'] ?? 0) > $batas) {
            $zip->close();
            throw new RuntimeException('Isi sheet terlalu besar.');
        }

        $shared = self::sharedStrings($zip);

        $tmp = tempnam(sys_get_temp_dir(), 'sheet');
        file_put_contents($tmp, $zip->getFromName($sheet['file']));
        $zip->close();

        $reader = new XMLReader;
        $reader->open($tmp, null, LIBXML_NONET | LIBXML_COMPACT);
        $baris = [];
        try {
            while ($reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                    continue;
                }
                $row = simplexml_load_string($reader->readOuterXml());
                $nilai = [];
                $maks = -1;
                foreach ($row->c ?? [] as $c) {
                    $indeks = self::indeksKolom((string) $c['r']);
                    $tipe = (string) $c['t'];
                    if ($tipe === 's') {
                        $teks = $shared[(int) $c->v] ?? '';
                    } elseif ($tipe === 'inlineStr') {
                        $teks = '';
                        foreach ($c->is->t ?? [] as $t) {
                            $teks .= (string) $t;
                        }
                        foreach ($c->is->r ?? [] as $r) {
                            $teks .= (string) $r->t;
                        }
                    } else {
                        $teks = (string) $c->v;
                    }
                    $nilai[$indeks] = trim($teks);
                    $maks = max($maks, $indeks);
                }
                if ($maks < 0) {
                    continue;
                }
                $lengkap = [];
                for ($i = 0; $i <= $maks; $i++) {
                    $lengkap[] = $nilai[$i] ?? '';
                }
                if (implode('', $lengkap) === '') {
                    continue;
                }
                $baris[] = $lengkap;
                if (count($baris) > self::MAKS_BARIS + 1) {
                    break;
                }
            }
        } finally {
            $reader->close();
            @unlink($tmp);
        }

        return $baris;
    }

    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $dok = @simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        if (! $dok) {
            return [];
        }
        $hasil = [];
        foreach ($dok->si as $si) {
            $teks = '';
            if (isset($si->t)) {
                $teks = (string) $si->t;
            } else {
                foreach ($si->r as $r) {
                    $teks .= (string) $r->t;
                }
            }
            $hasil[] = $teks;
        }

        return $hasil;
    }

    private static function indeksKolom(string $ref): int
    {
        preg_match('/^[A-Z]+/i', $ref, $m);
        $huruf = strtoupper($m[0] ?? 'A');
        $n = 0;
        for ($i = 0, $len = strlen($huruf); $i < $len; $i++) {
            $n = $n * 26 + (ord($huruf[$i]) - 64);
        }

        return $n - 1;
    }
}

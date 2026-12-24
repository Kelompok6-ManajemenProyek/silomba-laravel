<?php

namespace App\Support;

/**
 * Pembuat PDF teks sederhana (A4, font Helvetica bawaan PDF), tanpa pustaka tambahan.
 * Cukup untuk rekap berupa judul, paragraf, dan tabel.
 */
class SimplePdf
{
    private const LEBAR = 595.28;

    private const TINGGI = 841.89;

    private const MARGIN = 40.0;

    private const LEAD = 1.35;

    /** Lebar karakter Helvetica (per 1000 unit), ASCII 32..126. */
    private const W = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** @var string[] */
    private array $halaman = [];

    private string $isi = '';

    private float $y = 0;

    private $kepala = null;

    private string $judulDokumen;

    public function __construct(string $judulDokumen = 'Dokumen')
    {
        $this->judulDokumen = $judulDokumen;
        $this->halamanBaru();
    }

    public function halamanBaru(): void
    {
        if ($this->isi !== '') {
            $this->halaman[] = $this->isi;
        }
        $this->isi = '';
        $this->y = self::TINGGI - self::MARGIN;
        if (is_callable($this->kepala)) {
            ($this->kepala)($this);
        }
    }

    /** Dipanggil di awal tiap halaman baru (setelah halaman pertama). */
    public function kepalaHalaman(callable $fungsi): void
    {
        $this->kepala = $fungsi;
    }

    public function lebarKonten(): float
    {
        return self::LEBAR - 2 * self::MARGIN;
    }

    public function jarak(float $pt): void
    {
        $this->y -= $pt;
    }

    public function judul(string $teks, float $ukuran = 16): void
    {
        $this->pastikanRuang($ukuran * self::LEAD + 6);
        $this->y -= $ukuran;
        $this->tulis(self::MARGIN, $this->y, $teks, $ukuran, true);
        $this->y -= 6;
    }

    public function paragraf(string $teks, float $ukuran = 10, bool $tebal = false): void
    {
        foreach ($this->bungkus($teks, $this->lebarKonten(), $ukuran, $tebal) as $baris) {
            $this->pastikanRuang($ukuran * self::LEAD);
            $this->y -= $ukuran * self::LEAD;
            $this->tulis(self::MARGIN, $this->y, $baris, $ukuran, $tebal);
        }
    }

    /**
     * @param  string[]  $kolom
     * @param  float[]  $lebar  proporsi lebar tiap kolom
     */
    public function barisTabel(array $kolom, array $lebar, bool $tebal = false, bool $latar = false, float $ukuran = 8.5): void
    {
        $total = array_sum($lebar);
        $px = array_map(fn ($l) => $l / $total * $this->lebarKonten(), $lebar);
        $pecah = [];
        $maks = 1;
        foreach ($kolom as $i => $teks) {
            $pecah[$i] = $this->bungkus((string) $teks, $px[$i] - 6, $ukuran, $tebal) ?: [''];
            $maks = max($maks, count($pecah[$i]));
        }
        $tinggi = $maks * $ukuran * self::LEAD + 6;
        $this->pastikanRuang($tinggi);

        $atas = $this->y;
        if ($latar) {
            $this->isi .= sprintf("0.90 0.93 0.98 rg %.2F %.2F %.2F %.2F re f 0 g\n", self::MARGIN, $atas - $tinggi, $this->lebarKonten(), $tinggi);
        }
        $x = self::MARGIN;
        foreach ($pecah as $i => $barisBaris) {
            $yy = $atas - 3;
            foreach ($barisBaris as $baris) {
                $yy -= $ukuran * self::LEAD;
                $this->tulis($x + 3, $yy + 2, $baris, $ukuran, $tebal);
            }
            $x += $px[$i];
        }
        $this->y = $atas - $tinggi;
        $this->isi .= sprintf("0.80 w 0.80 0.84 0.90 RG %.2F %.2F m %.2F %.2F l S 0 G\n", self::MARGIN, $this->y, self::MARGIN + $this->lebarKonten(), $this->y);
    }

    public function keluaran(): string
    {
        $semua = $this->halaman;
        if ($this->isi !== '') {
            $semua[] = $this->isi;
        }
        $jumlah = count($semua);

        $obj = [];
        $obj[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $kids[] = (6 + $i * 2).' 0 R';
        }
        $obj[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$jumlah.' >>';
        $obj[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $obj[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $obj[5] = '<< /Title ('.$this->esc($this->keAnsi($this->judulDokumen)).') /Producer (SILOMBA) >>';

        foreach ($semua as $i => $isi) {
            $footer = sprintf(
                "BT /F1 8 Tf 0.45 g %.2F %.2F Td (%s) Tj ET\n",
                self::MARGIN,
                22,
                $this->esc($this->keAnsi('SILOMBA - '.$this->judulDokumen.'   |   Halaman '.($i + 1).' dari '.$jumlah))
            );
            $stream = $isi.$footer;
            $filter = '';
            if (function_exists('gzcompress')) {
                $stream = gzcompress($stream);
                $filter = ' /Filter /FlateDecode';
            }
            $idHal = 6 + $i * 2;
            $idIsi = $idHal + 1;
            $obj[$idHal] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::LEBAR.' '.self::TINGGI.'] '
                .'/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$idIsi.' 0 R >>';
            $obj[$idIsi] = "<< /Length ".strlen($stream).$filter." >>\nstream\n".$stream."\nendstream";
        }

        $pdf = "%PDF-1.4\n";
        $offset = [];
        ksort($obj);
        foreach ($obj as $no => $isi) {
            $offset[$no] = strlen($pdf);
            $pdf .= $no." 0 obj\n".$isi."\nendobj\n";
        }
        $xref = strlen($pdf);
        $maks = max(array_keys($obj));
        $pdf .= "xref\n0 ".($maks + 1)."\n0000000000 65535 f \n";
        for ($n = 1; $n <= $maks; $n++) {
            $pdf .= sprintf("%010d 00000 n \n", $offset[$n] ?? 0);
        }
        $pdf .= "trailer\n<< /Size ".($maks + 1)." /Root 1 0 R /Info 5 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function pastikanRuang(float $tinggi): void
    {
        if ($this->y - $tinggi < self::MARGIN + 18) {
            $this->halamanBaru();
        }
    }

    private function tulis(float $x, float $y, string $teks, float $ukuran, bool $tebal): void
    {
        $this->isi .= sprintf(
            "BT /%s %.2F Tf 0.10 0.13 0.20 rg %.2F %.2F Td (%s) Tj ET\n",
            $tebal ? 'F2' : 'F1',
            $ukuran,
            $x,
            $y,
            $this->esc($this->keAnsi($teks))
        );
    }

    private function lebarTeks(string $teks, float $ukuran, bool $tebal): float
    {
        $total = 0;
        foreach (str_split($this->keAnsi($teks)) as $c) {
            $o = ord($c);
            $total += ($o >= 32 && $o <= 126) ? self::W[$o - 32] : 556;
        }

        return $total / 1000 * $ukuran * ($tebal ? 1.06 : 1.0);
    }

    /** @return string[] */
    private function bungkus(string $teks, float $lebarMaks, float $ukuran, bool $tebal): array
    {
        $hasil = [];
        foreach (preg_split('/\R/u', trim($teks)) as $paragraf) {
            $baris = '';
            foreach (preg_split('/\s+/u', $paragraf, -1, PREG_SPLIT_NO_EMPTY) as $kata) {
                // kata sangat panjang dipotong
                while ($this->lebarTeks($kata, $ukuran, $tebal) > $lebarMaks) {
                    $potong = mb_strlen($kata);
                    while ($potong > 1 && $this->lebarTeks(mb_substr($kata, 0, $potong), $ukuran, $tebal) > $lebarMaks) {
                        $potong--;
                    }
                    if ($baris !== '') {
                        $hasil[] = $baris;
                        $baris = '';
                    }
                    $hasil[] = mb_substr($kata, 0, $potong);
                    $kata = mb_substr($kata, $potong);
                }
                $coba = $baris === '' ? $kata : $baris.' '.$kata;
                if ($this->lebarTeks($coba, $ukuran, $tebal) <= $lebarMaks) {
                    $baris = $coba;
                } else {
                    $hasil[] = $baris;
                    $baris = $kata;
                }
            }
            $hasil[] = $baris;
        }

        return $hasil;
    }

    private function keAnsi(string $teks): string
    {
        $teks = strtr($teks, ['–' => '-', '—' => '-', '“' => '"', '”' => '"', '‘' => "'", '’' => "'", '…' => '...']);
        $hasil = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $teks);

        return $hasil === false ? preg_replace('/[^\x20-\x7E]/', '?', $teks) : $hasil;
    }

    private function esc(string $teks): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $teks);
    }
}

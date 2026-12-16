<?php

/**
 * tabungan_logic.php
 * Kumpulan fungsi perhitungan & penyimpanan data (session) untuk
 * "Kalkulator Target Tabungan Harian".
 */

declare(strict_types=1);

const TABUNGAN_SESSION_KEY = 'kalkulator_tabungan';
const MAX_TARGETS          = 3;
const MIN_TARGET_HARI      = 1;
const MAX_TARGET_HARI      = 365;

/** Data satu target contoh. */
function target_contoh(): array
{
    return [
        'nama_target' => 'Beli Game GTA 6',
        'target'      => 1200000.0,
        'saldo_awal'  => 200000.0,
        'target_hari' => 30,
        'simulasi'    => 0.0,
    ];
}

/** Data contoh yang dimuat saat pertama kali dibuka: 1 target aktif. */
function data_contoh(): array
{
    return [
        'targets' => [target_contoh()],
        'aktif'   => 0,
    ];
}

/**
 * Pastikan struktur data session valid: daftar target (maks. MAX_TARGETS)
 * dan indeks target aktif. Data bentuk lama (satu target di akar array)
 * ikut dinormalisasi.
 */
function normalisasi_data(array $data): array
{
    if (!isset($data['targets']) || !is_array($data['targets']) || $data['targets'] === []) {
        if (isset($data['nama_target'])) {
            $data = ['targets' => [$data], 'aktif' => 0];
        } else {
            return data_contoh();
        }
    }

    $targets = [];
    foreach (array_values($data['targets']) as $t) {
        if (!is_array($t) || count($targets) >= MAX_TARGETS) {
            continue;
        }
        $targets[] = [
            'nama_target' => (string) ($t['nama_target'] ?? 'Target Tabungan'),
            'target'      => (float) ($t['target'] ?? 0),
            'saldo_awal'  => (float) ($t['saldo_awal'] ?? 0),
            'target_hari' => max(MIN_TARGET_HARI, (int) ($t['target_hari'] ?? MIN_TARGET_HARI)),
            'simulasi'    => max(0.0, (float) ($t['simulasi'] ?? 0)),
        ];
    }

    if ($targets === []) {
        return data_contoh();
    }

    $aktif = (int) ($data['aktif'] ?? 0);
    if ($aktif < 0 || $aktif >= count($targets)) {
        $aktif = 0;
    }

    return ['targets' => $targets, 'aktif' => $aktif];
}

/** Ambil data dari session, isi dengan data contoh bila belum ada. */
function ambil_data(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION[TABUNGAN_SESSION_KEY]) || !is_array($_SESSION[TABUNGAN_SESSION_KEY])) {
        $_SESSION[TABUNGAN_SESSION_KEY] = data_contoh();
    }

    return normalisasi_data($_SESSION[TABUNGAN_SESSION_KEY]);
}

/** Simpan data ke session. */
function simpan_data(array $data): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION[TABUNGAN_SESSION_KEY] = normalisasi_data($data);
}

/** Kembalikan data ke contoh awal (tombol Reset Data Contoh). */
function reset_data_contoh(): array
{
    $data = data_contoh();
    simpan_data($data);
    return $data;
}

/**
 * Bersihkan input angka dari format "Rp 600.000" / "600.000" / "600,000" /
 * "1.234,56". Mengembalikan float, atau null jika bukan angka yang valid.
 */
function parse_angka(string $input): ?float
{
    $bersih = preg_replace('/[^0-9,.\-]/', '', $input) ?? '';
    if ($bersih === '') {
        return null;
    }

    $negatif = str_starts_with($bersih, '-');
    $bersih  = str_replace('-', '', $bersih);
    if ($bersih === '') {
        return null;
    }

    $posisiKoma = strrpos($bersih, ',');
    $posisiTitik = strrpos($bersih, '.');

    // Tentukan pemisah desimal. null berarti semua pemisah adalah ribuan.
    $desimal = null;
    if ($posisiKoma !== false && $posisiTitik !== false) {
        $desimal = $posisiKoma > $posisiTitik ? ',' : '.';
    } elseif ($posisiKoma !== false) {
        $jumlahDigit = strlen($bersih) - $posisiKoma - 1;
        if (substr_count($bersih, ',') === 1 && $jumlahDigit > 0 && $jumlahDigit <= 2) {
            $desimal = ',';
        }
    } elseif ($posisiTitik !== false) {
        $jumlahDigit = strlen($bersih) - $posisiTitik - 1;
        if (substr_count($bersih, '.') === 1 && $jumlahDigit > 0 && $jumlahDigit <= 2) {
            $desimal = '.';
        }
    }

    if ($desimal === null) {
        $bersih = str_replace(['.', ','], '', $bersih);
    } elseif ($desimal === ',') {
        $bersih = str_replace('.', '', $bersih);
        $bersih = str_replace(',', '.', $bersih);
    } else {
        $bersih = str_replace(',', '', $bersih);
        if (substr_count($bersih, '.') > 1) {
            $posisi   = strrpos($bersih, '.');
            $bersih   = str_replace('.', '', substr($bersih, 0, $posisi)) . substr($bersih, $posisi);
        }
    }

    if ($bersih === '' || !is_numeric($bersih)) {
        return null;
    }

    $angka = (float) $bersih;

    return $negatif ? -$angka : $angka;
}

/**
 * Validasi input form.
 *
 * @return array{data: array, errors: string[]}
 */
function validasi_input(array $post): array
{
    $errors = [];
    $data   = [
        'nama_target' => trim((string) ($post['nama_target'] ?? '')),
        'target'      => parse_angka((string) ($post['target'] ?? '')),
        'saldo_awal'  => parse_angka((string) ($post['saldo_awal'] ?? '')),
        'target_hari' => parse_angka((string) ($post['target_hari'] ?? '')),
    ];

    if ($data['nama_target'] === '') {
        $data['nama_target'] = 'Target Tabungan';
    }
    if (mb_strlen($data['nama_target']) > 60) {
        $data['nama_target'] = mb_substr($data['nama_target'], 0, 60);
    }

    if ($data['target'] === null) {
        $errors[] = 'Target tabungan harus berupa angka.';
    } elseif ($data['target'] <= 0) {
        $errors[] = 'Target tabungan harus lebih besar dari Rp 0.';
    }

    if ($data['saldo_awal'] === null) {
        $errors[] = 'Saldo awal harus berupa angka (boleh 0).';
    } elseif ($data['saldo_awal'] < 0) {
        $errors[] = 'Saldo awal tidak boleh negatif.';
    }

    // Boundary Value Analysis untuk target hari: 1 sampai 365 hari (bilangan bulat).
    if ($data['target_hari'] === null) {
        $errors[] = 'Target hari harus berupa angka.';
    } elseif ($data['target_hari'] < MIN_TARGET_HARI) {
        $errors[] = 'Target hari minimal 1 hari.';
    } elseif ($data['target_hari'] > MAX_TARGET_HARI) {
        $errors[] = 'Target hari maksimal 365 hari.';
    } elseif (floor($data['target_hari']) != $data['target_hari']) {
        $errors[] = 'Target hari harus bilangan bulat.';
    }

    if ($data['target'] !== null && $data['saldo_awal'] !== null && $data['saldo_awal'] > $data['target']) {
        $errors[] = 'Saldo awal tidak boleh melebihi target tabungan.';
    }

    return ['data' => $data, 'errors' => $errors];
}

/**
 * Hitung seluruh hasil kalkulator dari data yang sudah valid.
 * Saldo efektif = saldo awal + simulasi setoran.
 *
 * @return array{
 *   target: float, saldo_awal: float, simulasi: float, saldo_terkumpul: float,
 *   target_hari: int, sisa_kekurangan: float, setoran_harian: float,
 *   setoran_harian_bulat: float, persentase: float, persentase_bulat: int,
 *   sudah_tercapai: bool, sisa_hari: int
 * }
 */
function hitung_tabungan(float $target, float $saldoAwal, int $targetHari, float $simulasi = 0.0): array
{
    $targetHari     = max(MIN_TARGET_HARI, $targetHari);
    $simulasi       = max(0.0, $simulasi);
    $saldoTerkumpul = $saldoAwal + $simulasi;
    $selisih        = $target - $saldoTerkumpul;
    $sisa           = max(0.0, $selisih);
    $sudahTercapai  = $sisa <= 0.0;

    $persentase = $target > 0 ? ($saldoTerkumpul / $target) * 100 : 0.0;
    $persentase = max(0.0, min(100.0, $persentase));

    $setoran = $sisa / $targetHari;

    return [
        'target'                 => $target,
        'saldo_awal'             => $saldoAwal,
        'simulasi'               => $simulasi,
        'saldo_terkumpul'        => $saldoTerkumpul,
        'target_hari'            => $targetHari,
        'sisa_kekurangan'        => $sisa,
        'setoran_harian'         => $setoran,
        // Dibulatkan ke atas agar target pasti tercapai.
        'setoran_harian_bulat'   => $sudahTercapai ? 0.0 : (float) ceil($setoran),
        'persentase'             => $persentase,
        'persentase_bulat'       => (int) round($persentase),
        'sudah_tercapai'         => $sudahTercapai,
        'sisa_hari'              => $targetHari,
    ];
}

/** Format rupiah tanpa desimal: Rp 1.234.567 */
function rupiah(float $angka): string
{
    return 'Rp ' . number_format(round($angka), 0, ',', '.');
}

/** Format rupiah dengan desimal bila perlu: Rp 1.234,56 */
function rupiah_presisi(float $angka): string
{
    $punyaDesimal = abs($angka - round($angka)) > 0.00001;
    return 'Rp ' . number_format($angka, $punyaDesimal ? 2 : 0, ',', '.');
}

/** Format periode target dalam minggu + hari, mis. "3 minggu 4 hari". */
function format_periode(int $hari): string
{
    $minggu = intdiv($hari, 7);
    $sisa   = $hari % 7;

    if ($minggu === 0) {
        return "{$sisa} hari";
    }
    if ($sisa === 0) {
        return "{$minggu} minggu";
    }

    return "{$minggu} minggu {$sisa} hari";
}

/** Tanggal perkiraan target tercapai berdasarkan hari ini. */
function tanggal_target(int $hari): string
{
    $ts = strtotime("+{$hari} days");
    return date('d M Y', $ts);
}

<?php

/**
 * index.php
 * Kalkulator Target Tabungan Harian — aplikasi web PHP sederhana.
 */

declare(strict_types=1);

require_once __DIR__ . '/tabungan_logic.php';

$errors       = [];
$errorsTambah = [];
$catatan      = '';
$formEdit     = null;
$formTambah   = [
    'nama_target' => '',
    'target'      => '',
    'saldo_awal'  => '',
    'target_hari' => '',
];
$data = ambil_data();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi       = (string) ($_POST['aksi'] ?? '');
    $indexAktif = (int) $data['aktif'];

    if ($aksi === 'reset') {
        $data    = reset_data_contoh();
        $catatan = 'Data contoh berhasil dimuat ulang.';
    } elseif ($aksi === 'pilih') {
        $pilih = (int) ($_POST['index'] ?? -1);
        if ($pilih >= 0 && $pilih < count($data['targets'])) {
            $data['aktif'] = $pilih;
            simpan_data($data);
            $catatan = 'Target aktif sekarang: "' . $data['targets'][$pilih]['nama_target'] . '".';
        } else {
            $errors[] = 'Target yang dipilih tidak ditemukan.';
        }
    } elseif ($aksi === 'tambah') {
        // Cegah penambahan target ke-4 (dan seterusnya).
        if (count($data['targets']) >= MAX_TARGETS) {
            $errorsTambah[] = 'Maksimal target tabungan adalah ' . MAX_TARGETS . '.';
        } else {
            $validasi     = validasi_input($_POST);
            $errorsTambah = $validasi['errors'];

            if ($errorsTambah === []) {
                $data['targets'][] = [
                    'nama_target' => $validasi['data']['nama_target'],
                    'target'      => (float) $validasi['data']['target'],
                    'saldo_awal'  => (float) $validasi['data']['saldo_awal'],
                    'target_hari' => (int) $validasi['data']['target_hari'],
                    'simulasi'    => 0.0,
                ];
                $data['aktif'] = count($data['targets']) - 1;
                simpan_data($data);
                $catatan = 'Target tabungan baru berhasil ditambahkan.';
            } else {
                $formTambah = [
                    'nama_target' => (string) ($_POST['nama_target'] ?? ''),
                    'target'      => (string) ($_POST['target'] ?? ''),
                    'saldo_awal'  => (string) ($_POST['saldo_awal'] ?? ''),
                    'target_hari' => (string) ($_POST['target_hari'] ?? ''),
                ];
            }
        }
    } elseif ($aksi === 'hitung') {
        // Edit / hitung target aktif.
        $validasi = validasi_input($_POST);
        $errors   = $validasi['errors'];

        if ($errors === []) {
            $data['targets'][$indexAktif] = [
                'nama_target' => $validasi['data']['nama_target'],
                'target'      => (float) $validasi['data']['target'],
                'saldo_awal'  => (float) $validasi['data']['saldo_awal'],
                'target_hari' => (int) $validasi['data']['target_hari'],
                'simulasi'    => (float) $data['targets'][$indexAktif]['simulasi'],
            ];
            simpan_data($data);
            $catatan = 'Perhitungan berhasil disimpan.';
        } else {
            // Tampilkan kembali isian terakhir, walau tidak valid.
            $formEdit = [
                'nama_target' => $validasi['data']['nama_target'],
                'target'      => $validasi['data']['target'] ?? 0,
                'saldo_awal'  => $validasi['data']['saldo_awal'] ?? 0,
                'target_hari' => $validasi['data']['target_hari'] ?? 0,
            ];
        }
    } elseif ($aksi === 'simulasi') {
        // Tambah simulasi setoran pada target aktif.
        $tambah = parse_angka((string) ($_POST['simulasi_tambah'] ?? ''));
        if ($tambah === null) {
            $errors[] = 'Setoran simulasi harus berupa angka.';
        } elseif ($tambah <= 0) {
            $errors[] = 'Setoran simulasi harus lebih besar dari Rp 0.';
        } else {
            $data['targets'][$indexAktif]['simulasi'] += $tambah;
            simpan_data($data);
            $catatan = 'Simulasi setoran ' . rupiah($tambah) . ' ditambahkan.';
        }
    } elseif ($aksi === 'reset_simulasi') {
        $data['targets'][$indexAktif]['simulasi'] = 0.0;
        simpan_data($data);
        $catatan = 'Simulasi setoran berhasil direset ke Rp 0.';
    }
}

$targetAktif = $data['targets'][$data['aktif']];
$formNilai   = $formEdit ?? $targetAktif;

$hasil = hitung_tabungan(
    (float) $targetAktif['target'],
    (float) $targetAktif['saldo_awal'],
    (int) $targetAktif['target_hari'],
    (float) ($targetAktif['simulasi'] ?? 0.0)
);

// Progres tiap target untuk tab di navbar.
$progresNav = [];
foreach ($data['targets'] as $i => $t) {
    $h = hitung_tabungan(
        (float) $t['target'],
        (float) $t['saldo_awal'],
        (int) $t['target_hari'],
        (float) ($t['simulasi'] ?? 0.0)
    );
    $progresNav[$i] = $h['persentase_bulat'];
}

/**
 * Nilai untuk atribut input: angka tetap bisa diedit walau validasi gagal.
 */
function nilai_input($nilai): string
{
    if ($nilai === null || $nilai === '' || ((float) $nilai === 0.0 && $nilai !== '0')) {
        return '';
    }

    $angka = (float) $nilai;
    if (floor($angka) != $angka) {
        return rtrim(rtrim(number_format($angka, 2, '.', ''), '0'), '.');
    }

    return (string) (int) round($angka);
}

$pakaiContoh = $data == data_contoh();
$jumlahTarget = count($data['targets']);
$penuh = $jumlahTarget >= MAX_TARGETS;
$bukaFormTambah = $errorsTambah !== [];

function e(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator Target Tabungan Harian</title>
    <style>
        :root {
            --hijau: #0f7b5f;
            --hijau-muda: #e6f5f0;
            --gelap: #16322b;
            --redup: #5d716b;
            --garis: #dbe6e2;
            --merah: #b3261e;
            --merah-muda: #fdecea;
            --putih: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px 16px 32px;
            background: linear-gradient(160deg, #eef8f4 0%, #f7faf9 45%, #e8f1ee 100%);
            color: var(--gelap);
            font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            line-height: 1.55;
        }

        .bungkus { max-width: 760px; margin: 0 auto; }

        /* ===== Navbar ===== */
        .navbar {
            position: static;
            background: var(--putih);
            border: 1px solid var(--garis);
            border-radius: 16px;
            padding: 14px 18px;
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .navbar-atas {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .brand-ikon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--hijau);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 0.9rem;
            flex-shrink: 0;
            letter-spacing: -0.02em;
        }
        .brand h1 { margin: 0; font-size: 1.02rem; letter-spacing: -0.01em; line-height: 1.25; }
        .brand p { margin: 0; font-size: 0.78rem; color: var(--redup); }

        .navbar-bawah {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .nav-targets {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            min-width: 0;
        }
        .nav-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--redup);
        }
        .nav-target-form { margin: 0; display: inline-flex; }

        .nav-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            max-width: 230px;
            padding: 7px 13px;
            border-radius: 999px;
            border: 1px solid var(--garis);
            background: #fbfdfc;
            color: var(--gelap);
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, border-color .15s;
        }
        .nav-tab:hover { background: var(--hijau-muda); border-color: #bfe0d4; }
        .nav-tab.aktif { background: var(--hijau); border-color: var(--hijau); color: #fff; }
        .nav-tab .nama { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .nav-tab .persen { font-size: 0.72rem; font-weight: 700; opacity: 0.75; }
        .nav-tab.aktif .persen { opacity: 0.9; }

        .nav-aksi { display: flex; align-items: center; gap: 10px; margin-left: auto; }

        .kuota {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--hijau);
            background: var(--hijau-muda);
            border-radius: 999px;
            padding: 4px 10px;
            white-space: nowrap;
        }
        .kuota.penuh { background: #fff4d6; color: #8a6100; }

        .tombol[disabled] { opacity: 0.55; cursor: not-allowed; }
        .tombol-utama[disabled]:hover { background: var(--hijau); }

        .kartu {
            background: var(--putih);
            border: 1px solid var(--garis);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 6px 22px rgba(15, 123, 95, 0.06);
            margin-bottom: 18px;
        }

        .kartu h2 {
            margin: 0 0 14px;
            font-size: 1.05rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--redup);
        }

        .kepala-kartu {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .kepala-kartu h2 { margin: 0; }

        .panel-tambah { border-color: #bfe0d4; }
        .panel-tambah[hidden] { display: none; }

        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        @media (max-width: 560px) { .grid { grid-template-columns: 1fr; } }

        label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 5px; }

        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--garis);
            border-radius: 9px;
            font-size: 1rem;
            font-family: inherit;
            background: #fbfdfc;
            transition: border-color .15s, box-shadow .15s;
        }

        input:focus {
            outline: none;
            border-color: var(--hijau);
            box-shadow: 0 0 0 3px rgba(15, 123, 95, 0.14);
            background: var(--putih);
        }

        .bantuan { display: block; margin-top: 4px; font-size: 0.78rem; color: var(--redup); font-weight: 400; }

        .tombol {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 9px;
            border: 1px solid transparent;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: background .15s, transform .05s;
        }
        .tombol:active { transform: translateY(1px); }

        .tombol-utama { background: var(--hijau); color: #fff; }
        .tombol-utama:hover { background: #0c6450; }

        .tombol-sekunder { background: var(--putih); color: var(--hijau); border-color: var(--garis); }
        .tombol-sekunder:hover { background: var(--hijau-muda); }

        .tombol-kecil { padding: 6px 12px; font-size: 0.82rem; }

        .baris-tombol { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }

        .peringatan {
            background: var(--merah-muda);
            color: var(--merah);
            border: 1px solid #f3c4c0;
            border-radius: 9px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 0.9rem;
        }
        .peringatan ul { margin: 4px 0 0; padding-left: 20px; }
        .peringatan:last-child { margin-bottom: 0; }

        .catatan {
            background: var(--hijau-muda);
            color: #0b5c47;
            border: 1px solid #c6e6da;
            border-radius: 9px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 0.9rem;
        }

        .ringkasan {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 8px;
        }
        .ringkasan strong { font-size: 1.6rem; }
        .ringkasan span { color: var(--redup); font-size: 0.9rem; }

        .progres-luar {
            width: 100%;
            height: 16px;
            border-radius: 999px;
            background: #e9efec;
            overflow: hidden;
        }
        .progres-dalam {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #16a37c, var(--hijau));
            transition: width .3s ease;
        }

        .daftar-hasil { margin: 18px 0 0; }
        .baris-hasil {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 12px 2px;
            border-top: 1px dashed var(--garis);
        }
        .baris-hasil:first-child { border-top: none; }
        .baris-hasil dt { margin: 0; color: var(--redup); font-size: 0.92rem; }
        .baris-hasil dd { margin: 0; font-weight: 700; text-align: right; }
        .baris-hasil .utama { font-size: 1.25rem; color: var(--hijau); }
        .baris-hasil .kecil { font-weight: 400; font-size: 0.78rem; color: var(--redup); display: block; }

        .lencana {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: var(--hijau-muda);
            color: var(--hijau);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-left: 6px;
            vertical-align: middle;
        }
        .lencana.contoh { background: #fff4d6; color: #8a6100; }

        .kaki { text-align: center; color: var(--redup); font-size: 0.8rem; margin-top: 8px; }

        .saran {
            margin-top: 16px;
            padding: 12px 14px;
            border-left: 3px solid var(--hijau);
            background: #f6fbf9;
            border-radius: 0 8px 8px 0;
            font-size: 0.88rem;
            color: #2d4a42;
        }

        @media (max-width: 560px) {
            body { padding: 12px 10px 24px; }
            .navbar { padding: 12px 14px; border-radius: 14px; }
            .navbar-bawah { flex-direction: column; align-items: stretch; }
            .nav-label { flex-shrink: 0; }
            .nav-targets {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 4px;
                -webkit-overflow-scrolling: touch;
            }
            .nav-tab { flex-shrink: 0; max-width: 190px; }
            .nav-aksi { margin-left: 0; justify-content: space-between; }
            .kartu { padding: 18px 16px; }
        }
    </style>
</head>
<body>
<div class="bungkus">
    <nav class="navbar" aria-label="Navigasi target tabungan">
        <div class="navbar-atas">
            <div class="brand">
                <span class="brand-ikon" aria-hidden="true">Rp</span>
                <div>
                    <h1>Kalkulator Target Tabungan Harian</h1>
                    <p>Hitung sisa kekurangan, setoran harian, dan progres tabunganmu.</p>
                </div>
            </div>
        </div>

        <div class="navbar-bawah">
            <div class="nav-targets" role="group" aria-label="Daftar target tabungan">
                <span class="nav-label">Target</span>
                <?php foreach ($data['targets'] as $i => $t): ?>
                    <?php $aktif = ($i === (int) $data['aktif']); ?>
                    <form method="post" class="nav-target-form">
                        <input type="hidden" name="aksi" value="pilih">
                        <input type="hidden" name="index" value="<?= e((string) $i) ?>">
                        <button type="submit"
                                class="nav-tab<?= $aktif ? ' aktif' : '' ?>"
                                <?= $aktif ? 'aria-current="true"' : '' ?>
                                title="<?= e((string) $t['nama_target']) ?>">
                            <span class="nama"><?= e((string) $t['nama_target']) ?></span>
                            <span class="persen"><?= e((string) ($progresNav[$i] ?? 0)) ?>%</span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>

            <div class="nav-aksi">
                <span class="kuota<?= $penuh ? ' penuh' : '' ?>" title="Kuota target tabungan">
                    <?= e((string) $jumlahTarget) ?>/<?= e((string) MAX_TARGETS) ?> target
                </span>
                <button type="button"
                        class="tombol tombol-utama tombol-kecil"
                        id="tombolTambah"
                        aria-controls="panelTambah"
                        aria-expanded="<?= $bukaFormTambah ? 'true' : 'false' ?>"
                        <?php if ($penuh): ?>
                            disabled
                            title="Batas maksimal <?= e((string) MAX_TARGETS) ?>/<?= e((string) MAX_TARGETS) ?> target sudah tercapai"
                        <?php endif; ?>>
                    + Tambah Target
                </button>
            </div>
        </div>
    </nav>

    <?php if ($catatan !== ''): ?>
        <div class="catatan"><?= e($catatan) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="peringatan">
            <strong>Periksa kembali isianmu:</strong>
            <ul>
                <?php foreach ($errors as $pesan): ?>
                    <li><?= e($pesan) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="kartu panel-tambah" id="panelTambah"<?= $bukaFormTambah ? '' : ' hidden' ?>>
        <div class="kepala-kartu">
            <h2>Tambah Target Tabungan</h2>
            <button type="button" class="tombol tombol-sekunder tombol-kecil" id="tutupTambah">Tutup</button>
        </div>

        <?php if ($errorsTambah !== []): ?>
            <div class="peringatan">
                <strong>Periksa kembali isianmu:</strong>
                <ul>
                    <?php foreach ($errorsTambah as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($penuh): ?>
            <div class="peringatan">
                Maksimal target tabungan adalah <?= e((string) MAX_TARGETS) ?>.
                Hapus atau gunakan target yang sudah ada.
            </div>
        <?php else: ?>
            <form method="post" novalidate>
                <input type="hidden" name="aksi" value="tambah">

                <div class="grid">
                    <div>
                        <label for="tambah_nama_target">Nama target</label>
                        <input type="text" id="tambah_nama_target" name="nama_target" maxlength="60"
                               value="<?= e($formTambah['nama_target']) ?>"
                               placeholder="Contoh: Dana Darurat">
                    </div>
                    <div>
                        <label for="tambah_target">Target tabungan (Rp)</label>
                        <input type="text" id="tambah_target" name="target" inputmode="numeric"
                               value="<?= e($formTambah['target']) ?>"
                               placeholder="600000">
                    </div>
                    <div>
                        <label for="tambah_saldo_awal">Saldo awal (Rp)</label>
                        <input type="text" id="tambah_saldo_awal" name="saldo_awal" inputmode="numeric"
                               value="<?= e($formTambah['saldo_awal']) ?>"
                               placeholder="100000">
                    </div>
                    <div>
                        <label for="tambah_target_hari">Target hari</label>
                        <input type="text" id="tambah_target_hari" name="target_hari" inputmode="numeric"
                               value="<?= e($formTambah['target_hari']) ?>"
                               placeholder="30">
                        <span class="bantuan">Bilangan bulat 1–365 hari.</span>
                    </div>
                </div>

                <div class="baris-tombol">
                    <button type="submit" class="tombol tombol-utama">Tambah Target</button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section class="kartu">
        <h2>Data Tabungan
            <?php if ($pakaiContoh): ?><span class="lencana contoh">Data Contoh</span><?php endif; ?>
        </h2>
        <form method="post" novalidate>
            <input type="hidden" name="aksi" value="hitung">

            <div class="grid">
                <div>
                    <label for="nama_target">Nama target</label>
                    <input type="text" id="nama_target" name="nama_target" maxlength="60"
                           value="<?= e((string) ($formNilai['nama_target'] ?? '')) ?>"
                           placeholder="Contoh: Beli Game GTA 6">
                </div>
                <div>
                    <label for="target">Target tabungan (Rp)</label>
                    <input type="text" id="target" name="target" inputmode="numeric"
                           value="<?= e(nilai_input($formNilai['target'] ?? null)) ?>"
                           placeholder="1200000">
                    <span class="bantuan">Jumlah dana yang ingin dikumpulkan.</span>
                </div>
                <div>
                    <label for="saldo_awal">Saldo awal (Rp)</label>
                    <input type="text" id="saldo_awal" name="saldo_awal" inputmode="numeric"
                           value="<?= e(nilai_input($formNilai['saldo_awal'] ?? null)) ?>"
                           placeholder="200000">
                    <span class="bantuan">Tabungan yang sudah kamu miliki sekarang.</span>
                </div>
                <div>
                    <label for="target_hari">Target hari</label>
                    <input type="text" id="target_hari" name="target_hari" inputmode="numeric"
                           value="<?= e(nilai_input($formNilai['target_hari'] ?? null)) ?>"
                           placeholder="30">
                    <span class="bantuan">Bilangan bulat 1–365 hari.</span>
                </div>
            </div>

            <div class="baris-tombol">
                <button type="submit" class="tombol tombol-utama">Hitung Target</button>
                <button type="submit" class="tombol tombol-sekunder" name="aksi" value="reset"
                        formnovalidate>Reset Data Contoh</button>
            </div>
        </form>
    </section>

    <section class="kartu">
        <h2>Hasil Perhitungan — <?= e((string) $targetAktif['nama_target']) ?></h2>

        <div class="ringkasan">
            <div>
                <strong><?= e((string) $hasil['persentase_bulat']) ?>%</strong>
                <span>dari target <?= e(rupiah($hasil['target'])) ?></span>
            </div>
            <span><?= e(rupiah($hasil['saldo_terkumpul'])) ?> terkumpul</span>
        </div>

        <div class="progres-luar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
             aria-valuenow="<?= e((string) $hasil['persentase_bulat']) ?>"
             aria-label="Progres tabungan">
            <div class="progres-dalam" style="width: <?= e((string) min(100, $hasil['persentase'])) ?>%"></div>
        </div>

        <dl class="daftar-hasil">
            <div class="baris-hasil">
                <dt>Sisa kekurangan</dt>
                <dd>
                    <?= e(rupiah($hasil['sisa_kekurangan'])) ?>
                    <span class="kecil">
                        <?= $hasil['sudah_tercapai']
                            ? 'Target sudah tercapai'
                            : 'Target ' . rupiah($hasil['target']) . ' − saldo ' . rupiah($hasil['saldo_terkumpul']) ?>
                    </span>
                </dd>
            </div>
            <div class="baris-hasil">
                <dt>Estimasi setoran harian</dt>
                <dd>
                    <?php if ($hasil['sudah_tercapai']): ?>
                        <span class="utama">Rp 0</span>
                        <span class="kecil">Tidak perlu menabung lagi</span>
                    <?php else: ?>
                        <span class="utama"><?= e(rupiah($hasil['setoran_harian_bulat'])) ?></span>
                        <span class="kecil">
                            <?= e(rupiah_presisi($hasil['setoran_harian'])) ?> per hari (dibulatkan ke atas)
                            selama <?= e((string) $hasil['target_hari']) ?> hari
                        </span>
                    <?php endif; ?>
                </dd>
            </div>
            <div class="baris-hasil">
                <dt>Persentase progres</dt>
                <dd><?= e((string) $hasil['persentase_bulat']) ?><span class="kecil"><?= e(number_format($hasil['persentase'], 1, ',', '.')) ?>% dari target</span></dd>
            </div>
            <div class="baris-hasil">
                <dt>Periode</dt>
                <dd>
                    <?= e(format_periode($hasil['target_hari'])) ?>
                    <span class="kecil">Perkiraan tercapai <?= e(tanggal_target($hasil['target_hari'])) ?></span>
                </dd>
            </div>
        </dl>

        <?php if (!$hasil['sudah_tercapai']): ?>
            <div class="saran">
                <strong>Tips:</strong> sisihkan <?= e(rupiah($hasil['setoran_harian_bulat'])) ?>
                setiap hari selama <?= e(format_periode($hasil['target_hari'])) ?> agar
                “<?= e((string) $targetAktif['nama_target']) ?>” tercapai.
                Setoran harian dibulatkan ke atas supaya target terpenuhi tepat waktu.
            </div>
        <?php else: ?>
            <div class="saran">
                <strong>Selamat!</strong> Saldo kamu sudah mencapai target
                “<?= e((string) $targetAktif['nama_target']) ?>”. Pertahankan atau naikkan target berikutnya.
            </div>
        <?php endif; ?>
    </section>

    <section class="kartu">
        <h2>Simulasi Setoran Harian</h2>

        <dl class="daftar-hasil">
            <div class="baris-hasil">
                <dt>Saldo awal</dt>
                <dd><?= e(rupiah((float) $targetAktif['saldo_awal'])) ?></dd>
            </div>
            <div class="baris-hasil">
                <dt>Total simulasi setoran</dt>
                <dd><?= e(rupiah((float) ($targetAktif['simulasi'] ?? 0))) ?></dd>
            </div>
            <div class="baris-hasil">
                <dt>Saldo terkumpul</dt>
                <dd><?= e(rupiah($hasil['saldo_terkumpul'])) ?></dd>
            </div>
        </dl>

        <form method="post" novalidate style="margin-top: 16px;">
            <input type="hidden" name="aksi" value="simulasi">
            <div class="grid">
                <div>
                    <label for="simulasi_tambah">Tambah setoran simulasi (Rp)</label>
                    <input type="text" id="simulasi_tambah" name="simulasi_tambah" inputmode="numeric"
                           placeholder="50000">
                    <span class="bantuan">Ditambahkan ke saldo target aktif “<?= e((string) $targetAktif['nama_target']) ?>”.</span>
                </div>
            </div>
            <div class="baris-tombol">
                <button type="submit" class="tombol tombol-utama">Tambah Setoran</button>
                <button type="submit" class="tombol tombol-sekunder" name="aksi" value="reset_simulasi"
                        formnovalidate>Reset Simulasi ke Rp 0</button>
            </div>
        </form>
    </section>

    <p class="kaki">Data disimpan di session PHP dan tidak memerlukan login.</p>
</div>

<script>
(function () {
    var tombol = document.getElementById('tombolTambah');
    var panel  = document.getElementById('panelTambah');
    var tutup  = document.getElementById('tutupTambah');
    if (!tombol || !panel) { return; }

    function aturPanel(buka) {
        panel.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        if (buka) {
            var input = panel.querySelector('input:not([type="hidden"])');
            if (input) {
                input.focus();
            }
            if (panel.scrollIntoView) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }

    tombol.addEventListener('click', function () {
        if (tombol.disabled) { return; }
        aturPanel(panel.hidden);
    });

    if (tutup) {
        tutup.addEventListener('click', function () {
            aturPanel(false);
            if (!tombol.disabled) { tombol.focus(); }
        });
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && !panel.hidden) {
            aturPanel(false);
            if (!tombol.disabled) { tombol.focus(); }
        }
    });
})();
</script>
</body>
</html>

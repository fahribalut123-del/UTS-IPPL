# Kalkulator Target Tabungan Harian

Aplikasi web PHP sederhana (tanpa database, tanpa login) untuk menghitung berapa
uang yang harus disisihkan **setiap hari** agar sebuah target tabungan tercapai
dalam jumlah hari tertentu.

---

## 1. Masalah Nyata

Banyak orang punya tujuan keuangan yang jelas — dana darurat, uang muka motor,
biaya sekolah anak, tiket mudik — tetapi gagal karena targetnya terlalu besar
untuk dibayangkan. Mereka tahu "butuh Rp 600.000", tetapi tidak tahu
**"berapa yang harus saya sisihkan hari ini?"**

Akibatnya:

- Menabung dilakukan asal-asalan, tanpa angka harian yang jelas.
- Target terasa mustahil, lalu ditinggalkan sama sekali.
- Uang yang sudah dipakai untuk kebutuhan lain tidak pernah dihitung ulang,
  sehingga target terus diundur.
- Progres tidak pernah terlihat, padahal melihat progres adalah salah satu
  pemicu utama semangat menabung.

Aplikasi ini mengubah target besar menjadi **satu angka kecil yang bisa
ditindaklanjuti hari ini**, sekaligus menunjukkan seberapa jauh progres sudah
berjalan.

## 2. Pengguna

- **Pekerja dengan penghasilan bulanan** yang ingin menyisihkan uang harian
  untuk tujuan jangka pendek (1–3 bulan).
- **Pelajar/mahasiswa** yang menabung dari uang saku harian.
- **Ibu/bapak rumah tangga** yang mengatur kas keluarga dan perlu target
  pengeluaran tertentu (misalnya uang sekolah atau persiapan hari raya).
- **Pengguna pemula** yang tidak ingin membuat akun, mengunduh aplikasi, atau
  mengisi data pribadi hanya untuk menghitung rencana tabungan.

## 3. Kebutuhan (Requirements)

| Kebutuhan | Status |
| --- | --- |
| Bisa langsung dipakai tanpa login/registrasi | ✅ Data disimpan di session PHP |
| Memuat data contoh saat pertama dibuka | ✅ Target Rp 600.000, Saldo Awal Rp 100.000, Target Hari 25 hari |
| Tombol **Reset Data Contoh** | ✅ Mengembalikan isian ke data contoh |
| Menghitung sisa kekurangan tabungan | ✅ `target − saldo awal` |
| Menghitung estimasi setoran harian | ✅ `sisa kekurangan ÷ target hari`, dibulatkan ke atas |
| Menghitung persentase progres | ✅ `saldo awal ÷ target × 100` |
| Menampilkan progres secara visual | ✅ Progress bar + angka persentase |
| Memvalidasi input | ✅ Angka tidak valid, target ≤ 0, saldo negatif, hari < 1 |
| Format angka Indonesia | ✅ `Rp 600.000`, input menerima `600.000` maupun `600000` |

### Rumus yang dipakai

```
sisa kekurangan        = target − saldo awal
estimasi setoran harian = sisa kekurangan ÷ target hari   (dibulatkan ke atas)
persentase progres      = (saldo awal ÷ target) × 100     (dibatasi 0–100%)
```

Contoh data bawaan:

```
Target       : Rp 600.000
Saldo awal   : Rp 100.000
Target hari  : 25 hari

Sisa kekurangan : Rp 500.000
Setoran harian  : Rp 20.000
Progres         : 16,7%
```

## 4. Struktur File

```
.
├── index.php           # Halaman utama: form, validasi tampilan, dan hasil
├── tabungan_logic.php  # Semua perhitungan, validasi, dan penyimpanan session
└── README.md
```

`tabungan_logic.php` berisi logika murni (fungsi hitung, parsing angka, format
rupiah) sehingga mudah diuji atau dipakai ulang, sedangkan `index.php` hanya
mengurus tampilan dan alur form.

## 5. Cara Menjalankan

Prasyarat: **PHP 8.0+** (diuji pada PHP 8.3) dengan ekstensi `session` yang
aktif secara bawaan.

```bash
# dari folder proyek
php -S localhost:8000
```

Lalu buka <http://localhost:8000> di browser.

Tidak ada database, instalasi Composer, atau konfigurasi tambahan yang
diperlukan. Data contoh muncul otomatis pada kunjungan pertama.

### Menghentikan server

Tekan `Ctrl+C` di terminal tempat server berjalan.

## 6. Catatan Penggunaan

- Data disimpan di **session PHP**, jadi bertahan selama sesi browser aktif dan
  hilang saat server dihentikan atau session dihapus.
- Tombol **Reset Data Contoh** tidak menghapus session, hanya mengisinya kembali
  dengan nilai contoh.
- Setoran harian selalu dibulatkan **ke atas** ke rupiah penuh agar target
  benar-benar tercapai dalam jumlah hari yang ditentukan.

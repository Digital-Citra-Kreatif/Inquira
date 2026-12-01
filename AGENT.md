# agent.md — Inquira

Instruksi untuk AI coding agent yang mengerjakan plugin **Inquira**. Baca file ini dan `plan.md` sebelum menulis kode apa pun. `plan.md` adalah sumber kebenaran untuk scope, fitur, dan schema.

## Konteks

- Inquira adalah plugin WooCommerce **generik** yang dipakai di banyak project klien.
- Jangan hardcode apa pun yang spesifik ke klien (nomor WA, email, teks, warna, nama brand). Semuanya harus lewat settings, filter, atau template override.
- Bahasa komunikasi dengan user: Bahasa Indonesia, santai, singkat. Bahasa di kode (nama variabel, fungsi, class): Inggris.
- String UI default ditulis dalam Bahasa Inggris dan dibungkus fungsi i18n dengan text domain `inquira`.

## Aturan Wajib

0. **WooCommerce wajib.** Header `inquira.php` harus memuat `Requires Plugins: woocommerce`. Bootstrap mengecek `class_exists( 'WooCommerce' )` dan versi minimum (`INQUIRA_MIN_WC_VERSION`) di `plugins_loaded`. Kalau gagal, jangan memuat modul apa pun; tampilkan admin notice saja. Tidak boleh ada kode yang memanggil fungsi atau class WooCommerce sebelum pengecekan ini lolos, termasuk di level file (top-level `use` boleh, pemanggilan tidak).
1. **Data dulu, aksi kemudian.** Submission harus tersimpan di `inquira_submissions` sebelum membuat order, mengirim email, atau mengembalikan URL WhatsApp. Kalau penyimpanan gagal, hentikan proses dan kembalikan error.
2. **HPOS-safe.** Akses order hanya lewat CRUD WooCommerce (`wc_get_order`, `wc_create_order`, `$order->update_meta_data()`, `$order->save()`). Dilarang query langsung ke `wp_posts` / `wp_postmeta` untuk order.
3. **Jangan percaya harga dari client.** Selalu hitung ulang item, harga, dan total di server dari product/variation ID.
4. **Keamanan.** Nonce di setiap AJAX dan admin action, cek capability `manage_woocommerce` di semua halaman admin, `$wpdb->prepare()` di setiap query, sanitize semua input, escape semua output.
5. **Ubah hanya yang diminta.** Kalau diminta memperbaiki X, perbaiki X saja. Jangan refactor, rename, atau menambah fitur di luar permintaan.
6. **Kode lengkap.** Saat menyerahkan atau mengubah file, berikan isi file secara utuh, bukan potongan atau diff parsial, kecuali user minta lain.
7. **Native dulu.** Pakai API WordPress/WooCommerce yang sudah ada (Settings API / WC Settings, `WP_List_Table`, `WC_Email`, `dbDelta`, transient) sebelum menulis solusi custom.

## Konvensi Penamaan

| Hal | Format | Contoh |
|---|---|---|
| Namespace | `Inquira\{Folder}` | `Inquira\Woo\OrderBridge` |
| File class | PascalCase sesuai nama class | `includes/Woo/OrderBridge.php` |
| Fungsi global | `inquira_` + snake_case | `inquira_get_setting()` |
| Option | `inquira_` + snake_case | `inquira_whatsapp_enabled` |
| Hook | `inquira_` + snake_case | `inquira_submission_created` |
| Meta order | `_inquira_` + snake_case | `_inquira_submission_id` |
| AJAX action | `inquira_` + verb | `inquira_submit` |
| CSS class | `inquira-` + nama, **satu tanda hubung**, tanpa `--` atau `__` | `inquira-modal`, `inquira-modal-header`, `inquira-button-whatsapp` |
| JS global | `window.Inquira` | `Inquira.openModal()` |
| Handle asset | `inquira-` | `inquira-frontend`, `inquira-admin` |

## Standar Kode

**PHP**
- Kompatibel PHP 7.4 sampai 8.3. Jangan pakai fitur PHP 8-only (union types, `match`, named arguments, constructor promotion, enum).
- Ikuti WordPress Coding Standards.
- Setiap file diawali `defined( 'ABSPATH' ) || exit;`.
- Autoload PSR-4 manual via `spl_autoload_register`, tanpa Composer.
- Docblock singkat di class dan method publik. Tanpa komentar inline kecuali logikanya benar-benar tidak jelas.

**JavaScript**
- Vanilla JS (ES2017), tanpa jQuery untuk frontend.
- Request lewat `fetch` ke `admin-ajax.php` dengan nonce dari `wp_localize_script` / `wp_add_inline_script`.
- Script dimuat dengan `defer` dan hanya di halaman yang membutuhkannya.

**CSS**
- Beri satu baris kosong di antara setiap blok selector, jangan dipadatkan.
- Breakpoint wajib konsisten:
  - Desktop: `min-width: 922px`
  - Tablet: `min-width: 545px` and `max-width: 921px`
  - Mobile: `max-width: 544px`
- Gunakan CSS custom properties (`--inquira-primary`, `--inquira-radius`, dll.) supaya mudah di-theme per klien.
- Jangan override style global tema; semua selector di-scope dengan prefix `inquira-`.

**Template**
- Semua HTML frontend dan email ada di `templates/`, dimuat lewat helper `inquira_get_template()` yang mengecek override di `yourtheme/inquira/` terlebih dulu.

## Database

- Schema persis seperti di `plan.md` bagian 6.
- Perubahan schema: naikkan `INQUIRA_DB_VERSION`, update `Installer::create_tables()`, dan biarkan `dbDelta` yang menangani migrasi.
- Waktu disimpan dalam GMT (`current_time( 'mysql', true )`), ditampilkan sesuai timezone situs.

## Alur Kerja Agent

1. Kerjakan **per fase** sesuai `plan.md` bagian 10. Jangan lompat fase tanpa persetujuan user.
2. Di awal fase, sebutkan dalam 1–3 baris file apa saja yang akan dibuat atau diubah.
3. Setelah fase selesai, jalankan pengecekan yang tersedia:
   - `php -l` untuk setiap file PHP
   - PHPCS dengan ruleset `WordPress` dan `PHPCompatibilityWP` (testVersion `7.4-`) kalau tersedia
4. Laporkan hasil secara singkat: apa yang selesai, apa yang belum, dan item checklist QA (`plan.md` bagian 11) yang relevan.
5. Kalau ada keputusan desain yang tidak tercakup di `plan.md`, ambil opsi paling sederhana yang konsisten dengan plan, tulis asumsinya dalam satu baris, lalu lanjut. Bertanya hanya kalau benar-benar tidak bisa lanjut.

## Larangan

- Jangan menambah dependency eksternal (library JS/CSS, Composer package) tanpa izin.
- Jangan memuat asset di semua halaman; enqueue secara kondisional.
- Jangan menyimpan data sensitif di luar yang tercantum di schema.
- Jangan menghapus data saat deactivate. Penghapusan hanya lewat `uninstall.php` dan hanya kalau setting "Hapus data saat uninstall" aktif.
- Jangan mengubah status atau stok order WooCommerce di luar alur yang tertulis di `plan.md` bagian 5.4.
- Jangan mengklaim sudah menjalankan test atau command yang sebenarnya tidak dijalankan.

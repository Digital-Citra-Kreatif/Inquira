# Inquira

Plugin WooCommerce untuk menerima order cepat lewat **WhatsApp** dan **Email**, tanpa customer harus melewati checkout biasa. Setiap permintaan order disimpan dulu ke database, lalu diteruskan ke channel yang aktif, dan bisa dikelola dari dashboard sendiri di WP Admin.

Inquira dibuat generik untuk dipakai lintas project klien. Nomor WhatsApp, email, teks, label, warna, dan template semuanya diatur lewat settings, filter, atau template override, tanpa mengubah kode plugin.

## Cara kerja

```
Customer klik tombol order
        │
        ▼
Isi form (popup atau form inline)
        │
        ▼
Validasi + anti-spam ──gagal──► pesan error di form
        │
        ▼
Simpan submission ke database   ◄── selalu terjadi dulu, lead tidak pernah hilang
        │
        ▼
(Opsional) buat order WooCommerce berstatus "Awaiting confirmation"
        │
        ├── Email aktif?    ──► kirim email ke admin (+ konfirmasi ke customer)
        │
        └── WhatsApp aktif? ──► buka WhatsApp dengan pesan order yang sudah terisi
                                (kalau WhatsApp mati: tampil halaman/pesan terima kasih)
```

- **Satu tombol, multi channel.** Customer hanya melihat satu tombol. Sekali submit, data dikirim ke semua channel yang dicentang **Enable**. Channel yang tidak aktif tidak menerima apa pun.
- **Harga dihitung di server.** Produk, varian, qty, dan total selalu dihitung ulang dari data WooCommerce, bukan dari browser.
- **Produk langsung atau isi cart.** Dari halaman produk, yang dikirim produk + varian + qty yang dipilih tanpa harus masuk cart. Dari cart, checkout, atau mini cart, yang dikirim seluruh isi cart.

## Kebutuhan

- PHP 7.4+
- WordPress 6.5+
- WooCommerce 8.0+ (wajib aktif; tanpa WooCommerce plugin tidak memuat apa pun dan hanya menampilkan notice)

## Instalasi

1. Zip folder `inquira/` (isi zip harus berupa folder `inquira/` di level teratas).
2. WP Admin → **Plugins → Add New → Upload Plugin**, upload zip, lalu aktifkan. Untuk update, upload zip baru dan pilih **Replace current with uploaded**.
3. Buka **WooCommerce → Settings → Inquira** dan atur seperti di bawah.
4. Submission masuk ke **WooCommerce → Inquira**.

## Setup cepat

1. **WhatsApp**: centang Enable, isi **Destination numbers** (satu nomor per baris, mis. `0811xxxx` atau `62811xxxx`), sesuaikan **Message template**.
2. **Email**: centang Enable, isi **Admin recipients**, lalu klik **Send test email** untuk memastikan email terkirim.
3. **General**: pilih **Button placement** (single product, cart, checkout, mini cart) dan isi **Button label**.
4. **Form**: atur field yang tampil dan wajib diisi.
5. Opsional: pasang shortcode di halaman mana pun (lihat [Shortcode](#shortcode)).

## Pengaturan

Semua ada di **WooCommerce → Settings → Inquira**.

### General

| Setting | Fungsi |
|---|---|
| Order form | Tampilkan form `[inquira_form]`. Kalau dimatikan, shortcode tidak menampilkan apa pun (tombol order tetap jalan). |
| Button label | Label tombol saat WhatsApp dan Email sama-sama aktif. Kalau hanya satu channel aktif, dipakai label channel tersebut. |
| Checkout mode | `Alternative`: tombol Inquira tampil di samping checkout biasa. `Replace`: checkout bawaan disembunyikan, order hanya lewat Inquira. |
| Button placement | Lokasi tombol otomatis: single product, cart, checkout, mini cart. Mendukung cart/checkout klasik maupun block. |
| Create WooCommerce order | Buat order WooCommerce untuk setiap submission. |
| Initial order status | Status awal order, default `Awaiting confirmation` (`wc-inquira-pending`). Stok baru berkurang saat order jadi Processing/Completed, bukan saat submission masuk. |
| Sync converted status | Saat submission ditandai *Converted*, order terkait otomatis jadi *Processing*. |
| Empty cart after submit | Kosongkan cart setelah submit dari cart. |
| Thank-you page | Halaman terima kasih kalau WhatsApp tidak aktif. Kosongkan untuk menampilkan pesan di dalam form. |
| Delete data on uninstall | Hapus tabel dan setting saat plugin dihapus. Default mati; deactivate tidak pernah menghapus data. |

### WhatsApp

| Setting | Fungsi |
|---|---|
| Enable | Nyalakan channel WhatsApp. Hanya aktif kalau minimal ada satu nomor valid. |
| Button label | Label tombol saat hanya WhatsApp yang aktif. |
| Destination numbers | Nomor tujuan, satu per baris. Awalan `0` otomatis jadi `62`. |
| Number selection | `Single` (selalu nomor pertama), `Rotate` (bergiliran), `Random` (acak). Cocok untuk membagi order ke beberapa sales. |
| Message template | Isi pesan WhatsApp, pakai [placeholder](#placeholder-pesan). |

### Email

| Setting | Fungsi |
|---|---|
| Enable | Nyalakan channel Email. |
| Button label | Label tombol saat hanya Email yang aktif. |
| Admin recipients | Penerima notifikasi, pisahkan dengan koma. Balasan email langsung ke customer (Reply-To). |
| Send test email | Kirim contoh email ke penerima admin lewat jalur yang sama dengan submission asli, lalu tampilkan hasil atau error-nya. |
| Admin subject / Customer subject | Subject email, bisa pakai placeholder. |
| Customer confirmation | Kirim email konfirmasi ke customer (kalau customer mengisi email). |

### Form

Untuk setiap field (**nama, WhatsApp, email, perusahaan/instansi, alamat, catatan**) bisa diatur: tampil, wajib, label, dan placeholder.

Aturan yang tidak bisa dimatikan:
- Selama WhatsApp aktif, **nama** dan **nomor WhatsApp** selalu wajib.
- **Email** hanya wajib kalau Email satu-satunya channel aktif.

### Anti-spam

- **Honeypot**: selalu aktif.
- **Rate limit**: maksimal N submission per IP dalam X menit (default 5 per 10 menit).
- **Visitor IP source**: dari mana IP visitor dibaca untuk rate limit. Default **Direct connection** (`REMOTE_ADDR`), yang tidak bisa dipalsukan. Kalau situs di belakang **Cloudflare** atau reverse proxy, ganti ke opsi yang sesuai. Kalau tidak diganti, semua visitor terbaca dengan IP proxy yang sama dan bisa saling kena rate limit.
- **Batas panjang input**: nama/email/perusahaan 190, nomor 30, alamat 1000, catatan 2000 karakter.
- **Cloudflare Turnstile**: opsional, isi site key dan secret key.

### Shortcodes

Tab ini berisi daftar shortcode yang siap disalin. Daftar yang sama juga ada di halaman **WooCommerce → Inquira**.

## Shortcode

| Shortcode | Fungsi |
|---|---|
| `[inquira_form]` | Form order langsung di halaman, mengirim isi cart. Kalau cart kosong, tampil "Your cart is empty." |
| `[inquira_form product_id="123"]` | Form order untuk satu produk. Tetap tampil walau cart kosong, cocok untuk halaman depan atau landing page. |
| `[inquira_form title="" description="" buttons="yes"]` | Judul dan deskripsi opsional di atas form. |
| `[inquira_button]` | Tombol order yang membuka form popup untuk isi cart. |
| `[inquira_button product_id="123"]` | Tombol order untuk satu produk. |

Dengan `buttons="no"`, tombol submit di dalam form disembunyikan, dan setiap `[inquira_button]` tanpa `product_id` di halaman yang sama akan mengirim form tersebut. Ini berguna kalau tombol kirim diletakkan di kolom lain, misalnya di bawah ringkasan keranjang.

## Placeholder pesan

Dipakai di template pesan WhatsApp dan subject email.

| Placeholder | Isi |
|---|---|
| `{site_name}` | Nama website |
| `{submission_id}` | Nomor submission |
| `{order_id}` | Nomor order WooCommerce (`-` kalau tidak dibuat) |
| `{name}` `{phone}` `{email}` `{company}` `{address}` `{note}` | Data dari form (`-` kalau kosong) |
| `{items}` | Daftar produk dengan qty dan harga |
| `{items_plain}` | Daftar produk tanpa harga, untuk permintaan penawaran |
| `{item_count}` | Jumlah baris produk/varian |
| `{total_qty}` | Total qty (pcs) |
| `{total}` | Total harga |
| `{product_links}` | Satu baris per produk berisi nama dan link produk |
| `{submission_link}` | Link ke detail submission di WP Admin |

Contoh template WhatsApp:

```
Halo {site_name}, saya mau pesan:

{items}

Link produk:
{product_links}

Total: {total}

Nama: {name}
WhatsApp: {phone}
Alamat: {address}
Catatan: {note}

Ref: #{submission_id}
```

## Dashboard submission

Menu **WooCommerce → Inquira**:

- Ringkasan: hari ini, 7 hari, 30 hari, jumlah per channel, conversion rate.
- Daftar submission: filter channel, status, rentang tanggal, dan pencarian (nama, nomor, email).
- Detail: data customer, produk, link ke order WooCommerce, UTM dan halaman asal, catatan internal, riwayat status.
- Status: `New`, `Contacted`, `Converted`, `Cancelled`.
- Bulk action: ubah status, hapus.
- Export CSV sesuai filter yang aktif.
- Submission yang dikirim ke dua channel ditandai **WhatsApp + Email**.
- Kalau email gagal terkirim, alasan error-nya dicatat sebagai catatan sistem di submission.

Di halaman edit order WooCommerce ada metabox **Inquira** berisi channel dan link ke submission.

## Email

- Email Inquira dikirim lewat mailer WooCommerce, jadi tampilannya (logo, warna, footer) mengikuti **WooCommerce → Settings → Emails**. Warna ungu bawaan diganti di sana.
- Tabel produk di email admin dan customer punya kolom **Product, Price, Quantity, Subtotal** dengan border dan styling inline, jadi tetap rapi di Gmail/Outlook.
- Supaya email sampai, pakai plugin SMTP seperti **WP Mail SMTP** atau **FluentSMTP**, dan samakan alamat **From** di WooCommerce dengan pengirim di plugin SMTP.
- Di Gmail, email notifikasi sering masuk tab **Updates**. Buat filter `subject:"[Inquira]"` dengan **Categorize as: Primary** supaya masuk Inbox utama.
- Kalau pengirim dan penerima memakai akun Gmail yang sama, emailnya hanya muncul di **Sent / All Mail**.

## Kustomisasi

### Template override

Salin file dari `inquira/templates/` ke `tema-kamu/inquira/` (sebaiknya child theme), lalu edit salinannya. Inquira otomatis memakai versi di tema.

| File | Isi |
|---|---|
| `button.php` | Tombol order |
| `modal-form.php` | Form popup |
| `inline-form.php` | Form dari shortcode `[inquira_form]` |
| `form-fields.php` | Field form, dipakai popup dan inline |
| `thank-you.php` | Pesan/halaman terima kasih |
| `emails/admin-submission.php` | Email ke admin |
| `emails/customer-confirmation.php` | Email konfirmasi ke customer |

### Warna dan bentuk

Atur lewat CSS custom properties, misalnya di CSS tema:

```css
.inquira-buttons,
.inquira-modal,
.inquira-inline {
	--inquira-primary: #0b5fff;
	--inquira-whatsapp: #0e7a5f;
	--inquira-radius: 12px;
	--inquira-button-radius: 999px;
	--inquira-input-radius: 999px;
	--inquira-input-bg: #f4f5f8;
	--inquira-input-border: transparent;
}
```

### Hook untuk developer

**Actions**

| Hook | Argumen | Kapan |
|---|---|---|
| `inquira_before_submission_save` | `$data` | Sebelum submission disimpan |
| `inquira_submission_created` | `$submission_id, $data` | Setelah submission tersimpan |
| `inquira_order_created` | `$order_id, $submission_id` | Setelah order WooCommerce dibuat |
| `inquira_submission_status_changed` | `$submission_id, $old, $new` | Saat status submission berubah |

**Filters**

| Hook | Argumen | Fungsi |
|---|---|---|
| `inquira_form_fields` | `$fields` | Ubah label, tipe, atau aturan field |
| `inquira_whatsapp_message` | `$message, $submission` | Ubah isi pesan WhatsApp |
| `inquira_whatsapp_number` | `$number, $submission` | Ganti nomor tujuan per submission |
| `inquira_email_recipients` | `$recipients, $submission` | Ganti penerima email admin |
| `inquira_should_create_order` | `$bool, $submission` | Matikan pembuatan order untuk kasus tertentu |
| `inquira_button_html` | `$html, $channel, $context` | Ubah HTML tombol |
| `inquira_phone_country_code` | `$code` | Kode negara normalisasi nomor, default `62` |
| `inquira_client_ip` | `$ip` | Sumber IP untuk rate limit (mis. di belakang proxy) |
| `inquira_locate_template` | `$path, $name` | Ganti lokasi template |

## Keamanan dan privasi

- Nonce di setiap request AJAX dan aksi admin; halaman admin butuh capability `manage_woocommerce`.
- Semua input disanitasi, semua output di-escape, semua query lewat `$wpdb->prepare()`.
- Kompatibel HPOS; order hanya diakses lewat CRUD WooCommerce.
- Terintegrasi dengan alat export/erase data pribadi WordPress (**Tools → Export/Erase Personal Data**).

## Isi repo

| Path | Isi |
|---|---|
| `inquira/` | Source plugin. Folder inilah yang di-zip dan diinstall ke `wp-content/plugins/`. |
| `tests/` | Unit test mandiri, tidak ikut di zip plugin. |
| `PLAN.md` | Rencana pengembangan: scope, fitur, schema database, tahapan, checklist QA. |
| `AGENT.md` | Aturan kerja untuk AI coding agent yang mengerjakan plugin ini. |

Folder `woocommerce.11.3.1/` (source WooCommerce untuk referensi API dan hook) sengaja tidak masuk repo, lihat `.gitignore`.

### Struktur plugin

```
inquira/
├── inquira.php            bootstrap, autoload, cek WooCommerce
├── uninstall.php
├── includes/
│   ├── Plugin.php        wiring semua modul
│   ├── Installer.php     tabel via dbDelta
│   ├── Settings.php      tab WooCommerce → Settings → Inquira
│   ├── Helpers.php       fungsi global inquira_*
│   ├── Submission/       Repository, Handler (AJAX), Validator, RateLimiter
│   ├── Channel/          WhatsApp, Email
│   ├── Woo/              OrderBridge, OrderStatus, CheckoutMode, OrderMetabox
│   ├── Frontend/         Buttons, Modal, Shortcode, ThankYou
│   ├── Admin/            Menu, SubmissionsTable, SubmissionDetail, Stats, Export
│   └── Privacy.php
├── templates/            button, modal-form, inline-form, form-fields, thank-you, emails/
├── assets/               css + js (vanilla, tanpa jQuery)
└── languages/inquira.pot
```

### Testing

```bash
php tests/run.php
php tests/bootstrap-check.php none
php tests/bootstrap-check.php old
php tests/bootstrap-check.php ok
```

Test memakai stub WordPress/WooCommerce dan SQLite in-memory, jadi tidak butuh instalasi WordPress.

## Changelog

### 1.1.0

Fitur baru:
- **Toggle Order form** di **General**: form `[inquira_form]` bisa ditampilkan atau disembunyikan tanpa menghapus shortcode dari halaman. Tombol order tetap jalan.
- **Kolom Price (harga per unit)** di tabel produk email admin dan customer, letaknya sebelum Quantity.

Perbaikan:
- Tabel email sekarang punya border dan style inline, jadi tampil rapi dan konsisten di Gmail, Outlook, dan mail client lain.

### 1.0.0

- Rilis pertama.

## Lisensi

Copyright (C) 2026 PT Digital Citra Kreatif

GPL-2.0-or-later, lihat [LICENSE](LICENSE).

# Inquira — Development Plan

Plugin WooCommerce untuk order cepat via **WhatsApp** dan **Form Email**, dengan dashboard submission sendiri di WP Admin. Dipakai lintas project, jadi semua hal yang spesifik ke klien harus bisa diatur lewat settings, tidak di-hardcode.

## 1. Identitas

| Item | Nilai |
|---|---|
| Nama | Inquira |
| Slug / folder | `inquira` |
| Main file | `inquira.php` |
| Text domain | `inquira` |
| Prefix fungsi / option / hook | `inquira_` |
| Namespace PHP | `Inquira\` |
| Prefix CSS class | `inquira-` |
| Tabel DB | `{$wpdb->prefix}inquira_submissions`, `{$wpdb->prefix}inquira_submission_notes` |
| Status order custom | `wc-inquira-pending` (label: "Menunggu Konfirmasi") |
| Minimum | PHP 7.4, WordPress 6.5, WooCommerce 8.0 |
| Dependency | **WooCommerce wajib aktif** |

### Requirement WooCommerce

Inquira tidak boleh berjalan tanpa WooCommerce. Pengecekannya dua lapis:

1. **Header plugin** (WP 6.5+): `Requires Plugins: woocommerce`. WordPress akan menolak aktivasi Inquira kalau WooCommerce belum terinstall dan aktif, dan WooCommerce tidak bisa dinonaktifkan selama Inquira masih aktif.
2. **Runtime check** di `plugins_loaded`: kalau `class_exists( 'WooCommerce' )` false, atau versi WC di bawah `INQUIRA_MIN_WC_VERSION`, maka:
   - Inquira **tidak memuat** modul apa pun (tanpa hook, tanpa asset, tanpa menu)
   - Tampilkan admin notice: "Inquira membutuhkan WooCommerce {versi}+ yang aktif."
   - Data dan tabel yang sudah ada tidak disentuh

Header lengkap `inquira.php`:

```
Plugin Name:          Inquira
Description:          Order cepat via WhatsApp dan Form Email untuk WooCommerce, dengan dashboard submission.
Version:              1.0.0
Requires at least:    6.5
Requires PHP:         7.4
Requires Plugins:     woocommerce
WC requires at least: 8.0
WC tested up to:      10.3
Text Domain:          inquira
Domain Path:          /languages
Author:               PT Digital Citra Kreatif
License:              GPL-2.0-or-later
```

## 2. Tujuan

1. Admin bisa menyalakan atau mematikan channel **WhatsApp** dan **Form Email** secara terpisah.
2. **Semua user yang submit wajib tercatat**, apa pun channel-nya dan apa pun yang terjadi setelah submit.
3. Dashboard submission sendiri di CMS.
4. Terintegrasi dengan WooCommerce: cart, produk, variasi, order, customer, dan stok.

## 3. Alur Utama

```
Customer klik tombol (WA / Email)
        ↓
Modal form (nama, WA, email, alamat, catatan)
        ↓
AJAX submit → validasi + nonce + rate limit
        ↓
SIMPAN ke inquira_submissions   ← wajib sukses sebelum langkah berikutnya
        ↓
(opsional) buat WC order status wc-inquira-pending → simpan order_id ke submission
        ↓
┌───────────────┬──────────────────────────────┐
│ WhatsApp      │ Email                        │
│ return URL    │ kirim email admin + customer │
│ wa.me/...     │ return URL thank-you         │
└───────────────┴──────────────────────────────┘
        ↓
(opsional) kosongkan cart
```

Aturan penting: data disimpan **sebelum** redirect ke WhatsApp. Pengiriman pesan WA tidak bisa diverifikasi, jadi submission adalah satu-satunya bukti lead.

## 4. Mode Integrasi Checkout

Diatur lewat setting `inquira_checkout_mode`:

- **`alternative`** (default): tombol Inquira tampil di samping checkout biasa. Payment gateway tetap jalan.
- **`replace`**: checkout default disembunyikan, tombol "Proceed to checkout" diganti tombol Inquira, dan halaman checkout di-redirect ke cart.

## 5. Fitur

### 5.1 Settings — `WooCommerce → Settings → Inquira` (WC settings tab)

**Umum**
- Mode checkout: `alternative` / `replace`
- Penempatan tombol (multi): single product, cart, checkout, mini cart
- Buat WC order: on/off
- Status awal order: default `wc-inquira-pending`
- Kosongkan cart setelah submit: on/off
- Halaman thank-you: pilih page atau pakai default

**WhatsApp**
- Aktif: on/off
- Label tombol
- Nomor tujuan (multi, satu per baris) + mode: `single` / `rotate` (round-robin) / `random`
- Template pesan dengan placeholder:
  `{site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total} {product_links} {submission_link}`
- `{items_plain}` = daftar produk tanpa harga, `{item_count}` = jumlah baris, `{total_qty}` = total kuantitas (untuk permintaan penawaran tanpa harga)

**Email**
- Aktif: on/off
- Label tombol
- Penerima admin (multi, dipisah koma)
- Subject admin dan subject customer (dengan placeholder)
- Kirim konfirmasi ke customer: on/off

**Form**
- Per field (`name`, `phone`, `email`, `company`, `address`, `note`): tampil on/off, wajib on/off, label, placeholder
- `company` default nonaktif
- `name` dan `phone` selalu wajib selama channel WhatsApp aktif
- `email` wajib hanya kalau Email satu-satunya channel aktif

**Anti-spam**
- Honeypot: selalu aktif
- Rate limit: maks N submission per IP per X menit (default 5 / 10 menit)
- Sumber IP visitor: default `REMOTE_ADDR`; header proxy (Cloudflare `CF-Connecting-IP`, `X-Real-IP`, `X-Forwarded-For` entri terakhir) hanya dibaca kalau dipilih admin, karena header bisa dipalsukan
- Panjang maksimal field: nama/email/perusahaan 190, nomor 30, alamat 1000, catatan 2000 karakter (dipotong di server, `maxlength` di form)
- Cloudflare Turnstile: on/off + site key + secret key

### 5.2 Frontend
- **Satu tombol, multi channel**: frontend hanya menampilkan satu tombol order. Satu submit disimpan sekali, lalu dikirim ke semua channel yang aktif (email ke admin + redirect ke WhatsApp). Channel yang tidak dicentang Enable tidak menerima apa pun. Kolom `channel` berisi daftar channel dipisah koma, mis. `whatsapp,email`
- Label tombol: label channel itu sendiri kalau hanya satu channel aktif, atau setting General → Button label kalau keduanya aktif
- Tombol dirender lewat hook WooCommerce sesuai penempatan, plus shortcode `[inquira_button product_id=""]`
- Kalau dipakai di single product, produk + variasi + qty yang dipilih ikut dikirim (tanpa harus masuk cart)
- Shortcode `[inquira_form title="" description="" product_id="" buttons="yes|no"]`: form inline di halaman mana pun. Tanpa `product_id` mengirim isi cart (cart kosong menampilkan notice), dengan `product_id` mengirim satu produk dan tetap jalan saat cart kosong (mis. di halaman depan). Dengan `buttons="no"`, tombol `[inquira_button]` tanpa `product_id` di halaman yang sama menjadi tombol submit form ini
- Daftar shortcode tampil di WooCommerce → Settings → Inquira → Shortcodes dan di halaman WooCommerce → Inquira
- Modal form ringan: vanilla JS tanpa jQuery dependency, aksesibel (focus trap, ESC untuk tutup, ARIA)
- Template bisa di-override dari theme di `yourtheme/inquira/`

### 5.3 Submission Dashboard — menu `WooCommerce → Inquira`
- **List** (`WP_List_Table`): ID, tanggal, nama, WA (link wa.me), email, channel, total, status, order (link)
- **Filter**: channel, status, rentang tanggal
- **Search**: nama, WA, email, ID
- **Bulk action**: ubah status, hapus, export CSV
- **Detail**: data customer, snapshot item, total, sumber (URL + UTM), IP, user agent, link order, internal notes, riwayat status
- **Status submission**: `new` → `contacted` → `converted` / `cancelled`
- **Ringkasan** di atas list: total hari ini, 7 hari, 30 hari, per channel, conversion rate (`converted` / total)
- **Export CSV**: mengikuti filter aktif, encoding UTF-8 BOM supaya aman dibuka di Excel
- Capability: `manage_woocommerce`

### 5.4 Integrasi WooCommerce
- Deklarasi kompatibilitas **HPOS** (`custom_order_tables`) dan **Cart/Checkout Blocks**
- Semua akses order lewat CRUD WC (`wc_get_order`, `wc_create_order`), **tidak pernah** langsung ke `wp_posts`/`wp_postmeta`
- Order dibuat dengan: line items, alamat billing, `customer_id` kalau login, meta `_inquira_submission_id`, `_inquira_channel`, `created_via = inquira`
- Status custom `wc-inquira-pending` didaftarkan dan masuk ke list status order WooCommerce
- Stok dikurangi mengikuti setting WC (`wc_maybe_reduce_stock_levels`) hanya saat status berubah ke processing/completed, tidak saat submission dibuat
- Sinkron status: submission diset `converted` → order bisa ikut diubah ke `processing` (opsional, setting)
- Metabox "Inquira" di halaman edit order: menampilkan channel dan link ke submission

## 6. Database

### `inquira_submissions`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | BIGINT UNSIGNED PK AI | |
| order_id | BIGINT UNSIGNED NULL | index |
| user_id | BIGINT UNSIGNED NULL | index |
| channel | VARCHAR(20) | `whatsapp`, `email`, atau gabungan `whatsapp,email`, index |
| status | VARCHAR(20) | default `new`, index |
| name | VARCHAR(190) | |
| phone | VARCHAR(30) | dinormalisasi ke `62xxx`, index |
| email | VARCHAR(190) NULL | index |
| company | VARCHAR(190) NULL | |
| address | TEXT NULL | |
| note | TEXT NULL | |
| items | LONGTEXT | JSON snapshot: product_id, variation_id, name, sku, qty, price, subtotal, attributes |
| total | DECIMAL(19,4) | |
| currency | VARCHAR(10) | |
| wa_target | VARCHAR(30) NULL | nomor admin yang dituju (rotator) |
| source_url | TEXT NULL | |
| utm | TEXT NULL | JSON |
| ip_address | VARCHAR(45) | |
| user_agent | VARCHAR(255) | |
| created_at | DATETIME | GMT, index |
| updated_at | DATETIME | GMT |

### `inquira_submission_notes`
| Kolom | Tipe |
|---|---|
| id | BIGINT UNSIGNED PK AI |
| submission_id | BIGINT UNSIGNED (index) |
| author_id | BIGINT UNSIGNED NULL |
| type | VARCHAR(20) — `note` / `status_change` / `system` |
| content | TEXT |
| created_at | DATETIME |

Schema dibuat lewat `dbDelta()` dan versinya disimpan di option `inquira_db_version`. Upgrade dicek saat `plugins_loaded`.

## 7. Struktur File

```
inquira/
├── inquira.php
├── uninstall.php
├── readme.txt
├── includes/
│   ├── Plugin.php
│   ├── Installer.php
│   ├── Settings.php
│   ├── Helpers.php
│   ├── Submission/
│   │   ├── Repository.php
│   │   ├── Handler.php
│   │   ├── Validator.php
│   │   └── RateLimiter.php
│   ├── Channel/
│   │   ├── ChannelInterface.php
│   │   ├── WhatsApp.php
│   │   └── Email.php
│   ├── Woo/
│   │   ├── OrderBridge.php
│   │   ├── OrderStatus.php
│   │   ├── CheckoutMode.php
│   │   └── OrderMetabox.php
│   ├── Frontend/
│   │   ├── Buttons.php
│   │   ├── Modal.php
│   │   ├── Shortcode.php
│   │   └── ThankYou.php
│   ├── Admin/
│   │   ├── Menu.php
│   │   ├── SubmissionsTable.php
│   │   ├── SubmissionDetail.php
│   │   ├── Stats.php
│   │   └── Export.php
│   └── Privacy.php
├── templates/
│   ├── button.php
│   ├── modal-form.php
│   ├── inline-form.php
│   ├── form-fields.php
│   ├── thank-you.php
│   └── emails/
│       ├── admin-submission.php
│       └── customer-confirmation.php
├── assets/
│   ├── css/inquira.css
│   ├── css/inquira-admin.css
│   ├── js/inquira.js
│   └── js/inquira-admin.js
└── languages/inquira.pot
```

Autoload: PSR-4 sederhana via `spl_autoload_register` (`Inquira\` → `includes/`). Tanpa Composer supaya bisa langsung di-zip dan diinstall.

## 8. Hook Publik (untuk developer/klien)

**Actions**
- `inquira_before_submission_save` (`$data`)
- `inquira_submission_created` (`$submission_id, $data`)
- `inquira_order_created` (`$order_id, $submission_id`)
- `inquira_submission_status_changed` (`$submission_id, $old, $new`)

**Filters**
- `inquira_form_fields` (`$fields`)
- `inquira_whatsapp_message` (`$message, $submission`)
- `inquira_whatsapp_number` (`$number, $submission`)
- `inquira_email_recipients` (`$recipients, $submission`)
- `inquira_should_create_order` (`$bool, $submission`)
- `inquira_button_html` (`$html, $channel, $context`)

## 9. Keamanan & Privasi
- Nonce di setiap request AJAX dan admin action
- Sanitize semua input (`sanitize_text_field`, `sanitize_email`, `sanitize_textarea_field`, `absint`) dan escape semua output
- Query DB hanya lewat `$wpdb->prepare()`
- Harga dan total **dihitung ulang di server** dari product ID; nilai harga dari client tidak pernah dipercaya
- Validasi produk: ada, published, purchasable, stok cukup
- Normalisasi nomor WA: `08xx` / `+62xx` / `62xx` → `62xx`
- Rate limit per IP via transient
- Registrasi WP Privacy exporter dan eraser untuk data submission
- `uninstall.php` hanya menghapus tabel dan option kalau setting "Hapus data saat uninstall" aktif (default: off)

## 10. Tahapan

| Fase | Scope | Selesai jika |
|---|---|---|
| **1. Fondasi** | Bootstrap, cek requirement WooCommerce, autoload, installer, tabel, HPOS declare, settings tab | Plugin menolak jalan tanpa WC, aktif tanpa error saat WC ada, tabel terbuat, settings tersimpan |
| **2. Submission core** | Modal, AJAX handler, validator, rate limit, repository, channel WA + Email | Submit dari kedua channel tersimpan di DB, WA redirect benar, email terkirim |
| **3. Integrasi Woo** | OrderBridge, status custom, checkout mode, single-product order, metabox | Order tercipta dengan item/total benar, mode `replace` berfungsi |
| **4. Dashboard** | List table, filter, search, detail, notes, bulk, export, stats | Admin bisa mengelola dan mengekspor semua submission |
| **5. Polish** | Rotator WA, UTM capture, Turnstile, template override, hook publik, privacy, i18n `.pot` | Semua hook terdokumentasi, template bisa di-override |
| **6. QA** | Test matrix di bawah | Semua checklist lolos |

## 11. QA Checklist
- [ ] Aktivasi Inquira ditolak kalau WooCommerce belum aktif
- [ ] WooCommerce dinonaktifkan paksa (via FTP rename) → Inquira tidak fatal error, hanya admin notice
- [ ] WooCommerce versi di bawah minimum → admin notice, modul tidak dimuat
- [ ] Produk simple, variable, dan qty > 1
- [ ] Order dari single product vs dari cart
- [ ] Guest vs user login
- [ ] HPOS on dan off
- [ ] Cart/Checkout Blocks vs shortcode klasik
- [ ] Mode `alternative` dan `replace`
- [ ] WA on / Email off, WA off / Email on, keduanya on, keduanya off (tombol tidak tampil)
- [ ] Rotator WA berputar dengan benar
- [ ] Rate limit memblokir submit berlebih
- [ ] Honeypot memblokir bot
- [ ] Email admin dan customer terkirim (cek via WP Mail SMTP log)
- [ ] Export CSV terbuka rapi di Excel (karakter Indonesia aman)
- [ ] Mobile: modal di ≤544px, tablet 545–921px, desktop ≥922px
- [ ] Kompatibel dengan LiteSpeed Cache / Perfmatters (AJAX tidak ter-cache, nonce tidak basi)
- [ ] Tema Astra dan Hello Elementor
- [ ] PHP 7.4 dan 8.3 tanpa warning/deprecation

## 12. Di Luar Scope v1
- Integrasi WhatsApp Business API (kirim otomatis)
- Payment link otomatis
- Multi-currency switcher khusus
- Halaman riwayat submission di My Account customer

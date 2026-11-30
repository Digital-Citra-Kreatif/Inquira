# Ordera

Plugin WooCommerce untuk order cepat via **WhatsApp** dan **Form Email**, dengan dashboard submission sendiri di WP Admin. Generik, dipakai lintas project: semua hal yang spesifik ke klien diatur lewat settings, filter, atau template override.

## Kebutuhan

- PHP 7.4+
- WordPress 6.5+
- WooCommerce 8.0+ (wajib aktif)

## Isi repo

| Path | Isi |
|---|---|
| `ordera/` | Source plugin. Folder inilah yang di-zip dan diinstall ke `wp-content/plugins/`. |
| `PLAN.md` | Rencana pengembangan: scope, fitur, schema database, tahapan, checklist QA. |
| `AGENT.md` | Aturan kerja untuk AI coding agent yang mengerjakan plugin ini. |

Folder `woocommerce.11.3.1/` (source WooCommerce untuk referensi API dan hook) sengaja tidak masuk repo, lihat `.gitignore`.

## Instalasi

1. Zip folder `ordera/` (isi zip harus berupa folder `ordera/` di level teratas).
2. Di WP Admin: Plugins → Add New → Upload Plugin, lalu aktifkan.
3. Buka **WooCommerce → Settings → Ordera**, nyalakan channel WhatsApp dan/atau Email, lalu isi nomor tujuan / penerima email.
4. Submission masuk ke **WooCommerce → Ordera**.

## Fitur

- Channel WhatsApp dan Email, bisa dinyalakan terpisah
- Tombol di single product, cart, checkout, mini cart, dan shortcode `[ordera_button channel="whatsapp|email" product_id=""]`
- Submission selalu disimpan ke database **sebelum** redirect ke WhatsApp atau kirim email
- Opsional membuat order WooCommerce dengan status custom `wc-ordera-pending`
- Mode checkout `alternative` (berdampingan) atau `replace` (menggantikan checkout bawaan)
- Dashboard: filter, search, detail, catatan internal, riwayat status, bulk action, export CSV
- Rotator nomor WhatsApp: `single`, `rotate`, `random`
- Anti-spam: honeypot, rate limit per IP, Cloudflare Turnstile
- Kompatibel HPOS, harga selalu dihitung ulang di server
- Template bisa di-override di `yourtheme/ordera/`

## Struktur plugin

```
ordera/
├── ordera.php            bootstrap, autoload, cek WooCommerce
├── uninstall.php
├── includes/
│   ├── Plugin.php        wiring semua modul
│   ├── Installer.php     tabel via dbDelta
│   ├── Settings.php      tab WooCommerce → Settings → Ordera
│   ├── Helpers.php       fungsi global ordera_*
│   ├── Submission/       Repository, Handler (AJAX), Validator, RateLimiter
│   ├── Channel/          WhatsApp, Email
│   ├── Woo/              OrderBridge, OrderStatus, CheckoutMode, OrderMetabox
│   ├── Frontend/         Buttons, Modal, Shortcode, ThankYou
│   ├── Admin/            Menu, SubmissionsTable, SubmissionDetail, Stats, Export
│   └── Privacy.php
├── templates/            button, modal-form, thank-you, emails/
├── assets/               css + js (vanilla, tanpa jQuery)
└── languages/ordera.pot
```

## Hook untuk developer

**Actions**

- `ordera_before_submission_save` (`$data`)
- `ordera_submission_created` (`$submission_id, $data`)
- `ordera_order_created` (`$order_id, $submission_id`)
- `ordera_submission_status_changed` (`$submission_id, $old, $new`)

**Filters**

- `ordera_form_fields` (`$fields`)
- `ordera_whatsapp_message` (`$message, $submission`)
- `ordera_whatsapp_number` (`$number, $submission`)
- `ordera_email_recipients` (`$recipients, $submission`)
- `ordera_should_create_order` (`$bool, $submission`)
- `ordera_button_html` (`$html, $channel, $context`)
- `ordera_phone_country_code` (`$code`), default `62`
- `ordera_client_ip` (`$ip`)
- `ordera_locate_template` (`$path, $name`)

## Theming

Warna dan radius diatur lewat CSS custom properties, misalnya di CSS tema:

```css
.ordera-buttons,
.ordera-modal {
	--ordera-primary: #0b5fff;
	--ordera-whatsapp: #0e7a5f;
	--ordera-radius: 12px;
}
```

## Lisensi

GPL-2.0-or-later

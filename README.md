# ek-2 (depo kökü)

EK-2 işe giriş / periyodik muayene formu için hasta belge sistemi. Git deposu: github.com/SHapeloglu/ek-2. Depo şu an tek uygulama içerir:

- [`ek2-system/`](ek2-system/README.md) — **EK-2 Hasta Belge Sistemi** (Laravel 13, PHP 8.4): doktorlar formun ön/arka yüzünü telefonla yükler, yönetici düzeltir, kayıtlar OCR hattına aktarılır.

## Canlı bilgiler (EK-2 uygulaması)

| Öğe | Değer |
|---|---|
| Adres | https://form.ek-2.com.tr (eski `ek-2.selimkilic.com.tr` buraya yönlenir) |
| Akış | host nginx → `127.0.0.1:8096` → konteyner `ek2-nginx` → `ek2-app` (PHP-FPM) |
| Veritabanı | ortak MySQL `mysql-ortak`, veritabanı `ek2_system` |
| Çalıştırma | `cd /root/ek-2/ek2-system && docker compose up -d --build` |

## ek-2.com.tr alan adının diğer alt alanları (host nginx, `/etc/nginx/sites-available/ek-2-com-tr-*`)

Aynı alan adı altında farklı sistemler yayınlanır; hepsi bu depoya ait değildir:

| Alt alan | Hedef |
|---|---|
| `form.ek-2.com.tr` | EK-2 uygulaması (bu depo) → `127.0.0.1:8096` |
| `etiket.ek-2.com.tr`, `denetim.ek-2.com.tr`, `zincir.ek-2.com.tr` | OCR etiketleme arayüzü → `127.0.0.1:5060` (etiket ve denetim parola korumalı) — kaynak: `/root/faz1-trocr-main` |
| `duzelt.ek-2.com.tr`, `kontrol.ek-2.com.tr` | `127.0.0.1:5070` → `duzelt-uyku.socket` vekili (5 dk boşta kalınca kapanır) → `127.0.0.1:5071` (`duzelt-5071` servisi) |
| `hekim.ek-2.com.tr` | hekim sohbet servisi `127.0.0.1:8095/indir/` ve Open WebUI `127.0.0.1:8080` |
| `ek-2.com.tr`, `www.ek-2.com.tr` | statik site `/var/www/ek-2.com.tr` + `127.0.0.1:5053` (kullanıcı paneli, `/root/projects/kullanici-paneli`) ve `127.0.0.1:5080` (`sfg-uyku.socket` vekili → `127.0.0.1:5081`: sentetik form üreticisi, `/root/projects/ocr/SyntheticFormGenerator_v3.2`) |

_Bu README 2026-11-11'de sunucu incelemesiyle oluşturuldu._

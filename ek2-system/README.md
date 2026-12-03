# EK-2 Hasta Belge Sistemi

Hekimin EK-2 (işe giriş / periyodik muayene) formunun ön ve arka yüzünü telefonla çekip hasta ve işyeri bilgisiyle yüklediği, kayıtların OCR hattına (`SHapeloglu/trocr-faz1`) aktarıldığı Laravel 13 uygulaması. Tarayıcı (scanner) ile tarama adımının yerini alır.

Canlı adres: https://form.ek-2.com.tr (2026-10-30; eski adres ek-2.selimkilic.com.tr buraya yönlenir)

## Roller
- `admin`: doktor ve işyeri hesaplarını yönetir; tüm kayıtları, tam TC'yi ve fotoğrafları görür; kaydı düzeltir (not zorunlu) veya iptal eder (neden zorunlu); erişim kaydını izler.
- `doctor`: mobil sihirbazla yeni EK-2 kaydı açar (işyeri → TC → ad → soyad → ön foto → arka foto → kontrol) ve yalnız kendi kayıtlarını görür.

## Özellikler (rotalardan, 2026-11-11)

**Yönetici (`/admin`):** gösterge paneli · doktor ve işyeri yönetimi · **görevlendirme** (tekrarlayan, çoklu doktor, çakışma kontrolü; seriyi toplu silme) · kayıt listesi (Tarih, Doktor, İşyeri, Hasta, Muayene başlıklarında sıralama) · kayıt detayı, düzeltme, iptal / yeniden etkinleştirme, silme · fotoğraf döndürme ve yeniden çekim isteme · kaydın **doktorunu değiştirme** (yalnız aktif doktorlar, değişiklik notu erişim kaydına yazılır) · "Erişim Kaydı" (audit).

**Doktor (`/app`):** kendi görevleri · kendi EK-2 kayıtları · yeni kayıt sihirbazı (işyeri büyük dokunmatik düğmelerle seçilir, her adımda ilk metin kutusuna imleç gider; yalnızca o gün görevli olunan işyerleri listelenir, doktor bazında serbest istisna tanımlanabilir) · fotoğraf kalite kontrolü · fotoğraf döndürme · ek sayfa ekleme.

Modeller: `User`, `Workplace`, `Assignment`, `Ek2Record`, `AuditLog`.

## Akış
1. Doktor kaydı yükler → `ocr_status = bekliyor`.
2. `php artisan ek2:ocr-aktar` her kayıt için OCR giriş klasörüne yazar:
   - `<uuid>1.jpeg` (ön), `<uuid>2.jpeg` (arka) — `homography_alan_kes.py` kuralı: yalnız `.jpeg`, son karakter sayfa no
   - `<uuid>.json` — künye (yalnız kayıt kimliği, kaynak, eski form adı, iki sayfa adı, yükleme zamanı; **T.C., ad, işyeri, doktor, konum, cihaz YAZILMAZ**); en son yazılır, "kayıt hazır" işaretidir
3. Admin kaydı düzeltirse kayıt yeniden aktarılır (künye ve fotoğraflar üzerine yazılır).
4. Admin kaydı iptal ederse aktarım klasöründeki dosyalar silinir, yerine `<uuid>.iptal.json` bırakılır.

## Kurulum (Contabo)
- Veritabanı: ortak MySQL konteyneri `mysql-ortak` (`/opt/mysql-ortak`, Docker ağı `ortak-db`), veritabanı `ek2_system`.
- `.env.example` → `.env`; `APP_KEY` için `base64:` + `openssl rand -base64 32`; DB ve admin bilgilerini girin.
- `mkdir ocr_aktarim && chown 82:82 ocr_aktarim` (konteynerdeki `www-data` = uid 82)
- `docker compose up -d --build`
- `docker exec ek2-app php artisan migrate --seed --force` (ilk admin `.env`'deki `ADMIN_EMAIL` / `ADMIN_PASSWORD`)
- Sistem nginx: yeni adres `docker/nginx/sistem-nginx-form-ek-2.conf` (ek-2.com.tr ortak sertifikası; sunucuda `/etc/nginx/sites-available/ek-2-com-tr-https` içinde), eski adres `docker/nginx/sistem-nginx-ek-2.conf` → `/etc/nginx/sites-available/ek-2` (yönlendirme). `nginx -t`, `systemctl reload nginx`
- Güncelleme: `git pull` → `docker compose up -d --build` → `docker exec ek2-app php artisan migrate --force`

Kod imajın içindedir; `storage` adlı Docker volume'ünde fotoğraflar, oturumlar ve günlükler durur.

## Güvenlik
- Fotoğraflar `storage/app/private/ek2` altında; public URL yok, yalnız yetki kontrollü controller üzerinden ve `no-store` ile verilir.
- Doktor yalnız `doctor_id = auth()->id()` olan kayıtlara erişir; listelerde TC maskelenir.
- TC, T.C. Kimlik No algoritmasıyla hem sunucuda hem sihirbazda doğrulanır.
- Giriş denemesi dakikada 5 ile sınırlı; oturum çerezi şifreli ve yalnız HTTPS.
- `audit_logs`: giriş/çıkış, başarısız giriş, kayıt oluşturma/görüntüleme, fotoğraf açma, düzeltme, iptal, OCR aktarımı, doktor/işyeri değişiklikleri (admin panelinde "Erişim Kaydı").

_README 2026-11-11'de güncellendi: 2026-10-30 sonrasında eklenen görevlendirme, doktor değiştirme ve sihirbaz değişiklikleri işlendi (`README.md.yedek-20261111`)._

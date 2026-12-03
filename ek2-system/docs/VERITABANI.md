# EK-2 veritabanı: kullanıcılar, migration ve test koruması

## Kullanıcılar (ortak MySQL, veritabanı `ek2_system`)
- `ek2_uygulama`: uygulamanın çalışma kullanıcısı. Yalnız SELECT, INSERT, UPDATE, DELETE. DDL (CREATE, ALTER, DROP) ve
  diğer veritabanları yok. `docker compose` ortamındaki `DB_USERNAME` budur.
- `ek2_migrasyon`: yalnız migration çalıştırmak için. Tam yetki `ek2_system` üzerinde, başka veritabanı yok.
- Şifreler sunucuda `/root/ek2-db-kullanicilari.env` dosyasında (chmod 600). Depoda yok.
- `audit_logs` tablosunda DELETE ve UPDATE, veritabanı tetikleyicileriyle engellidir (2026-12-03).

## Migration çalıştırma
Yapısal değişiklik gerektiren deploy'da uygulama kullanıcısı yerine migration kullanıcısı kullanılır:

    docker exec -e DB_USERNAME=ek2_migrasyon -e DB_PASSWORD="$(grep ^EK2_MIGRASYON_PW /root/ek2-db-kullanicilari.env | cut -d= -f2)" ek2-app php artisan migrate --force

Yeni bir tablo eklenen migration'dan sonra uygulama kullanıcısının bu tabloya erişimi, `ek2_system` üzerindeki
veritabanı düzeyindeki yetkiyle zaten vardır; ek bir GRANT gerekmez.

## Test koruması
- `APP_ENV=testing` iken `DB_DATABASE` `_test` ile bitmiyorsa uygulama açılmaz (`AppServiceProvider::boot`).
- Test verisi temizliği için yalnız test veritabanı kullanılır. `tinker` ya da `artisan` ile toplu silme yapılırken
  `DB_DATABASE` açıkça belirtilir ve kural `docs/OLAY-2026-10-16.md` içindeki kurallara uyar.
- Uyarı: bu koruma yalnız `testing` ortamını kapsar. Üretim ortamında `tinker` komutuyla yapılan silmeler bu kontrolden
  geçmez; bunlar için yukarıdaki yazılı kurallar ve `audit_logs` tetikleyicileri geçerlidir.

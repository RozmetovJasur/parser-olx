# olx.uz Parser — Slim asosidagi katalog instrumenti

## Overview
olx.uz'ning berilgan kategoriyasidan e'lonlarni yig'ib, PostgreSQL'da saqlaydigan va Twig web katalogida ko'rsatadigan **Slim asosidagi yengil PHP instrumenti**. Yig'ish `symfony/console` CLI command orqali ishga tushadi: kategoriya URL'i va sahifalar soni beriladi; parser har bir e'lon sahifasiga kirib to'liq ma'lumot (tavsif, barcha rasm havolalari) va sotuvchining aktiv e'lonlari sonini oladi. Har bir ishga tushirish (`run`) alohida **versiya (v1, v2, ...)** sifatida saqlanadi — katalogda versiyani sana bilan tanlab ko'rish mumkin. Hammasi Docker (docker-compose) ostida ishlaydi.

## Stack
- **Slim 4** (PSR-7/PSR-15) — katalog HTTP qatlami
- **symfony/console** — parser CLI command (`bin/console parse ...`)
- **Eloquent standalone** (`illuminate/database`) — modellar; **Phinx** — migration
- **Twig** (`slim/twig-view`) — katalog shablonlari
- **PHP-DI** — DI konteyner
- **Guzzle** + **Symfony DomCrawler** — sahifa olish va `__NEXT_DATA__` JSON / HTML o'qish
- **Docker compose**: `app` (PHP-FPM/Slim), `nginx`, `db` (PostgreSQL)

## Goals
- Kategoriya URL'i bo'yicha e'lonlarni CLI command bilan parse qilish
- Har bir e'londan: sarlavha, narx, havola, asosiy rasm, barcha rasm URL'lari, joylashuv, sana, to'liq tavsif
- Sotuvchining aktiv e'lonlari soni
- Har bir `run` ni alohida **versiya** sifatida saqlash; katalogda versiyani tanlab ko'rish
- `--pages` / `--limit` parametrlari bilan hajm nazorati
- Twig web katalogi: ro'yxat, rasm, narx, filtr/qidiruv, pagination, versiya tanlash
- Docker bilan bir buyruqda ko'tariladigan muhit

## Non-Goals
- Rasmlarni lokal yuklab olish (faqat URL saqlanadi)
- Narx tarixini alohida kuzatish (lekin versiyalarni qo'lda solishtirib ko'rish mumkin)
- Avtomatik cron/scheduler bilan ishga tushirish (hozircha qo'lda)
- Headless brauzer yoki rasmiy olx API integratsiyasi
- Foydalanuvchi autentifikatsiyasi, admin panel, e'lon joylash

## User Experience

### Parser ishga tushirish (CLI)
```bash
docker compose exec app php bin/console parse \
  --url="https://www.olx.uz/elektronika/telefonlar/" \
  --pages=5
```
Parametrlar:
- `--url` (majburiy) — kategoriya URL'i
- `--pages` (ixtiyoriy, default `1`) — nechta sahifa aylanilsin
- `--limit` (ixtiyoriy) — maksimal e'lon soni
- `--delay` (ixtiyoriy, default ~1.5s) — so'rovlar orasidagi pauza (anti-bot)

Ishlash paytida progress ko'rsatadi, oxirida hisobot:
```
[1/5] Sahifa o'qilmoqda... 42 ta e'lon topildi
  -> "iPhone 13 128GB" saqlandi
  ...
Versiya v2 yaratildi: 210 ta e'lon, 4 xato
```

### Katalogni ko'rish (web)
`http://localhost:8080` — Twig sahifa:
- Yuqorida **versiya tanlash dropdown'i**: `v2 — Telefonlar — 2026-06-28 14:30` (default: eng oxirgi versiya)
- E'lonlar **grid/karta** ko'rinishida: rasm, sarlavha, narx, joylashuv, sana
- **Qidiruv** (sarlavha bo'yicha) va **filtrlar**: narx oralig'i (min–max), joylashuv, tartiblash (narx ↑/↓, sana)
- **Pagination**
- Karta → **batafsil sahifa**: barcha rasmlar galereyasi, to'liq tavsif, sotuvchi va uning aktiv e'lonlari soni, "olx.uz'da ochish" havolasi, versiya + parse sanasi

Holatlar: ma'lumot yo'q bo'lsa yoki qidiruv natija bermasa — tegishli bo'sh holat xabari.

## Technical Approach

### Loyiha tuzilishi (taxminiy)
```
parser/
├── bin/console              # symfony/console entry (CLI)
├── public/index.php         # Slim entry (web)
├── src/
│   ├── Console/ParseCommand.php
│   ├── Parser/
│   │   ├── OlxClient.php      # Guzzle: sahifa olish, retry, delay
│   │   ├── ListingParser.php  # __NEXT_DATA__/HTML -> DTO
│   │   └── SellerParser.php   # sotuvchi sahifasi -> aktiv soni
│   ├── Model/Listing.php, ParseRun.php   # Eloquent
│   ├── Repository/ListingRepository.php
│   ├── Action/                # Slim controllerlar (katalog, batafsil)
│   └── Support/Container.php   # PHP-DI sozlamalari
├── templates/                 # Twig: layout, list, show
├── db/migrations/             # Phinx
├── config/                    # db, settings, routes
├── docker/ (nginx, php)
├── docker-compose.yml
└── composer.json
```

### Parsing oqimi
1. Har run boshida yangi `parse_runs` yozuvi yaratiladi (`version = max+1`, `status=running`).
2. `OlxClient` kategoriya sahifasini Guzzle bilan oladi (realistik `User-Agent`, til header'lari).
3. olx Next.js bo'lgani uchun HTML ichidagi `__NEXT_DATA__` (yoki `__PRELOADED_STATE__`) JSON'idan e'lonlar ro'yxati va keyingi sahifa olinadi (DOM selektorlardan barqarorroq). JSON topilmasa — DomCrawler bilan HTML fallback.
4. Har bir e'lon uchun batafsil sahifa olinadi → tavsif, barcha rasm URL'lari, sotuvchi havolasi.
5. Sotuvchi sahifasidan aktiv e'lonlar soni o'qiladi.
6. E'lon `run_id` bilan saqlanadi (bitta run ichida `external_id` bo'yicha dublikatsiz).
7. Oxirida `status=completed`, `total_count`/`error_count` yoziladi.

### Barqarorlik / anti-bot
- So'rovlar orasida `--delay` pauza, realistik `User-Agent`.
- Xato (404, timeout, parse) bitta e'lonni o'tkazib yuboradi, jarayonni to'xtatmaydi; hisobotga yoziladi.
- Guzzle uchun `retry` (2 marta) va `timeout`.

### DI / config
- PHP-DI konteyner CLI va web uchun umumiy (DB, Guzzle, repository).
- Sozlamalar `.env` (DB, BASE_URL, default delay/pages).

## Key Components
- **ParseCommand** — parametrlar, oqim, progress/hisobot, versiya yaratish.
- **OlxClient** — Guzzle wrapper: olish, retry, delay, header'lar.
- **ListingParser / SellerParser** — JSON/HTML → toza DTO.
- **ListingRepository** — saqlash va katalog filtr/qidiruv query'lari.
- **Slim Actions** — `CatalogAction` (ro'yxat + versiya + filtr + pagination), `ListingShowAction` (batafsil).
- **Twig templates** — `layout`, `list`, `show`.

## Ma'lumotlar modeli (PostgreSQL)

### `parse_runs` (versiyalar)
| ustun | tip | izoh |
|---|---|---|
| id | bigserial PK | |
| version | int, unique | avtomatik o'sadi: 1, 2, 3... |
| category_url | text | parse qilingan kategoriya |
| params | jsonb | pages, limit, delay |
| status | varchar | running / completed / failed |
| total_count | int | yig'ilgan e'lonlar soni |
| error_count | int | |
| started_at / finished_at | timestamptz | sana (katalogda ko'rsatiladi) |

### `listings`
| ustun | tip | izoh |
|---|---|---|
| id | bigserial PK | |
| run_id | bigint FK → parse_runs | qaysi versiyaga tegishli |
| external_id | varchar | unique `(run_id, external_id)` |
| title | varchar | qidiruv (index) |
| price | numeric(14,2), null | |
| currency | varchar(8) | so'm/$ |
| url | text | e'lon havolasi |
| location | varchar, index | filtr |
| posted_at | timestamptz, null | e'lon sanasi |
| description | text | to'liq tavsif |
| main_image_url | text | |
| images | jsonb | barcha rasm URL'lari massivi |
| seller_external_id | varchar | sotuvchi ID |
| seller_name | varchar | |
| seller_profile_url | text | |
| seller_active_count | int | aktiv e'lonlar soni (snapshot) |
| parsed_at | timestamptz | |
| created_at / updated_at | timestamptz | |

**Indekslar:** `parse_runs.version` (unique), `listings (run_id, external_id)` (unique), `title` (qidiruv — kerak bo'lsa `pg_trgm`), `price`, `location`, `posted_at`, `run_id`.

**Bog'lanish:** bitta `parse_run` ↔ ko'p `listing`. Sotuvchi ma'lumoti har versiya snapshot'i bilan birga denormalizatsiya qilinadi.

## Open Questions
- **Versiyalarni saqlash siyosati:** eski versiyalar cheksiz saqlanaversinmi, yoki keyinroq eskirganini o'chirish/prune imkoni kerakmi? (hozircha cheksiz deb qabul qilingan)
- **Sotuvchi aktiv soni:** "jami aktiv e'lonlar" mi yoki "shu kategoriyadagi e'lonlar soni" mi? (default: jami aktiv)
- **Versiya ko'lami:** versiya global ketma-ket (v1, v2) bo'lsinmi, yoki har kategoriya bo'yicha alohida? (hozircha global)
- **`__NEXT_DATA__` strukturasi:** real olx.uz sahifasida JSON tuzilishini tekshirib, parser selektorlari tasdiqlanishi kerak.
- **Anti-bot:** agar olx so'rovlarni bloklasa, proxy/rotatsiya kerak bo'lishi mumkin (hozircha rejada yo'q).
- **Qidiruv:** ma'lumot ko'paysa `pg_trgm` (trigram) index kerak bo'ladimi?

---
*Generated via /brainstorm on 2026-06-28*

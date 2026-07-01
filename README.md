# olx.uz Parser — Slim + PostgreSQL + Docker

olx.uz kategoriyasidan e'lonlarni `console command` orqali yig'ib, PostgreSQL'da
**versiyalar (v1, v2, ...)** bo'lib saqlaydigan va Twig web katalogida ko'rsatadigan
yengil instrument.

> To'liq dizayn: [docs/brainstorms/olx-uz-parser.md](docs/brainstorms/olx-uz-parser.md)

## Stack
- **Slim 4** — web katalog
- **symfony/console** — parser CLI (`bin/console parse`)
- **Eloquent** (`illuminate/database`) + **Phinx** — modellar va migratsiyalar
- **Twig** — shablonlar
- **Guzzle** + **DomCrawler** — sahifalarni olish/parse qilish
- **Docker** — `app` (PHP-FPM), `nginx`, `db` (PostgreSQL)

## Ishga tushirish

```bash
# 1. Sozlamalar
cp .env.example .env

# 2. Konteynerlarni qurish va ko'tarish
docker compose build
docker compose up -d

# 3. Bog'liqliklarni o'rnatish (vendor papkasi bind-mount ichiga tushadi)
docker compose exec app composer install

# 4. Migratsiyalar (parse_runs, listings jadvallari)
docker compose exec app composer migrate

# 5. Katalogni ochish
#    http://localhost:8080  (hozircha bo'sh — keyingi qadam)
```

## Parser ishga tushirish

```bash
docker compose exec app php bin/console parse \
  --url="https://www.olx.uz/elektronika/telefonlar/" \
  --pages=3
```

Har ishga tushirish yangi **versiya** yaratadi. Parametrlar:

| Parametr | Majburiy | Default | Izoh |
|---|---|---|---|
| `--url` | ha | — | Kategoriya URL'i |
| `--pages` | yo'q | `1` | Nechta sahifa aylanilsin |
| `--limit` | yo'q | — | Maksimal e'lon soni |
| `--delay` | yo'q | `1.5` | So'rovlar orasidagi pauza (soniya, anti-bot) |

Yakunda: `Versiya vN yaratildi: X ta e'lon, Y xato`.

## Katalog

`http://localhost:8080` — yuqorida **versiya tanlash** dropdowni (default: eng oxirgi),
qidiruv, narx oralig'i, joylashuv va tartiblash filtrlari, pagination.
Kartani bosganda: barcha rasmlar, to'liq tavsif, sotuvchi va uning aktiv e'lonlari soni.

## Tuzilma

```
bin/console            # CLI entry
public/index.php       # Slim entry
src/
  Console/             # ParseCommand
  Parser/              # OlxClient, ListingParser, SellerParser, Dto/
  Model/               # ParseRun, Listing (Eloquent)
  Repository/          # ListingRepository
  Action/              # CatalogAction, ListingShowAction (Slim)
templates/             # layout, list, show (Twig)
db/migrations/         # Phinx
config/                # bootstrap, container, settings, routes, phinx
docker/                # nginx, php
```

## Eslatmalar / cheklovlar

- **Selektorlar:** olx.uz Next.js asosida; HTML selektorlari sayt o'zgarsa
  moslashtirish kerak bo'lishi mumkin (`ListingParser`, `SellerParser`).
- **Anti-bot:** ko'p so'rovda olx bloklashi mumkin — `--delay` ni oshiring;
  kerak bo'lsa proxy qo'shiladi (hozircha rejada yo'q).
- **Rasmlar:** faqat URL saqlanadi (lokal yuklab olinmaydi).
- **Versiyalar** cheksiz saqlanadi (eskirganini o'chirish hali qo'shilmagan).

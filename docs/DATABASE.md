# REM database

One Laravel app, one database, two products:

| Product | URL | Who uses it | Tables |
|---|---|---|---|
| **Public website** (the new rem.mk) | `/`, `/properties`, `/services`, `/pricing`, `/about`, `/team`, `/contact` | Anyone | `properties`, `property_images`, `services`, `pricing_plans`, `team_members`, `faqs`, `pages`, `settings`, `inquiries` |
| **Investor portal** (REM INVEST, the app from the zip) | `/portal/...` | Signed-in investors | `users`, `categories`, `projects`, `investment_plans`, `allocations` |

The two share `users`, which holds both investors and REM staff. Nothing else links them. A rem.mk *property* is a managed apartment, house or plot listed for guests, tenants or buyers. A portal *project* is an investment with invested capital, a target value and a return. They are different things, so they live in different tables. If one building ever needs to appear in both places, add a nullable `property_id` to `projects`.

Development runs on SQLite (`database/database.sqlite`). The migrations are tested on SQLite and written for MySQL 8. Run `migrate:fresh --seed` against the production engine before launch. On PostgreSQL, migration `2026_12_12_100000` needs a raw `USING name::json` cast to change `categories.name` from string to JSON.

```bash
php artisan migrate:fresh --seed   # rebuilds the DB with demo + rem.mk content (erases everything)
php artisan test                   # 6 tests: portal + public site
```

---

## 1. Conventions (read these first)

**Translations live in the row.** A column marked *(tr)* below is JSON:

```json
{"en": "Cleaning Services", "mk": "Услуги за чистење", "tr": "Temizlik Hizmetleri"}
```

Read it with `$model->t('title')`. That returns the visitor's language, falls back to English, and then to any language that exists. The code is `app/Models/Concerns/Translatable.php`, about 15 lines, with no package. Each model declares which columns are translatable in `$translatable`. There are three languages, `mk`, `en` and `tr`, because rem.mk promises support in English, Macedonian and Turkish.

Fixed interface text ("Send", "Bedrooms", region names, unit names) is *not* in the database. It lives in `lang/mk.json` and `lang/en.json`. Rule of thumb: if an admin should be able to edit it, put it in the database; if a developer changes it with the design, put it in `lang/`.

**Money is whole units of a named currency**, stored as integers and never as floats. EUR and MKD are separate columns, because rem.mk prints both and some cleaning prices exist only in MKD. Neither currency is calculated from the other, so you control what is shown. Portal amounts (`capital`, `invested`, `target_value`) are whole euros. If cents ever become necessary, move to integer cents. Do not switch to `decimal` for money that gets added up.

**Statuses and types are strings**, not database `ENUM`s. They are cheaper to extend and behave the same on SQLite, MySQL and Postgres. The allowed values are listed per column below and enforced by validation.

**Publishing uses `published_at`.** NULL means draft, and a future date means it goes live automatically at that moment. See `Property::scopePublished()`.

**Ordering uses `sort_order`**, ascending. The admin panel edits it as a number in each form; drag-and-drop reordering is left off because Filament saves it with one bulk query, which the audit log would miss.

**Slugs** are unique, lowercase and URL-safe. Property slugs keep rem.mk's current form `rem-<airbnb id>`, so existing Google results and shared links keep working after the relaunch.

**Deleting:**
- Child rows that only make sense with their parent cascade: images with their property, plans with their service, allocations with their plan.
- References that are history get set to NULL instead: an inquiry keeps existing when its property is deleted.
- Categories cannot be deleted while a project or allocation uses them.

---

## 2. Relationships

```mermaid
erDiagram
  users ||--o| investment_plans : "has one"
  investment_plans ||--|{ allocations : "split into"
  categories ||--o{ allocations : "chosen in"
  categories ||--o{ projects : "groups"
  users ||--o{ inquiries : "handles (staff)"

  services ||--o{ pricing_plans : "priced by"
  properties ||--o{ property_images : "has"
  properties ||--o{ inquiries : "asked about"
  properties ||--o{ projects : "invested in"
  projects ||--o{ project_updates : "reported by"
  users ||--o{ investment_plans : "reviews (staff)"
  users ||--o{ posts : "writes"
  users ||--o{ audit_logs : "changed"
```

`team_members`, `faqs`, `pages` and `settings` stand alone.

---

## 3. Public website tables

### `properties`: the listings grid and detail pages
rem.mk today has 32 listings, all managed short-term Airbnb units in Skopje and Croatia. All 32 are seeded from the live site (`database/seeders/data/properties.csv`).

| Column | Type | Why |
|---|---|---|
| `slug` | string, unique | URL: `/properties/rem-1268276185590675214` |
| `title` *(tr)*, `description` *(tr, nullable)* | json | Card and detail text |
| `property_type` | string | `apartment`, `house`, `penthouse` (on rem.mk today); `plot`, `commercial` (for the "Selling plots" service). The type filter. |
| `listing_type` | string | `short_term`, `long_term` or `sale`. All of today's listings are short-term, but REM also does long-term rent and sales, so the new site can list those without a schema change. |
| `region` | string | Filter key: `skopje-center`, `skopje`, `skopje-suburbs`, `kvarner-bay`. The visible name comes from `lang/*.json` (`region.skopje-center` → "Центар, Скопје"). |
| `country` | char(2) | `MK` / `HR` |
| `address` | string, nullable | **Private.** rem.mk says "exact address on request", so the column is in the model's `$hidden` and never printed. Staff use it. |
| `bedrooms`, `bathrooms`, `guests` | tiny int | Card facts and the bedroom filter (1–5+) |
| `area_m2` | small int | Card fact |
| `price`, `currency`, `price_period` | int, char(3), string | Optional. Short-term listings have no price on rem.mk (Airbnb handles it). For rent or sale: `price_period` = `month` or `total`; `night` is allowed too. |
| `airbnb_id` | string, unique, nullable | Links the row to Airbnb and enables a future sync |
| `external_url` | string, nullable | "Book on Airbnb" button |
| `is_featured` | bool | Home page "Featured properties" (3 today) |
| `meta_title`, `meta_description` *(tr)* | json | SEO. When empty, the page uses "<title> - REM Real Estate". |
| `sort_order`, `published_at`, timestamps | | See conventions |

Index on (`published_at`, `region`, `property_type`) because the grid always filters on those.

### `property_images`
| Column | Why |
|---|---|
| `property_id` | Cascade delete |
| `url` | A storage path (`properties/abc.jpg`) or a full URL. **Today every photo is hot-linked from Airbnb's CDN (`a0.muscache.com`).** Airbnb can change or remove these at any time. Before launch, download them into `storage/app/public` and store the path. |
| `alt` *(tr)* | Accessibility and image SEO |
| `sort_order` | First image = the card photo |

Only the first photo per listing is seeded. rem.mk shows 5 per listing; add the rest with the admin panel or an import.

### `services`: the 10 services (Furniture Supply from REM China added; see 4b for `company` and `audiences`)
| Column | Why |
|---|---|
| `slug` | Anchor and future detail page (`/services#cleaning`) |
| `interest` | The contact-form key this service sends: `/contact?interest=cleaning`. Several services can share one key (long-term and unoccupied management both send `management`, matching rem.mk). |
| `title`, `summary`, `body` *(tr)* | Name, card text and long text. **`summary` and `body` are empty.** rem.mk's paragraphs were not copied; the content team writes them. |
| `bullets` *(tr)* | A list per language: `{"en": ["Regular inspections", ...]}`. Seeded from rem.mk. |
| `image` | Nullable until the design team delivers images |
| `status` | `active`, `coming_soon` (Rent a Car today) or `hidden` |
| `sort_order` | "Service 01–09" numbering |

### `pricing_plans`: the /pricing page
One service has many plans. Cleaning alone has 13, split into groups.

| Column | Why |
|---|---|
| `service_id` | Which service card the plan sits under |
| `group` *(tr, nullable)* | Sub-heading inside a service: "Monthly subscription", "One-off", "Deep cleaning", "Extras" |
| `name` *(tr)* | "Essential", "Premium Lux", "70/30% Profit Sharing Plan" |
| `price_eur`, `price_mkd` | Whole units; either can be NULL (several cleaning prices exist only in MKD) |
| `percent` | decimal(5,2): "2% by sale", "70% to owner" |
| `billing_unit` | `month`, `one_off`, `hour`, `m2`, `room`, `sale`, `revenue_share`, `quote`. Drives the "/ month" suffix; `quote` shows no price. |
| `note` *(tr)* | Fine print: "Municipality of Centar only", "Minimum 3 hours" |
| `bullets`, `exclusions` *(tr)* | Inclusions and exclusions lists. Empty for now. |

All 18 of rem.mk's prices are seeded.

### `team_members`
`name` (Latin), `name_local` (Cyrillic, **empty: fill in**), `role` *(tr)*, `bio` *(tr)*, `photo` (rem.mk says portraits are coming), `is_visible`, `sort_order`. The 5 people from rem.mk/team are seeded.

### `faqs`
`question` *(tr)*, `answer` *(tr, nullable)*, `sort_order`. The 6 questions from the rem.mk home page are seeded. **Their answers are not**, because rem.mk loads them with JavaScript and they could not be read. FAQs without an answer are hidden, so the site never shows an empty answer.

### `pages`: SEO and free text for fixed pages
`slug`, `title` *(tr)*, `body` *(tr)*, `meta_title` *(tr)*, `meta_description` *(tr)*, `og_image`.

There is one row per fixed page: `home`, `properties`, `services`, `pricing`, `about`, `team`, `contact`, `real-estate-agencies-macedonia` (rem.mk's SEO landing page) and `privacy`. These rows let marketing change page titles and descriptions without a deploy. `about`, `privacy` and the SEO page render `body` directly. **The privacy page is empty, and it must be written before launch,** because the contact form asks for consent to it.

### `settings`: site-wide values
A key/value table with a JSON value, so a value can be text, a number or a translated object.

| key | seeded value |
|---|---|
| `phone` | +389 70 886 624 |
| `email` | info@rem.mk |
| `whatsapp` | 38970886624 (used for `wa.me` links) |
| `instagram` | remrealestate.mk |
| `address` *(tr object)* | Sv. Kiril i Metodij 3, Skopje |
| `stat_locations` | 90 ("90+ locations under REM care") |

Every `site.*` view receives them as `$settings` (see `AppServiceProvider`). They are loaded with one query per request. Add `office_hours`, `facebook`, `linkedin` and so on as new rows; no migration is needed.

### `inquiries`: leads from the contact form
rem.mk has no form today; visitors have to email or WhatsApp. The new site stores every inquiry so nothing gets lost in an inbox.

| Column | Why |
|---|---|
| `name` | Required |
| `email`, `phone` | At least one is required (validation: `required_without`) |
| `interest` | One of the services' `interest` keys or `other`. The "I am looking for" choices on the home page link here pre-selected. |
| `property_id` | Set when the visitor comes from a listing's "Contact REM" button. NULL on delete. |
| `message` | Up to 5,000 characters |
| `locale` | Answer them in the language they wrote in |
| `status` | `new`, `contacted`, `closed`, `spam`: a small sales pipeline for the admin panel |
| `handled_by` | Staff user who took it |
| `consent_at` | **Required.** When the visitor accepted the privacy policy. North Macedonia's personal data law follows GDPR, so you need proof of consent and a reason to keep the data. |

Protection: CSRF; a limit of 5 posts per minute per IP; a hidden "website" field that only bots fill in. Index on (`status`, `created_at`) for the admin inbox.

---

## 4. Investor portal tables

### `users` (Laravel default + 2 columns)
`name`, `email` (unique), `password` (bcrypt hash), `email_verified_at`, `remember_token`, plus:
- `is_admin` (bool): REM staff. It is deliberately **not** mass-assignable, so a form can never make someone an admin.
- `is_visible` (bool): whether other investors see the real name or "Anonymous investor #10xx".

### `categories`: investment types
`name` *(tr)*, `historical_return` decimal(5,1), for example Renovation at 28.6%. Six are seeded. `name` became translatable in migration `2026_12_12_100000`. Before that, the Macedonian names were hard-coded in `lang/mk.json` and keyed on the English name, so any category an admin added would never have been translated.

### `projects`: what investors' money goes into
`category_id`, `name`, `location`, `image_url`, `invested`, `target_value` (whole €), `return_pct` (target while active, actual once completed), `progress` (0–100), `status` (`active` or `completed`). Seven demo projects are seeded; **all their figures are made up.**

### `investment_plans`: one plan per investor
`user_id` (unique, so one plan each), `capital` (whole €, set by staff only), `agreement_signed_at`, `status` (`draft`, `submitted`, `changes_requested`, `confirmed`), `submitted_at`, `confirmed_at`, `review_note` and `review_note_at` (shown to the investor). This is an *intention*: "No funds are transferred."

### `allocations`: how the plan splits across categories
`investment_plan_id`, `category_id`, `percent` (0–100). A draft may have any total; submitting requires exactly 100, enforced in `InvestmentController` inside a transaction. A unique index on (plan, category) means a category can't appear twice in one plan. The plan's expected return is the percent-weighted average of the categories' historical returns (`InvestmentPlan::weightedReturn()`).

### `allocation_projects` and `invitations`
`allocation_projects`: `allocation_id`, `project_id`, `percent` (of total capital), unique per pair. `invitations`: `name`, `email`, `token_hash`, `capital`, `agreement_signed_at`, `locale`, `expires_at`, `accepted_at`, `invited_by`. `users.privacy_accepted_at` records the terms tick.

---

## 4b. Buyer and investor focus (migration `2026_12_12_200000_shape_site_for_buyers_and_investors`)

The site mainly targets **apartment buyers** and **investors with large capital**; owner services stay as cross-sell and owner acquisition. Public URLs: `/buy`, `/buy/guide`, `/rent`, `/stay`, `/properties/{slug}`, `/invest`, `/projects`, `/projects/{slug}`, `/services`, `/services/{slug}`, `/pricing`, `/blog`, `/blog/{slug}`, `/team`, `/contact`, `/about`, `/privacy`, `/real-estate-agencies-macedonia`, `/sitemap.xml`. Macedonian at `/`, English at `/en/...`, Turkish at `/tr/...`; `/properties` redirects (301) to `/stay`.

| Table | Added |
|---|---|
| properties | `status` (available, reserved, sold, rented), `municipality`, `floor`, `floors_total`, `construction_status` (new, under_construction, resale), `completion_date`, `furnished`, `parking`, `elevator`, `heating`, `lat`, `lng`, `features` (tr). `listing_type` decides `/buy` (sale), `/rent` (long_term), `/stay` (short_term). |
| property_images | `kind` (photo, floor_plan, render, before, after) |
| services | `company` (invest, rem, rea, rac, china), `audiences` (JSON: buyer, investor, owner, renter, guest; drives cross-sell on property pages) |
| inquiries | `audience` (buyer, investor, renter, guest, owner, other; derived from `interest`), `details` (JSON qualifiers: budget_eur, financing, timeframe, capital_range, horizon, country), `preferred_at`, `utm_source`, `utm_medium`, `utm_campaign`, `referrer` (first touch of the visit), `user_id` |
| projects | `slug`, `summary` (tr), `is_public`, `data_status` (demo, verified), `property_id`, `completed_at`. Public only when `is_public` and `verified`. |
| categories | `data_status` |
| investment_plans | `reviewed_by`, `reviewed_at`, `staff_note` (hidden from the investor) |
| **project_updates** (new) | project_id, title (tr), body (tr), progress, image, published_at. Feeds the portal activity feed and public case studies. |
| **posts** (new) | slug, audience, title, excerpt, body, meta_title, meta_description (all tr), cover, author_id, published_at |
| **audit_logs** (new) | user_id, action (created, updated, deleted), subject_type, subject_id, changes (JSON, `[old, new]` per field; hidden fields such as passwords are never written), created_at. Written by the `Audited` trait on 14 models, only for signed-in users (visitors' inquiries, seeders and console commands are not logged); bulk query updates are not logged either. |

Demo data stays marked: projects and categories default to `data_status = demo`; `DemoListingsSeeder` (run only on purpose) titles every listing `[DEMO]`.

Open decisions for this direction: investment model (buy-to-let, project funding, or both); sale stock at launch (own, brokered, none); admin panel (built: Filament at `/admin`, see §8); AML/KYC (ask the lawyer); which projects become verified; production database (MySQL 8 assumed).

## 5. Laravel system tables (created by the framework)

| Table | What it holds | Note |
|---|---|---|
| `sessions` | Logged-in sessions | Stores IP address and user agent, which counts as personal data. Old rows are pruned automatically. |
| `password_reset_tokens` | Reset links | Needed once "forgot password" is added |
| `cache`, `cache_locks` | Cache and rate-limit counters | The login and contact rate limits live here |
| `jobs`, `job_batches`, `failed_jobs` | Queue | For sending inquiry emails without slowing the form |

---

## 6. How rem.mk maps onto this

| rem.mk today | New table |
|---|---|
| /properties grid, filters, detail pages (32) | `properties` + `property_images`; the grid is now `/stay`, and `/properties` redirects there (301) |
| /services (9 sections) | `services` (10 now) |
| /pricing (18 prices) | `pricing_plans` |
| /team (5 people) | `team_members` |
| Home FAQ (6) | `faqs` |
| Phone, email, WhatsApp, Instagram, office, "90+" | `settings` |
| Page titles and meta descriptions | `pages` |
| /about, /real-estate-agencies-macedonia | `pages` (body) |
| "Inquire now" → email or WhatsApp only | `inquiries` (new form) |
| /sitemap.xml (static, 40 URLs, no lastmod) | Generated from `pages`, `properties`, `projects`, `services` and `posts`, in mk, en and tr with `hreflang` |

The four "values" on /about (Trust, Professionalism, Reliability, Transparency) are design copy: they go into the about page `body` or the template, not a table.

---

## 7. Deliberately not built yet

Nothing on rem.mk or in the portal uses these yet, so they would be empty tables to maintain. Add each one when its feature is real:

- **Testimonials, partner logos, careers:** none exist on rem.mk. Each is one table shaped like `faqs` when needed.
- **Property amenities checklist** (Wi-Fi, parking…): rem.mk puts these in the description text. Add `amenities` + a pivot table when the design shows icons.
- **Airbnb sync** (prices, availability, reviews): `airbnb_id` is ready for it.
- **Real money in the portal** (payments, payouts, KYC documents, contracts): this is regulated territory. It needs legal advice before any schema.
- **Roles beyond `is_admin`:** the admin panel (`/admin`) is all-or-nothing for staff. Add roles if sales, cleaning and management staff need different permissions.
- **Image uploads in the admin panel:** images, covers and photos are entered as URLs or storage paths. Add Filament `FileUpload` (plus `php artisan storage:link` and a disk) when listing photos move off Airbnb's CDN.

---

## 8. Open decisions for the team

1. **Language in the URL.** Done: Macedonian at `/`, English at `/en/...`, Turkish at `/tr/...` (`app/helpers.php` `lurl()`); the portal keeps its language in the session. Still open: Turkish has no translations, so `/tr` shows English while `hreflang` and the sitemap announce it. Translate it, or drop `tr` from both until then.
2. **Default language.** Set for now: Macedonian on site and portal, English at `/en` (both briefs ask for MK + EN).
3. **Inquiry notifications.** Built: each inquiry is emailed to the `email` setting (info@rem.mk) once `MAIL_*` is set in `.env`; a mail failure never loses the saved lead.
4. **Content to fill in before launch:** FAQ answers, service summaries, Cyrillic team names, team photos, all mk/tr translations, the privacy policy, and the remaining listing photos (moved off Airbnb's CDN).
5. **Admin panel.** Built: Filament 5 at `/admin` (`app/Filament/`, `app/Providers/Filament/AdminPanelProvider.php`). Only users with `is_admin = true` get in (`User::canAccessPanel`); everyone else gets 403. Demo login after `migrate:fresh --seed`: `admin@demo.test` / `password` (change it before any shared deploy).
   - **Inquiries:** inbox with filters (status, audience, interest, `utm_source`); staff set `status` and `handled_by`, everything else is read-only.
   - **Properties** with images (`kind`), **Projects** with updates (drafts included). A project is on the site only when *Public* is on **and** figures are *Verified*; the form and list say so.
   - **Investment plans:** read the allocations; saving the review writes `reviewed_by`/`reviewed_at` and the internal `staff_note`.
   - **Content:** services with pricing plans, posts, pages, FAQs, team, settings (JSON value). **Investment categories** (historical returns). **Users:** create investor accounts (no public signup; `is_admin` can't be set from a form). **Audit log:** read-only.
   - Translatable columns get one input per language (`app/Filament/Tr.php`); empty languages are not stored (`Translatable` drops them on save). Every change made in the panel lands in `audit_logs`.
   - Still open: which staff get `is_admin` (promote with `php artisan tinker`: `User::where('email', …)->first()->forceFill(['is_admin' => true])->save()`).

---

## 9. Files

| What | Where |
|---|---|
| Portal tables (from the zip, untouched) | `database/migrations/2026_12_12_000000_create_rem_tables.php` |
| Translatable categories + unique allocations | `database/migrations/2026_12_12_100000_harden_portal_tables.php` |
| Public site tables | `database/migrations/2026_12_12_100001_create_site_tables.php` |
| Demo portal data | `database/seeders/DatabaseSeeder.php` |
| rem.mk content | `database/seeders/SiteSeeder.php`, `database/seeders/data/properties.csv` |
| Models | `app/Models/` (translation helper in `Concerns/Translatable.php`) |
| Public site logic | `app/Http/Controllers/SiteController.php`, `app/Http/Controllers/PropertyController.php`, `routes/web.php`, `app/helpers.php` |
| Buyer and investor columns, project updates, posts, audit log | `database/migrations/2026_12_12_200000_shape_site_for_buyers_and_investors.php`, `app/Models/Concerns/Audited.php` |
| Language from the URL, campaign tracking | `app/Http/Middleware/SetLocale.php`, `app/Http/Middleware/TrackAttribution.php` |
| Made-up sale and rent listings (run on purpose only) | `php artisan db:seed --class=DemoListingsSeeder` |
| Placeholder pages (replace with the design) | `resources/views/site/` |
| Admin panel (Filament) | `app/Filament/`, `app/Providers/Filament/AdminPanelProvider.php` |
| Tests (13, all passing) | `tests/Feature/AllocationTest.php`, `tests/Feature/SiteTest.php`, `tests/Feature/AdminTest.php` |

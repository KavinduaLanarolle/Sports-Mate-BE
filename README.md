# Sports Mate

Book a sports court in Sri Lanka in three taps: find a court nearby, pick a time, pay.

This repo (**Sports-Mate-BE**) is the Laravel 13 app: REST API (`/api/v1`), the player web app, and the admin panel (`/admin`). The Flutter app for Android and iOS is in **Sports-Mate-FE** and uses the same API.

Branches: **`dev`** is where work lands; **`prod`** is the release branch. Merge `dev` → `prod` to release.

## Quick start

### Backend, web app and admin

```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite          # or set DB_* for MySQL
php artisan migrate --seed               # sample sports, venues and an admin
php artisan serve                        # http://localhost:8000
php artisan schedule:work                # releases unpaid holds every minute (use cron in production)
```

- Player site: http://localhost:8000 (landing), `/book`, `/map`, `/owners`
- Admin: http://localhost:8000/admin — seeded login `admin@sportsmate.lk` / the `ADMIN_PASSWORD` in `.env` (defaults to `password`; change it). Create more admins with `php artisan sportsmate:admin you@example.com`.
- Tests: `php artisan test`

### Mobile

See the Sports-Mate-FE repo.

## How booking works

1. **Find** – results first: venues for the chosen sport and day, each with its next open times.
2. **Pick your time** – hourly slot grid; tap the next slot to extend (up to 4 hours). "Any free court" picks the cheapest court free for the whole range.
3. **Review & pay** – summary, repeat-weekly switch (books 4 weeks, skipping taken weeks), wallet applied first, email code sign-in only here (no passwords, no phone numbers).

Placing a booking holds the slot for 10 minutes while the player pays. Player-facing states are **Confirmed**, **Waiting for venue** (venues that approve by hand), **Playing now** (derived from the clock) and **Cancelled**. Cancelling before the venue's free-cancel time refunds in full, after it refunds half, and refunds go to the Sports Mate Wallet instantly. A venue cancellation always refunds in full.

## Court map

Every sports court in Sri Lanka on one map (`/map`, API `GET /map`), so players have a reason to come before every venue is a partner.

- **Red pins** are partner venues: bookable on Sports Mate.
- **White pins** are other courts (`listings` table) with phone and website when known, and a "Own this court? Claim it" link to `/owners`.
- Courts come from **OpenStreetMap** (© OpenStreetMap contributors, ODbL; attribution is shown on the map and in the footer): named sports centres, sports halls, stadiums and pitches with a sport we show, excluding private ones. `php artisan sportsmate:import-courts` fetches them from the Overpass API (`OVERPASS_URL`). Where a scheduler runs (Render, `schedule:work`) it imports within an hour of the first deploy and refreshes every Monday. On Vercel there is no scheduler, so press **Refresh from OpenStreetMap** under Admin → Court map (bulk upsert, fits the 30 s function limit).
- Admin → Court map: hide anything that isn't a real court, and link a listing to its partner venue once the owner joins (it then shows once, as a red pin).
- Owners send a claim or a new court from `/owners` (or `POST /claims`); they appear under Admin → Owner requests.
- Tiles: OpenStreetMap's standard tiles by default (`MAP_TILE_URL`, `MAP_TILE_ATTRIBUTION`). They are free for light use under the [OSM tile policy](https://operations.osmfoundation.org/policies/tiles/); switch to a tile provider's free plan if traffic grows. Leaflet and Leaflet.markercluster are vendored in `public/vendor/leaflet`.

## Payments

Payments go through `App\Services\Payments\PaymentGateway`. Two drivers exist:

- `fake` (default): a built-in test checkout page with Pay / Fail buttons. No money moves.
- `payhere`: PayHere hosted checkout with hash signing and `notify_url` verification. Set `PAYMENT_DRIVER=payhere` and the `PAYHERE_*` keys, then test in the PayHere sandbox before going live. The provider is not final, so add another driver by implementing the interface.

The mobile app opens the same hosted checkout URL in the browser and polls the booking until it is paid.

## Sign-in email

Players sign in with a 6-digit code sent to their email (`App\Services\EmailCodeService`, mail `App\Mail\SignInCode`). It uses Laravel's normal mail settings, so any SMTP works. Free options with no card: Brevo (300 emails a day) or a Gmail app password. Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`. Until then mail goes to the log; with `OTP_DEBUG=true` the code is also shown on screen / returned by the API for testing. Set `OTP_DEBUG=false` before launch.

## The app after a booking

Once a player has a booking, `/games` and `/wallet` on the website send them to `/app`, which points to the stores; the ticket page still opens so it can be shown at the venue, but changes happen in the app. Store links come from `ANDROID_APP_URL` and `IOS_APP_URL` and show as "Coming soon" until set. Turn the push off with `APP_ONLY_AFTER_BOOKING=false`.

## Brand

Colours, type and components come from the Sports Mate brand kit: mostly white, red `#D7192A` for actions and selection, ink `#0B0B0C` for text only, Barlow Condensed for times and prices, Court Pin logo. Web CSS lives in `public/css` (`tokens.css` is generated from the kit's `tokens.json`) ; Flutter tokens are in Sports-Mate-FE `lib/theme.dart`.

## Code map
Laravel app that serves the REST API (`routes/api.php`, prefix `/api/v1`), the player web app (`routes/web.php`) and the admin panel (`/admin`). 
Key pieces:

- `app/Services/AvailabilityService.php` – hourly availability per venue, court and date (bookings, live holds and admin closures)
- `app/Services/BookingService.php` – quote, place (with wallet and weekly repeat), payment result, approve, cancel/refund, release expired holds
- `app/Services/Payments/` – `PaymentGateway` interface, `FakeGateway`, `PayHereGateway`
- `app/Http/Controllers/Admin/` – dashboard, venues and courts, schedule and slot closures, bookings, sports

## API

| Method | Path | Auth |
| --- | --- | --- |
| GET | `/sports` | – |
| GET | `/venues?sport=&date=&lat=&lng=&q=` | – |
| GET | `/venues/{slug}` | – |
| GET | `/venues/{slug}/availability?date=&sport=` | – |
| GET | `/map?sport=&q=` → partner venues and listed courts | – |
| POST | `/claims` `{venue_name, owner_name, phone, listing_id?, area?, sports?, email?, message?}` | – |
| POST | `/auth/code` `{email}` | – |
| POST | `/auth/verify` `{email, code, name?}` → `{token, user}` | – |
| GET/PATCH | `/me` | Bearer |
| GET | `/me/wallet` | Bearer |
| POST | `/bookings/quote` | – |
| GET | `/bookings?tab=upcoming\|past` | Bearer |
| POST | `/bookings` → `{data, payment: {checkout_url}}` | Bearer |
| GET | `/bookings/{ref}` | Bearer |
| POST | `/bookings/{ref}/cancel` | Bearer |

## Free hosting (Render + Neon)

The repo deploys as one Docker web service on Render's free plan, with a free Neon Postgres database.

1. In Neon, create a project in AWS Singapore and copy its connection string.
2. In Render, choose **New > Blueprint**, pick this repo, and paste the Neon string as `DB_URL` when asked. `render.yaml` sets the rest.
3. On each start the container runs migrations and the (idempotent) seeder, then serves the site with Apache and runs the scheduler in the background.
4. The admin login is `admin@sportsmate.lk` with the generated `ADMIN_PASSWORD` shown in the service's Environment tab.

The free service sleeps after 15 minutes without traffic, so the first request afterwards takes about a minute. `OTP_DEBUG=true` and `PAYMENT_DRIVER=fake` are on for testing; turn them off before launch.

## Free hosting on Vercel (no card)

Vercel's free Hobby plan runs the app as a PHP serverless function (`vercel.json`, `api/index.php`, community `vercel-php` runtime).

1. In Vercel, **Add New > Project**, import this repo, keep the defaults.
2. Add two environment variables: `DB_URL` (the Neon connection string) and `ADMIN_PASSWORD` (pick one), then **Deploy**.
3. The first request migrates and seeds the database. Admin login: `admin@sportsmate.lk` with your `ADMIN_PASSWORD`.

There is no scheduler on Vercel, so unpaid holds are released during requests (at most once a minute). Sessions use encrypted cookies and logs go to Vercel's function logs.

## Owner sign-up and plans

Owners sign up at `/owners/join` (email code, no password), add their sports, number of courts, price per hour and opening hours, and go live straight away on a free trial. Their dashboard is `/owner`: trial days left, upcoming bookings, bank details and a receipt upload. Admins check receipts under **Admin → Owner plans** and approve, which extends the plan by the months paid. A venue stays bookable for the grace days after its plan ends, then hides until a receipt is approved. Venues the team adds in the admin have no plan.

Receipts are stored in the database (base64, up to 3 MB), because serverless hosts have no lasting disk.

Settings: `OWNER_TRIAL_DAYS` (30), `OWNER_GRACE_DAYS` (7), `OWNER_MONTHLY_FEE` (LKR 2500), and the bank details `BANK_NAME`, `BANK_BRANCH`, `BANK_ACCOUNT_NAME`, `BANK_ACCOUNT_NUMBER`.

## Live app demo on the landing page

The "Try the app" section runs the real Flutter app, built for the web, inside a phone frame (full screen on phones). The build lives in `public/demo` and calls `/api/v1` on the same site. To refresh it after app changes, run `scripts/update-app-demo.sh ../Sports-Mate-FE` (needs Flutter) and commit `public/demo`.

## Home page: the island map

`/` is one screen: an animated map of Sri Lanka by district (`public/js/island.js`). Tap a district to zoom in and see its areas (nearest postal town to each court, with crowded labels folded into the busier neighbour), tap an area for a street map with the courts and the visitor's location, and tap a bookable court for a week of open times (`GET /api/v1/venues/{slug}/week`) with filters for sport, court, time of day and length. The place is kept in the URL hash (`#colombo/nugegoda`), so the phone's back button zooms out.

Data files in `public/data`: district shapes from svg-maps/sri-lanka (CC BY 4.0) with a fitted lat/lng projection, and postal town locations from geo-sl (MIT). Licences are next to them.

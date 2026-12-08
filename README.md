# London Community Park bookings

Book seats for a Christmas season at an imaginary London park: pick exact seats on a plan, pay with a test card, and get QR tickets that staff scan at the gate.

Plain PHP and MySQL, with no framework and no PHP packages. The 3D park and the view from each seat are built with Three.js.

![The home page](docs/home.webp)

## Try it

Press **Try it as a visitor** or **Try it as staff** on the home page. You get a private copy of the park with sample sales in it, and you can switch between the two sides to watch your own booking arrive in the office. It is deleted after a day.

## What it does

| Visitors | Staff |
| --- | --- |
| Choose seats on a live plan, or ask for seats together | Sales chart and how full each date is |
| Seats held for ten minutes while paying | Add events, set prices, add or call off dates |
| QR tickets, printing and calendar file | Search, refund and export bookings |
| Cancel, with a refund that depends on the notice | Scan tickets at the gate |

![Choosing seats](docs/seats.webp)

The home page is a little 3D park you can turn, with a working train, a carousel and a lake. When choosing seats, **See the view in 3D** shows the stage, lake or train window from that exact seat, with the sold seats around you filled.

## How the hard parts work

**A seat cannot be sold twice.** Each sold seat is a row in `tickets`, with `live = 1` while taken and `NULL` once given back. The unique key `(performance_id, seat, live)` makes the database refuse a second sale. MySQL ignores `NULL`s in a unique key, so history stays. A test has six processes ask for the same seats at the same instant and checks that exactly one gets them.

**Holds need no background job.** An unpaid hold has an end time. The plan ignores holds that have ended, and the next person who books that date clears them in the same transaction.

**Photos are treated as private.** Family events ask for a photo of the responsible adult. The browser shrinks it, which also drops any hidden location. It lives in the database, only its owner and staff can open it, and it is deleted on cancelling or after the day.

**Every demo is separate.** Each visitor gets a row in `sites`, and all data belongs to one. Deleting the row deletes everything.

**It never goes out of date.** Dates are worked out from the calendar, and next Christmas goes on sale every 15 December.

**The 3D costs nothing until it is wanted.** It loads after the page is ready (about 150 KB), lowers its resolution on slow devices, and stops when out of sight. Anyone who prefers less motion, saves data or has no 3D support gets a photo instead.

Passwords are hashed, forms carry CSRF tokens, sign-in is rate limited, sessions are stored hashed, and a content security policy blocks inline scripts. The QR codes are drawn by [`src/Qr.php`](src/Qr.php), written from scratch.

## Run it

You need PHP 8.2+ and MySQL 8, MariaDB 10.4+ or TiDB.

```sh
export DATABASE_URL=mysql://root@127.0.0.1:3306/london_park
php -S localhost:8000 -t public api/index.php
```

The database and tables are made on the first visit. To give yourself the staff side of the public site, register and then run `php bin/make-staff.php you@example.com`.

## Test it

```sh
TEST_DATABASE_URL=mysql://root@127.0.0.1:3306/park_test php tests/run.php
```

## Change the 3D scenes

They live in `scene/`. The built files are kept in `public/assets/3d`, so nothing needs building to run the app.

```sh
cd scene && npm install && npm run build
```

## Put it online

Import the repository into Vercel and set `DATABASE_URL`. [`vercel.json`](vercel.json) does the rest.

The event pictures are drawn in SVG for this project. Fonts: Figtree and Yeseva One, both under the SIL Open Font License.

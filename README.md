# HasilSegar

**Fresh vegetables from Cameron Highlands farms to Klang Valley businesses within 24 hours of harvest.**

HasilSegar is a business-to-business marketplace. Buyers order first, farms harvest only what was sold, and every crate is scanned four times on its way to the buyer. This is a working proof of concept: a real web app with accounts, a database and business rules.

![Home page with today's farm prices](docs/screenshots/home.png)

> Looking for the earlier clickable prototype? It is on the [`prototype` branch](https://github.com/sufi96/hasilsegar/tree/prototype), and [live here](https://sufi96.github.io/hasilsegar/).

## What it does

One system, one login. The account decides what opens.

| Role | Can do |
|---|---|
| **Buyer** | Order from many farms in one basket, buy ready-made packages, subscribe, track and trace crates, report a problem with a photo, order again |
| **Farm** | Set its own prices, keep spraying and planting records, see what to harvest, print QR labels, scan crates, see demand and weekly payouts |
| **Logistics** | Check, weigh and grade crates at Brinchang, log the truck temperature, scan at the hub, deliver |
| **Admin** | Verify farms, decide refunds, answer chats, see the money split, targets and demand forecast, change fees |

### Shop

Each vegetable is a stall that lists its farms. The order and the RM150 minimum stay in view.

![Buyer shop with the order panel](docs/screenshots/buyer-shop.png)

### On a phone

Farm pick list, crate check at Brinchang, and the public trace page that opens from a crate's QR code.

![Farm, logistics and trace pages on a phone](docs/screenshots/phone-farm-logistics-trace.png)

Shop, order tracking, and help that opens beside any page.

![Buyer pages on a phone](docs/screenshots/phone-buyer.png)

### QR labels

One label for each crate. They print large, two on an A4 page.

![QR labels ready to print](docs/screenshots/farm-qr-labels.png)

### Admin

![Admin overview with the money split and targets](docs/screenshots/admin-overview.png)

![Demand forecast for each crop](docs/screenshots/admin-forecast.png)

## How a delivery works

| When | What happens |
|---|---|
| Two days before, 10:00 pm | Orders close. Subscriptions become orders, payment is charged, farms get pick lists and QR labels |
| The day before | Farms harvest, pack and scan each crate (scan 1) |
| 2:30 to 4:00 am | Crates are scanned, weighed and graded at Brinchang (scan 2) |
| 4:00 to 8:00 am | Chilled truck to Shah Alam, 2 to 8 °C |
| 8:00 to 9:30 am | Crates are scanned into the Shah Alam hub (scan 3) |
| 9:30 am to 1:30 pm | Vans deliver to buyers (scan 4) |
| The next day, 2:00 pm | Invoices are issued and results are ready. Farms are paid weekly, after Saturday's delivery |

Deliveries run on Tuesday, Thursday and Saturday, to Shah Alam and Petaling Jaya.

**Main rules:** RM150 minimum per delivery. Farms keep 80% of their own price. Delivery is RM25, RM20 for subscriptions, or RM10 to collect at the hub. A crop cannot be sold while its spraying safety period lasts. Problems can be reported within 24 hours of delivery.

## Run it on your computer

You need PHP 8.3 or newer (with `pdo_mysql` and `intl` turned on), Composer, Node.js and Docker Desktop.

**Windows:** open Docker Desktop, then double-click `start.bat`. The app opens at http://localhost:8000 with demo data. `reset-demo.bat` deletes all local data and loads the demo again.

**Mac or Linux:**

```bash
cp .env.example .env              # set DEMO_MODE=true for demo data
composer install && npm install && npm run build
php artisan key:generate
docker compose up -d --wait
php artisan migrate && php artisan app:seed-if-empty
php artisan serve                 # and in a second terminal: php artisan schedule:work
```

### Demo accounts

In demo mode, the login page has one-tap logins. You can also type these; every demo password is `password`.

| Account | Email |
|---|---|
| Farms 1 to 6 (farm 6 is waiting for verification) | `farm1@demo.test` to `farm6@demo.test` |
| Buyers 1 to 8 | `buyer1@demo.test` to `buyer8@demo.test` |
| Logistics | `logistics@demo.test` |
| Admin | `admin@demo.test` |

### Show a whole delivery in a few minutes

1. Log in as a buyer and place an order.
2. In a private window, log in as admin and open **Demo control**.
3. **Go to next step** moves the clock and does the open scans. **Move the clock only** lets you do the step by hand as the farm or logistics.
4. After the last step, open the admin **Overview**.

## Put it on a server

See [DEPLOY.md](DEPLOY.md). It runs with Docker Compose and fits a server with 2 CPUs and 2 GB of memory.

## Built with

Laravel 13, Livewire 4, Tailwind CSS 4, MySQL 8.4, and FrankenPHP in Docker. Run the tests with `php artisan test`; they use their own database.

## Simulated

- Payment and WhatsApp messages are simulated. No real money is taken.
- All farms, buyers and prices are made up.

Photos are from Wikimedia Commons (CC0 or public domain); the sources are on the app's Photo credits page. Icons are [Phosphor](https://phosphoricons.com) (MIT) and the typeface is Archivo (OFL).

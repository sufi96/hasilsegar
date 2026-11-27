# HasilSegar: clickable prototype

**From highland farms to your business, fresh and traceable.**

HasilSegar is a B2B marketplace that connects Cameron Highlands vegetable farms with Klang Valley wet-market traders, grocers, mini-markets and caterers. Buyers order first, farms harvest only what has been sold, and a chilled, traceable supply chain delivers within 24 hours of harvest.

This repository holds the **medium-fidelity clickable prototype** for a software engineering course project. It is a visual and functional blueprint, not the production (Laravel) build.

### ▶ [Open the live prototype](https://sufi96.github.io/hasilsegar/)

Runs in any browser, on laptop or phone. Nothing to install.

![Role login page](docs/screenshots/01-login.png)

---

## Quick start

**Online:** open https://sufi96.github.io/hasilsegar/

**Offline:**

1. Clone or download the repository.
2. Double-click `index.html`; it opens in Chrome or Edge.
3. No install, server or internet connection is needed.

```bash
git clone https://github.com/sufi96/hasilsegar.git
cd hasilsegar
start index.html        # Windows  (macOS: open index.html)
```

**To show several roles at once:** on the login page, click **↗ New tab** on each role card. Every tab shares the same data, so an order or chat sent in the Buyer tab appears in the Farm and Admin tabs straight away. **Next step →** in any tab moves the delivery day forward for every tab, and **↺** resets the demo data for all tabs.

> **Where is the data?** Today it lives in your own browser (`localStorage`). Each person who clones the repo starts from the same demo data, but their changes stay on their own computer. Tabs in the same browser share data; different laptops do not. The [roadmap](#roadmap) moves this to an online database.

---

## Project info

| Item | Rule (from the final business plan) |
|---|---|
| Commission | **20%** of produce value, taken from the farm's weekly payout. Farms keep **80%** of their own price; no mark-up |
| Loyal subscribers | Commission falls to **18%** after 12 months and **16%** after 24 months; the saving goes to the buyer |
| Minimum order | **RM150** per delivery, plus a minimum quantity (MOQ) per item set by each farm |
| Packages | **Package A (Mini)** ≈ RM154 · **Package B** ≈ RM318 |
| Delivery fee | **RM25** to premises · **RM20** for subscription orders · **RM10** hub collection · no free delivery |
| Payment | FPX, DuitNow QR or card via Billplz (mocked). Charged at cut-off; tax invoice after delivery |
| Farm payouts | Weekly, minus commission and approved refunds |
| Delivery days | Tue, Thu, Sat at launch (five days a week from Year 2) |
| Area | Shah Alam and Petaling Jaya at launch; Kuala Lumpur and Ulu Langat in Year 2 |
| Order cut-off | **10:00 pm, two days before delivery** |
| Delivery window | 9:30 am – 1:30 pm, or hub collection from 9:30 am |
| Freshness | Within 24 hours of harvest, chilled at 2–8 °C |
| Traceability | Four QR scans per order: farm, Brinchang point, Shah Alam hub, delivery |
| Problems | Report with a photo within 24 hours; refunds come off the farm's payout |

The same rules are in the app under **ⓘ Project info**. Admins can change them in **Settings**, and every tab updates.

![Project info](docs/screenshots/02-project-info.png)

---

## Roles and features

| Role | Pages | What it shows |
|---|---|---|
| 🧑‍🌾 **Farm (seller)** | Today · Listings · Farm records · Demand outlook · Payouts · Chat | Pick list and QR labels after cut-off; own price and MOQ with a price suggestion; spraying records that block unsafe harvests; weekly payout statement |
| 🏪 **Business buyer** | Shop · Cart · Subscriptions · My orders · Chat | Multi-farm basket, Package A/B, RM150 minimum, door or hub delivery, subscriptions with loyalty commission, order tracking, QR trace, rating, photo complaint, tax invoice |
| 🚚 **Logistics partner** | Today's run | Brinchang drop-off (weigh and grade), chilled truck load and temperature log, Shah Alam hub sort, van route with proof of delivery |
| 📊 **HasilSegar admin** | Overview · Forecast · Farms & buyers · Support · Settings | Money split and trip result, KPIs against business plan targets, demand forecast, farm verification, live chat and refunds, business rules |

| Buyer: shop and packages | Buyer: cart and minimum order |
|---|---|
| ![Shop](docs/screenshots/03-buyer-shop.png) | ![Cart](docs/screenshots/04-cart.png) |
| **Farm: pick list after cut-off** | **Farm: QR labels for each crate** |
| ![Pick list](docs/screenshots/06-farm-pick-list.png) | ![QR labels](docs/screenshots/07-qr-labels.png) |
| **Farm: spraying record blocks a harvest** | **Buyer: crate trace with four scans** |
| ![Spraying block](docs/screenshots/08-spraying-block.png) | ![Trace QR](docs/screenshots/10-trace-qr.png) |
| **Admin: live chat and photo complaints** | **Admin: money split and KPIs** |
| ![Support](docs/screenshots/11-admin-support.png) | ![Overview](docs/screenshots/12-admin-overview.png) |

**Two tabs, one dataset.** The buyer (left) and admin (right) chat live:

![Two tabs sharing data](docs/screenshots/05-two-tabs-live-chat.png)

<details><summary>Logistics run and mobile view</summary>

![Logistics run](docs/screenshots/09-logistics-run.png)

<img src="docs/screenshots/13-mobile.png" width="320" alt="Mobile view">

</details>

---

## Delivery flow

One delivery day (D) in eight steps. Each click on **Next step →** moves to the next one.

```mermaid
flowchart LR
    A["Orders open<br/>D-2 until 22:00"] --> B["Cut-off 22:00<br/>subscriptions become orders<br/>payment charged<br/>pick lists + QR labels"]
    B --> C["Harvest & pack<br/>D-1 · scan 1 at farm"]
    C --> D["Brinchang drop-off<br/>02:30–04:00 · scan 2<br/>weigh + grade"]
    D --> E["Chilled linehaul<br/>04:00–08:00 · 2–8 °C"]
    E --> F["Shah Alam hub<br/>08:00–09:30 · scan 3"]
    F --> G["Van delivery<br/>09:30–13:30 · scan 4"]
    G --> H["Confirm & pay · D+1<br/>24 h complaints · tax invoice<br/>weekly farm payout"]
```

```mermaid
sequenceDiagram
    actor Buyer
    participant HS as HasilSegar
    actor Farm
    participant LP as Logistics partner
    Buyer->>HS: Order (≥ RM150) or subscription
    HS->>HS: 22:00 cut-off: match farms, skip crops in spraying safety period
    HS->>Buyer: Charge via Billplz
    HS->>Farm: Pick list + QR labels
    Farm->>LP: Packed crates at Brinchang (scan 1, 2)
    LP->>HS: Shah Alam hub (scan 3)
    LP->>Buyer: Van delivery + proof (scan 4)
    Buyer->>HS: Rate / report problem within 24 h
    HS->>Farm: Weekly payout (80% minus refunds)
```

---

## Current tech (prototype)

| Layer | Technology | Notes |
|---|---|---|
| UI | HTML5, CSS3 (custom properties, grid, flexbox) | Mobile-first, no framework |
| Logic | Vanilla JavaScript (ES2020), plain `<script>` files | Opens by double-click; no build step |
| Shared data | Browser `localStorage` + the `storage` event | Live sync between tabs in one browser |
| Per-tab state | `sessionStorage` | Each tab can be a different role |
| Images | Inline SVG (logo, mock QR codes), canvas-resized complaint photos | QR images are decorative, not scannable |
| Testing | Playwright (Python) end-to-end checks | Full cycle, two-tab sync, mobile width, guided tour |

| File | Purpose |
|---|---|
| `index.html` | Page shell |
| `css/style.css` | Look and layout |
| `js/data.js` | Business constants and mock seed data |
| `js/store.js` | **Where shared data is saved.** The only file to change to go online |
| `js/logic.js` | Business rules and the delivery cycle |
| `js/views.js` | All screens |
| `js/tour.js` | Guided tour (14 stops) |
| `js/app.js` | Actions, forms and cross-tab sync |

**Real vs mock:** the logic is real (ordering, packages, subscriptions, farm matching, cut-off, spraying block, money split, KPIs, forecast, chat, complaints, refunds). All data, payments, QR images and temperatures are mock. The forecast is a moving average, not AI.

---

## Planned architecture (production MVP)

From the business plan: a Progressive Web App built with **Laravel (PHP), Tailwind CSS and MySQL**, developed with Agile Scrum in two-week sprints and seven increments.

```mermaid
flowchart TB
    subgraph Clients["PWA clients (phone and desktop browsers)"]
        F["Farm app"]
        B["Buyer app"]
        L["Logistics / hub scanner"]
        A["Admin console"]
    end
    subgraph Platform["HasilSegar platform (cloud, Malaysia/Singapore region)"]
        W["Laravel web app<br/>controllers · services · Blade + Tailwind"]
        Q["Queue + scheduler<br/>22:00 cut-off · payouts · alerts"]
        DB[("MySQL<br/>farms · listings · orders · scans<br/>records · subscriptions · payouts")]
        FS[("File storage<br/>complaint photos · invoices")]
    end
    subgraph External["External services"]
        P["Billplz<br/>FPX · DuitNow QR · cards"]
        M["WhatsApp / SMS<br/>notifications · OTP"]
        G["Maps<br/>address · zones · routes"]
        V["Lalamove API<br/>van booking · tracking"]
    end
    F & B & L & A --> W
    W <--> DB
    W --> FS
    W <--> Q
    W <--> P
    Q --> M
    W --> G
    W <--> V
```

| Layer | Planned technology |
|---|---|
| Front end | Blade templates, Tailwind CSS, PWA (installable, push notifications, QR scanning) |
| Back end | Laravel (PHP), queues and scheduler |
| Database | MySQL |
| Payments | Billplz (iPay88 backup): FPX, DuitNow QR, cards, split payouts |
| Messaging | WhatsApp / SMS (Bahasa Melayu, English, Chinese templates) |
| Delivery | Chilled linehaul partner + Lalamove vans (GoGet backup) |
| Hosting | Cloud, Malaysia or Singapore region, daily backups, 99.5% uptime target |
| Process | Git + GitHub, CI/CD, Scrum (two-week sprints, seven increments) |

---

## Roadmap

| Stage | What |
|---|---|
| **v1.0.0 (this release)** | Clickable prototype: role login, shared data across tabs, business plan rules, packages, subscriptions, chat, complaints, QR trace, KPIs |
| Next | Online shared data (e.g. Supabase) behind `js/store.js`, so phones and laptops join the same demo live |
| MVP | Laravel + MySQL PWA in seven increments (52-week launch project) |
| Year 2–3 | Planting suggestions, AI crop advice (Farm insights plan), IoT farm sensors |

---

## Disclaimer

All farms, buyers, prices and records in this prototype are made up for demonstration.

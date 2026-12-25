# Bar Assistant - Complete Setup & Feature Guide

A self-hosted bar and cocktail management system with Indian liquor brand support, bottle membership tracking, inventory operations, variance reporting, and an "Imperial Mulberry & Champagne" themed UI.

---

## Table of Contents

1. [Prerequisites](#1-prerequisites)
2. [Installation & Setup](#2-installation--setup)
3. [First Login & Initial Configuration](#3-first-login--initial-configuration)
4. [Setting Up Your First Bar](#4-setting-up-your-first-bar)
5. [Setting Up Multiple Bars](#5-setting-up-multiple-bars)
6. [Bar Sections & Physical Layout](#6-bar-sections--physical-layout)
7. [User Management & Roles](#7-user-management--roles)
8. [Cocktails](#8-cocktails)
9. [Ingredients](#9-ingredients)
10. [Collections](#10-collections)
11. [Menus & Public Menus](#11-menus--public-menus)
12. [Shopping List](#12-shopping-list)
13. [Calculators](#13-calculators)
14. [Home Dashboard (Shelf)](#14-home-dashboard-shelf)
15. [Settings](#15-settings)
16. [Inventory Operations Hub](#16-inventory-operations-hub)
    - [Inventory Counting](#161-inventory-counting)
    - [Waste Log](#162-waste-log)
    - [Inventory Valuation](#163-inventory-valuation)
    - [Master Cellar Ledger](#164-master-cellar-ledger)
    - [Pour Cost Analytics](#165-pour-cost-analytics)
    - [Reports Engine](#166-reports-engine)
    - [Bar Sections](#167-bar-sections)
    - [Photo Proof](#168-photo-proof)
    - [POS Upload](#169-pos-upload)
    - [Bottle Membership](#1610-bottle-membership)
    - [Notifications (WhatsApp)](#1611-notifications-whatsapp)
17. [Indian Liquor Brands](#17-indian-liquor-brands)
18. [Design System](#18-design-system)
19. [Data Storage](#19-data-storage)
20. [Troubleshooting](#20-troubleshooting)

---

## 1. Prerequisites

- **Docker** and **Docker Compose** installed on your machine
- **Bun** (v1.4+) for running the custom client in development mode
- **Git** (optional, for cloning)
- A modern web browser (Chrome, Firefox, Safari, Edge)
- Minimum 2 GB RAM available for Docker containers

---

## 2. Installation & Setup

### Step 1: Clone or download the project

Place the `bar-assistant-local` folder on your machine.

### Step 2: Set environment variables

Create a `.env` file in the project root (same folder as `docker-compose.yml`):

```env
MEILI_MASTER_KEY=your-secret-key-here
API_URL=http://localhost:8082
MEILISEARCH_URL=http://localhost:8081
```

Replace `your-secret-key-here` with any strong secret string (e.g. `ChangeMe123!`).

### Step 3: Start the Docker containers

```bash
cd bar-assistant-local
docker compose up -d
```

This starts four services:

| Service              | Port | Description                           |
|----------------------|------|---------------------------------------|
| **Meilisearch**      | 8081 | Full-text search engine (v1.13)       |
| **Redis**            | -    | Caching and session storage           |
| **Bar Assistant** (API) | 8082 | PHP/Laravel backend server (v6)    |
| **Salt Rim** (Web UI)   | 8080 | Default Vue.js web client (v5)    |

Wait about 30 seconds for all services to fully initialize.

### Step 4: Verify the API is running

```bash
curl http://localhost:8082/api/server/version
```

You should see a JSON response with the server version.

### Step 5: Start the custom client (development mode)

The custom client includes all the extended features (inventory operations, memberships, Indian brands, themed UI):

```bash
cd client
bun install
bun run dev
```

The client starts at **http://localhost:5173**.

### Step 6: Configure the client

The file `client/public/config.js` controls client settings:

```javascript
window.srConfig = {}
window.srConfig.API_URL = "http://localhost:8082"
window.srConfig.MEILISEARCH_URL = "http://localhost:8081"
window.srConfig.ALLOW_REGISTRATION = "true"
```

If your API runs on a different host or port, update `API_URL` and `MEILISEARCH_URL` accordingly.

---

## 3. First Login & Initial Configuration

1. Open **http://localhost:5173** in your browser
2. Log in with the default credentials:
   - **Email:** `admin@example.com`
   - **Password:** `password`
3. You will land on the **Home** screen showing your shelf (favorites, latest cocktails, bar stats)
4. **Change your password** immediately: go to **Settings > Profile** and update your credentials

To create additional user accounts:
- Enable registration in `config.js` (`ALLOW_REGISTRATION = "true"`)
- Share the registration URL with your staff
- Or use the API to create users programmatically

---

## 4. Setting Up Your First Bar

A "bar" in Bar Assistant is the top-level organizational unit. Everything (cocktails, ingredients, inventory, menus) belongs to a bar.

### Step-by-step: Create a bar

1. Navigate to **Bars** from the main navigation (or visit `/bars`)
2. Click **Add Bar**
3. Fill in the bar details:

| Field | Description | Required |
|-------|-------------|----------|
| **Name** | Your bar's name (e.g. "The Grand Lounge") | Yes |
| **Subtitle** | A tagline or short description | No |
| **Default Data** | Choose to import base "cocktails" or "ingredients" data | No |
| **Default Units** | Measurement system: ml, oz, or cl | Yes |
| **Default Currency** | Currency for pricing (e.g. INR, USD, EUR) | Yes |
| **Standard Drink Region** | UK or US (affects standard drink calculations) | Yes |
| **URL / Slug** | Custom URL for your public menu (e.g. `the-grand-lounge`) | No |
| **Description** | Longer description of your bar | No |
| **Enable Invites** | Allow others to join this bar via invite code | No |
| **Is Public** | Make your bar's menu publicly accessible | No |
| **Logo** | Upload your bar's logo image | No |

4. Click **Save** to create the bar
5. The bar is now your active bar and you can start adding cocktails, ingredients, and managing inventory

### After creating a bar

- **Import base data:** If you chose to import cocktails or ingredients, the system will populate your bar with standard recipes and common ingredients
- **Add Indian brands:** Navigate to **Ingredients > Import** to bring in the pre-loaded 169 Indian liquor brands
- **Set up inventory:** Go to **Inventory > Operations Hub** to begin tracking stock levels

### Bar optimization and data sync

For existing bars, two additional options are available on the bar edit page:
- **Optimize Bar** — Re-indexes and optimizes your bar's data for better performance
- **Data Sync** — Synchronizes data across the system

---

## 5. Setting Up Multiple Bars

Bar Assistant supports managing multiple bars under one account, ideal for hospitality groups or chains.

### Step-by-step: Add more bars

1. Go to **Bars** (`/bars`)
2. Click **Add Bar** again
3. Fill in the new bar's details (follow the same steps as Section 4)
4. Each bar operates independently with its own:
   - Cocktail recipes
   - Ingredient inventory
   - Menus
   - User access and roles
   - Inventory operations

### Switching between bars

1. Go to **Bars** (`/bars`)
2. You will see all your bars listed, grouped by status (Active / Deactivated)
3. Each bar card shows:
   - Your **role** (Admin, General, Guest, Owner)
   - Bar name, Bar ID, who created it, and creation date
4. Click **Select** on any bar to make it your active bar
5. All navigation and data now reflects the selected bar

### Managing bars

| Action | How |
|--------|-----|
| **Edit a bar** | Click the edit icon on the bar card |
| **Delete a bar** | Click the delete icon (removes the bar and all its data) |
| **Deactivate a bar** | Deactivate from the bar's settings; reactivate later |
| **Leave a bar** | Click "Leave" if you no longer need access to someone else's bar |

### Example: Setting up a hotel chain

Say you manage "The Imperial Hotel" with bars in multiple locations:

1. **Create Bar 1:** "Imperial Rooftop Bar" — set currency to INR, units to ml
2. **Create Bar 2:** "Imperial Lobby Lounge" — same settings
3. **Create Bar 3:** "Imperial Poolside Bar" — same settings
4. Each bar gets its own inventory, cocktail menu, and staff access
5. Use **Invite Codes** (enable invites on each bar) to let location managers join their specific bar

---

## 6. Bar Sections & Physical Layout

Bar Sections let you map your physical bar layout — shelves, speed rails, storage areas, and service stations — so inventory items are organized the way they actually sit in your space.

### Step-by-step: Set up sections for your bar

**Route:** `/inventory/bar-sections`

1. Navigate to **Inventory > Bar Sections**
2. Click **Add Section**
3. Name your section to match a physical area, for example:
   - "Rooftop Bar - Top Shelf"
   - "Rooftop Bar - Speed Rail"
   - "Front Desk - Display Cabinet"
   - "Back Bar - Cold Storage"
   - "Pool Deck - Service Station"
4. Click the section name to rename it at any time
5. Click **Add Items** on a section to assign ingredients from your inventory
6. **Drag and drop** ingredients between sections to reorganize
7. The **Unassigned** section shows ingredients not yet placed in any section
8. Delete a section to release its ingredients back to unassigned

### Example: Setting up "The Grand Lounge" with multiple areas

| Section Name | Purpose | Example Items |
|-------------|---------|---------------|
| Rooftop - Premium Shelf | High-end spirits on display | Amrut Single Malt, Paul John Brilliance, Glenlivet |
| Rooftop - Speed Rail | Fast-access well liquors | Royal Stag, Imperial Blue, McDowell's No.1 |
| Front Desk - Display | Visible showcase bottles | Blenders Pride Reserve, Antiquity Blue |
| Back Bar - Cold Storage | Chilled beverages and wines | Sula Riesling, Kingfisher, Bira 91 |
| Storeroom - Reserve Stock | Backup inventory | Cases and bulk storage |

**KPIs shown:** Total Sections, Assigned Items, Unassigned Items

All section data is stored locally and persists across browser sessions.

---

## 7. User Management & Roles

### Roles

Each user in a bar has one of these roles:

| Role | Permissions |
|------|------------|
| **Owner** | Full control, cannot be removed by others |
| **Admin** | Full control over bar settings, cocktails, ingredients, inventory |
| **General** | Can view and use most features, limited admin access |
| **Guest** | View-only access to the bar's public information |

### Inviting users to your bar

1. Go to **Bars** and select the bar you want to manage
2. Ensure **Enable Invites** is turned on in bar settings
3. On the bar card, you'll see the **Invite Code**
4. Click the copy icon to copy the invite link to clipboard
5. Share the link with your team member
6. They visit the link (or go to **Bars > Join Bar**) and enter the invite code
7. Once joined, you can manage their role from **Settings > Users**

### Managing users

Navigate to **Settings > Users** to:
- View all users in the current bar
- Change user roles
- Remove users from the bar

---

## 8. Cocktails

The cocktail management system is the core of Bar Assistant, providing a complete recipe database.

### Browsing cocktails

**Route:** `/cocktails`

- View all cocktails in your bar as a searchable, filterable list
- Filter by tags, ingredients, glass type, method, and more
- Full-text search powered by Meilisearch

### Creating a cocktail

**Route:** `/cocktails/form`

1. Click **Add Cocktail**
2. Fill in the recipe details:
   - **Name** — cocktail name
   - **Instructions** — step-by-step preparation method
   - **Ingredients** — add each ingredient with quantity and unit
   - **Tags** — categorize (e.g. "Classic", "Tiki", "Signature")
   - **Glass** — select the serving glass
   - **Method** — shaken, stirred, built, blended, etc.
   - **Garnish** — describe the garnish
   - **Images** — upload photos of the finished cocktail
3. Click **Save**

### Scraping cocktails from the web

**Route:** `/cocktails/scrape`

1. Enter a URL of a cocktail recipe page
2. The system extracts the recipe details automatically
3. Review and edit the imported data
4. Save to your bar's collection

### Viewing a cocktail

**Route:** `/cocktails/:id`

- Full recipe with ingredients, instructions, and images
- Ingredient availability status (what you have in stock)
- Rating and notes
- **Print** button to print the recipe card

### Printing cocktails

**Route:** `/print/cocktail/:id`

A print-optimized recipe card layout for each cocktail.

---

## 9. Ingredients

### Browsing ingredients

**Route:** `/ingredients`

- View all ingredients available in your bar
- Search and filter by category, strength, and more
- See which cocktails use each ingredient

### Adding ingredients

**Route:** `/ingredients/form`

1. Click **Add Ingredient**
2. Fill in:
   - **Name** — ingredient name
   - **Category** — spirit, liqueur, wine, beer, mixer, etc.
   - **Strength** — alcohol percentage (determines category grouping)
   - **Description** — optional details
   - **Origin** — country of origin
   - **Images** — upload bottle photos
3. Click **Save**

### Importing ingredients

**Route:** `/ingredients/import`

Bulk import ingredients from:
- The system's built-in database of common ingredients
- The pre-loaded Indian liquor brands collection (169 brands)
- Custom CSV files

### Viewing an ingredient

**Route:** `/ingredients/:id`

- Full ingredient details with images
- List of cocktails that use this ingredient
- Stock status from inventory

---

## 10. Collections

**Route:** `/collections`

Cocktail Collections let you group cocktails into themed sets.

### How to use

1. Navigate to **Collections**
2. Create a new collection (e.g. "Weekend Specials", "Classic Cocktails", "Signature Drinks")
3. Add cocktails to the collection
4. Use collections to organize your menu, plan events, or curate recommendations

### Quantity Calculator

**Route:** `/collections/calculator`

1. Select a collection or individual cocktails
2. Enter the number of servings needed
3. The calculator shows the total quantity of each ingredient required
4. Useful for event planning and batch preparation

---

## 11. Menus & Public Menus

### Creating menus

**Route:** `/menu`

1. Navigate to **Menu**
2. Create menu categories and add cocktails to each
3. Arrange the order of items
4. Set pricing for each cocktail

### Public menus

If your bar has **Is Public** enabled and a **URL/Slug** set:

- Your menu is accessible at `/bars/{your-slug}` (e.g. `/bars/the-grand-lounge`)
- Guests can browse your cocktail menu without logging in
- Public cocktail listings are also available at `/public/{barId}/cocktails`
- Share the public URL on your website, social media, or QR codes at the bar

---

## 12. Shopping List

**Route:** `/shopping-list`

Track ingredients you need to purchase.

### How to use

1. Navigate to **Shopping List**
2. Add ingredients you need to restock
3. Check off items as you purchase them
4. Use the **Print** button (`/print/shopping-list`) for a printable version to take to the store

The shopping list integrates with your inventory — low-stock items can be quickly added.

---

## 13. Calculators

**Route:** `/calculators`

Bar-specific calculators for common conversions and computations.

### Available calculators

1. Browse the calculator index at `/calculators`
2. Select a calculator or create a custom one at `/calculators/form`
3. Common calculations include:
   - Unit conversions (ml to oz, cl to ml, etc.)
   - Dilution calculations
   - Cost per drink
   - Batch scaling

---

## 14. Home Dashboard (Shelf)

**Route:** `/` (home page)

The home screen gives you an at-a-glance view of your bar:

| Section | What it shows |
|---------|--------------|
| **Favorite Cocktails** | Your personally starred cocktails |
| **Latest Cocktails** | Recently added cocktail recipes |
| **Shopping List** | Current items on your shopping list |
| **Latest Ingredients** | Recently added ingredients |
| **Recommended Cocktails** | AI-suggested cocktails based on your inventory |
| **Taste Profile** | Your flavor preference profile |
| **Bar Stats** | Total cocktails, ingredients, and other metrics |
| **Ingredient Distribution** | Breakdown of ingredients by category |
| **Top Rated** | Highest-rated cocktails in your bar |

Your bar role (Admin / General / Guest) is displayed at the top.

---

## 15. Settings

**Route:** `/settings`

### Profile (`/settings/profile`)
- Update your display name, email, and password

### Billing (`/settings/billing`)
- View subscription status
- Mixologist plan supports up to 10 bars

### Glasses (`/settings/glasses`)
- Manage the list of glass types (Coupe, Highball, Rocks, etc.)
- Add custom glasses used at your bar

### Users (`/settings/users`)
- View all members of the current bar
- Change roles (Admin, General, Guest)
- Remove users

### Tags (`/settings/tags`)
- Create and manage tags for categorizing cocktails
- Examples: "Classic", "Signature", "Seasonal", "Non-Alcoholic"

### Cocktail Methods (`/settings/cocktail-methods`)
- Manage preparation methods: Shaken, Stirred, Built, Blended, etc.

### Utensils (`/settings/utensils`)
- Manage bar tools and equipment list

### Price Categories (`/settings/price-categories`)
- Set up pricing tiers for your menu items

### API Tokens (`/settings/tokens`)
- Generate and manage API tokens for external integrations

### Exports (`/settings/exports`)
- Export your bar's data (cocktails, ingredients, etc.)

### About (`/settings/about`)
- System version information and credits

---

## 16. Inventory Operations Hub

**Route:** `/inventory`

The Operations Hub is the central dashboard for all inventory management. It shows:

- **KPI Cards:** Total Items in inventory, Low Stock count, Critical items, and At Par items
- **Par Readiness:** A progress bar showing what percentage of your inventory is at or above par level
- **Par Alerts:** A list of items currently below their par levels, with quick links to restock
- **Quick Access Menu:** Icon grid linking to all 11 sub-modules
- **Mobile Bottom Tab Bar:** Pinned shortcuts to Counting, Waste Log, Reports, Membership, and Notifications

---

### 16.1 Inventory Counting

**Route:** `/inventory/counting`

Conduct physical inventory counts and track variance.

**How to use:**
1. Click **Start Session** and give it a name (e.g. "Evening Count Dec 14")
2. The system loads all stocked ingredients with their current (opening) quantities
3. Navigate through items one at a time using the arrow buttons
4. For each item, adjust the closing quantity using the slider or by typing the value
5. A **Bottle Fill Gauge** shows the visual fill level
6. Click **Save** on each item to record the count
7. When finished, click **Close Session** to generate a variance report
8. The variance report shows opening vs. closing quantities and usage for each item

**KPIs shown:** Items Counted, Total Items, Progress percentage

---

### 16.2 Waste Log

**Route:** `/inventory/waste`

Log and track all inventory waste incidents (spillage, breakage, spoilage, overpouring).

**How to use:**
1. Select an ingredient from the dropdown
2. Enter the quantity wasted and select units (ml, oz, etc.)
3. Choose a **category**: Spillage, Breakage, Spoilage, Overpouring, or Other
4. Enter a reason for the waste
5. Optionally add notes
6. Click **Submit** to log the incident
7. Use the **date range filter** to view waste logs for a specific period
8. Click the delete icon on any row to remove an incident

**KPIs shown:** Total Incidents, Today's Waste count, Top Category

**Cost Impact:** When an ingredient has pricing data, the monetary impact of the waste is calculated and displayed.

---

### 16.3 Inventory Valuation

**Route:** `/inventory/valuation`

View the total monetary value of your inventory, broken down by category.

**How to use:**
1. The page loads all inventory items with their quantities, unit prices, and line values
2. The **Category Breakdown** shows bar charts of value distribution across categories (Spirits, Liqueurs, Wine & Beer, Mixers & Non-Alcoholic)
3. Each item row shows: Name, Quantity, Units, Bottles, Unit Price, and Line Value

**KPIs shown:** Total Items, Total Value, Total Bottles, Par Readiness, Low Stock count, Average Bottle Value, Priced/Unpriced counts

---

### 16.4 Master Cellar Ledger

**Route:** `/inventory/ledger`

A comprehensive inventory register with filtering, search, price overrides, and multiple view modes.

**How to use:**
1. Browse all inventory items in **Table** or **Grid** view (toggle with the view button)
2. Use **Category Chips** to filter by ingredient category
3. Use the **Search** bar to find items by name
4. Click any row to open the **Detail Panel** showing fill gauge, par status, and pricing
5. Use **Batch Price** to set unit prices for multiple items at once (prices persist in localStorage)
6. Click **Export CSV** to download the full ledger as a spreadsheet
7. Click **Print** to print the current view

**KPIs shown:** Ledger Items, Total Value, Low Stock, Priced count

**Par Status Badges:** Each item shows OK (green), Low (amber), or Critical (red) based on par levels.

---

### 16.5 Pour Cost Analytics

**Route:** `/inventory/pour-cost`

Analyze pour costs and cost of goods sold (COGS) across categories.

**How to use:**
1. The page loads pour cost percentages and revenue data by category
2. Switch between **Month to Date**, **Prior Cycle**, and **Trailing 90 Days** periods
3. The **Category Table** shows: Category, Cost, Revenue, Pour Cost %, and Margin %
4. The **COGS Table** (from closed counting sessions) shows ingredient-level cost breakdown: Name, Category, Usage, Unit Cost, Total Cost
5. Click **Export CSV** to download the full report

**KPIs shown:** Total Revenue, Total Cost, Blended Pour Cost %

---

### 16.6 Reports Engine

**Route:** `/inventory/reports`

Generate four types of analytical reports from your inventory data.

**Tabs:**

| Report | What it shows |
|--------|--------------|
| **Variance** | Compares opening vs. closing counts from counting sessions, factoring in POS consumption data. Shows under/over trends with icons |
| **Low Stock** | Lists all items below their par levels |
| **Dead Inventory** | Items with zero movement across counting sessions |
| **Breakages** | Aggregated breakage data from waste logs |

**How to use:**
1. Select a report tab
2. For **Variance**, select a closed counting session from the dropdown
3. Each variance row shows: Opening, Closing, Consumed (from POS), Expected, Variance Qty, Variance %, and Trend direction (under/over/match)
4. Use **Export CSV** to download any report
5. Use **Print** to print the current report

---

### 16.7 Bar Sections

**Route:** `/inventory/bar-sections`

See [Section 6: Bar Sections & Physical Layout](#6-bar-sections--physical-layout) for the complete guide.

---

### 16.8 Photo Proof

**Route:** `/inventory/photo-proof`

Capture photographic evidence of inventory state (opening and closing).

**How to use:**
1. Select an ingredient from the dropdown
2. Choose the photo type: **Opening** or **Closing**
3. Click **Start Camera** to use your device's camera (rear-facing by default)
4. Click **Capture** to take the photo, or use **Upload** to select an image file
5. Add optional notes describing the state
6. Click **Save** to store the photo proof
7. Use filters to browse photos by ingredient or type (Opening/Closing/All)
8. Click the delete icon to remove a photo

**KPIs shown:** Total Photos, Today's Photos, by Type count

Photos are stored as base64 data in localStorage.

---

### 16.9 POS Upload

**Route:** `/inventory/pos-upload`

Upload Point of Sale consumption reports for variance analysis.

**How to use:**
1. **Drag and drop** a CSV file onto the upload zone, or click to browse
2. The system parses the CSV and shows a preview table
3. Map each POS item to an inventory ingredient using the dropdown
4. Enter quantity sold and units for each line
5. Click **Save Report** to store the data
6. Switch to the **History** tab to view past uploads
7. POS data syncs automatically to the Reports engine for variance calculations

**CSV Format:** The parser expects columns for ingredient name, quantity, and optionally revenue.

**KPIs shown:** Total Reports, Total Items across reports, Last Upload date

---

### 16.10 Bottle Membership

**Route:** `/inventory/membership`

Sell bottles to customers and track multi-visit consumption across bars.

**How to use:**

#### Creating a Membership
1. Enter the customer's **Name** and **Phone** number
2. Select the **Ingredient** (bottle brand) from inventory
3. Choose a **Bottle Size**: 180ml, 375ml, 750ml, or 1000ml
4. Select the **Purchase Bar** where the bottle was bought
5. Set **Duration**: 30, 60, 90 days, or Custom (enter any number of days)
6. Check **No Expiry** if the membership should never expire
7. Enter the **Total Price** and **Paid Amount**
8. Click **Create Membership**

#### Recording a Pour
1. Select an active membership from the list
2. Click the **Pour** button to open the pour modal
3. Choose a preset pour size (30ml, 60ml, 90ml) or enter a custom quantity
4. Select which **Bar** is serving the drink
5. Enter the **Served By** name
6. Click **Record Pour** to deduct from the remaining balance

#### Tracking
- **Remaining ML** shows how much of the bottle is left
- **Cost per ML** is calculated from the total price and bottle size
- **Paid / Balance Due** tracks payment status
- **Pour History** is expandable for each membership, showing date, bar, quantity, and server
- Expired and finished memberships are marked with status badges
- Use the **Search** bar to find memberships by customer name or phone

**KPIs shown:** Active Memberships, Total Memberships, Total Pours, Revenue

---

### 16.11 Notifications (WhatsApp)

**Route:** `/inventory/notifications`

Configure WhatsApp-style notifications for inventory events.

**How to use:**
1. Toggle **Enable Notifications** on
2. Enter your **WhatsApp phone number** (with country code)
3. Choose a **Schedule**: Daily, Weekly, or On-Event
4. Configure **Alert Types**:
   - **Low Stock Alerts** — triggered when items drop below par
   - **Variance Threshold** — set a percentage (e.g. 10%) to alert on significant variances
   - **Valuation Summary** — periodic summary of inventory value
   - **Breakage Alerts** — immediate alert on waste log entries
   - **Membership Expiry** — alert when bottle memberships are about to expire
5. Click **Save Settings**
6. Click **Send Test** to preview what a notification looks like
7. The **Notification Log** table shows all sent/pending/failed notifications

---

## 17. Indian Liquor Brands

The system comes pre-loaded with **169 Indian liquor brands** covering:

- **Spirits:** Royal Stag, Blenders Pride, Imperial Blue, Antiquity, McDowell's No.1, Old Monk, Amrut, Paul John, and many more
- **Liqueurs:** Indian-made liqueurs and specialty spirits
- **Wine & Beer:** Sula, Grover, Kingfisher, Bira 91, and other Indian brands
- **Mixers:** Common mixers and non-alcoholic beverages

All 466+ ingredients (Indian brands + standard cocktail ingredients) are added to inventory and available across all modules.

**Categories** are organized by alcohol strength:
- **Spirits** (strength > 30%)
- **Liqueurs** (strength 15-30%)
- **Wine & Beer** (strength 1-15%)
- **Mixers & Non-Alcoholic** (strength 0%)

---

## 18. Design System

The UI uses the **"Imperial Mulberry & Champagne"** design system with a consistent theme across all views:

| Element | Color |
|---------|-------|
| Primary (Mulberry) | `#5e173d` |
| Primary Dark | `#581C3B` |
| Secondary (Gold) | `#775a00` |
| Gold Accent | `#E5BF57` |
| Surface | `#fff8f9` |
| Surface Container | `#ffe8f3` |
| OK / At Par | `#237A57` |
| Low Stock | `#c78a00` |
| Critical | `#ba1a1a` |

**Fonts:**
- **Playfair Display** — headings
- **Plus Jakarta Sans** — body text
- **Inter** — data tables
- **JetBrains Mono** — monospace / code

---

## 19. Data Storage

| Data | Storage Location |
|------|-----------------|
| Ingredients, inventory levels, counting sessions, waste logs, valuation | **API Server** (SQLite database inside Docker) |
| Cocktails, recipes, menus, collections, users, bars | **API Server** (SQLite database inside Docker) |
| Bottle memberships & pour history | `localStorage` key: `bottle-memberships` |
| Bar sections layout | `localStorage` key: `bar-sections` |
| Photo proofs | `localStorage` key: `inventory-photos` |
| POS reports | `localStorage` key: `pos-reports` |
| Notification settings | `localStorage` key: `notification-settings` |
| Notification logs | `localStorage` key: `notification-logs` |
| Price overrides (Ledger) | `localStorage` key: `ledger-price-overrides` |
| POS data for reports | `localStorage` key: `bartrack_pos_data` |

**Important:** localStorage data is browser-specific. Clearing browser data will erase memberships, sections, photos, POS reports, and notification settings. The core application data (cocktails, ingredients, bars, users, stock levels, counting sessions, waste logs) is stored on the server and is safe.

---

## 20. Troubleshooting

### Containers won't start
```bash
docker compose logs
```
Check that ports 8080, 8081, and 8082 are not in use by other applications.

### API returns errors
Verify the `.env` file exists with the correct `MEILI_MASTER_KEY`. Restart containers:
```bash
docker compose down
docker compose up -d
```

### Client can't reach the API
Check `client/public/config.js` and ensure `API_URL` matches your server's address and port.

### Ingredients not showing in inventory
All ingredients must be added to the bar's inventory. Use the batch store endpoint:
```bash
curl -X POST http://localhost:8082/api/bars/1/inventory/ingredients/batch-store \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Bar-Assistant-Bar-Id: 1" \
  -H "Content-Type: application/json" \
  -d '{"ingredient_ids": [1, 2, 3]}'
```

### Login issues
Default credentials: `admin@example.com` / `password`. If you've changed them, reset by recreating the Docker volumes:
```bash
docker compose down -v
docker compose up -d
```
**Warning:** This deletes all server-side data.

### localStorage data lost
If memberships, sections, or photos disappear, check that you haven't cleared browser data. These features store data in `localStorage` and are browser-specific.

### Build errors with `bun run build`
The production build may show TypeScript errors due to Node.js version incompatibility with optional chaining syntax. The dev server (`bun run dev`) works correctly at `http://localhost:5173`.

### Can't access public menu
Ensure your bar has **Is Public** enabled and a **URL/Slug** set in bar settings. The public menu is at `/bars/{your-slug}`.

### Invite codes not working
Ensure **Enable Invites** is turned on in the bar's settings. The invite code is shown on the bar card in the Bars list view.

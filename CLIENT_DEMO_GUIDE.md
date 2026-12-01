# SDC Dental Care Management System — Complete Feature Showcase & Client Demo Guide

> **Branch:** `kitt` &nbsp;|&nbsp; **Last Verified:** December 1, 2026 &nbsp;|&nbsp; **Verification Status:** ✅ **All `.php` Files Syntax-Clean & 68 / 68 Automated Checks Passing**

---

## 1. Pre-Demo Setup & Demo Accounts

1. Start **Apache** and **MySQL** in **XAMPP Control Panel** (or open your live InfinityFree URL).
2. Open `http://localhost/SDC-DENTAL-CLINIC/index.php` in your browser.
3. **Demo Accounts** (Password for all: **`password123`**):

| Role | Username | Password | Landing Page After Login |
| :--- | :--- | :--- | :--- |
| **Front Desk** | `reception` | `password123` | Appointments (`?page=appointments`) |
| **Dentist** | `dr.maria` | `password123` | Dentist Portal (`?page=dentist_dashboard`) |
| **Assistant** | `assistant` | `password123` | Supply Tracking (`?page=inventory`) |
| **Admin** | `admin` | `password123` | Executive Dashboard (`?page=dashboard`) |

---

## 2. Complete Page-by-Page Functionalities Showcase

### A. Public Clinic Website (`?page=landing` / `?page=portal`)
- **Responsive Architecture (PC, Laptop, Tablet & Mobile):** 3-layer porcelain molar & chrome mirror hero, mobile hamburger menu (`About Us`, `Services`, `Doctors`, `Branches`, `Staff Login`, `Book Visit`), and `SDC DENTAL CARE` typography aligned across all viewports.
- **About Us & Signature Treatments:** Editorial clinic overview + interactive **Treatment Exhibition Modal** with photo filmstrip and quick *"Book / Inquire"* pre-fill.
- **Our Attending Dentists:** Clean portrait cards of clinic dentists.
- **Visit Us (Downtown & Tugbungan, Zamboanga City):** Branch cards with **Suite Photo / Live Google Map** switcher, direct phone links, and Google Maps directions.
- **Pop-Up Online Booking Modal (`?page=portal_submit`):** Patients book without logging in using split **First Name, M.I., Last Name**, phone, preferred date/time, branch, preferred dentist, and dental concern → creates a `pending_confirmation` appointment and notifies **Front Desk**, **Admin**, and the **Preferred Dentist**.

### B. Authentication & User Profile (`?page=login`, `?page=profile`)
- **Staff Login (`?page=login`):** Username/email login with **Show/Hide Password eye toggle**, role-based redirect, and secure logout.
- **My Profile & Avatar (`?page=profile`):** Available to **all 4 roles** (`admin`, `dentist`, `front_desk`, `assistant`). Click your avatar/role in the top-right bar or bottom sidebar card to:
  - Preview and upload a **profile photo** (JPG, PNG, WEBP up to 2 MB) or remove it to revert to initials.
  - Update **Full Name, Email, and Phone**.

### C. Global Layout, Navigation & Notifications (`sidebar.php`, `topbar.php`)
- **Role-Based Sidebar & Mobile Drawer:** Each role sees only permitted modules; on mobile/tablets, the top-left hamburger button opens the full slide-over navigation drawer.
- **Multi-Branch Switcher:** **Admin** can switch between `All SDC Branches (Consolidated)` or an individual branch; staff accounts are scoped to their assigned branch.
- **In-App Notification Bell:** Server-rendered unread badge (`1`, `2`, ...) appears immediately on load, opens a dropdown drawer with relative timestamps and category icons, supports **Mark all as read**, click-to-navigate, and auto-polls every 30 seconds.

### D. Executive KPI Dashboard (`?page=dashboard` — *Admin & Front Desk*)
- **Period Tabs (`Day`, `Week`, `Month`, `Year`):** Live collected income for the selected period.
- **KPI Cards:** Total Income, Daily Expenses, Daily Net Income, and Month Net Total.
- **Transparent Calculation Inspector (`Inspect Math`):** Modal showing the exact formula and itemized payments + expenses behind Today's Net Income.
- **Payment Method Breakdown:** Separate Gross, Expenses, and Net totals for **Cash**, **Online**, and **Card**.
- **Annual Financial Trends Chart:** 12-month Chart.js bar graph comparing monthly collections vs. expenses, paired with **Today's Schedule** quick list.

### E. Dentist Portal (`?page=dentist_dashboard` — *Dentist & Admin*)
- Personal schedule of today's appointments for the logged-in dentist.
- Monthly commission summary and performed procedures ledger.

### F. Appointments & Clinical Session (`?page=appointments`, `?page=appointment_create`, `?page=appointment_view`)
- **Appointments Index (`?page=appointments`):** Filter by **Date**, **Status** (`Pending Confirmation`, `Confirmed`, `In Progress`, `Completed`, `Cancelled`, `No Show`), and **Dentist**.
- **Schedule Appointment (`?page=appointment_create`):** Create Walk-in or Phone appointments for registered or new patients with preferred dentist selection.
- **Appointment Detail (`?page=appointment_view&id=...`):**
  - **Dentist Reassignment:** Admin/Front Desk can reassign the attending dentist and log a reason.
  - **Status Lifecycle:** `Pending Confirmation` → `Confirmed` → `In Progress` → `Completed` / `Cancelled` / `No Show` (automatically creates/syncs the billing invoice and sends role notifications).
  - **Performed Treatments Log:** Dentists/Assistants record procedures with actual price (starts as `Pending Admin Split`; Admin can customize rate or click **Confirm All Splits**). Deleting a procedure re-syncs the invoice.
  - **Supply Usage Log:** Assistant logs supplies used per session with real-time stock indicator and out-of-stock guard.

### G. Patients & EMR (`?page=patients`, `?page=patient_create`, `?page=patient_view`)
- **Patient Directory:** Search by name, code, or phone.
- **Register / Edit Patient:** Structured **First Name, Middle Initial, Last Name**, **Occupation**, demographics, medical alerts, and auto-generated `PAT-YYYY-NNN` code.
- **Patient Profile (`?page=patient_view`):** Complete treatment history (attending dentist + concern) and **X-ray / Document File Manager** (upload & delete clinical files).

### H. Treatments Catalog & Dentist Proposals (`?page=treatments`)
- **Approved Treatments Table:** Displays code, treatment name, category, standard fee, dentist/clinic commission split %, and active status.
- **Admin Controls:** **Add New Treatment** and **Edit** existing treatments (20%, 30%, 40%, 50% splits).
- **Dentist Proposal Workflow:**
  - **Dentist** clicks **Propose New Treatment** to submit a treatment name, category, suggested fee, and description. Proposals stay `Pending` and hidden from active recording until verified.
  - **Admin** gets a bell notification and sees **Pending Dentist Treatment Proposals**, clicks **Verify & Review** to adjust code/fee/commission rate, and either **Approve & Activate** or **Decline** with an optional reason (notifying the dentist).

### I. Billing, Payments & Receipts (`?page=billing`, `?page=invoice_view`, `?page=receipt` — *Admin & Front Desk*)
- **Billing Index:** Auto-generated invoices (`INV-YYYY-NNN`) including guest online bookings; filter by `Unpaid`, `Partially Paid`, or `Paid`.
- **Invoice & Payment Recording (`?page=invoice_view`):** Itemized treatment breakdown, partial or full payment recording via **Cash**, **Online**, or **Card** (with Reference #), and live remaining balance tracking.
- **Printable Receipt (`?page=receipt`):** Formatted receipt with itemized treatments, payment method, cashier, and dentist details (80mm thermal POS & A4/A5 ready).

### J. Daily Expenses (`?page=expenses` — *Admin & Front Desk*)
- Log clinic disbursements by category (`Utilities`, `Dental Supplies`, `Rent`, `Salaries`, `Maintenance`, `Lab Fees`, `Misc`), payment method, and date; delete entries if needed. Automatically updates Net Income.

### K. Inventory & Supply Tracking (`?page=inventory` — *All Staff*)
- Manage supply catalog (code, category, unit, unit cost, reorder level) with **Low Stock** warning badges.
- **Adjust Stock:** Add or deduct stock with reason logging; triggers low-stock bell notifications to **Assistant** and **Admin** when stock reaches or falls below reorder level.

### L. Commissions Report (`?page=commissions` — *Admin & Dentist*)
- Per-dentist commission ledger filterable by dentist, treatment, branch, status, and date range, showing total revenue, confirmed dentist share, clinic share, and pending commissions.

---

## 3. Recommended Live Client Demonstration Flow (10–15 Minutes)

### Act 1 — Public Website & Patient Booking *(Logged Out)*
1. Open `?page=landing` on **Desktop** (and optionally resize to **Mobile** to show the responsive hero & burger menu).
2. Show the **3D molar & mirror hero**, **Downtown & Tugbungan** booking card, **Treatments Exhibition Modal**, **Attending Dentists**, and **Visit Us** map/photo toggle.
3. Click **Book Appointment** → enter `Roberto A. Aquino`, phone, branch, preferred dentist (`Dr. Maria Santos`), and concern → **Submit Appointment Request**.

### Act 2 — Front Desk Triage & Notifications *(Login as `reception`)*
1. On `?page=login`, type `password123` and click the **Eye Icon** to demonstrate password visibility, then sign in as `reception`.
2. Click the **Notification Bell** → open **New Online Booking** → jump straight to Roberto's appointment.
3. Demonstrate **Reassign Dentist** (with reason) → set status to **Confirmed**, then **In Progress** (triggers alerts to Dentist & Assistant).

### Act 3 — Assistant Chairside Supplies & Dentist Clinical Workflow *(`assistant`, then `dr.maria`)*
1. Sign in as `assistant` → open the **In Progress** appointment → log **1 unit of dental supply used** (point out the live stock count and out-of-stock guard).
2. Sign in as `dr.maria` → open **Treatments Catalog** (`?page=treatments`) → click **Propose New Treatment** (e.g., *Zirconia Crown*, `₱15,000`) and show it sits in **My Treatment Proposals** as *Pending Admin Review*.
3. Open the patient's appointment → record a **Performed Treatment** (shows *Pending Admin Split*).

### Act 4 — Admin Verification, Approval, Billing & Receipt *(`admin`)*
1. Sign in as `admin` → check the **Notification Bell** for both the new treatment proposal and pending commission split.
2. Open **Treatments Catalog** → click **Verify & Review** on the dentist's proposal → verify fee & commission % → click **Approve & Activate**.
3. Open the patient's appointment → click **Confirm All Splits** to approve the dentist's commission.
4. Go to **Billing & Receipts** → click **Manage / Pay** → record a **partial Cash payment**, then pay the remaining balance via **Online** (with Ref #) → click **Print Receipt** to show the itemized receipt.

### Act 5 — Expenses, Executive Dashboard & Profile Avatar *(`admin`)*
1. Go to **Daily Expenses** → log a `₱250` supply expense.
2. Go to **Executive Dashboard** → switch `Day / Week / Month / Year`, click **Inspect Math** on Daily Net Income, show **Cash / Online / Card** net totals, **Annual Financial Trends** chart, and the **Branch Switcher**.
3. Click your **Avatar / Role badge** in the top-right (`?page=profile`) → upload or preview a profile avatar to show account personalization across all staff roles.

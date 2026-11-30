# SDC Dental Care Management System — Client Demo Procedure

> **System State:** Production-Ready Core (84% Overall — All 15 Core Modules Complete, 66/66 Automated Checks Passing)  
> **Branch:** `kitt` &nbsp;|&nbsp; **Date:** November 30, 2026

---

## 1. Current State of the System

| Area | Current Status | Highlights for the Client |
| :--- | :---: | :--- |
| **Public Clinic Website & Portal** | ✅ Live | Architectural landing page, 3D mirror hero, treatment exhibition modal, Downtown & Tugbungan branches with Live Map toggle, and pop-up online booking modal |
| **In-App Notification System** | ✅ Live | Topbar bell with instant unread counter, role-targeted alerts, click-to-navigate, and 30-second live polling |
| **Appointments & Triage** | ✅ Live | Walk-in, Phone, and Online Portal bookings; status lifecycle (`Pending Confirmation` → `Confirmed` → `In Progress` → `Completed` / `Cancelled` / `No Show`); dentist reassignment with reason |
| **Patient Records (EMR)** | ✅ Live | Structured First / M.I. / Last name, occupation, auto-generated `PAT-YYYY-NNN` codes, treatment history, and X-ray/document uploads |
| **Treatments & Commissions** | ✅ Live | Treatment catalog, actual price entry, automatic dentist/clinic split calculation, and Admin-only split approval (`Pending` → `Confirmed`) |
| **Billing, Payments & Receipts** | ✅ Live | Auto-synced invoices (`INV-YYYY-NNN`), partial & full payments (Cash / Online / Card + Ref #), remaining balance tracking, and printable 80mm / A4 receipts |
| **Inventory & Supply Tracking** | ✅ Live | Supply catalog, stock adjustments, low-stock alerts, and chairside per-patient usage logging with out-of-stock guard |
| **Daily Expenses & Executive Dashboard** | ✅ Live | Operating expense tracking, Day/Week/Month/Year KPIs, **Inspect Math** formula audit modal, Cash/Online/Card net breakdown, 12-month Chart.js trends, and Multi-Branch switcher |
| **Role-Based Access Control (RBAC)** | ✅ Live | Separate views & permissions for `admin`, `front_desk`, `dentist`, and `assistant` |

---

## 2. Pre-Demo Checklist (2 Minutes Before Presenting)

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open your browser (Chrome/Edge) and test: `http://localhost/SDC-DENTAL-CLINIC/index.php`
3. Keep these **Demo Accounts** handy (all use password **`password123`**):

| Role | Username | Password | What They Demo |
| :--- | :--- | :--- | :--- |
| **Front Desk** | `reception` | `password123` | Online booking alerts, triage, dentist reassignment, billing & payments |
| **Dentist** | `dr.maria` | `password123` | Dentist schedule, logging performed procedures |
| **Assistant** | `assistant` | `password123` | Chairside supply usage logging & stock alerts |
| **Admin** | `admin` | `password123` | Commission split approval, expenses, multi-branch KPIs & financial charts |

---

## 3. Step-by-Step Client Demo Procedure

### Step 1: Public Clinic Website & Online Patient Booking *(Logged Out)*
**URL:** `http://localhost/SDC-DENTAL-CLINIC/index.php?page=landing`
1. **Walk through the landing page:**
   - Show the hero section, **About Us** editorial section, and **Signature Treatments** (click a treatment to open the interactive **Treatment Exhibition Modal** with photo filmstrip).
   - Scroll to **Our Attending Dentists** and **Visit Us** (show **Clinic 1: Downtown** and **Clinic 2: Tugbungan**, and click **Live Map** / **Suite Photo** to switch views).
2. **Submit a live online booking:**
   - Click **Book Visit** to open the pop-up booking modal.
   - Fill in **First Name**, **M.I.**, **Last Name** (e.g., `Roberto A. Aquino`), **Phone**, **Preferred Date/Time**, **Clinic Branch**, **Preferred Dentist** (`Dr. Maria Santos`), and **Dental Concern**.
   - Click **Submit Appointment Request** → show the instant **Booking Confirmation** screen.
   - *Talking point:* *"Patients can book in seconds without creating an account, and the clinic is notified immediately."*

---

### Step 2: Front Desk Triage & Live Notifications *(Login as `reception`)*
**URL:** `http://localhost/SDC-DENTAL-CLINIC/index.php?page=login`
1. Log in as **`reception`** / **`password123`**.
2. **Show the Notification Bell (top-right):**
   - Point out the red unread badge showing the new notification.
   - Click the **Bell icon** → show **New Online Booking** with timestamp and message → click it to jump straight to the appointment.
3. **Triage & Reassign Dentist:**
   - Show the patient's **Preferred Dentist** and demonstrate **Reassign Dentist** (enter a quick reason, e.g., *"Schedule balancing"*).
   - Update appointment status to **Confirmed**, then **In Progress** (patient is now in the dental chair).
   - *Talking point:* *"Moving the patient to In Progress automatically notifies the attending dentist and dental assistant, and prepares the billing invoice."*

---

### Step 3: Chairside Supply Logging & Treatment Entry *(Login as `assistant`, then `dr.maria`)*
1. **Log in as `assistant` / `password123`:**
   - Open the **In Progress** appointment from **Appointments** (or the notification bell).
   - Under **Supply Usage**, select a dental supply (point out the live stock count shown in the dropdown and the built-in **out-of-stock guard**).
   - Log `1` unit used → show that inventory stock decrements automatically.
   - Notice the topbar: quick-action buttons like `New Appointment` and `Register Patient` are hidden for clinical roles to keep the interface focused.
2. **Log in as `dr.maria` / `password123`:**
   - Open the same appointment and record a **Performed Treatment** (e.g., *Oral Prophylaxis* or *Tooth Extraction*, actual price `₱2,000.00`).
   - Show that the procedure is saved with status **`Pending Admin Split`** (dentists and front desk cannot alter commission percentages directly).

---

### Step 4: Admin Commission Approval & Payment / Receipt *(Login as `admin`, then `reception`)*
1. **Log in as `admin` / `password123`:**
   - Check the **Bell icon** → click the pending commission notification to open the appointment.
   - Click **Confirm All Splits** (or customize a commission rate if needed) → show the calculated **Dentist Share** vs. **Clinic Share**.
   - Show **Commissions Report** in the sidebar (`?page=commissions`) to demonstrate per-dentist earnings tracking.
2. **Collect Payment & Print Receipt (stay as `admin` or switch to `reception`):**
   - Go to **Billing & Receipts** (`?page=billing`) → click **Manage / Pay** on the invoice.
   - Record a **partial Cash payment** (e.g., `₱500.00`) → show status changes to **`Partially Paid`** with remaining balance `₱1,500.00`.
   - Record the remaining **`₱1,500.00` via Online** (enter a sample reference number like `GCASH-88421`) → status becomes **`Paid`**.
   - Click **Print Receipt** → show the itemized receipt (supports 80mm thermal POS and A4/A5).

---

### Step 5: Expenses, Inventory & Executive Dashboard *(Login as `admin`)*
1. **Daily Expenses (`?page=expenses`):**
   - Add a sample clinic expense (e.g., `₱250.00` — *Dental Supplies*) to show how operating costs are tracked.
2. **Inventory & Supply Tracking (`?page=inventory`):**
   - Show current stock levels, **Low Stock** badges, and stock adjustment controls.
3. **Executive Financial Dashboard (`?page=dashboard`):**
   - Switch between **Day / Week / Month / Year** tabs.
   - Click **Inspect Math** on **Daily Net Income** to show full transparency (every collected payment minus every expense).
   - Show the **Payment Method Breakdown** (Gross, Expenses, Net for **Cash**, **Online**, **Card**).
   - Scroll to **Annual Financial Trends** (12-month Chart.js bar graph).
   - Use the **Branch Selector** in the top-left to switch between **All SDC Branches (Consolidated)** and an individual branch.

---

## 4. What Is Ready Today vs. Optional Phase 2 Enhancements

- **Ready Today (84%):** Complete clinic operations — online booking, EMR, appointments, treatments, commission approvals, billing/receipts, expenses, inventory, notifications, multi-branch reporting, and RBAC security.
- **Optional Phase 2 (16% Remaining Roadmap):** Per-dentist performance analytics, patient retention & no-show rate reports, PDF/Excel report exports, audit activity trail, SMS/email patient reminders, patient portal login, and 2FA.

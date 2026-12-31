# SDC Dental Care — Master Walkthrough, Testing & Pre-Hosting Guide

> **Branch:** `kitt` (includes `origin/rhon` & `origin/andie` merges)  
> **Purpose:** Complete step-by-step manual walkthrough to master every feature on a fresh database, catch any flaws, and complete pre-hosting checks before going live.

---

## Quick Login Credentials (Local Demo)
Use **`Ctrl+Shift+L`** or **double-click the clinic logo** on the public landing page (or go to `/login` / `/staff`) to open Staff Login:

| Role | Username | Password | Primary Responsibility |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `password123` | Staff/Branch setup, Treatment approvals, Discounts, Commission approvals, Reports |
| **Receptionist (Front Desk)** | `reception` | `password123` | Patient registration, Confirm/Cancel bookings, Dentist/Assistant assignment, Billing |
| **Dentist** | `dr.maria` | `password123` | ASAP Assigned Queue, Mark In-Progress/Complete, Treatments, Doctor's Notes |
| **Dental Assistant** | `assistant` | `password123` | Assigned supply requests, Mother Inventory (`Manage Item`), Equipment returns |

> **Pre-Hosting Reminder:** Remove the 1-click Quick Sign-In buttons in `views/auth/login.php` and change all default passwords before deploying live!

---

## Phase 1: Public Landing Page & Online Booking (Guest → Returning Typo)

1. **Public Site & Hidden Staff Access**
   - Open `http://localhost:8080/SDC-DENTAL-CLINIC/index.php`.
   - Confirm the **Services** section loads treatments dynamically by category.
   - Confirm **Staff Login** links are hidden from the navbar and footer; verify **double-clicking the logo** or pressing **`Ctrl+Shift+L`** opens Staff Login.
2. **Submit Online Guest Booking #1**
   - Click **Book Appointment** as a **New Patient**.
   - Enter e.g. `Juan Dela Cruz`, phone `09175551234`, email, branch, and concern -> Submit.
   - *(Note: Booking emails require `SDC_MAIL_PASS` / `MAIL_SMTP_PASS` in `config/mail.php`.)*

---

## Phase 2: Receptionist Triage, Guest Lock & Duplicate Detection

Log in as **Receptionist (`reception`)** and open **Appointments** (`index.php?page=appointments`):

1. **Latest-First Ordering**
   - Confirm your newly booked appointment appears **at the very top** of the Appointments table.
2. **Guest Booking Lock**
   - Open the new `pending_confirmation` guest appointment.
   - Verify **Assign a Dentist** and **Add Performed Treatment** are **blocked** with the notice: *"Guest booking: Register or link as a Permanent Patient first..."*
3. **Register Permanent Patient & Sign Contract**
   - Click **Register as Permanent Patient** -> verify `PAT-2026-001` is created and status stays `pending_confirmation`.
   - Click **View Full Clinical Record & X-Rays** -> open **Contracts & PDA** -> test the digital tablet signature pad and save PDA medical history.
4. **Test Typo / Duplicate Match with Exact Basis**
   - Go back to the Public Landing Page and submit another booking with a slight typo (e.g. `Jhon Dela Crz`, same phone `09175551234`).
   - Open that new booking as Receptionist -> verify the **Possible Existing Patient Match Found** card appears and lists the exact **Basis** (e.g. `Same contact number (...)` and `Possible name typo: booked "Jhon Dela Crz" vs. "Juan Dela Cruz" (2 char diff)`).
   - Click **Link Patient** to link it without creating a duplicate `PAT` record.
5. **Confirm & Assign Dentist + Assistant**
   - Click **Confirm Appointment**.
   - Click **Assign a Dentist** (select `Dr. Maria Santos, DMD`).
   - Under **Assigned Assistant**, select an Assistant and click **Assign**.

---

## Phase 3: Searchable Dropdowns, Conditional Qty & Assistant Delivery Gate

1. **Verify Searchable Dropdowns & Conditional Qty**
   - On the confirmed appointment, open **Add Performed Treatment** or **Request Supplies / Equipment**.
   - Click **Select Treatment / Procedure** or **Manual Supply / Equipment Selection** -> confirm the **search bar** filters items as you type.
   - Confirm **Qty Requested** is **hidden** while `-- Choose Item From Clinic Catalog --` is selected, and appears as soon as you pick an item.
2. **Test the Assistant Delivery Gate**
   - Submit a supply request (e.g., 1 Consumable + 1 Instrument/Equipment).
   - Log in as **Dentist (`dr.maria`)** -> check the **Dentist Portal** overview:
     - Verify the **4 Quick Tab Snapshot Cards** and **My Assigned & Upcoming Appointments (ASAP Queue)** show your newly assigned patient immediately.
   - Click **Open Case** -> verify **Mark In-Progress** is **disabled/locked** (`Mark In-Progress (Awaiting Assistant Delivery)`).
3. **Fulfill Supplies as Assigned Assistant**
   - Log in as **Assistant (`assistant`)** -> open **Inventory**.
   - Verify the pending supply request appears **only** for the assigned assistant (if another assistant logs in, they won't see it).
   - Click **Fulfill / Deliver** -> Consumables deduct stock, Equipment/Instruments become `Used / Checked Out`.
   - Test **Manage Item** modal on Inventory: Restock, Deduct Damaged (blocks negative stock), Edit Item, and `Consumable_Perishable` dual classification.

---

## Phase 4: Clinical Visit, Doctor's Notes & Completed Visit Lock

Log back in as **Dentist (`dr.maria`)** and open the appointment:

1. **Mark In-Progress & Record Treatment**
   - Confirm **Mark In-Progress** is now active -> click it.
   - Add a **Performed Treatment** (e.g. Tooth Extraction, ₱1,500) and optionally an **Additional Fee** item.
   - Enter **Doctor's Consultation Notes** and save.
2. **Complete Visit & Verify Completed Lock**
   - Click **Complete Visit**.
   - Log in as **Receptionist (`reception`)** and open that appointment -> verify:
     - **Dentist Assignment**, **Assigned Assistant**, **Clinical Treatments Performed**, **Doctor's Notes**, and **Supply Requests** are **grayed out and locked** (`Visit Completed (Locked)`).
     - **View Invoice & Collect Payment** remains **active**.
   - *(Optional)* Test **Cancel Appointment** on a separate `pending_confirmation` or `confirmed` booking -> verify pending supply requests auto-cancel and the visit locks.

---

## Phase 5: Billing, Monthly Plans, Advance Credit & Commissions

1. **Billing Payment Form & Optional Discount**
   - Click **View Invoice & Collect Payment**.
   - Verify the left column order: **Amount to Pay** -> **Additional Fees (₱)** -> **Payment Method / Notes** -> **Optional Discount** -> **Account Summary** -> **Accept Payment & Print Receipt** at the very bottom.
   - Submit an Optional Discount as Receptionist -> log in as **Admin** -> **Approve** the discount.
   - Collect full payment -> verify Official Receipt prints cleanly.
2. **Full-Payment -> To-Release -> Approved Commissions**
   - Before full payment, check the treatment's commission status (`Awaiting Payment`).
   - After full payment, verify it unlocks to **`To Release`**.
   - Log in as **Admin**, enter a manual decimal rate (e.g., `35.5`), and click **Approve** -> status becomes **`Approved`**.
3. **Monthly Payment Plan & Advance Credit (`rhon`)**
   - As Admin, go to **Treatments Catalog** and toggle a treatment's Monthly column from **OFF** to **ON**.
   - Open the patient's **Invoices** tab -> create a **Monthly Payment Plan** (e.g. Contract ₱30,000, Down Payment ₱6,000, 12 months @ ₱2,000/mo).
   - Pay **`₱3,000`** on the first installment -> confirm **Advance Credit: ₱1,000.00** appears and next due auto-reduces to **`₱1,000.00`**.

---

## Phase 6: Admin Management, Expenses & Pre-Hosting Checklist

1. **Admin Staff & Branch Management**
   - Test **Register / Add Staff** (`admin_staff`) to create a Receptionist or Dental Assistant and toggle Active/Inactive.
   - Test **Daily Expenses** (`Daily / Weekly / Monthly / Annual` tabs + `Rent` category).
   - Verify **Successful Patients Count (Day / Week / Month / Year)** on Admin Dashboard, Receptionist Appointments, and Dentist Portal.

### Pre-Hosting Checklist (Complete Before Deploying Live)
- [ ] Remove 1-click Quick Sign-In buttons in `views/auth/login.php` and change all default `password123` passwords.
- [ ] Update `config/database.php` with production host, database name, username, and password.
- [ ] Set `SDC_MAIL_PASS` (Gmail App Password) in `config/mail.php` or server environment variables.
- [ ] Ensure `uploads/` and `assets/uploads/contracts/` are writable on the host.
- [ ] Do not deploy `tests/` or `setup.php` to the public production server (or protect them).
- [ ] Clear any demo/test records and merge `kitt` -> `main` before uploading.

# SDC Dental Care — Project Archive & Reference History

> Consolidated archive of earlier planning, roadmap, role specification, and consultation milestone documents (`SDC_Dental_Care_Feature_List.md`, `CONSULTATION_CHANGES_PLAN.md`, `PROGRESS.md`, `DEVELOPMENT_ROADMAP.md`, `ROLES_AND_WORKFLOW_GUIDE.md`, `PATIENT_BOOKING_WORKFLOW_GUIDE.md`, `CLIENT_DEMO_GUIDE.md`, `RUNTHROUGH_TESTING_GUIDE.md`, and `TESTING_REPORT.md`).  
> For current step-by-step testing and pre-hosting instructions, see [`MASTER_TESTING_AND_PREHOSTING_GUIDE.md`](MASTER_TESTING_AND_PREHOSTING_GUIDE.md).

---

## 1. System Roles & Access Matrix

| Role | Core Responsibilities | Restricted From |
| :--- | :--- | :--- |
| **Admin** | Branches, Staff (`admin_staff`), Doctors (`admin_doctors`), Dentist Rate Matrix, Treatment Approvals, Discount Approvals, Commission Approvals, Financial Reports, Mother Inventory | — |
| **Receptionist (`front_desk`)** | Online booking triage, Permanent patient registration/linking, Dentist & Assistant assignment, Appointment confirmation/cancellation, Billing, Payments, Monthly Plans, Optional Discount requests | Commission split rates, Clinical inventory pricing, Admin approvals |
| **Dentist (`dentist`)** | ASAP Assigned Queue (`Dentist Portal`), Mark In-Progress (after Assistant delivery), Record Treatments, Doctor's Consultation Notes, Propose New Treatments, View Own Commission Ledger | Editing completed visits, Approving own commission splits |
| **Dental Assistant (`assistant`)** | Assigned appointment supply requests, Mother Inventory (`Manage Item`), Equipment/Instrument checkout & returns | Unit costs/pricing, Financial reports, Billing |

---

## 2. Completed Consultation Changes (`#1` – `#16`)

### Section 1: Billing, Monthly Payments & Carry-Over Balance
1. **Monthly Installment / Payment Plan Tracking** (`patient_payment_plans`, advance credit auto-deduction, next-due receipt schedule).
2. **Separate Additional Fees in Braces Monthly Payments** (`fee_category`: `original` vs `additional`).
3. **Separate Original Payment from Additional Fee** (direct `Amount to Pay` + `Additional Fees (₱)` inputs on `views/billing/view.php`).
4. **Carry Over Remaining Balance Across Appointments** (`Invoice::getPatientRunningBalance()`).
5. **Optional Discount with Admin Approval** (`discount_status`: `none` / `pending` / `approved` / `rejected`).

### Section 2: Online Booking, Returning Patients & Duplicate Matching
6. **Returning Client / Misspelled Info Duplicate Matching** (`Patient::findPossibleMatches()` with explicit match basis: ID, Phone, Exact Name, or Typo/Soundex).
7. **Online Appointment Option for Both Registered & New Patients** (`views/portal/landing.php`).

### Section 3: Clinical Workflow, Doctor's Notes & Assistant Tool Prep
8. **Doctor's Notes Per Consultation** (`appointments.doctor_notes`, surfaced on Patient Treatment History & returning bookings).
9. **Assigned Assistant Per Appointment** (`appointments.assigned_assistant_id` with targeted supply request routing).
10. **Assistant-Prepared Tools & Auto-Deduct from Mother Inventory** (`treatment_supply_templates` 69 PDF procedures + 239 Mother Inventory items, 2-stage Request -> Deliver -> Return).

### Section 4: Expenses & Financial Reporting
11. **Rent Included in Monthly Expenses** (`rent` category & monthly rent KPI).
12. **Expenses Breakdown** (Daily, Weekly, Monthly, Annual tabs & totals).

### Section 5: Commissions & Payout Rules
13. **Commission Applies Strictly to Eligible Treatment Cost** (excludes lab fees, add-ons, and non-treatment extras).
14. **Manual Commission Input** (numeric decimal input replacing fixed dropdowns).
15. **Full-Payment Gated Split** (`awaiting_payment` -> `to_release` upon full payment -> `approved` upon Admin approval).
16. **Procedure-Based Share & Admin Approval**.

---

## 3. Post-Consultation Refinements & Merged Branch Features
- **From `origin/andie` (`361381a`):** Unified `Manage Item` modal (restock, damaged deduction with negative-stock guard, edit, safe delete/archive), `Consumable_Perishable` dual classification, piece tracking, and removal of unit cost UI.
- **From `origin/rhon` (`d47119c`):** Clean short URLs (`/staff`, `/login`, `/admin` via `.htaccess`), hidden staff login shortcut (**double-click logo / `Ctrl+Shift+L`**), dynamic landing services by category, SMTP Mailer (`config/mail.php`, `models/Mailer.php`), dynamic `allows_monthly` toggle, advance credit on monthly plans, and previous doctor notes on returning appointments.
- **From `kitt`:** Assigned-assistant-only supply routing, Admin `Register / Add Staff`, universal searchable dropdowns (`assets/js/app.js`), conditional `Qty Requested`, Dentist Portal ASAP assigned queue, Completed/Cancelled visit locks & guest registration guard, On-the-spot `Cancel Appointment`, latest-first appointment ordering (`a.id DESC`), specific match basis details, and minimal slate UI cleanup.

---

## 4. Automated Test Coverage
- **`tests/test_system_e2e.php`:** 40 assertions covering all 79 routes, button/JS handler integrity, and live MySQL end-to-end clinical, inventory, billing, commission, and reporting workflows (**40 Passed, 0 Failed**).
- **`tests/test_notifications.php`:** 12 assertions covering role/user notifications, unread counters, and read-marking (**12 Passed, 0 Failed**).

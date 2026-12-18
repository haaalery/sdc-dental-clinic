# SDC Dental Care Management System — Project Progress

> **Branch:** `kitt` &nbsp;|&nbsp; **Last Updated:** December 5, 2026 &nbsp;|&nbsp; **Overall Progress: 86%**
>
> Progress is tracked against the full feature specification from `SDC_Dental_Care_Feature_List.md` and supplementary clinical workflow requirements agreed upon during development sessions.

---

## Progress Overview

| Module | Status | Completion |
| :--- | :---: | ---: |
| Core Application Architecture | ✅ Done | 100% |
| Authentication & RBAC | ✅ Done | 100% |
| Patient Records & EMR | ✅ Done | 100% |
| Appointments & Scheduling | ✅ Done | 100% |
| Clinical Treatments & Procedures | ✅ Done | 100% |
| Commission Management | ✅ Done | 100% |
| Billing, Payments & Receipts | ✅ Done | 100% |
| Daily Expenses | ✅ Done | 100% |
| Inventory & Supply Tracking | ✅ Done | 100% |
| Financial Reports & Dashboard | ✅ Done | 100% |
| Public Online Patient Portal | ✅ Done | 100% |
| In-App Notification System | ✅ Done | 100% |
| UI Consistency & Bug Fixes | ✅ Done | 100% |
| Multi-Branch Support | ✅ Done | 100% |
| Automated Testing | ✅ Done | 100% |
| Advanced Analytics & Enhancements | 🔲 Pending | 0% |

**Overall Completion: ~84%**

---

## Detailed Task Checklist

---

### ✅ 1. Core Application Architecture
- [x] PHP MVC (Model–View–Controller) project structure established
- [x] Front controller routing via `index.php` with `?page=` routing
- [x] Database connection singleton (`config/database.php`) with PDO, error handling, and auto-migration
- [x] Application constants and configuration (`config/constants.php`)
- [x] Session management class with CSRF token support (`config/session.php`)
- [x] MySQL database schema with all required tables (`database/schema.sql`)
- [x] Seed data for branches, users, dentists, treatments, and supplies (`database/seeders.sql`)
- [x] Auto-schema migration on startup for schema patches

---

### ✅ 2. Authentication & Role-Based Access Control (RBAC)
- [x] Login page with username/password authentication (`views/auth/login.php`)
- [x] Session-based authentication (`AuthController.php`)
- [x] Secure logout
- [x] RBAC enforcement via `Session::requireRole()` throughout all controllers
- [x] Four user roles fully implemented: `admin`, `dentist`, `front_desk`, `assistant`
- [x] Role-specific sidebar navigation (each role only sees permitted modules)
- [x] Role-specific topbar quick actions (New Appointment, Register Patient conditionally shown)
- [x] Session flash messages (success, error) across all workflows
- [x] User Profile & Avatar (`?page=profile`) — every role (`admin`, `dentist`, `front_desk`, `assistant`) can upload/remove a profile photo and edit contact info, displayed in sidebar & topbar

---

### ✅ 3. Patient Records & EMR
- [x] Patient registration with full structured name (First Name, Middle Initial, Last Name)
- [x] Occupation field on patient registration
- [x] Unique auto-generated Patient Code (`PAT-YYYY-NNN`)
- [x] Patient profile with treatment history (attending dentist + dental concern)
- [x] File upload to patient profile (x-rays, documents) — `patient_files` table + file manager
- [x] Patient search and filtering on patient index
- [x] Patient list view with status and quick-action Manage buttons
- [x] Patient Contract & PDA Medical History Record tracking on patient EMR (`?page=patient_view` + tagged `Contract` / `PDA Medical History` uploads)
- [x] Organized 5-tab Patient Record view (`Documents`, `Patient Profile`, `Contracts & PDA`, `Treatment`, `Invoices`) with persistent tab state
- [x] 3-year inactive medical history auto-deletion (`Patient::purgeInactiveMedicalHistory(3)` on Admin login + manual trigger, preserving financial records)

---

### ✅ 4. Appointments & Scheduling
- [x] Create appointment (walk-in, phone, online)
- [x] Patient-preferred dentist selection
- [x] Dentist reassignment with reason logging (admin/front desk action)
- [x] Appointment status lifecycle: Confirmed → In Progress → Completed / Cancelled / No-Show
- [x] Auto-generate and sync billing invoice on `IN_PROGRESS` and `COMPLETED` status
- [x] Appointment code auto-generation (`APT-YYYY-NNN`)
- [x] Appointment index with filters (date, status, dentist)
- [x] Appointment detail view (full clinical record per session)
- [x] Source tracking: Walk-in, Phone, Online Portal
- [x] Supply usage logging per appointment (assistant feature)
- [x] Performed procedures log per appointment (dentist/assistant)

---

### ✅ 5. Clinical Treatments & Procedures
- [x] Treatment catalog management (admin-only create/edit)
- [x] Dentist treatment proposal workflow — dentists can propose new treatments (`pending`), Admin verifies pricing/commission and approves or declines before activation (with bell notifications)
- [x] Treatment categories, standard price, and fixed commission rate per treatment
- [x] Dentist records performed treatment under appointment
- [x] Actual price entry (can differ from standard)
- [x] Commission auto-calculation (actual price × commission rate %)
- [x] Dentist share and clinic share auto-split
- [x] RBAC: Dentist and Front Desk submit procedures as `PENDING` split — Admin must confirm
- [x] Admin can set custom commission rate overriding treatment default
- [x] "Transparent Calculation Inspector" modal showing formula breakdown
- [x] Treatment formula modal (actual price, rate %, dentist share, clinic share)
- [x] Delete performed treatment (with invoice auto-sync)

---

### ✅ 6. Commission Management
- [x] Admin-only commission split confirmation workflow
- [x] "Confirm All Splits" for an appointment in one click
- [x] Commission rates configurable: 20%, 30%, 40%, 50%
- [x] Fixed commission rate stored per treatment type
- [x] Per-dentist commission ledger (commissions report page)
- [x] Filter commissions by treatment and dentist
- [x] Commission privacy: Front Desk and other roles cannot see exact split percentages
- [x] Per-dentist commission rules & category exceptions (`dentist_commission_rules`: Dr. Zack & Dr. Sison 30% / 50% Surgery & Extraction; Dr. Marwa 20% all procedures)
- [x] Admin **Dentists & Rates** matrix (`?page=dentist_rates`) — assign base rate & custom % per treatment for each dentist (`dentist_treatment_rates`)
- [x] Laboratory fee (`lab_fee`) support on performed treatments with Net-of-Lab commission calculation
- [x] Assistant-only Inventory (`Material` & `Tool` types) — Dentists excluded from Supply Tracking & appointment supply usage logging
- [x] Assistant procedure alerts, **Procedures Awaiting Material Log** queue (`?page=inventory`), procedure-linked usage (`appointment_treatment_id`), and multi-item batch stock deduction (`?page=appointment_view`)

---

### ✅ 7. Billing, Payments & Receipts
- [x] Auto-generated invoice per appointment (synced when procedures are recorded)
- [x] Invoice number auto-generation (`INV-YYYY-NNN`)
- [x] Payment recording with method: Cash, Online, Card
- [x] Reference number field for online/card payments
- [x] Remaining balance tracking per patient (partial payments supported)
- [x] Payment status badges: Unpaid / Partially Paid / Paid
- [x] Printable receipt (80mm thermal POS and A4/A5 layout)
- [x] Billing index with status filter (Unpaid / Partially Paid / Paid)
- [x] "Manage / Pay" button in billing table — layout and clipping fix applied
- [x] Invoice view with itemised treatment breakdown
- [x] Guest appointment invoices (online bookings without registered patient)

---

### ✅ 8. Daily Expenses
- [x] Expense entry (title, category, amount, payment method, notes, date)
- [x] Expense categories: Utilities, Dental Supplies, Rent, Salaries, Maintenance, Lab Fees, Misc
- [x] Daily expense list view
- [x] Expense deletion
- [x] Expense data feeds into net income calculation

---

### ✅ 9. Inventory & Supply Tracking
- [x] Supply catalog (item code, name, category, unit of measure, unit cost)
- [x] Stock level management (current stock, reorder level)
- [x] Stock adjustment (add/deduct stock with reason)
- [x] Per-patient supply usage logging (assistant-recorded per appointment session)
- [x] Out-of-stock guard on usage form (prevents logging more than available stock)
- [x] Real-time stock indicator on supply dropdown (`data-stock` attribute + JS validation)
- [x] Low-stock display badge on inventory index
- [x] Supply usage history per appointment

---

### ✅ 10. Financial Reports & KPI Dashboard
- [x] Executive Dashboard (admin/front desk) — KPI cards (appointments, income, expenses, net)
- [x] Per-branch financial tracking (admin can filter by branch)
- [x] Total income by day
- [x] Total expenses by day
- [x] Net income calculation (gross income − total expenses)
- [x] Income breakdown by payment method (Cash, Online, Card) with net totals per method
- [x] Transparent Calculation Inspector (every figure shows its full formula breakdown)
- [x] Monthly and yearly income input data (from appointments + payments)
- [x] Commissions report page (per-dentist earnings, confirmed splits)
- [x] SQL audit query fix for multi-branch branch_id disambiguation

---

### ✅ 11. Public Online Patient Portal
- [x] Landing/marketing page (`views/portal/landing.php`)
- [x] Online appointment booking form (First Name, M.I., Last Name, Phone, Date, Time, Dental Concern)
- [x] Preferred dentist selection on booking form
- [x] Branch selection on booking form
- [x] Booking success confirmation page
- [x] Booked appointment appears in clinic appointment management system
- [x] Guest booking (no registered patient account required)
- [x] Landing page hero section redesign (3-layer 3D porcelain molar & chrome mirror cutout)
- [x] Interactive treatment exhibition modal with photo filmstrip
- [x] "About Us" editorial spread & "Visit Us" branches (Downtown & Tugbungan) with Suite Photo / Live Map switcher
- [x] "Our Attending Dentists" section with pure portrait cards
- [x] Architectural pop-up online booking modal (preserving First Name, M.I., Last Name split)

---

### ✅ 12. In-App Notification System
- [x] `notifications` database table with indexed queries
- [x] `Notification` model — `sendToRole()`, `sendToUser()`, `getForUser()`, `getUnreadCount()`, `markAsRead()`, `markAllAsRead()`, `timeAgo()`
- [x] `NotificationController` with AJAX endpoints: `api_notifications_fetch`, `api_notifications_read`, `api_notifications_read_all`
- [x] Routes registered in `index.php`
- [x] Bell icon in topbar with server-rendered unread badge (shows on page load instantly, no JS delay)
- [x] Pre-rendered notification drawer items (SSR, full content on first click)
- [x] Dropdown drawer: title, message, relative timestamp, category icon, unread teal dot
- [x] "Mark all as read" button in drawer header
- [x] Click-to-navigate: marks as read and redirects to relevant page
- [x] Auto-polling every 30 seconds via `setInterval`
- [x] Cache-busting via `?v=filemtime` on `app.js`
- [x] Role-tailored notification triggers:
  - [x] **Front Desk** ← new online booking, appointment completed (invoice ready), payment received
  - [x] **Dentist** ← new patient assigned, patient in operatory, commission split approved
  - [x] **Assistant** ← patient in operatory, low stock / out of stock alert
  - [x] **Admin** ← new online booking, commission split pending review, low stock, payment received

---

### ✅ 13. UI Consistency & Bug Fixes
- [x] Billing table "Manage / Pay" button clipping fix (min-width + table min-width applied)
- [x] Billing table "Manage / Pay" icon `shrink-0` added — prevents Lucide load-order wrap
- [x] Appointment table minimum width fix (overflow-x scroll with `min-w-[1000px]`)
- [x] Appointment status filter — added missing `No Show` option to dropdown
- [x] Topbar quick-action buttons (`New Appointment`, `Register Patient`) now hidden for `dentist` and `assistant` roles (RBAC guard)
- [x] Patient name splitting (First, M.I., Last) throughout all views and forms
- [x] RBAC commission display privacy (Front Desk cannot see split percentages)
- [x] Out-of-stock supply guard on usage form
- [x] Invoice guest name fallback for online bookings without patient registration
- [x] Report SQL fix — `branch_id` ambiguous column in multi-join queries
- [x] `Database::fetchOne()` alias added for consistent query API across controllers
- [x] `Invoice::getReceiptDetails()` `appointment_id` fix — resolved fatal `TypeError` on printable receipt generation
- [x] Mobile responsive navigation drawer (`sidebar.php`, `topbar.php`) & mobile navbar menu (`landing.php`) — ensures all navigation, Staff Login, Booking, New Appointment, Register Patient, and Notification drawer buttons are visible and usable on mobile & PC
- [x] Mobile hero overlap fix (`landing.php`) — stacked `SDC DENTAL CARE` cleanly below the 3D molar image on mobile while preserving the layered desktop hero composition

---

### ✅ 14. Multi-Branch Support
- [x] Branch table with branch name, code, address, contact
- [x] Admin branch switcher in topbar (consolidated view or per-branch filter)
- [x] Non-admin users locked to their assigned branch
- [x] Branch-scoped filtering across appointments, billing, reports, and notifications
- [x] Branch indicator displayed in topbar for all non-admin roles
- [x] Admin **Register / Add Doctor** (`?page=admin_doctors`) & **Clinic Branches** (`?page=admin_branches`) management tabs

---

### ✅ 15. Automated Testing
- [x] `tests/test_workflow_fixes.php` — 37 assertions: RBAC, name parsing, supply guard, invoicing, SQL audit (all passing ✅)
- [x] `tests/test_notifications.php` — 12 assertions: table, role delivery, user delivery, unread count, timeAgo, markAsRead, markAllAsRead (all passing ✅)
- [x] `tests/test_system_e2e.php` — 17 assertions: 42 routes, all view/JS buttons & `onclick` handlers, and live end-to-end DB workflow execution (all passing ✅)
- [x] `TESTING_REPORT.md` — full testing report & step-by-step manual browser walkthrough
- [x] `CLIENT_DEMO_GUIDE.md` & `CLIENT_DEMO_GUIDE.pdf` — complete page-by-page functionality showcase & live client demonstration flow (printable PDF)

---

### 🔲 16. Advanced Analytics & Future Enhancements
> Not yet started. These extend beyond the original specification and represent potential next phases.

- [x] Monthly and yearly income trend chart (Chart.js bar graph on `views/dashboard/admin.php` via `Report::getMonthlyTrend()`)
- [ ] Per-dentist performance analytics (appointments count, revenue generated, avg commission)
- [ ] Patient retention report (returning vs. new patients per period)
- [ ] Appointment no-show rate tracking
- [ ] SMS or email notification integration for patient appointment reminders
- [ ] Export reports to PDF or Excel (financial summary, commission report)
- [ ] Audit log / activity trail (who performed what action and when)
- [ ] Two-factor authentication (2FA) for admin accounts
- [ ] Mobile-responsive view optimization (full PWA or responsive breakpoints)

---

## Commit History

| Date | Commit | Milestone |
| :--- | :--- | :--- |
| Dec 18, 2026 | *(current)* | UI: replaced Payment Allocation dropdown with direct **Additional Fees (₱)** input below **Amount to Pay** on Record Patient Payment (`views/billing/view.php`, `BillingController::recordPayment`) |
| Dec 18, 2026 | `7a902c9` | Merge: integrated `origin/andie` (`84eb51d`: real PDF treatments/inventory, 3-tier Consumable/Instrument/Equipment, 2-stage supply requests, Mark All Returned, 10-row pagination) into `kitt` |
| Dec 18, 2026 | `e4bb707` | Feat: Consultation Section 4 (#11-#12) — Daily/Weekly/Monthly/Annual Expenses breakdown & Monthly Clinic Rent tracking (`Expense`, `Report`, `ExpenseController`, `views/expenses/index.php`) |
| Dec 18, 2026 | `8744766` | Feat: added 1-click Quick Sign-In buttons for all 4 roles (`admin`, `reception`, `dr.maria`, `assistant`) on Staff Login (`views/auth/login.php`) |
| Dec 18, 2026 | `efdf5a2` | Feat: Consultation Section 3 (#8-#10) — Doctor's Consultation Notes card, Assigned Assistant per appointment, & Assistant-prepared procedure tools auto-deducted from mother inventory (`views/appointments/view.php`, `views/patients/view.php`, `Supply`, `Appointment`, `InventoryController`) |
| Dec 18, 2026 | `a3098bc` | Feat: added per-doctor **My Successful Patients Catered (Day / Week / Month / Year)** to Dentist Portal (`views/dashboard/dentist.php`, `Report::getSuccessfulPatientsSummary`) |
| Dec 18, 2026 | `bf03dc5` | Feat: added **Successful Patients Count (Day / Week / Month / Year)** to Executive Dashboard (`views/dashboard/admin.php`) and Receptionist Appointments (`views/appointments/index.php`) via `Report::getSuccessfulPatientsSummary()` |
| Dec 15, 2026 | `edc4116` | Feat: Consultation Section 2 (#6-#7) — Registered vs. New patient portal booking toggle & fuzzy/phone/ID duplicate matching (`Patient::findPossibleMatches`, `AppointmentController::linkExistingPatient`, `views/portal/landing.php`, `views/appointments/view.php`) |
| Dec 15, 2026 | `950c74e` | Fix: repair back link, plan ref, and item line on monthly payment plan receipts (`views/billing/receipt.php`) |
| Dec 15, 2026 | `966b143` | UI: add guided 4-step workflow bar on appointments and cross-navigation links on invoices (`views/appointments/view.php`, `views/billing/view.php`) |
| Dec 15, 2026 | `642787e` | Fix: display Previous Balance Carry-Over on new appointments before procedures are billed (`views/appointments/view.php`) |
| Dec 15, 2026 | `325c159` | Feat: Consultation Section 1 (#1-#5) — Monthly Payment Plans, separate Original vs. Additional Fees, Carry-Over Balance across visits, & Optional Discount w/ Admin Approval (`Invoice`, `BillingController`, `views/billing/`, `views/patients/view.php`, `views/appointments/view.php`) |
| Dec 6, 2026 | `012a3b6` | Feat: added Visit Date, Gender & Contract Status filters to Patient Directory (`views/patients/index.php`) and Client Search bar to Appointments (`views/appointments/index.php`) |
| Dec 6, 2026 | `3e89cf7` | Docs: updated `RUNTHROUGH_TESTING_GUIDE.md` with contract signature pad & exported `RUNTHROUGH_TESTING_GUIDE.pdf` |
| Dec 6, 2026 | `bd8af29` | Feat: added Informed Consent & Surgical Contract paper with tablet finger/touch digital signature pad under Patient **Contracts & PDA** tab (`views/patients/view.php`, `PatientController::saveClinical`) |
| Dec 6, 2026 | `60110ca` | Docs: added complete button-by-button `RUNTHROUGH_TESTING_GUIDE.md` for client consultation |
| Dec 6, 2026 | `a7a5b7a` | UI: upgraded appointment & billing status pills to crisp neutral status-dot badges (`views/appointments/`, `views/billing/`) |
| Dec 6, 2026 | `42e8c2a` | UI: redesigned pending material log queue, low-stock alerts (`views/inventory/index.php`), and pending proposals panel (`views/treatments/index.php`) into clean structured white/slate tables |
| Dec 6, 2026 | `497cb34` | UI & Feat: separated **Materials & Tools Request / Used** into its own Dentist-only section (`?page=appointment_log_materials`, `AppointmentController::logDentistMaterials`) |
| Dec 6, 2026 | `ec94f44` | RBAC: restricted **Materials & Tools Used** on procedure form to Dentist/Admin only (removed from Receptionist) |
| Dec 6, 2026 | `2cee997` | Feat: allow Dentist to list materials/tools used on appointment procedures, auto-deduct inventory stock, and notify Assistant (`views/appointments/view.php`, `TreatmentController`) |
| Dec 5, 2026 | `e34a519` | RBAC: restricted **Mark In-Progress** & **Complete Visit** to Dentist/Admin, and **Confirm Appointment** to Front Desk/Admin |
| Dec 5, 2026 | `2eefede` | Fix: show **Assign a Dentist** (optional note) before **Reassign Dentist** when no attending dentist is assigned yet (`views/appointments/view.php`, `AppointmentController`) |
| Dec 5, 2026 | `b42026f` | Fix: preserve appointment status when linking a guest to a permanent patient (`Appointment::linkPatient()`) |
| Dec 5, 2026 | `da0b7d2` | UI: redesigned portal booking confirmation (`views/portal/success.php`) to match the architectural `#FAF9F5` / `stone-950` landing aesthetic |
| Dec 5, 2026 | `d124200` | Feat: Admin **Register / Add Doctor** & **Clinic Branches** management tabs (`AdminController`, `views/admin/`) |
| Dec 5, 2026 | `c22728d` | UI: renamed `Treatment` tab to `Treatment History` in patient record |
| Dec 5, 2026 | `33a62e8` | UI: reorganized Patient Record view into 5 clean tabs (`Documents`, `Patient Profile`, `Contracts & PDA`, `Treatment`, `Invoices`) |
| Dec 5, 2026 | `cfddaa2` | Feat: Assistant dentist-procedure alerts, pending material log queue, & multi-item batch supply deduction |
| Dec 5, 2026 | `a3b9f7e` | Clean: removed outdated `| Split: XX%` from procedure dropdown & catalog table, removed `Dr. Dr.` duplicates, updated Formula modal with Lab Fee |
| Dec 5, 2026 | `4e46a23` | Feat: Admin **Dentists & Rates** tab (`?page=dentist_rates`) to assign base & per-treatment % per dentist |
| Dec 5, 2026 | `1a7273f` | Feat: post-demo client updates — per-dentist commission rules (Zack/Sison/Marwa), lab fees, PDA medical history & contracts, 3-yr purge, Assistant-only inventory/tools |
| Dec 1, 2026 | `3537d71` | Docs: exported `CLIENT_DEMO_GUIDE.pdf` from `CLIENT_DEMO_GUIDE.md` |
| Dec 1, 2026 | `686c67c` | Verify & Docs: full PHP syntax lint + 68/68 automated checks passing; updated `CLIENT_DEMO_GUIDE.md` with complete page showcase & demo flow |
| Dec 1, 2026 | `51d49bc` | Fix: realigned hero typography & `SDC DENTAL CARE` vertical offset across laptops, tablets, and phones |
| Dec 1, 2026 | `6f2b52e` | Feat: user profile & avatar upload for all roles (`admin`, `dentist`, `front_desk`, `assistant`) |
| Dec 1, 2026 | `da01168` | Fix: order treatment proposals by `id DESC` instead of non-existent `created_at` |
| Dec 1, 2026 | `6294562` | Feat: dentist treatment proposal & Admin verification/approval workflow (`TreatmentController`, `Treatment`, `views/treatments/index.php`) |
| Dec 1, 2026 | `e7c034c` | Feat: added show/hide password eye toggle on login page (`views/auth/login.php`) |
| Dec 1, 2026 | `b3faa42` | Fix: raised `#mobileLandingMenu` z-index to `z-[45]` so burger menu never renders behind hero headline |
| Dec 1, 2026 | `bed0ff2` | Merge: `origin/rhon` (`f0062fd`) mobile/tablet hero centering & Downtown/Tugbungan branch seeders |
| Nov 30, 2026 | `f126c7a` | Docs: removed out-of-scope Patient portal login from Section 16 of `PROGRESS.md` |
| Nov 30, 2026 | `9c77aaa` | Chore: added InfinityFree-compatible `database/test-schema.sql` |
| Nov 30, 2026 | `da02b07` | Fix: removed landing footer nav links & updated hero booking card to Downtown / Tugbungan Zamboanga City |
| Nov 30, 2026 | `2001967` | Fix: mobile hero `SDC DENTAL CARE` overlap resolved while preserving desktop layered hero |
| Nov 30, 2026 | `51b1967` | Fix: mobile responsive navigation drawer, topbar quick-action icons, notification drawer width, & landing page mobile menu |
| Nov 30, 2026 | `5b91cb2` | Docs: added `CLIENT_DEMO_GUIDE.md` for client walkthrough |
| Nov 30, 2026 | `142e86e` | Test & Fix: full E2E button/route/workflow audit (`tests/test_system_e2e.php` 17/17), `Invoice::getReceiptDetails()` fix, & `TESTING_REPORT.md` |
| Nov 30, 2026 | `b2ae587` | Merge: `origin/rhon` landing page redesign (modal booking, About Us, Visit Us, mirror hero) preserving First/M.I./Last booking fields |
| Nov 30, 2026 | `a9fe7a3` | Docs: verified test suites (12/12, 37/37) & marked Dashboard Trend Chart complete in `PROGRESS.md` |
| Nov 28, 2026 | `18ac989` | Fix: UI inconsistencies — no_show filter, billing button shrink, topbar RBAC quick-action guards |
| Nov 25, 2026 | `54743ea` | Fix: server-render notification badge, pre-render drawer, cache-busting |
| Nov 25, 2026 | `efc5d52` | Feat: in-app notification system (bell, drawer, unread counter, role triggers, billing UI fix) |
| Nov 25, 2026 | `7dae1a8` | Fix: UI layout inconsistencies, text wrapping, action button clipping |
| Nov 23, 2026 | `1a3dac1` | Fix: ambiguous branch_id SQL column in Report audit queries |
| Nov 23, 2026 | `cc2b156` | Feat: commission split restricted to Admin with confirmation workflow |
| Nov 21, 2026 | `0c6882b` | Fix: RBAC commission privacy, supply stock guards, patient name splitting, auto billing sync |
| Nov 21, 2026 | `1fba873` | Docs: end-to-end clinical workflow guide |
| Nov 21, 2026 | `6a892aa` | Feat: "Our Dentists" section — expanding accordion, exhibition modal |
| Nov 21, 2026 | `a88c9f6` | Feat: booking form — split name into First, M.I., Last |
| Nov 21, 2026 | `8cb5dd6` | Merge: `rhon` branch — architectural hero redesign, treatment exhibition |
| Nov 20–21, 2026 | *(multiple)* | Landing page iterative redesign (hero, slideshow, treatments, portal) |
| Nov 17, 2026 | `60298aa` | Chore: move project files to root directory |
| Nov 17, 2026 | `861b163` | Init: initial project upload |

---

> **Working tree is clean.** Branch `kitt` is 5 commits ahead of `origin/kitt` and not yet pushed to remote.

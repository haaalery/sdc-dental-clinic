# SDC Dental Care — Complete Button-by-Button Run-Through Testing Guide

Use this checklist before your client consultation to verify that every screen, button, and workflow works end-to-end with zero errors.

---

## 0. Pre-Flight Setup

1. Ensure **XAMPP Apache & MySQL** are running.
2. Open your browser to: `http://localhost:8080/SDC-DENTAL-CLINIC/` (or your configured `BASE_URL`).
3. Do a hard refresh (`Ctrl + Shift + R`) so the latest CSS/UI updates load cleanly.
4. **Demo Login Accounts** (Password for all: `password123`):

| Role | Username | Landing Page |
| :--- | :--- | :--- |
| **Front Desk (Reception)** | `reception` | `?page=appointments` |
| **Dentist** | `dr.maria` | `?page=dentist_dashboard` |
| **Assistant** | `assistant` | `?page=inventory` |
| **Admin** | `admin` | `?page=dashboard` |

---

## 1. Public Portal & Online Booking (`index.php` — No Login)

| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Navbar Links** (`Services`, `Dentists`, `About`, `Locations`) | Smooth scroll to each landing section | Scrolls smoothly; mobile burger menu opens cleanly above hero |
| **Services Cards / Modal** | Inspect clinic service details | Sharp monochrome editorial modal opens without price clutter |
| **Our Dentists** | Expand/view attending dentist profiles | Shows dentist details cleanly |
| **Visit Us (Downtown / Tugbungan)** | Switch between **Suite Photo** & **Live Google Map** | Map/photo toggles; phone & directions links work |
| **Book Appointment** | Open online booking modal (`#booking-form`) | Modal opens with **First Name**, **M.I.**, **Last Name**, **Phone**, **Branch**, **Preferred Dentist**, **Date/Time**, **Dental Concern** |
| **Submit Booking Request** | Submit guest booking (`?page=portal_submit`) | Redirects to redesigned confirmation dossier (`views/portal/success.php`) with `APT-2026-XXXX` |
| **Copy Reference Button** (on Confirmation Page) | Copy `APT-2026-XXXX` to clipboard | Shows `"Copied to clipboard"` feedback |
| **Print / Save Slip** | Print or save PDF booking slip | Opens print preview without header/footer buttons |
| **Book Another Appointment** | Return directly to booking modal | Navigates to `index.php#booking-form` |
| **Back to Clinic Home** | Return to landing page | Navigates to `index.php` |
| **Staff Login** | Open staff sign-in page (`?page=login`) | Opens split architectural Staff Login page |

---

## 2. Staff Login & Global Navigation (`?page=login`, Topbar & Sidebar)

| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Show / Hide Password Eye Toggle** | Reveal or mask password input | Toggles `password` / `text` input type |
| **Sign In** | Authenticate user & redirect by role | Redirects to role-specific landing page |
| **Branch Switcher** *(Admin only)* | Filter views by branch or `All SDC Branches` | Reloads data scoped to selected branch |
| **Quick Action: `+ New Appointment`** *(Topbar)* | Jump to clinic scheduler (`?page=appointment_create`) | Opens walk-in/phone appointment form *(hidden for Assistant)* |
| **Quick Action: `Register Patient`** *(Topbar)* | Jump to EMR registration (`?page=patient_create`) | Opens patient registration form *(hidden for Assistant)* |
| **Notification Bell** *(Topbar)* | View role/user alerts | Shows unread badge; opens dropdown with **Mark all as read** and clickable alert links |
| **My Profile & Avatar** *(Topbar / Sidebar bottom)* | Open `?page=profile` | Upload/preview/remove profile photo (JPG/PNG/WEBP ≤ 2 MB) or update profile info |
| **Sign Out** *(Sidebar bottom)* | Log out (`?page=logout`) | Destroys session and returns to `?page=login` |

---

## 3. Front Desk (`reception`) — Intake, Assignment & Billing

### 3A. Appointments (`?page=appointments` & `?page=appointment_view&id=...`)
| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Date / Status / Dentist Filters** | Filter appointments table | Updates table; status shows crisp neutral **status-dot badges** |
| **Manage** (Row Action) | Open appointment detail (`?page=appointment_view`) | Loads full appointment dossier |
| **Register as Permanent Patient →** *(Guest only)* | Convert Online Guest to permanent `PAT-YYYY-XXX` | Pre-fills First, M.I., Last, Phone; on submit, links `patient_id` and **keeps status at `PENDING CONFIRMATION`** |
| **Assign a Dentist** *(when `Not Yet Assigned`)* | First-time dentist assignment | Opens selector (**Select Attending Dentist**, **Assignment Note (Optional)**); submits and notifies dentist |
| **Reassign Dentist** *(when dentist already assigned)* | Reassign to another dentist with audit reason | Requires **Reason for Reassignment**; logs note and notifies new dentist |
| **Confirm Appointment** *(Blue, `PENDING CONFIRMATION`)* | Confirm patient schedule | Status becomes `CONFIRMED` *(Front Desk does **not** see `Mark In-Progress` or `Complete Visit`)* |
| **Back** | Return to Appointments list | Navigates to `?page=appointments` |

### 3B. Patients & EMR (`?page=patients` & `?page=patient_view&id=...`)
| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **+ Register Patient** | Create new EMR record (`?page=patient_create`) | Generates `PAT-YYYY-XXX` code |
| **View Record** | Open 5-Tab Patient Record (`?page=patient_view`) | Loads patient dossier |
| **5 Tabs** (`Documents`, `Patient Profile`, `Contracts & PDA`, `Treatment History`, `Invoices`) | Switch between organized patient sections | Only the active tab's panel displays cleanly |
| **Documents Tab → Upload / Delete File** | Attach X-rays, scans, or IDs | Saves file under patient record; delete removes file |
| **Patient Profile Tab → Update Profile** | Edit demographics, occupation, allergies, medical history | Persists updates with success banner |
| **Contracts & PDA Tab → Digital Signature Pad & Save** | Read mock pre-surgery consent contract, sign with finger/mouse on `#contractSignaturePad`, and save | Automatically checks `Patient Contract Signed`, saves PNG signature, files it under **Documents**, and shows **Re-sign on Screen** |
| **Treatment History Tab** | Review past procedures | Displays procedure, attending dentist, date, and clinical notes |
| **Invoices Tab** | View patient's billing history | Links directly to `?page=invoice_view&id=...` |

### 3C. Billing & Official Receipts (`?page=billing` & `?page=invoice_view&id=...`)
| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Manage / Pay** | Open invoice detail (`?page=invoice_view`) | Shows itemized treatments, total, paid, and balance |
| **Record Payment** (`Cash` / `Online` / `Card`) | Record partial or full payment | Partial payment updates status dot to `partially paid`; full payment sets `paid` (`₱0.00` balance) |
| **View Official Receipt** | Open printable receipt (`?page=billing_receipt`) | Displays clinic header, itemized treatments, payment history, and **Print Receipt** button |

---

## 4. Dentist (`dr.maria`) — Pre-Op Materials, Chairside & Proposals

| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Dentist Portal** (`?page=dentist_dashboard`) | View today's assigned schedule & monthly summary | Shows assigned appointments *(commission split % stays hidden from Dentist)* |
| **Materials & Tools Request / Used → List Materials** | Standalone section to list materials/tools needed before or during operation | Opens `#dentistMaterialsForm`; **+ Add Item** adds rows; submitting notifies **Assistant** (`Materials Listed by Dentist`) and **automatically deducts inventory** |
| **Mark In-Progress** *(Purple, `CONFIRMED`)* | Start chairside procedure *(Dentist & Admin only)* | Status changes to `IN PROGRESS`; notifies Assistant (`Patient in Operatory`) |
| **+ Add Performed Treatment** | Record completed dental procedure | Select procedure, actual fee, optional **Laboratory Fee**, and clinical notes; saves as `Pending Admin Split` |
| **Complete Visit** *(Green, `IN PROGRESS`)* | Finish appointment *(Dentist & Admin only)* | Status changes to `COMPLETED`; notifies Front Desk for billing collection |
| **Treatments Catalog → Propose New Treatment** (`?page=treatments`) | Submit a new treatment for Admin review | Saved as `Pending`; hidden from active procedure dropdown until Admin approves |

---

## 5. Assistant (`assistant`) — Inventory, Tools & Material Logs

| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Supply Tracking** (`?page=inventory`) | Open clinic inventory (`Material` & `Tool` items) | Clean white/slate tables; **Dentists are blocked from this page** |
| **Procedures Awaiting Material / Tool Log → Log Materials →** | Jump directly to appointments with unlogged procedures | Opens appointment's **Supplies, Tools & Materials Used (Assistant Log)** |
| **Low Stock Reorder Alerts** | Inspect items at/below `reorder_level` | Shows crisp left-amber-bordered panel with remaining stock |
| **+ Add Supply Item** | Add new Material or Tool to inventory | Creates item with `item_type` (`Material` / `Tool`), unit, stock, and reorder level |
| **Restock / Edit / Archive** (Row Actions) | Adjust stock, update item details, or archive item | Updates `inventory_items` immediately |
| **Appointment → Log Supply Usage** | Batch-log multiple items used during a visit | Real-time stock check + out-of-stock guard; deducts stock atomically and links to procedure |

---

## 6. Admin (`admin`) — Approvals, Commissions, Doctors & Branches

| Button / Control | Purpose | Expected Result |
| :--- | :--- | :--- |
| **Executive Dashboard** (`?page=dashboard`) | Monitor clinic KPIs (`Day`, `Week`, `Month`, `Year`) & 12-month chart | Updates totals and Chart.js bar graph dynamically |
| **Appointment → Confirm All Splits / Confirm Split** | Finalize dentist/clinic commission split | Applies Dentist Base Rate, Surgery/Extraction rule, or Custom Matrix % after deducting **Lab Fee** |
| **Treatments Catalog → Approve / Reject Proposal** (`?page=treatments`) | Review Dentist-proposed treatments | **Approve** activates treatment into procedure dropdown; **Reject** declines it |
| **Treatments Catalog → + Add New Treatment / Edit** | Manage standard catalog fees & default splits | Persists catalog updates |
| **Commission Reports** (`?page=commissions`) | Audit dentist payouts & clinic share | Displays Net-of-Lab commission breakdown |
| **Dentists & Rates** (`?page=dentist_rates`) | Set per-dentist per-treatment custom % overrides | Saves rate matrix; auto-applied on future procedures |
| **Register / Add Doctor** (`?page=admin_doctors`) | Onboard a new dentist account + base rate + 50% Surgery rule | Creates `users` + `dentists` + `dentist_commission_rules`; new doctor appears in assignment dropdowns |
| **Clinic Branches** (`?page=admin_branches`) | Add new branch or toggle Active/Inactive | Creates branch and makes it selectable in portal & topbar switcher |
| **Daily Expenses** (`?page=expenses`) | Log clinic operating expenses | Reflects immediately in Dashboard net metrics |
| **Patients → Purge 3-Yr Inactive Medical History** (`?page=patients`) | Compliance purge of old clinical notes while keeping accounting/contracts | Clears medical history for 3+ year inactive records only |

---

## 7. Automated Sanity Verification (CLI)

Run these three commands in your terminal anytime to verify all routes, buttons, notifications, RBAC rules, and database math:

```bash
php tests/test_system_e2e.php
php tests/test_notifications.php
php tests/test_workflow_fixes.php
```

# SDC Dental Clinic — Post-Consultation Changes & Implementation Plan

Detailed analysis of the client consultation notes, organized by module and numbered **`#1` – `#16`** so we can review and implement each item step by step.

---

## 1. Billing, Monthly Payments & Carry-Over Balance
*(Notes: Monthly Payment · Separate braces additional fees · Separate original payment from additional fee · Optional discount w/ Admin approval · Continue remaining balance across appointments)*

### 1. [x] Monthly Installment / Payment Plan Tracking
* **Client Note:** *Payment, Monthly Payment*
* **Current Behavior:** Each appointment generates a single standalone invoice (`billing_invoices`) with no concept of a recurring orthodontic/braces monthly payment plan.
* **What Must Change:** Support recurring monthly payments (especially for orthodontics/braces) rather than only a single one-time invoice per visit, tracking plan balance and monthly installment payments over time.
* **Affected Areas:** `database/schema.sql`,w `models/Invoice.php`, `controllers/BillingController.php`, `views/billing/`

### 2. [x] Separate Additional Fees in Braces Monthly Payments
* **Client Note:** *Monthly Payment in braces separate additional fees for example in tooth extraction, bracket loss*
* **Current Behavior:** All procedures recorded under an appointment are summed together into one `total_amount` on the invoice.
* **What Must Change:** Invoices need to separate **base/plan charges** (e.g., monthly braces installment) from **add-on charges** (e.g., tooth extraction, bracket loss/replacement) so the patient and clinic can clearly see what is part of the original contract vs. extra fees.
* **Affected Areas:** `models/Invoice.php`, `views/appointments/view.php`, `views/billing/view.php`, `views/billing/receipt.php`

### 3. [x] Separate Original Payment from Additional Fee
* **Client Note:** *Original Payment must be separate with additional fee*
* **Current Behavior:** Payments in `payments` only apply against the single combined invoice total.
* **What Must Change:** Track and display **Original / Plan Payment** separately from **Additional Fee Payments** across invoice details, payment history, and printable official receipts.
* **Affected Areas:** `models/Invoice.php`, `controllers/BillingController.php`, `views/billing/view.php`, `views/billing/receipt.php`

### 4. [x] Carry Over Remaining Balance Across Appointments
* **Client Note:** *The remaining balance must be continued in every appointment*
* **Current Behavior:** Each appointment has its own standalone invoice; unpaid balances from earlier visits do not appear on new appointments.
* **What Must Change:** Any **unpaid remaining balance** from a patient's previous visit must automatically **carry forward / appear on every subsequent appointment** (and billing view) until fully settled.
* **Affected Areas:** `models/Invoice.php`, `models/Appointment.php`, `views/appointments/view.php`, `views/patients/view.php`

### 5. [x] Optional Discount with Admin Approval
* **Client Note:** *Discount is optional and it needs to be with approval of admin for the discount*
* **Current Behavior:** There is no discount field or approval workflow on `billing_invoices`.
* **What Must Change:** Add an optional discount field (fixed amount or `%`) on billing/invoices. When entered by Front Desk, it stays **Pending Admin Approval** and only reduces the invoice balance once **Admin** approves it.
* **Affected Areas:** `database/schema.sql`, `models/Invoice.php`, `controllers/BillingController.php`, `views/billing/view.php`

---

## 2. Online Booking, Returning Patients & Duplicate Matching
*(Notes: Online appointment for both Registered & New patients · What if the client booked again and misspelled his info?)*

### 6. [ ] Returning Client / Misspelled Info Duplicate Matching
* **Client Note:** *What if the client booked again and he misspelled his info (he already has a record in the system), what would happen in the system*
* **Current Behavior:** Every online booking creates a brand-new **Online Guest** record (`patient_id = NULL`) — the system does **not** check for existing similar names or matching phone numbers. If the receptionist clicks *Register as Permanent Patient*, it creates a **duplicate `PAT-YYYY-XXX` record** unless caught manually.
* **What Must Change:** Automatically run a **fuzzy/duplicate match** on phone number, email, or similar name against existing `patients` when a booking arrives, show Front Desk a warning banner (*"Possible existing patient match found"*), and provide a one-click **Link to Existing `PAT-XXXX` Patient** action instead of creating a duplicate.
* **Affected Areas:** `models/Patient.php`, `models/Appointment.php`, `controllers/AppointmentController.php`, `views/appointments/view.php`

### 7. [ ] Online Appointment Option for Both Registered & New Patients
* **Client Note:** *Online appointment can be for registered patient and new patient*
* **Current Behavior:** The public booking modal only collects name/phone/concern as a guest with no option to identify as a returning patient.
* **What Must Change:** On the public booking form (`views/portal/landing.php`), add a choice: **New Patient** vs. **Registered / Returning Patient** (where returning patients can enter their `PAT-YYYY-XXX` code, email, or phone number to help match their existing record).
* **Affected Areas:** `views/portal/landing.php`, `controllers/AppointmentController.php`, `models/Appointment.php`

---

## 3. Clinical Workflow: Doctor's Notes & Assistant Tool Preparation
*(Notes: Add doctor's notes per every consultation · Dentist does NOT request tools; Assistant prepares them based on the procedure & auto-deducts from mother inventory · Assigned assistant per appointment)*

### 8. [ ] Doctor's Notes Per Consultation
* **Client Note:** *Add doctor's notes per every consultation*
* **Current Behavior:** Notes are only attached to individual performed treatment rows (`appointment_treatments.notes`), not per consultation/appointment overall.
* **What Must Change:** Add a dedicated **Doctor's / Consultation Notes** field inside every appointment (saved per visit by the attending Dentist/Admin) and display it chronologically in the patient's **Treatment History** tab.
* **Affected Areas:** `database/schema.sql`, `models/Appointment.php`, `controllers/AppointmentController.php`, `views/appointments/view.php`, `views/patients/view.php`

### 9. [ ] Assigned Assistant Per Appointment
* **Client Note:** *Per appointment there should be an assistant who is preparing all tools that are needed for the procedure*
* **Current Behavior:** Appointments store `preferred_dentist_id` and `assigned_dentist_id`, but have no assigned assistant field.
* **What Must Change:** Add an **Assigned Assistant** field on each appointment (just like Attending Dentist) so every visit tracks which assistant prepared the tools and supplies for that procedure.
* **Affected Areas:** `database/schema.sql`, `models/Appointment.php`, `controllers/AppointmentController.php`, `views/appointments/view.php`

### 10. [ ] Assistant-Prepared Tools Based on Procedure & Auto-Deduct from Mother Inventory
* **Client Note:** *For tools to use in treatment, the dentist will not request for tools; the assistant will prepare it depending on the treatment or procedure and it will automatically deduct in the mother inventory*
* **Current Behavior:** The Dentist currently has a standalone **Materials & Tools Request / Used** section (`?page=appointment_log_materials`) on `views/appointments/view.php`.
* **What Must Change:** Remove the Dentist's **Materials & Tools Request / Used** form from the appointment view. Instead, map **default materials/tools per treatment/procedure** (or let the assigned Assistant prepare them based on the selected procedure) so that when prepared/logged, they **automatically deduct from the main ("mother") `inventory_items` inventory**.
* **Affected Areas:** `views/appointments/view.php`, `models/Treatment.php`, `models/Supply.php`, `controllers/InventoryController.php`

---

## 4. Expenses & Financial Reporting
*(Notes: Rent should be included in monthly expenses · Expenses should have daily, weekly, monthly and annual)*

### 11. [ ] Rent Included in Monthly Expenses
* **Client Note:** *Rent should be included in monthly expenses*
* **Current Behavior:** Expenses are logged ad-hoc without a dedicated `Rent` category or monthly rent tracking prompt.
* **What Must Change:** Add **`Rent`** as a standard/recurring expense category so monthly clinic rent is tracked alongside supplies, utilities, and salaries.
* **Affected Areas:** `views/expenses/index.php`, `models/Report.php`, `controllers/ExpenseController.php`

### 12. [ ] Expenses Breakdown: Daily, Weekly, Monthly & Annual
* **Client Note:** *Expenses should have daily, weekly, monthly and annual*
* **Current Behavior:** The **Daily Expenses** view only shows a single flat date/table view.
* **What Must Change:** Upgrade the Expenses module to support **Daily, Weekly, Monthly, and Annual** tabs and summary totals (matching the Executive Dashboard's period tabs).
* **Affected Areas:** `models/Report.php`, `controllers/ExpenseController.php`, `views/expenses/index.php`

---

## 5. Commissions & Payout Rules
*(Notes: Treatment cost must based on commission · Commissions apply only to the treatment not the total cost · Commission must be manually added not dropdown · After full payment the commission split will be splitted, the share depends on the procedure · Share must be approval not release so default is to release)*

### 13. [ ] Treatment Cost Based on Commission & Apply Only to Treatment (Not Total Cost)
* **Client Note:** *Treatment cost, must based on commission; Commissions apply only to the treatment not the total cost*
* **Current Behavior:** Commission calculation uses `actual_price - lab_fee`, which can include bundled/additional fees if not separated.
* **What Must Change:** Ensure the commissionable base strictly excludes additional/non-treatment fees (lab fees, bracket loss replacements, add-on items, or discounts/extras) — applying **strictly to the eligible procedure/treatment cost**.
* **Affected Areas:** `models/Treatment.php`, `models/Report.php`, `views/appointments/view.php`, `views/reports/commissions.php`

### 14. [ ] Manual Commission Input (Replace Dropdown)
* **Client Note:** *Commission must be manually added not dropdown*
* **Current Behavior:** Admin commission overrides use a fixed `<select>` dropdown (`20% / 30% / 40% / 50%`).
* **What Must Change:** Replace the fixed percentage dropdown with a **manual numeric input field** (`type="number"`) so Admin can enter any custom percentage or split directly.
* **Affected Areas:** `views/appointments/view.php`, `views/treatments/index.php`, `controllers/TreatmentController.php`

### 15. [ ] Trigger Commission Split Only After Full Payment (Procedure-Based Share)
* **Client Note:** *After full payment the commission split will be splitted, the share should depend on the procedure*
* **Current Behavior:** Commission splits can be confirmed as soon as a treatment is logged, even before the patient pays.
* **What Must Change:** Lock commission splitting/payout until the related invoice/treatment reaches **full payment (`paid`)**, with the split percentage determined by the specific **procedure** (and dentist rule).
* **Affected Areas:** `models/Treatment.php`, `models/Invoice.php`, `controllers/BillingController.php`, `views/reports/commissions.php`

### 16. [ ] Default Share Status = Release (Approval Only for Review/Override)
* **Client Note:** *The share is must be approval not release so the default is to release*
* **Current Behavior:** Every performed treatment defaults to `pending` and blocks behind manual Admin confirmation.
* **What Must Change:** Once fully paid, the default workflow should be ready to **release** automatically using the procedure's rule, with Admin approval only stepping in to review/override the share or handle exceptions.
* **Affected Areas:** `models/Treatment.php`, `controllers/TreatmentController.php`, `views/appointments/view.php`, `views/reports/commissions.php`

---

## 6. Proposal / Quotation Note (Non-Code Reference)
* **Note:** *"e base moba sa proposal pdf ginawa ni kitt tas e add mo yung added work quotation"*
* **Meaning:** Internal reminder to use your existing proposal PDF as the baseline and list items **`#1` – `#16`** above as the added work quotation.

---

## Open Clarifications to Confirm Before Building Each Batch
1. **Braces / Monthly Plan (`#1`–`#3`):** Should we track an ongoing **contract balance + monthly payment installments** with separate **Add-On Fees** (extraction, bracket loss) on the same patient ledger?
2. **Discount Type (`#5`):** Should discounts support a **percentage (`%`)**, a **fixed peso amount (`₱`)**, or **both**?
3. **Tools Auto-Deduction (`#10`):** Do you want a **default Tool/Material template per Treatment** (e.g., *Simple Extraction → 2 carpules, 1 needle, 1 gauze pack*) so the assigned Assistant can click **Prepare & Deduct** in one click (and adjust quantities if needed)?
4. **Commission Release (`#15`–`#16`):** Should commission splits stay **locked/unreleased until the invoice is `paid`**, and once `paid`, automatically default to **Ready to Release** (using the procedure's rule), with Admin able to edit the manual `%`?

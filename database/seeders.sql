-- SDC Dental Care Management System
-- Real Clinic Seed Data (Derived from Client Reference PDFs)

USE `sdc_dental_db`;

-- 1. Branches
INSERT INTO `branches` (`id`, `branch_name`, `branch_code`, `address`, `contact_number`, `is_active`) VALUES
(1, 'SDC Dental Care - Downtown Branch', 'SDC-DOWNTOWN', '3/f, Unit 4, Centro Capital Bldg, Campaner St., Zamboanga City (fronting Pasonanca Jeep Terminal)', '09658355595', 1),
(2, 'SDC Dental Care - Tugbungan Branch', 'SDC-TUGBUNGAN', 'Corner Tugbungan Rd. and Morning Breeze, Zamboanga City (fronting Joan''s Pharmacy)', '09976303973', 1);

-- 2. Users (Password for all is 'password123', hashed with BCRYPT)
INSERT INTO `users` (`id`, `branch_id`, `role`, `username`, `password_hash`, `full_name`, `email`, `phone`, `status`) VALUES
(1, 1, 'admin', 'admin', '$2y$10$haQktrY94Kx7cAEoFDawIu8mz5mLHEStNndGctiuvbulevp1C7K5q', 'Admin Manager', 'admin@sdcdental.com', '+63 917 000 0001', 'active'),
(2, 1, 'dentist', 'dr.maria', '$2y$10$haQktrY94Kx7cAEoFDawIu8mz5mLHEStNndGctiuvbulevp1C7K5q', 'Dr. Maria Santos, DMD', 'maria.santos@sdcdental.com', '+63 917 000 0002', 'active'),
(3, 1, 'dentist', 'dr.james', '$2y$10$haQktrY94Kx7cAEoFDawIu8mz5mLHEStNndGctiuvbulevp1C7K5q', 'Dr. James Cruz, DMD', 'james.cruz@sdcdental.com', '+63 917 000 0003', 'active'),
(4, 1, 'front_desk', 'reception', '$2y$10$haQktrY94Kx7cAEoFDawIu8mz5mLHEStNndGctiuvbulevp1C7K5q', 'Sarah Jenkins', 'reception@sdcdental.com', '+63 917 000 0004', 'active'),
(5, 1, 'assistant', 'assistant', '$2y$10$haQktrY94Kx7cAEoFDawIu8mz5mLHEStNndGctiuvbulevp1C7K5q', 'Mark Lee', 'mark.lee@sdcdental.com', '+63 917 000 0005', 'active');

-- 3. Dentists Profile
INSERT INTO `dentists` (`id`, `user_id`, `license_no`, `specialization`, `default_commission_rate`) VALUES
(1, 2, 'PRC-0089211', 'Orthodontics & General Dentistry', 40.00),
(2, 3, 'PRC-0091442', 'Endodontics & Oral Surgery', 50.00);

-- 4. Real Clinic Treatments Catalog (From Dental Treatments and Price List.pdf)
INSERT INTO `treatments` (`treatment_code`, `treatment_name`, `category`, `standard_price`, `unit_basis`, `fixed_commission_rate`, `description`, `is_active`, `approval_status`) VALUES
-- Fixed Bridge and Crowns
('TRT-001', 'Fixed Bridge / Crown — Acrylic', 'Fixed Bridge & Crowns', 4500.00, 'per tooth', 30.00, 'Acrylic fixed bridge or crown restoration (₱4,500/TH)', 1, 'approved'),
('TRT-002', 'Fixed Bridge / Crown — Ordinary Porcelain', 'Fixed Bridge & Crowns', 6500.00, 'per tooth', 30.00, 'Ordinary porcelain fixed bridge or crown unit (₱6,500/TH)', 1, 'approved'),
('TRT-003', 'Fixed Bridge / Crown — Premium Porcelain', 'Fixed Bridge & Crowns', 10000.00, 'per tooth', 30.00, 'Premium porcelain fixed bridge or crown unit (₱10,000/TH)', 1, 'approved'),
('TRT-004', 'Fixed Bridge / Crown — EMAX', 'Fixed Bridge & Crowns', 18000.00, 'per tooth', 30.00, 'All-ceramic EMAX crown or fixed bridge unit (₱18,000/TH)', 1, 'approved'),
('TRT-005', 'Fixed Bridge / Crown — Zirconia', 'Fixed Bridge & Crowns', 20000.00, 'per tooth', 30.00, 'High-strength Zirconia crown or fixed bridge unit (₱20,000/TH)', 1, 'approved'),

-- Removable Denture
('TRT-006', 'Acrylic Denture — 1-3 Units', 'Removable Denture', 3000.00, 'per arch', 30.00, 'Removable acrylic partial denture (1-3 units)', 1, 'approved'),
('TRT-007', 'Acrylic Denture — 4-5 Units', 'Removable Denture', 5000.00, 'per arch', 30.00, 'Removable acrylic partial denture (4-5 units)', 1, 'approved'),
('TRT-008', 'Acrylic Denture — Full Upper/Lower', 'Removable Denture', 7500.00, 'per arch', 30.00, 'Full upper or lower removable acrylic denture', 1, 'approved'),
('TRT-009', 'Acrylic Denture — Full Upper and Lower', 'Removable Denture', 15000.00, 'full set', 30.00, 'Complete upper and lower removable acrylic dentures', 1, 'approved'),
('TRT-010', 'Porcelain Denture — 1-3 Units', 'Removable Denture', 4000.00, 'per arch', 30.00, 'Removable porcelain partial denture (1-3 units)', 1, 'approved'),
('TRT-011', 'Porcelain Denture — 4-5 Units', 'Removable Denture', 7000.00, 'per arch', 30.00, 'Removable porcelain partial denture (4-5 units)', 1, 'approved'),
('TRT-012', 'Porcelain Denture — Full Upper/Lower', 'Removable Denture', 12000.00, 'per arch', 30.00, 'Full upper or lower removable porcelain denture', 1, 'approved'),
('TRT-013', 'Porcelain Denture — Full Upper and Lower', 'Removable Denture', 24000.00, 'full set', 30.00, 'Complete upper and lower removable porcelain dentures', 1, 'approved'),
('TRT-014', 'Flexible Denture — Upper or Lower', 'Removable Denture', 15000.00, 'per arch', 30.00, 'Flexible thermoplastic denture (upper or lower)', 1, 'approved'),
('TRT-015', 'Flexible Denture — Upper and Lower', 'Removable Denture', 30000.00, 'full set', 30.00, 'Flexible thermoplastic denture (upper and lower)', 1, 'approved'),
('TRT-016', 'Ivocap Denture — Full', 'Removable Denture', 90000.00, 'full set', 30.00, 'Ivocap injection-molded full denture set', 1, 'approved'),
('TRT-017', 'Ivocap Denture — Upper/Lower', 'Removable Denture', 45000.00, 'per arch', 30.00, 'Ivocap injection-molded upper or lower denture', 1, 'approved'),
('TRT-018', 'Reline Denture — Acrylic & Porcelain', 'Removable Denture', 2000.00, 'per arch', 30.00, 'Denture relining for acrylic & porcelain prostheses', 1, 'approved'),
('TRT-019', 'Denture Pontic', 'Removable Denture', 500.00, 'per unit', 30.00, 'Additional pontic tooth unit for removable denture', 1, 'approved'),

-- Veneers
('TRT-020', 'Direct Composite Veneers (Per Tooth)', 'Veneers', 4500.00, 'per tooth', 30.00, 'Direct composite veneer (₱4,500/TH; full set ₱40,000)', 1, 'approved'),
('TRT-021', 'Direct Composite Veneers (Full)', 'Veneers', 40000.00, 'full set', 30.00, 'Full smile direct composite veneers package', 1, 'approved'),
('TRT-022', 'Zirconium Reinforced Veneers (Per Tooth)', 'Veneers', 6500.00, 'per tooth', 30.00, 'Zirconium-reinforced veneer (₱6,500/TH; full set ₱55,000)', 1, 'approved'),
('TRT-023', 'Zirconium Reinforced Veneers (Full)', 'Veneers', 55000.00, 'full set', 30.00, 'Full smile zirconium-reinforced veneers package', 1, 'approved'),

-- Endodontics & Soft Tissue Surgery
('TRT-024', 'Root Canal Therapy', 'Endodontics', 8000.00, 'per canal', 50.00, 'Complete root canal debridement and obturation (₱8,000/PERCANAL)', 1, 'approved'),
('TRT-025', 'Internal Bleaching', 'Endodontics', 5000.00, 'per tooth', 30.00, 'Non-vital internal tooth whitening treatment', 1, 'approved'),
('TRT-026', 'Alveoloplasty', 'Soft Tissue Surgery', 20000.00, 'per arch', 50.00, 'Surgical alveolar bone recontouring', 1, 'approved'),
('TRT-027', 'Gingivectomy', 'Soft Tissue Surgery', 1000.00, 'per tooth', 50.00, 'Surgical gingival contouring (₱1,000/TH)', 1, 'approved'),
('TRT-028', 'Operculectomy', 'Soft Tissue Surgery', 5000.00, 'per site', 50.00, 'Surgical excision of gingival operculum', 1, 'approved'),
('TRT-029', 'Frenectomy', 'Soft Tissue Surgery', 10000.00, 'per site', 50.00, 'Surgical labial or lingual frenum release', 1, 'approved'),

-- Retainer & Orthodontics / Braces
('TRT-030', 'Retainer — Wired/Hawley (Full)', 'Orthodontics & Braces', 7000.00, 'full set', 30.00, 'Upper and lower wired Hawley retainers', 1, 'approved'),
('TRT-031', 'Retainer — Wired/Hawley (Upper/Lower)', 'Orthodontics & Braces', 3500.00, 'per arch', 30.00, 'Single arch wired Hawley retainer', 1, 'approved'),
('TRT-032', 'Retainer — Transparent (Full)', 'Orthodontics & Braces', 6000.00, 'full set', 30.00, 'Upper and lower clear transparent retainers', 1, 'approved'),
('TRT-033', 'Retainer — Transparent (Upper/Lower)', 'Orthodontics & Braces', 3000.00, 'per arch', 30.00, 'Single arch clear transparent retainer', 1, 'approved'),
('TRT-034', 'Orthodontic Pontic', 'Orthodontics & Braces', 600.00, 'per unit', 30.00, 'Pontic tooth attachment for orthodontic braces/retainer', 1, 'approved'),
('TRT-035', 'Recement Bracket', 'Orthodontics & Braces', 200.00, 'per bracket', 30.00, 'Rebonding of detached orthodontic bracket', 1, 'approved'),
('TRT-036', 'Loss Bracket', 'Orthodontics & Braces', 300.00, 'per bracket', 30.00, 'Replacement for lost orthodontic bracket', 1, 'approved'),
('TRT-037', 'Buccal-Tube', 'Orthodontics & Braces', 500.00, 'per tube', 30.00, 'Orthodontic molar buccal tube placement or replacement', 1, 'approved'),
('TRT-038', 'Metal Braces — Full', 'Orthodontics & Braces', 55000.00, 'full package', 40.00, 'Full upper & lower installation (DP ₱5,000, Monthly ₱1,500)', 1, 'approved'),
('TRT-039', 'Metal Braces — Upper/Lower', 'Orthodontics & Braces', 35000.00, 'per arch', 40.00, 'Upper or lower braces installation (DP ₱5,000, Monthly ₱1,000)', 1, 'approved'),
('TRT-040', 'Braces Adjustment — Monthly (Full)', 'Orthodontics & Braces', 1500.00, 'per visit', 40.00, 'Monthly orthodontic adjustment for full braces (wire & elastics)', 1, 'approved'),
('TRT-041', 'Braces Adjustment — Monthly (Upper/Lower)', 'Orthodontics & Braces', 1000.00, 'per visit', 40.00, 'Monthly orthodontic adjustment for single arch braces', 1, 'approved'),
('TRT-042', 'Braces Removal', 'Orthodontics & Braces', 3500.00, 'package', 30.00, 'Standard bracket debonding and adhesive polishing', 1, 'approved'),
('TRT-043', 'Braces Removal — Severe', 'Orthodontics & Braces', 4500.00, 'package', 30.00, 'Severe orthodontic bracket removal and heavy cleanup', 1, 'approved'),
('TRT-044', 'Clear Aligners: Simple', 'Orthodontics & Braces', 60000.00, 'package', 40.00, 'Simple orthodontic clear aligner case', 1, 'approved'),

-- Tooth Extraction & Wisdom Tooth / Odontectomy
('TRT-045', 'Tooth Extraction — Front', 'Oral Surgery', 1000.00, 'per tooth', 40.00, 'Anterior simple tooth extraction', 1, 'approved'),
('TRT-046', 'Tooth Extraction — Molars', 'Oral Surgery', 1200.00, 'per tooth', 40.00, 'Posterior molar extraction', 1, 'approved'),
('TRT-047', 'Tooth Extraction — Complicated', 'Oral Surgery', 1500.00, 'per tooth', 50.00, 'Complicated tooth extraction', 1, 'approved'),
('TRT-048', 'Erupted 3rd Molar Extraction', 'Oral Surgery', 4000.00, 'per tooth', 50.00, 'Extraction of erupted third molar', 1, 'approved'),
('TRT-049', 'Wisdom Tooth / Odontectomy — Odontec 1', 'Oral Surgery', 6000.00, 'per tooth', 50.00, 'Surgical third molar odontectomy (Level 1)', 1, 'approved'),
('TRT-050', 'Wisdom Tooth / Odontectomy — Odontec 2', 'Oral Surgery', 8000.00, 'per tooth', 50.00, 'Surgical third molar odontectomy (Level 2)', 1, 'approved'),
('TRT-051', 'Wisdom Tooth / Odontectomy — Odontec 3', 'Oral Surgery', 10000.00, 'per tooth', 50.00, 'Surgical third molar odontectomy (Level 3)', 1, 'approved'),
('TRT-052', 'Wisdom Tooth / Odontectomy — Odontec 4', 'Oral Surgery', 12000.00, 'per tooth', 50.00, 'Surgical third molar odontectomy (Level 4)', 1, 'approved'),
('TRT-053', 'Wisdom Tooth / Odontectomy — Odontec 5', 'Oral Surgery', 15000.00, 'per tooth', 50.00, 'Surgical third molar odontectomy (Level 5)', 1, 'approved'),
('TRT-054', 'Other Listed Rate (Clinic Procedure)', 'Oral Surgery', 3500.00, 'per case', 40.00, 'Other listed clinic surgical/clinical rate (₱3,500)', 1, 'approved'),

-- Restorative, Oral Prophylaxis, Whitening & Implants
('TRT-055', 'Laminate Pasta', 'Restorative', 1500.00, 'per tooth', 30.00, 'Composite laminate tooth restoration (₱1,500/TH)', 1, 'approved'),
('TRT-056', 'Diastema Closure', 'Restorative', 2500.00, 'per tooth', 30.00, 'Cosmetic composite diastema closure (₱2,500/TH)', 1, 'approved'),
('TRT-057', 'Resto / Pasta — Surface 1', 'Restorative', 1000.00, 'per surface', 30.00, 'Composite resin tooth restoration — initial surface', 1, 'approved'),
('TRT-058', 'Resto / Pasta — Add Surface', 'Restorative', 600.00, 'per surface', 30.00, 'Composite resin tooth restoration — additional surface', 1, 'approved'),
('TRT-059', 'Oral Prophylaxis — OP Ortho', 'Oral Prophylaxis', 800.00, 'per session', 30.00, 'Oral prophylaxis cleaning for orthodontic braces patients', 1, 'approved'),
('TRT-060', 'Oral Prophylaxis — OP Simple', 'Oral Prophylaxis', 1000.00, 'per session', 30.00, 'Simple ultrasonic scaling and polishing prophylaxis', 1, 'approved'),
('TRT-061', 'Oral Prophylaxis — Moderate', 'Oral Prophylaxis', 1500.00, 'per session', 30.00, 'Moderate calculus ultrasonic scaling and polishing', 1, 'approved'),
('TRT-062', 'Oral Prophylaxis — Severe', 'Oral Prophylaxis', 2000.00, 'per session', 40.00, 'Heavy calculus scaling and periodontal cleaning', 1, 'approved'),
('TRT-063', 'Oral Prophylaxis — Severe w/ Stain', 'Oral Prophylaxis', 2500.00, 'per session', 40.00, 'Severe calculus scaling with extrinsic stain removal', 1, 'approved'),
('TRT-064', 'Whitening — 1 Cycle', 'Whitening', 5000.00, '1 cycle', 30.00, 'In-office professional tooth whitening (1 cycle)', 1, 'approved'),
('TRT-065', 'Whitening — 2 Cycle', 'Whitening', 7500.00, '2 cycles', 30.00, 'In-office professional tooth whitening (2 cycles)', 1, 'approved'),
('TRT-066', 'Whitening — 3 Cycle', 'Whitening', 10000.00, '3 cycles', 30.00, 'In-office professional tooth whitening (3 cycles)', 1, 'approved'),
('TRT-067', 'Dental Implant', 'Implants', 85000.00, 'per implant', 50.00, 'Titanium dental implant fixture placement', 1, 'approved'),
('TRT-068', 'Zirconia Implant', 'Implants', 25000.00, 'per implant', 40.00, 'Zirconia implant abutment / crown unit', 1, 'approved');

-- 5. Real Clinic Mother Inventory: Deduplicated Consumables (Seeded at 20 each) + Equipment/Instruments (PDF OLD + NEW Counts)
INSERT INTO `supplies` (`item_code`, `item_name`, `category`, `item_type`, `is_perishable`, `unit_of_measure`, `current_stock`, `old_qty`, `new_qty`, `reorder_level`, `unit_cost`, `is_active`) VALUES
-- A. Shared PPE, Cotton & General Disposables (Stock = 20)
('SUP-001', 'Bib (Patient Bib)', 'PPE & Disposables', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-002', 'Gloves Small', 'PPE & Disposables', 'Consumable', 0, 'pair', 20, NULL, NULL, 5, 0.00, 1),
('SUP-003', 'Gloves Small Nitrile', 'PPE & Disposables', 'Consumable', 0, 'pair', 20, NULL, NULL, 5, 0.00, 1),
('SUP-004', 'Gloves Medium', 'PPE & Disposables', 'Consumable', 0, 'pair', 20, NULL, NULL, 5, 0.00, 1),
('SUP-005', 'Glove Small Spandex', 'PPE & Disposables', 'Consumable', 0, 'pair', 20, NULL, NULL, 5, 0.00, 1),
('SUP-006', 'Paper Cups', 'PPE & Disposables', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-007', 'Suction Tip', 'PPE & Disposables', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-008', 'Hair Net', 'PPE & Disposables', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-009', 'Petroleum Jelly', 'PPE & Disposables', 'Consumable', 1, 'application', 20, NULL, NULL, 5, 0.00, 1),
('SUP-010', 'Cotton Ball', 'Cotton & Gauze', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-011', 'Cotton Roll', 'Cotton & Gauze', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-012', 'Cotton Buds', 'Cotton & Gauze', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-013', 'Non Woven Sponge', 'Cotton & Gauze', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-014', 'Sterile Pouch', 'Sterilization', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-015', 'Suction Catheter', 'PPE & Disposables', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),

-- B. Oral Prophylaxis Supplies (Stock = 20)
('SUP-016', 'Floss Stick', 'Oral Prophylaxis', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-017', 'Prophy Brush', 'Oral Prophylaxis', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-018', 'Prophy Cup', 'Oral Prophylaxis', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-019', 'Prophylaxis Paste', 'Oral Prophylaxis', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-020', 'Scaler Sheet', 'Oral Prophylaxis', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),

-- C. Surgery & Anesthesia Supplies (Stock = 20)
('SUP-021', 'Gengigel', 'Surgery & Anesthesia', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-022', 'LIDO Gel', 'Surgery & Anesthesia', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-023', 'Lidocaine', 'Surgery & Anesthesia', 'Consumable', 1, 'carpule', 20, NULL, NULL, 5, 0.00, 1),
('SUP-024', 'Articaine', 'Surgery & Anesthesia', 'Consumable', 1, 'carpule', 20, NULL, NULL, 5, 0.00, 1),
('SUP-025', 'Mevicaine', 'Surgery & Anesthesia', 'Consumable', 1, 'carpule', 20, NULL, NULL, 5, 0.00, 1),
('SUP-026', 'Prilocaine', 'Surgery & Anesthesia', 'Consumable', 1, 'carpule', 20, NULL, NULL, 5, 0.00, 1),
('SUP-027', 'Bupivacaine', 'Surgery & Anesthesia', 'Consumable', 1, 'carpule', 20, NULL, NULL, 5, 0.00, 1),

-- D. Orthodontics: Wires, Elastics & Bonding Supplies (Stock = 20)
('SUP-028', 'Wire 0.12 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-029', 'Wire 0.12 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-030', 'Wire 0.14 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-031', 'Wire 0.14 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-032', 'Wire 0.16 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-033', 'Wire 0.16 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-034', 'Wire 0.18 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-035', 'Wire 0.18 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-036', 'Wire 0.19 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-037', 'Wire 0.19 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-038', 'Wire 16.16 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-039', 'Wire 16.16 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-040', 'Wire 16.25 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-041', 'Wire 16.25 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-042', 'Wire 17.25 L', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-043', 'Wire 17.25 U', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-044', '1/4 (6.35mm) Fox Elastic', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-045', '1/8 (3.18mm) Chipmunk Elastic', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-046', '3/16 (4.76mm) Rabbit Elastic', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-047', '3/8 (9.35mm) Monkey Elastic', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-048', '5/16 (7.94mm) Penguin Elastic', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-049', 'Applicator', 'Restorative & Ortho', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-050', 'Buccal Tube 1st', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-051', 'Buccal Tube 2nd', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-052', 'Carbide Drill Bur', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-053', 'Close Spring', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-054', 'Etch', 'Restorative & Ortho', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-055', 'Ligature Wire .20', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-056', 'Ligature Wire .25', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-057', 'Lingual Button', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-058', 'Open Spring', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-059', 'Ortho Bond', 'Orthodontics', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-060', 'Ortho Bracket', 'Orthodontics', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-061', 'Ortho Kits', 'Orthodontics', 'Consumable', 0, 'kit', 20, NULL, NULL, 5, 0.00, 1),
('SUP-062', 'Ortho Paste', 'Orthodontics', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-063', 'Quicks Flow', 'Orthodontics', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-064', 'Quicks Packable', 'Orthodontics', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),

-- E. Restoration / Pasta Supplies (Stock = 20)
('SUP-065', '3M Bond', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-066', 'Blue Band', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-067', 'Blue Shine', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-068', 'Carries Reveal', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-069', 'Ceivitron Temporary', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-070', 'Celluloid', 'Restorative', 'Consumable', 0, 'strip', 20, NULL, NULL, 5, 0.00, 1),
('SUP-071', 'Concepsis', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-072', 'Denfil A1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-073', 'Denfill A2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-074', 'Denfill A3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-075', 'Denfill A3.5', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-076', 'Dental Liner', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-077', 'Desensitizer', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-078', 'Diamond Bur', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-079', 'Diamond Polish', 'Burs & Polishers', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-080', 'Ensure Cal', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-081', 'Flow A1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-082', 'Flow A2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-083', 'Flow A3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-084', 'Flow AO1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-085', 'Flow AO2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-086', 'Flow AO3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-087', 'Forma A1E', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-088', 'Forma A2B', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-089', 'Forma A2D', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-090', 'Forma A2E', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-091', 'Forma A3.5B', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-092', 'Forma A3B', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-093', 'Forma I', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-094', 'Forma WE', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-095', 'Green Band', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-096', 'Inverted Cone Bur', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-097', 'Matrix Bond', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-098', 'Mouth Prop Bite Blocks', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-099', 'Neofill A1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-100', 'Neofill A2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-101', 'Neofill A3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-102', 'Neofill A3.5', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-103', 'Palfique A1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-104', 'Palfique A2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-105', 'Palfique A3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-106', 'Palfique BW', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-107', 'Palfique OA1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-108', 'Palfique OA2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-109', 'Palfique OPA2', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-110', 'Palfique SW', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-111', 'Palfique WE', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-112', 'Pear Bur', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-113', 'Polishing Strip', 'Burs & Polishers', 'Consumable', 0, 'strip', 20, NULL, NULL, 5, 0.00, 1),
('SUP-114', 'Primo Bond', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-115', 'Red Band — Taper Flat End', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-116', 'Retraction Cord 0', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-117', 'Retraction Cord 00', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-118', 'Retraction Cord 000', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-119', 'Round Bur', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-120', 'Rubber Flat Polishing Disc', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-121', 'Rubber Point Polishing', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-122', 'Shield Bond', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-123', 'Silane', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-124', 'Spoon Matrix', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-125', 'Super Snap', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-126', 'Tedak', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-127', 'Teric N Cream A1', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-128', 'Teric N Cream A3', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-129', 'Teric N Cream A3.5', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-130', 'Teric N Cream B2D', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-131', 'Teric N Cream T', 'Restorative Composites', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-132', 'Ultra Etch', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-133', 'Universal Bond', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-134', 'Vactrise Fiber Strip', 'Restorative', 'Consumable', 0, 'strip', 20, NULL, NULL, 5, 0.00, 1),
('SUP-135', 'Viscostat', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-136', 'Wedge', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-137', 'Wetting Solution', 'Restorative', 'Consumable', 1, 'dose', 20, NULL, NULL, 5, 0.00, 1),
('SUP-138', 'White Stone Polisher', 'Burs & Polishers', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),
('SUP-139', 'Yellow Band', 'Restorative', 'Consumable', 0, 'piece', 20, NULL, NULL, 5, 0.00, 1),

-- F. Endodontic Files (From Equipment Inventory Raw List.pdf #35-#43 — PDF shows 0 stock)
('SUP-140', 'Endo Files 1708', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-141', 'Endo Files 2506', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-142', 'Endo Files 2004', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-143', 'K File 40', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-144', 'K File 35', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-145', 'K File 30', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-146', 'K File 10', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-147', 'K File 20', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),
('SUP-148', 'K File 50', 'Endodontics', 'Consumable', 0, 'piece', 0, 0, 0, 3, 0.00, 1),

-- G. Reusable Hand Instruments (From Equipment Inventory Raw List.pdf — Non-Deducting)
('INS-001', 'Mouth Mirror', 'Diagnostic Instruments', 'Instrument', 0, 'piece', 31, 26, 5, 5, 0.00, 1),
('INS-002', 'Explorer', 'Diagnostic Instruments', 'Instrument', 0, 'piece', 22, 15, 7, 5, 0.00, 1),
('INS-003', 'Tweezer', 'Diagnostic Instruments', 'Instrument', 0, 'piece', 15, 15, 0, 3, 0.00, 1),
('INS-004', 'Hard Wire Cutter', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-005', 'Marthiue', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 8, 8, 0, 2, 0.00, 1),
('INS-006', 'EL3S', 'Surgical Instruments', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-007', 'Crown Remover', 'Prosthodontic Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-008', 'Composite Resin Gold', 'Restorative Instruments', 'Instrument', 0, 'piece', 8, 8, 0, 2, 0.00, 1),
('INS-009', 'Gauge Locator', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 4, 3, 1, 1, 0.00, 1),
('INS-010', 'Bracket Remover Plier', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-011', 'Mixing Spatula (for cement)', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-012', 'Carver', 'Restorative Instruments', 'Instrument', 0, 'piece', 3, 1, 2, 1, 0.00, 1),
('INS-013', 'Endo Ruler', 'Endodontic Instruments', 'Instrument', 0, 'piece', 2, 1, 1, 1, 0.00, 1),
('INS-014', 'Endo Sponge Holder', 'Endodontic Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-015', 'Endo Explorer', 'Endodontic Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-016', '3D Scan Tip', 'Diagnostic Instruments', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-017', 'CT1', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-018', 'CT2', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-019', 'CT3', 'Restorative Instruments', 'Instrument', 0, 'piece', 4, 4, 0, 1, 0.00, 1),
('INS-020', 'CT4', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-021', 'CT5', 'Restorative Instruments', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-022', 'CT6', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-023', 'CT7', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-024', 'E92 (3rd Molar)', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-025', 'Mallet Hammer', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-026', 'Minnesota Retractor', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-027', 'Blade Holder Scalpel', 'Surgical Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-028', 'Hemostatic Forcep', 'Surgical Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-029', 'Bone File', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-030', 'Spoon Excavator', 'Restorative Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-031', 'Molt 9 Periosteal Elevator', 'Surgical Instruments', 'Instrument', 0, 'piece', 4, 4, 0, 1, 0.00, 1),
('INS-032', 'Aspirating Syringe', 'Surgical Instruments', 'Instrument', 0, 'piece', 0, 0, 0, 1, 0.00, 1),
('INS-033', 'Tissue Forcep W/ Teeth', 'Surgical Instruments', 'Instrument', 0, 'piece', 3, 1, 2, 1, 0.00, 1),
('INS-034', 'Vita Shade', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-035', 'Whitening Shade', 'Cosmetic Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-036', 'Forcep 16', 'Extraction Forceps', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-037', 'Forcep 17', 'Extraction Forceps', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-038', 'Forcep 18L', 'Extraction Forceps', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-039', 'Forcep 18R', 'Extraction Forceps', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-040', 'Forcep 44', 'Extraction Forceps', 'Instrument', 0, 'piece', 3, 1, 2, 1, 0.00, 1),
('INS-041', 'Forcep 69', 'Extraction Forceps', 'Instrument', 0, 'piece', 3, 1, 2, 1, 0.00, 1),
('INS-042', 'Forcep 150', 'Extraction Forceps', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-043', 'Forcep 150S', 'Extraction Forceps', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-044', 'Forcep 151', 'Extraction Forceps', 'Instrument', 0, 'piece', 5, 5, 0, 1, 0.00, 1),
('INS-045', 'Forcep 151S', 'Extraction Forceps', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-046', 'Mouth Tray S', 'Prosthodontic Instruments', 'Instrument', 0, 'piece', 4, 3, 1, 1, 0.00, 1),
('INS-047', 'Mouth Tray M', 'Prosthodontic Instruments', 'Instrument', 0, 'piece', 4, 3, 1, 1, 0.00, 1),
('INS-048', 'Mouth Tray L', 'Prosthodontic Instruments', 'Instrument', 0, 'piece', 4, 3, 1, 1, 0.00, 1),
('INS-049', 'Mixing Bowl', 'Prosthodontic Instruments', 'Instrument', 0, 'piece', 5, 5, 0, 1, 0.00, 1),
('INS-050', 'Bracket Holder', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 4, 4, 0, 1, 0.00, 1),
('INS-051', 'Laxator 3', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-052', 'Laxator 4', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-053', 'Laxator 5', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-054', 'Laxator 6', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-055', 'Laxator 7', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-056', 'Stainless Resin', 'Restorative Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-057', 'Distal End', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-058', 'Surgery Root Pick', 'Surgical Instruments', 'Instrument', 0, 'piece', 6, 6, 0, 1, 0.00, 1),
('INS-059', 'Wire Bending (Ligature)', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-060', 'Dental Scarf Clip', 'General Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-061', 'Forcep 16s', 'Extraction Forceps', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-062', 'Buccal Tube Holder', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 2, 2, 0, 1, 0.00, 1),
('INS-063', 'Surgical Scissor', 'Surgical Instruments', 'Instrument', 0, 'piece', 4, 2, 2, 1, 0.00, 1),
('INS-064', 'Bite Block', 'General Instruments', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-065', 'Stainless Basin (Trashbin)', 'Clinic Trays & Basins', 'Instrument', 0, 'piece', 4, 4, 0, 1, 0.00, 1),
('INS-066', 'Elevator Left', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-067', 'Elevator Right', 'Surgical Instruments', 'Instrument', 0, 'piece', 1, 1, 0, 1, 0.00, 1),
('INS-068', 'Glass Powder Liquid Container', 'Restorative Instruments', 'Instrument', 0, 'piece', 5, 5, 0, 1, 0.00, 1),
('INS-069', 'Safety Glasses', 'PPE & General Instruments', 'Instrument', 0, 'piece', 8, 8, 0, 2, 0.00, 1),
('INS-070', 'Intra Oral Lip Retractor', 'General Instruments', 'Instrument', 0, 'piece', 7, 2, 5, 1, 0.00, 1),
('INS-071', 'Ortho Mirror', 'Orthodontic Instruments', 'Instrument', 0, 'piece', 5, 5, 0, 1, 0.00, 1),
('INS-072', 'Photo Contrast', 'Diagnostic Instruments', 'Instrument', 0, 'piece', 3, 3, 0, 1, 0.00, 1),
('INS-073', 'Tray Metal', 'Clinic Trays & Basins', 'Instrument', 0, 'piece', 10, 10, 0, 2, 0.00, 1),
('INS-074', '3 Way Spray Tip', 'Operatory Handpieces & Tips', 'Instrument', 0, 'piece', 8, 8, 0, 2, 0.00, 1),

-- H. Fixed Equipment & Clinic Machines (From Equipment Inventory Raw List.pdf — Non-Deducting)
('EQP-001', 'Endo Motor', 'Clinic Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-002', 'Autoclave', 'Sterilization Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-003', 'Dental Articular Lab', 'Lab Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-004', 'Dental Chair', 'Operatory Equipment', 'Equipment', 0, 'unit', 3, 3, 0, 1, 0.00, 1),
('EQP-005', 'High Speed', 'Operatory Handpieces', 'Equipment', 0, 'unit', 4, 4, 0, 1, 0.00, 1),
('EQP-006', 'Low Speed', 'Operatory Handpieces', 'Equipment', 0, 'unit', 4, 4, 0, 1, 0.00, 1),
('EQP-007', 'Vacuum Molding', 'Lab Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-008', 'Electro Surgery Machine', 'Surgical Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-009', 'Indoplus Suction', 'Operatory Equipment', 'Equipment', 0, 'unit', 4, 4, 0, 1, 0.00, 1),
('EQP-010', 'Light Cure', 'Operatory Equipment', 'Equipment', 0, 'unit', 8, 7, 1, 1, 0.00, 1),
('EQP-011', 'Obturation Pen', 'Endodontic Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-012', 'Sterilizer Machine', 'Sterilization Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-013', 'Torch', 'Lab Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-014', 'Whitening Machine', 'Cosmetic Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-015', 'Xray', 'Diagnostic Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1),
('EQP-016', 'Eighteenth Scaler Machine', 'Prophylaxis Equipment', 'Equipment', 0, 'unit', 1, 1, 0, 1, 0.00, 1);

-- 5B. Procedure Supply & Equipment Templates (Mapped from the 5 Client PDF Forms)
-- Oral Prophylaxis Form -> TRT-059..TRT-063
INSERT INTO `treatment_supply_templates` (`treatment_id`, `supply_id`, `default_qty`, `selection_mode`)
SELECT t.id, s.id, 1,
  CASE WHEN s.item_code IN ('SUP-001','SUP-006','SUP-007','SUP-008','SUP-017','SUP-018','SUP-019','INS-001','INS-002') THEN 'auto_checked' ELSE 'checklist_option' END
FROM treatments t
JOIN supplies s ON s.item_code IN (
  'SUP-001','SUP-002','SUP-003','SUP-004','SUP-006','SUP-007','SUP-008','SUP-009',
  'SUP-016','SUP-017','SUP-018','SUP-019','SUP-020',
  'INS-001','INS-002','EQP-006','EQP-016'
)
WHERE t.treatment_code IN ('TRT-059','TRT-060','TRT-061','TRT-062','TRT-063');

-- Extraction / Surgery Form -> TRT-045..TRT-053 + Soft Tissue Surgeries TRT-026..TRT-029
INSERT INTO `treatment_supply_templates` (`treatment_id`, `supply_id`, `default_qty`, `selection_mode`)
SELECT t.id, s.id, 1,
  CASE WHEN s.item_code IN ('SUP-001','SUP-006','SUP-007','SUP-008','SUP-010','SUP-011','INS-001','INS-002') THEN 'auto_checked' ELSE 'checklist_option' END
FROM treatments t
JOIN supplies s ON s.item_code IN (
  'SUP-001','SUP-002','SUP-003','SUP-004','SUP-006','SUP-007','SUP-008','SUP-009',
  'SUP-010','SUP-011','SUP-012','SUP-021','SUP-022','SUP-023','SUP-024','SUP-025','SUP-026','SUP-027',
  'INS-001','INS-002','INS-024','INS-025','INS-026','INS-027','INS-028','INS-029','INS-031','INS-033',
  'INS-036','INS-037','INS-038','INS-039','INS-040','INS-041','INS-042','INS-043','INS-044','INS-045','INS-061',
  'INS-051','INS-052','INS-053','INS-054','INS-055','INS-058','INS-063','INS-066','INS-067'
)
WHERE t.treatment_code IN ('TRT-026','TRT-027','TRT-028','TRT-029','TRT-045','TRT-046','TRT-047','TRT-048','TRT-049','TRT-050','TRT-051','TRT-052','TRT-053');

-- Restoration / Pasta Form -> TRT-055..TRT-058 + Direct Composite Veneers TRT-020..TRT-021
INSERT INTO `treatment_supply_templates` (`treatment_id`, `supply_id`, `default_qty`, `selection_mode`)
SELECT t.id, s.id, 1,
  CASE WHEN s.item_code IN ('SUP-001','SUP-006','SUP-007','SUP-008','SUP-010','SUP-011','SUP-049','SUP-054','INS-001','INS-002','EQP-005','EQP-010') THEN 'auto_checked' ELSE 'checklist_option' END
FROM treatments t
JOIN supplies s ON (
  s.item_code IN (
    'SUP-001','SUP-002','SUP-003','SUP-004','SUP-005','SUP-006','SUP-007','SUP-008','SUP-009',
    'SUP-010','SUP-011','SUP-013','SUP-014','SUP-015','SUP-049','SUP-054',
    'INS-001','INS-002','INS-008','INS-030','INS-034','EQP-005','EQP-010'
  )
  OR s.item_code BETWEEN 'SUP-065' AND 'SUP-139'
)
WHERE t.treatment_code IN ('TRT-020','TRT-021','TRT-055','TRT-056','TRT-057','TRT-058');

-- Braces Installation Form -> TRT-038, TRT-039
INSERT INTO `treatment_supply_templates` (`treatment_id`, `supply_id`, `default_qty`, `selection_mode`)
SELECT t.id, s.id, 1,
  CASE WHEN s.item_code IN ('SUP-001','SUP-006','SUP-007','SUP-008','SUP-010','SUP-011','SUP-049','SUP-054','SUP-059','SUP-061','INS-001','INS-070','EQP-010') THEN 'auto_checked' ELSE 'checklist_option' END
FROM treatments t
JOIN supplies s ON (
  s.item_code IN (
    'SUP-001','SUP-002','SUP-003','SUP-004','SUP-006','SUP-007','SUP-008','SUP-009','SUP-010','SUP-011',
    'INS-001','INS-004','INS-005','INS-009','INS-050','INS-057','INS-059','INS-062','INS-070','INS-071','EQP-010'
  )
  OR s.item_code BETWEEN 'SUP-028' AND 'SUP-064'
)
WHERE t.treatment_code IN ('TRT-038','TRT-039');

-- Braces Adjustment Form -> TRT-035, TRT-036, TRT-037, TRT-040, TRT-041
INSERT INTO `treatment_supply_templates` (`treatment_id`, `supply_id`, `default_qty`, `selection_mode`)
SELECT t.id, s.id, 1,
  CASE WHEN s.item_code IN ('SUP-001','SUP-006','SUP-007','SUP-008','INS-001','INS-004','INS-005') THEN 'auto_checked' ELSE 'checklist_option' END
FROM treatments t
JOIN supplies s ON (
  s.item_code IN (
    'SUP-001','SUP-002','SUP-003','SUP-004','SUP-006','SUP-007','SUP-008','SUP-009',
    'INS-001','INS-004','INS-005','INS-009','INS-057','INS-059','INS-062','INS-071','EQP-010'
  )
  OR (s.item_code BETWEEN 'SUP-028' AND 'SUP-064')
)
WHERE t.treatment_code IN ('TRT-035','TRT-036','TRT-037','TRT-040','TRT-041');

-- 6. Sample Patients (with occupation)
INSERT INTO `patients` (`id`, `patient_code`, `first_name`, `last_name`, `gender`, `date_of_birth`, `phone`, `email`, `address`, `occupation`, `medical_history`, `allergies`) VALUES
(1, 'PAT-2026-001', 'Juan', 'Dela Cruz', 'male', '1992-05-14', '+63 917 555 1234', 'juan.delacruz@email.com', 'Blk 12 Lot 4, Sunrise Village, Zamboanga City', 'Software Engineer', 'No known systemic illness', 'Penicillin'),
(2, 'PAT-2026-002', 'Maria Clara', 'Reyes', 'female', '1988-11-20', '+63 920 888 5678', 'maria.reyes@email.com', 'Unit 504 Tower 1, Tumaga, Zamboanga City', 'High School Teacher', 'Mild hypertension (controlled)', 'None'),
(3, 'PAT-2026-003', 'Carlos', 'Tan', 'male', '1999-03-08', '+63 928 333 7788', 'carlos.tan@email.com', '78 Camins Ave, Zamboanga City', 'Bank Financial Analyst', 'Asthma (seasonal)', 'Aspirin');

-- 7. Sample Appointments
INSERT INTO `appointments` (`id`, `appointment_code`, `branch_id`, `patient_id`, `guest_name`, `guest_phone`, `preferred_dentist_id`, `assigned_dentist_id`, `assigned_assistant_id`, `reassignment_reason`, `appointment_date`, `appointment_time`, `dental_concern`, `source`, `status`, `notes`) VALUES
(1, 'APT-2026-001', 1, 1, NULL, NULL, 1, 1, 5, NULL, CURDATE(), '09:00:00', 'Toothache on lower right molar and pasta restoration', 'walk_in', 'completed', 'Patient arrived on time, completed treatment.'),
(2, 'APT-2026-002', 1, 2, NULL, NULL, 1, 2, 5, 'Preferred dentist Dr. Santos was in emergency ortho surgery; reassigned with patient verbal consent.', CURDATE(), '10:30:00', 'Annual routine oral prophylaxis cleaning', 'phone', 'completed', 'Cleaned successfully.'),
(3, 'APT-2026-003', 1, 3, NULL, NULL, 1, 1, 5, NULL, CURDATE(), '14:00:00', 'Monthly braces adjustment and wire replacement', 'online_portal', 'in_progress', 'Ongoing appointment.'),
(4, 'APT-2026-004', 1, NULL, 'Roberto Gomez', '+63 919 777 9999', 2, 2, 5, NULL, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', 'Impacted wisdom tooth pain and swelling', 'online_portal', 'pending_confirmation', 'Online booking awaiting front desk confirmation.');

-- 8. Sample Performed Treatments & Commission Records
INSERT INTO `appointment_treatments` (`id`, `appointment_id`, `treatment_id`, `dentist_id`, `actual_price`, `commission_rate`, `dentist_commission_amount`, `clinic_share_amount`, `commission_status`, `confirmed_by`, `confirmed_at`, `notes`)
SELECT 1, 1, t1.id, 1, 1000.00, 30.00, 300.00, 700.00, 'approved', 1, NOW(), 'Restored tooth #46 occlusal surface (Resto/Pasta Surface 1).'
FROM treatments t1 WHERE t1.treatment_code = 'TRT-057';

INSERT INTO `appointment_treatments` (`id`, `appointment_id`, `treatment_id`, `dentist_id`, `actual_price`, `commission_rate`, `dentist_commission_amount`, `clinic_share_amount`, `commission_status`, `confirmed_by`, `confirmed_at`, `notes`)
SELECT 2, 1, t2.id, 1, 1200.00, 40.00, 480.00, 720.00, 'approved', 1, NOW(), 'Extracted tooth #48 molar.'
FROM treatments t2 WHERE t2.treatment_code = 'TRT-046';

INSERT INTO `appointment_treatments` (`id`, `appointment_id`, `treatment_id`, `dentist_id`, `actual_price`, `commission_rate`, `dentist_commission_amount`, `clinic_share_amount`, `commission_status`, `confirmed_by`, `confirmed_at`, `notes`)
SELECT 3, 2, t3.id, 2, 1500.00, 40.00, 600.00, 900.00, 'awaiting_payment', NULL, NULL, 'Moderate oral prophylaxis all 4 quadrants.'
FROM treatments t3 WHERE t3.treatment_code = 'TRT-061';

-- 9. Billing Invoices (One fully paid, one partial for ongoing treatment)
INSERT INTO `billing_invoices` (`id`, `invoice_number`, `appointment_id`, `patient_id`, `branch_id`, `original_fee_total`, `subtotal`, `discount_amount`, `total_amount`, `paid_amount`, `balance_amount`, `payment_status`) VALUES
(1, 'INV-2026-0001', 1, 1, 1, 2200.00, 2200.00, 200.00, 2000.00, 2000.00, 0.00, 'paid'),
(2, 'INV-2026-0002', 2, 2, 1, 1500.00, 1500.00, 0.00, 1500.00, 1000.00, 500.00, 'partially_paid');

-- 10. Payments Recorded (Cash, Online, Card)
INSERT INTO `payments` (`id`, `receipt_number`, `invoice_id`, `patient_id`, `branch_id`, `amount_paid`, `payment_method`, `reference_number`, `received_by`, `notes`) VALUES
(1, 'RCT-2026-0001', 1, 1, 1, 1000.00, 'Cash', NULL, 4, 'Initial cash down payment upon arrival'),
(2, 'RCT-2026-0002', 1, 1, 1, 1000.00, 'Online', 'GCASH-TXN-9988221', 4, 'Settled remaining balance via GCash'),
(3, 'RCT-2026-0003', 2, 2, 1, 1000.00, 'Card', 'VISA-APPROVAL-55410', 4, 'Partial payment via BDO Visa Debit');

-- 11. Sample Daily Expenses
INSERT INTO `expenses` (`id`, `branch_id`, `category`, `title`, `amount`, `payment_method`, `expense_date`, `recorded_by`, `notes`) VALUES
(1, 1, 'utilities', 'Electric Bill (Clinic A/C & Compressors)', 3200.00, 'Online', CURDATE(), 4, 'Paid via clinic bank account'),
(2, 1, 'supplies', 'Purified Distilled Water for Autoclave', 180.00, 'Cash', CURDATE(), 4, 'Cash on delivery for 6 bottles'),
(3, 1, 'miscellaneous', 'Clinic Reception Amenities & Sanitizer', 350.00, 'Cash', CURDATE(), 4, 'Weekly lobby supplies');

-- 12. Sample Per-Patient Supply Usage (Consumables Issued & Equipment Checked Out)
INSERT INTO `patient_supply_usage` (`appointment_id`, `patient_id`, `supply_id`, `quantity_used`, `status`, `requested_by`, `issued_by`, `issued_at`, `recorded_by`, `notes`)
SELECT 1, 1, s.id, 2, 'issued', 4, 5, NOW(), 5, '2 carpules Lidocaine used for extraction #48'
FROM supplies s WHERE s.item_code = 'SUP-023';

INSERT INTO `patient_supply_usage` (`appointment_id`, `patient_id`, `supply_id`, `quantity_used`, `status`, `requested_by`, `issued_by`, `issued_at`, `recorded_by`, `notes`)
SELECT 1, 1, s.id, 1, 'issued', 4, 5, NOW(), 5, 'Denfill A2 composite used for tooth #46'
FROM supplies s WHERE s.item_code = 'SUP-073';

INSERT INTO `patient_supply_usage` (`appointment_id`, `patient_id`, `supply_id`, `quantity_used`, `status`, `requested_by`, `issued_by`, `issued_at`, `recorded_by`, `notes`)
SELECT 1, 1, s.id, 1, 'returned', 4, 5, NOW(), 5, 'Mouth Mirror sterilized & returned'
FROM supplies s WHERE s.item_code = 'INS-001';

INSERT INTO `patient_supply_usage` (`appointment_id`, `patient_id`, `supply_id`, `quantity_used`, `status`, `requested_by`, `issued_by`, `issued_at`, `recorded_by`, `notes`)
SELECT 2, 2, s.id, 1, 'issued', 4, 5, NOW(), 5, 'Prophylaxis paste applied'
FROM supplies s WHERE s.item_code = 'SUP-019';

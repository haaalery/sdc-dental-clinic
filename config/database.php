<?php
/**
 * SDC Dental Care Management System
 * Database Configuration & PDO Singleton Connection
 */

require_once __DIR__ . '/constants.php';

class Database {
    private static ?PDO $instance = null;
    private static bool $schemaMigrated = false;

    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3306';
    private const DB_NAME = 'sdc_dental_db';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . self::DB_HOST . ";port=" . self::DB_PORT . ";dbname=" . self::DB_NAME . ";charset=" . self::DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
                self::ensureSchemaUpdates();
            } catch (PDOException $e) {
                // If database does not exist or connection fails, log or provide structured error
                throw new PDOException("Database connection error: " . $e->getMessage(), (int)$e->getCode());
            }
        }
        return self::$instance;
    }

    /**
     * Auto-apply lightweight schema migrations for middle initial and nullable foreign keys
     */
    public static function ensureSchemaUpdates(): void {
        if (self::$schemaMigrated || self::$instance === null) {
            return;
        }

        try {
            // 1. Ensure middle_initial column exists in patients
            $col = self::$instance->query("SHOW COLUMNS FROM `patients` LIKE 'middle_initial'")->fetch();
            if (!$col) {
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `middle_initial` VARCHAR(10) NULL DEFAULT NULL AFTER `first_name`");
            }

            // 2. Ensure patient_supply_usage allows NULL for guest patient usage
            self::$instance->exec("ALTER TABLE `patient_supply_usage` MODIFY COLUMN `patient_id` INT NULL");

            // 3. Ensure billing_invoices allows NULL for guest patient invoices
            self::$instance->exec("ALTER TABLE `billing_invoices` MODIFY COLUMN `patient_id` INT NULL");

            // 4. Ensure payments allows NULL for guest patient payments
            self::$instance->exec("ALTER TABLE `payments` MODIFY COLUMN `patient_id` INT NULL");

            // 5. Ensure appointment_treatments has commission_status, confirmed_by, confirmed_at
            $statusCol = self::$instance->query("SHOW COLUMNS FROM `appointment_treatments` LIKE 'commission_status'")->fetch();
            if (!$statusCol) {
                self::$instance->exec("ALTER TABLE `appointment_treatments` ADD COLUMN `commission_status` ENUM('awaiting_payment', 'to_release', 'approved') NOT NULL DEFAULT 'awaiting_payment' AFTER `clinic_share_amount`");
                self::$instance->exec("ALTER TABLE `appointment_treatments` ADD COLUMN `confirmed_by` INT NULL AFTER `commission_status`");
                self::$instance->exec("ALTER TABLE `appointment_treatments` ADD COLUMN `confirmed_at` TIMESTAMP NULL AFTER `confirmed_by`");
                self::$instance->exec("UPDATE `appointment_treatments` SET `commission_status` = 'approved'");
            } elseif (stripos($statusCol['Type'] ?? '', 'awaiting_payment') === false) {
                self::$instance->exec("ALTER TABLE `appointment_treatments` MODIFY COLUMN `commission_status` ENUM('pending', 'confirmed', 'awaiting_payment', 'to_release', 'approved') NOT NULL DEFAULT 'awaiting_payment'");
                self::$instance->exec("UPDATE `appointment_treatments` SET `commission_status` = 'awaiting_payment' WHERE `commission_status` = 'pending'");
                self::$instance->exec("UPDATE `appointment_treatments` SET `commission_status` = 'approved' WHERE `commission_status` = 'confirmed'");
                self::$instance->exec("ALTER TABLE `appointment_treatments` MODIFY COLUMN `commission_status` ENUM('awaiting_payment', 'to_release', 'approved') NOT NULL DEFAULT 'awaiting_payment'");
            }

            // 6. Ensure notifications table exists
            self::$instance->exec("CREATE TABLE IF NOT EXISTS `notifications` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NULL,
                `role` ENUM('admin', 'dentist', 'front_desk', 'assistant', 'all') NOT NULL DEFAULT 'all',
                `branch_id` INT NULL,
                `type` VARCHAR(50) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `link_url` VARCHAR(255) NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_notif_user` (`user_id`, `role`, `is_read`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 7. Ensure treatments supports dentist proposal & admin approval workflow
            $approvalCol = self::$instance->query("SHOW COLUMNS FROM `treatments` LIKE 'approval_status'")->fetch();
            if (!$approvalCol) {
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `approval_status` ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'approved' AFTER `is_active`");
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `proposed_by` INT NULL AFTER `approval_status`");
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `approved_by` INT NULL AFTER `proposed_by`");
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `rejection_reason` VARCHAR(255) NULL AFTER `approved_by`");
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `approved_at` TIMESTAMP NULL AFTER `rejection_reason`");
            }

            // 8. Ensure users supports profile avatar
            $avatarCol = self::$instance->query("SHOW COLUMNS FROM `users` LIKE 'avatar_path'")->fetch();
            if (!$avatarCol) {
                self::$instance->exec("ALTER TABLE `users` ADD COLUMN `avatar_path` VARCHAR(255) NULL DEFAULT NULL AFTER `phone`");
            }

            // 9. Ensure appointment_treatments supports lab_fee
            $labCol = self::$instance->query("SHOW COLUMNS FROM `appointment_treatments` LIKE 'lab_fee'")->fetch();
            if (!$labCol) {
                self::$instance->exec("ALTER TABLE `appointment_treatments` ADD COLUMN `lab_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `actual_price`");
            }

            // 10. Ensure patients supports PDA Medical History, Contract tracking, and 3-year purge timestamp
            $pdaCol = self::$instance->query("SHOW COLUMNS FROM `patients` LIKE 'pda_medical_history'")->fetch();
            if (!$pdaCol) {
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `pda_medical_history` TEXT NULL AFTER `medical_history`");
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `contract_signed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `pda_medical_history`");
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `contract_signed_at` DATE NULL AFTER `contract_signed`");
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `contract_notes` VARCHAR(255) NULL AFTER `contract_signed_at`");
                self::$instance->exec("ALTER TABLE `patients` ADD COLUMN `medical_history_purged_at` TIMESTAMP NULL AFTER `contract_notes`");
            }

            // 11. Ensure patient_files supports document_type (Contract, PDA Medical History, X-Ray, Other)
            $docTypeCol = self::$instance->query("SHOW COLUMNS FROM `patient_files` LIKE 'document_type'")->fetch();
            if (!$docTypeCol) {
                self::$instance->exec("ALTER TABLE `patient_files` ADD COLUMN `document_type` ENUM('Contract', 'PDA Medical History', 'X-Ray', 'Other') NOT NULL DEFAULT 'Other' AFTER `file_type`");
            }

            // 12. Ensure supplies supports 3-tier item_type (Consumable, Instrument, Equipment), is_perishable, old_qty, new_qty
            $itemTypeCol = self::$instance->query("SHOW COLUMNS FROM `supplies` LIKE 'item_type'")->fetch();
            if (!$itemTypeCol) {
                self::$instance->exec("ALTER TABLE `supplies` ADD COLUMN `item_type` ENUM('Consumable', 'Instrument', 'Equipment') NOT NULL DEFAULT 'Consumable' AFTER `category`");
            } elseif (strpos((string)($itemTypeCol['Type'] ?? ''), "'Material'") !== false || strpos((string)($itemTypeCol['Type'] ?? ''), "'Tool'") !== false) {
                self::$instance->exec("ALTER TABLE `supplies` MODIFY COLUMN `item_type` ENUM('Material', 'Tool', 'Consumable', 'Instrument', 'Equipment') NOT NULL DEFAULT 'Consumable'");
                self::$instance->exec("UPDATE `supplies` SET `item_type` = 'Consumable' WHERE `item_type` = 'Material'");
                self::$instance->exec("UPDATE `supplies` SET `item_type` = 'Instrument' WHERE `item_type` = 'Tool'");
                self::$instance->exec("ALTER TABLE `supplies` MODIFY COLUMN `item_type` ENUM('Consumable', 'Instrument', 'Equipment') NOT NULL DEFAULT 'Consumable'");
            }
            $perishCol = self::$instance->query("SHOW COLUMNS FROM `supplies` LIKE 'is_perishable'")->fetch();
            if (!$perishCol) {
                self::$instance->exec("ALTER TABLE `supplies` ADD COLUMN `is_perishable` TINYINT(1) NOT NULL DEFAULT 1 AFTER `item_type`");
                self::$instance->exec("ALTER TABLE `supplies` ADD COLUMN `old_qty` INT NULL DEFAULT NULL AFTER `current_stock`");
                self::$instance->exec("ALTER TABLE `supplies` ADD COLUMN `new_qty` INT NULL DEFAULT NULL AFTER `old_qty`");
            }

            // Ensure treatments.unit_basis and wider treatment_name/category
            $unitBasisCol = self::$instance->query("SHOW COLUMNS FROM `treatments` LIKE 'unit_basis'")->fetch();
            if (!$unitBasisCol) {
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `unit_basis` VARCHAR(50) NULL DEFAULT NULL AFTER `standard_price`");
            }

            // 13. Ensure dentist_commission_rules table exists & seed Dr. Zack, Dr. Sison, Dr. Marwa rules
            self::$instance->exec("CREATE TABLE IF NOT EXISTS `dentist_commission_rules` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `dentist_id` INT NOT NULL,
                `category` VARCHAR(80) NOT NULL,
                `commission_rate` DECIMAL(5,2) NOT NULL,
                UNIQUE KEY `uniq_dentist_cat` (`dentist_id`, `category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $ruleCount = (int)self::$instance->query("SELECT COUNT(*) FROM `dentist_commission_rules`")->fetchColumn();
            if ($ruleCount === 0) {
                $demoHash = password_hash('password123', PASSWORD_BCRYPT);
                $clinicDoctors = [
                    ['username' => 'dr.zack',  'name' => 'Dr. Zack, DMD',  'email' => 'zack@sdcdental.com',  'spec' => 'General Dentistry & Oral Surgery', 'rate' => 30.00, 'surgery50' => true],
                    ['username' => 'dr.sison', 'name' => 'Dr. Sison, DMD', 'email' => 'sison@sdcdental.com', 'spec' => 'General Dentistry & Oral Surgery', 'rate' => 30.00, 'surgery50' => true],
                    ['username' => 'dr.marwa', 'name' => 'Dr. Marwa, DMD', 'email' => 'marwa@sdcdental.com', 'spec' => 'General Dentistry',                'rate' => 20.00, 'surgery50' => false],
                ];
                foreach ($clinicDoctors as $doc) {
                    $uStmt = self::$instance->prepare("SELECT id FROM `users` WHERE `username` = ?");
                    $uStmt->execute([$doc['username']]);
                    $uId = $uStmt->fetchColumn();
                    if (!$uId) {
                        $insU = self::$instance->prepare("INSERT INTO `users` (`branch_id`, `role`, `username`, `password_hash`, `full_name`, `email`, `status`) VALUES (1, 'dentist', ?, ?, ?, ?, 'active')");
                        $insU->execute([$doc['username'], $demoHash, $doc['name'], $doc['email']]);
                        $uId = self::$instance->lastInsertId();
                    }
                    $dStmt = self::$instance->prepare("SELECT id FROM `dentists` WHERE `user_id` = ?");
                    $dStmt->execute([$uId]);
                    $dId = $dStmt->fetchColumn();
                    if (!$dId) {
                        $insD = self::$instance->prepare("INSERT INTO `dentists` (`user_id`, `license_no`, `specialization`, `default_commission_rate`) VALUES (?, ?, ?, ?)");
                        $insD->execute([$uId, 'PRC-' . strtoupper(substr($doc['username'], 3)) . '-01', $doc['spec'], $doc['rate']]);
                        $dId = self::$instance->lastInsertId();
                    } else {
                        $updD = self::$instance->prepare("UPDATE `dentists` SET `default_commission_rate` = ? WHERE `id` = ?");
                        $updD->execute([$doc['rate'], $dId]);
                    }
                    if ($doc['surgery50']) {
                        foreach (['Oral Surgery', 'Surgery', 'Extraction'] as $catRule) {
                            $insR = self::$instance->prepare("INSERT IGNORE INTO `dentist_commission_rules` (`dentist_id`, `category`, `commission_rate`) VALUES (?, ?, 50.00)");
                            $insR->execute([$dId, $catRule]);
                        }
                    }
                }
            }

            // 14. Ensure dentist_treatment_rates table exists (per-dentist x per-treatment custom %)
            self::$instance->exec("CREATE TABLE IF NOT EXISTS `dentist_treatment_rates` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `dentist_id` INT NOT NULL,
                `treatment_id` INT NOT NULL,
                `commission_rate` DECIMAL(5,2) NOT NULL,
                UNIQUE KEY `uniq_dentist_treatment` (`dentist_id`, `treatment_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 15. Ensure patient_supply_usage supports appointment_treatment_id, request/issue lifecycle, and equipment return tracking
            $psuCol = self::$instance->query("SHOW COLUMNS FROM `patient_supply_usage` LIKE 'appointment_treatment_id'")->fetch();
            if (!$psuCol) {
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `appointment_treatment_id` INT NULL AFTER `appointment_id`");
            }
            $psuStatusCol = self::$instance->query("SHOW COLUMNS FROM `patient_supply_usage` LIKE 'status'")->fetch();
            if (!$psuStatusCol) {
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `status` ENUM('pending', 'issued', 'returned', 'cancelled') NOT NULL DEFAULT 'issued' AFTER `quantity_used`");
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `requested_by` INT NULL AFTER `status`");
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `issued_by` INT NULL AFTER `requested_by`");
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `issued_at` TIMESTAMP NULL AFTER `issued_by`");
                self::$instance->exec("ALTER TABLE `patient_supply_usage` ADD COLUMN `returned_at` TIMESTAMP NULL AFTER `issued_at`");
            }

            // 16. Ensure treatment_supply_templates has selection_mode for Auto-Fill vs Checklist Options
            self::$instance->exec("CREATE TABLE IF NOT EXISTS `treatment_supply_templates` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `treatment_id` INT NOT NULL,
                `supply_id` INT NOT NULL,
                `default_qty` INT NOT NULL DEFAULT 1,
                `selection_mode` ENUM('auto_checked', 'checklist_option') NOT NULL DEFAULT 'checklist_option',
                UNIQUE KEY `uniq_trt_sup` (`treatment_id`, `supply_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $tplModeCol = self::$instance->query("SHOW COLUMNS FROM `treatment_supply_templates` LIKE 'selection_mode'")->fetch();
            if (!$tplModeCol) {
                self::$instance->exec("ALTER TABLE `treatment_supply_templates` ADD COLUMN `selection_mode` ENUM('auto_checked', 'checklist_option') NOT NULL DEFAULT 'checklist_option' AFTER `default_qty`");
            }

            // 17. Standardize 'pack' consumables (Ortho Elastics & Endo/K-Files) to individual 'piece' units for per-client deduction
            self::$instance->exec("UPDATE `supplies` SET `unit_of_measure` = 'piece' WHERE `item_type` = 'Consumable' AND `unit_of_measure` = 'pack'");

            // 18. Ensure treatments.allows_monthly exists
            $allowsMonthlyCol = self::$instance->query("SHOW COLUMNS FROM `treatments` LIKE 'allows_monthly'")->fetch();
            if (!$allowsMonthlyCol) {
                self::$instance->exec("ALTER TABLE `treatments` ADD COLUMN `allows_monthly` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`");
            }

            // 19. Ensure patient_payment_plans.advance_credit and next_due_date exist
            $advCreditCol = self::$instance->query("SHOW COLUMNS FROM `patient_payment_plans` LIKE 'advance_credit'")->fetch();
            if (!$advCreditCol) {
                self::$instance->exec("ALTER TABLE `patient_payment_plans` ADD COLUMN `advance_credit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `remaining_balance`");
            }
            $nextDueCol = self::$instance->query("SHOW COLUMNS FROM `patient_payment_plans` LIKE 'next_due_date'")->fetch();
            if (!$nextDueCol) {
                self::$instance->exec("ALTER TABLE `patient_payment_plans` ADD COLUMN `next_due_date` DATE NULL AFTER `start_date`");
            }

            // 20. Preserve structured guest name parts & email from online bookings
            $gFnCol = self::$instance->query("SHOW COLUMNS FROM `appointments` LIKE 'guest_first_name'")->fetch();
            if (!$gFnCol) {
                self::$instance->exec("ALTER TABLE `appointments` ADD COLUMN `guest_first_name` VARCHAR(100) NULL AFTER `guest_name`");
                self::$instance->exec("ALTER TABLE `appointments` ADD COLUMN `guest_middle_initial` VARCHAR(15) NULL AFTER `guest_first_name`");
                self::$instance->exec("ALTER TABLE `appointments` ADD COLUMN `guest_last_name` VARCHAR(100) NULL AFTER `guest_middle_initial`");
                self::$instance->exec("ALTER TABLE `appointments` ADD COLUMN `guest_email` VARCHAR(150) NULL AFTER `guest_phone`");
            }
        } catch (Throwable $e) {
            // Gracefully ignore if tables do not exist yet or privileges restricted
        }

        self::$schemaMigrated = true;
    }

    /**
     * Check if connection to MySQL server can be established
     */
    public static function checkServerConnection(): bool {
        try {
            $dsn = "mysql:host=" . self::DB_HOST . ";port=" . self::DB_PORT . ";charset=" . self::DB_CHARSET;
            $pdo = new PDO($dsn, self::DB_USER, self::DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Helper to execute prepared queries with parameters
     */
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch single row
     */
    public static function fetch(string $sql, array $params = []): ?array {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Alias for fetch()
     */
    public static function fetchOne(string $sql, array $params = []): ?array {
        return self::fetch($sql, $params);
    }

    /**
     * Fetch all rows
     */
    public static function fetchAll(string $sql, array $params = []): array {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Fetch single scalar value
     */
    public static function fetchValue(string $sql, array $params = []): mixed {
        $stmt = self::query($sql, $params);
        return $stmt->fetchColumn();
    }

    /**
     * Last Insert ID
     */
    public static function lastInsertId(): string {
        return self::getConnection()->lastInsertId();
    }
}


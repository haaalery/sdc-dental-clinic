<?php
/**
 * SDC Dental Care Management System
 * Patient Model (Includes Occupation & File Attachments)
 */

require_once __DIR__ . '/../config/database.php';

class Patient {
    public static function generateCode(): string {
        $year = date('Y');
        $count = (int) Database::fetchValue("SELECT COUNT(*) FROM patients WHERE patient_code LIKE ?", ["PAT-$year-%"]);
        return sprintf("PAT-%s-%03d", $year, $count + 1);
    }

    public static function getAll(?string $search = null, array $filters = []): array {
        $sql = "SELECT p.*, 
                       (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.id) as total_visits,
                       (SELECT MAX(appointment_date) FROM appointments a WHERE a.patient_id = p.id) as last_visit
                FROM patients p
                WHERE 1=1";
        $params = [];
        if ($search) {
            $sql .= " AND (p.first_name LIKE ? OR p.middle_initial LIKE ? OR p.last_name LIKE ? OR CONCAT(p.first_name, ' ', p.last_name) LIKE ? OR p.patient_code LIKE ? OR p.phone LIKE ? OR p.occupation LIKE ?)";
            $term = "%$search%";
            array_push($params, $term, $term, $term, $term, $term, $term, $term);
        }
        if (!empty($filters['gender'])) {
            $sql .= " AND p.gender = ?";
            $params[] = $filters['gender'];
        }
        if (!empty($filters['contract_status'])) {
            if ($filters['contract_status'] === 'signed') {
                $sql .= " AND p.contract_signed = 1";
            } elseif ($filters['contract_status'] === 'missing') {
                $sql .= " AND COALESCE(p.contract_signed, 0) = 0";
            }
        }
        if (!empty($filters['last_visit'])) {
            $sql .= " AND EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.id AND a.appointment_date = ?)";
            $params[] = $filters['last_visit'];
        }
        $sql .= " ORDER BY p.id DESC";
        return Database::fetchAll($sql, $params);
    }

    public static function findById(int $id): ?array {
        return Database::fetch("SELECT * FROM patients WHERE id = ?", [$id]);
    }

    public static function create(array $data): int {
        $code = self::generateCode();
        $sql = "INSERT INTO patients (patient_code, first_name, middle_initial, last_name, gender, date_of_birth, phone, email, address, occupation, medical_history, allergies) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $code,
            $data['first_name'],
            !empty($data['middle_initial']) ? trim($data['middle_initial']) : null,
            $data['last_name'],
            $data['gender'] ?? 'other',
            !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
            $data['phone'],
            $data['email'] ?? null,
            $data['address'] ?? null,
            $data['occupation'] ?? null, // Explicit requirement
            $data['medical_history'] ?? null,
            $data['allergies'] ?? null,
        ]);
        return (int) Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $sql = "UPDATE patients SET first_name = ?, middle_initial = ?, last_name = ?, gender = ?, date_of_birth = ?, phone = ?, email = ?, address = ?, occupation = ?, medical_history = ?, allergies = ? 
                WHERE id = ?";
        Database::query($sql, [
            $data['first_name'],
            !empty($data['middle_initial']) ? trim($data['middle_initial']) : null,
            $data['last_name'],
            $data['gender'] ?? 'other',
            !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
            $data['phone'],
            $data['email'] ?? null,
            $data['address'] ?? null,
            $data['occupation'] ?? null,
            $data['medical_history'] ?? null,
            $data['allergies'] ?? null,
            $id
        ]);
        return true;
    }

    /**
     * Retrieve complete patient treatment history with attending dentist and dental concern
     */
    public static function getTreatmentHistory(int $patientId): array {
        $sql = "SELECT at.*, t.treatment_name, t.category, 
                       a.appointment_code, a.appointment_date, a.dental_concern, a.doctor_notes as consultation_notes, a.status as appointment_status,
                       u.full_name as dentist_name, d.specialization as dentist_specialization,
                       b.branch_name
                FROM appointment_treatments at
                JOIN appointments a ON at.appointment_id = a.id
                JOIN treatments t ON at.treatment_id = t.id
                JOIN dentists d ON at.dentist_id = d.id
                JOIN users u ON d.user_id = u.id
                LEFT JOIN branches b ON a.branch_id = b.id
                WHERE a.patient_id = ?
                ORDER BY a.appointment_date DESC, at.id DESC";
        return Database::fetchAll($sql, [$patientId]);
    }

    /**
     * Get patient files (X-rays, lab documents)
     */
    public static function getFiles(int $patientId): array {
        $sql = "SELECT pf.*, u.full_name as uploaded_by_name 
                FROM patient_files pf 
                JOIN users u ON pf.uploaded_by = u.id 
                WHERE pf.patient_id = ? 
                ORDER BY pf.uploaded_at DESC";
        return Database::fetchAll($sql, [$patientId]);
    }

    public static function addFile(array $data): int {
        $sql = "INSERT INTO patient_files (patient_id, file_title, file_path, file_type, document_type, file_size_bytes, uploaded_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        Database::query($sql, [
            $data['patient_id'],
            $data['file_title'],
            $data['file_path'],
            $data['file_type'],
            $data['document_type'] ?? 'Other',
            $data['file_size_bytes'],
            $data['uploaded_by']
        ]);
        return (int) Database::lastInsertId();
    }

    public static function saveClinicalAndContract(int $id, array $data): bool {
        $sql = "UPDATE patients 
                SET allergies = ?, medical_history = ?, pda_medical_history = ?, 
                    contract_signed = ?, contract_signed_at = ?, contract_notes = ?,
                    medical_history_purged_at = NULL
                WHERE id = ?";
        Database::query($sql, [
            $data['allergies'] ?: null,
            $data['medical_history'] ?: null,
            $data['pda_medical_history'] ?: null,
            !empty($data['contract_signed']) ? 1 : 0,
            !empty($data['contract_signed_at']) ? $data['contract_signed_at'] : null,
            $data['contract_notes'] ?: null,
            $id
        ]);
        return true;
    }

    /**
     * Auto-delete medical history & clinical files for patients inactive for >= $years (default 3 years).
     * Preserves patient row and financial invoices/payments for accurate accounting.
     */
    public static function purgeInactiveMedicalHistory(int $years = 3): int {
        $sql = "SELECT p.id
                FROM patients p
                WHERE p.medical_history_purged_at IS NULL
                  AND COALESCE((SELECT MAX(a.appointment_date) FROM appointments a WHERE a.patient_id = p.id), DATE(p.created_at)) < DATE_SUB(CURDATE(), INTERVAL ? YEAR)
                  AND (
                      (p.medical_history IS NOT NULL AND p.medical_history <> '')
                      OR (p.allergies IS NOT NULL AND p.allergies <> '')
                      OR (p.pda_medical_history IS NOT NULL AND p.pda_medical_history <> '')
                      OR EXISTS (SELECT 1 FROM patient_files pf WHERE pf.patient_id = p.id)
                  )";
        $stalePatients = Database::fetchAll($sql, [$years]);
        $purgedCount = 0;

        foreach ($stalePatients as $row) {
            $pid = (int)$row['id'];
            $files = self::getFiles($pid);
            foreach ($files as $f) {
                self::deleteFile((int)$f['id']);
            }
            Database::query(
                "UPDATE patients SET medical_history = NULL, allergies = NULL, pda_medical_history = NULL, medical_history_purged_at = NOW() WHERE id = ?",
                [$pid]
            );
            $purgedCount++;
        }

        return $purgedCount;
    }

    public static function deleteFile(int $fileId): bool {
        $file = Database::fetch("SELECT * FROM patient_files WHERE id = ?", [$fileId]);
        if ($file) {
            $fullPath = BASE_PATH . '/' . ltrim($file['file_path'], '/');
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            Database::query("DELETE FROM patient_files WHERE id = ?", [$fileId]);
            return true;
        }
        return false;
    }

    /**
     * Detect possible existing permanent patient matches for an online guest booking
     * (handles exact Patient ID hint, matching phone digits, and misspelled/similar names)
     */
    public static function findPossibleMatches(string $guestName, string $guestPhone = '', ?string $patientCodeHint = null): array {
        $all = Database::fetchAll("SELECT id, patient_code, first_name, middle_initial, last_name, phone, email FROM patients ORDER BY id DESC");
        if (empty($all)) {
            return [];
        }

        $cleanGuestPhone = preg_replace('/\D+/', '', $guestPhone);
        $guestPhoneTail  = strlen($cleanGuestPhone) >= 7 ? substr($cleanGuestPhone, -10) : $cleanGuestPhone;
        $normGuestName   = strtolower(trim(preg_replace('/\s+/', ' ', $guestName)));
        $guestParts      = array_values(array_filter(explode(' ', $normGuestName)));
        $guestFirst      = $guestParts[0] ?? '';
        $guestLast       = count($guestParts) > 1 ? end($guestParts) : '';
        $codeHintNorm    = strtoupper(trim((string)$patientCodeHint));

        $matches = [];
        foreach ($all as $p) {
            $score = 0;
            $reasons = [];
            $details = [];
            $mi = !empty($p['middle_initial']) ? ' ' . $p['middle_initial'] : '';
            $pFullDisplay = trim($p['first_name'] . $mi . ' ' . $p['last_name']);

            if ($codeHintNorm !== '' && strtoupper(trim($p['patient_code'])) === $codeHintNorm) {
                $score += 100;
                $reasons[] = 'Exact Patient ID';
                $details[] = "Patient ID matches ({$p['patient_code']})";
            }

            $pPhoneClean = preg_replace('/\D+/', '', (string)($p['phone'] ?? ''));
            $pPhoneTail  = strlen($pPhoneClean) >= 7 ? substr($pPhoneClean, -10) : $pPhoneClean;
            if ($guestPhoneTail !== '' && $pPhoneTail !== '' && $guestPhoneTail === $pPhoneTail) {
                $score += 90;
                $reasons[] = 'Matching Phone';
                $details[] = "Same contact number (" . ($p['phone'] ?: $guestPhone) . ")";
            }

            $pFull = strtolower(trim(preg_replace('/\s+/', ' ', $p['first_name'] . ' ' . $p['last_name'])));
            $pFirst = strtolower(trim($p['first_name']));
            $pLast  = strtolower(trim($p['last_name']));

            if ($normGuestName !== '' && $pFull !== '') {
                $fullDist = levenshtein($normGuestName, $pFull);
                $firstDist = ($guestFirst !== '' && $pFirst !== '') ? levenshtein($guestFirst, $pFirst) : 99;
                $lastDist  = ($guestLast !== '' && $pLast !== '') ? levenshtein($guestLast, $pLast) : 99;

                if ($normGuestName === $pFull) {
                    $score += 85;
                    $reasons[] = 'Exact Name';
                    $details[] = "Exact name match (\"{$pFullDisplay}\")";
                } elseif ($fullDist <= 3 || ($firstDist <= 2 && $lastDist <= 2) || (soundex($guestFirst) === soundex($pFirst) && soundex($guestLast) === soundex($pLast))) {
                    $score += 75;
                    $reasons[] = 'Similar Name (Possible Typo)';
                    $bookedLabel = trim($guestName);
                    if ($fullDist <= 3 || ($firstDist <= 2 && $lastDist <= 2)) {
                        $diffCount = min($fullDist, $firstDist + $lastDist);
                        $details[] = "Possible name typo: booked \"{$bookedLabel}\" vs. \"{$pFullDisplay}\" ({$diffCount} char diff)";
                    } else {
                        $details[] = "Similar-sounding name: booked \"{$bookedLabel}\" vs. \"{$pFullDisplay}\"";
                    }
                }
            }

            if ($score > 0) {
                $p['full_name'] = $pFullDisplay;
                $p['match_reason'] = implode(' + ', $reasons);
                $p['match_details'] = $details;
                $p['match_score'] = $score;
                $matches[] = $p;
            }
        }

        usort($matches, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
        return array_slice($matches, 0, 5);
    }
}


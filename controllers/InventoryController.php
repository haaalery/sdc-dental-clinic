<?php
/**
 * SDC Dental Care Management System
 * Inventory & Per-Patient Supply Usage Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Supply.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Notification.php';

class InventoryController {
    public function index(): void {
        Session::requireRole(['assistant', 'admin']);
        $user = Session::user();
        $branchId = ($user['role'] === 'admin')
            ? (!empty($_GET['branch_id']) ? (int)$_GET['branch_id'] : null)
            : (!empty($user['branch_id']) ? (int)$user['branch_id'] : null);
        $supplies = Supply::getAll();
        $lowStock = Supply::getLowStock();
        $pendingMaterialLogs = Supply::getAppointmentsNeedingMaterialLog($branchId);
        require_once __DIR__ . '/../views/inventory/index.php';
    }

    public function storeItem(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        try {
            $itemType = in_array($_POST['item_type'] ?? '', ['Material', 'Tool'], true) ? $_POST['item_type'] : 'Material';
            $data = [
                'item_code'       => trim($_POST['item_code'] ?? ''),
                'item_name'       => trim($_POST['item_name'] ?? ''),
                'category'        => trim($_POST['category'] ?? 'General'),
                'item_type'       => $itemType,
                'unit_of_measure' => trim($_POST['unit_of_measure'] ?? 'piece'),
                'current_stock'   => (int)($_POST['current_stock'] ?? 0),
                'reorder_level'   => (int)($_POST['reorder_level'] ?? 10),
                'unit_cost'       => (float)($_POST['unit_cost'] ?? 0.00),
                'is_active'       => 1
            ];

            if (empty($data['item_code']) || empty($data['item_name'])) {
                throw new Exception("Item code and name are required.");
            }

            Supply::create($data);
            Session::flash('success', 'Dental supply added to catalog.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=inventory');
        exit;
    }

    public function adjustStock(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $id = (int)($_POST['supply_id'] ?? 0);
        $adjustment = (int)($_POST['adjustment_qty'] ?? 0);

        if ($id && $adjustment != 0) {
            Supply::updateStock($id, $adjustment);
            Session::flash('success', "Stock updated by $adjustment units.");

            try {
                $item = Supply::findById($id);
                if ($item && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                    $bId = !empty($item['branch_id']) ? (int)$item['branch_id'] : null;
                    Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                }
            } catch (Throwable $notifEx) {}
        }

        header('Location: ' . BASE_URL . '/index.php?page=inventory');
        exit;
    }

    /**
     * Record per-patient supply usage (supports single item or multi-item batch + procedure link)
     */
    public function recordUsage(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=appointments');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $patientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
        $appointmentTreatmentId = !empty($_POST['appointment_treatment_id']) ? (int)$_POST['appointment_treatment_id'] : null;
        $notes = trim($_POST['notes'] ?? '');
        $recordedBy = Session::user()['id'];

        // Build items list from batch arrays (supply_ids[] / quantities[]) or legacy single inputs
        $items = [];
        if (!empty($_POST['supply_ids']) && is_array($_POST['supply_ids'])) {
            $qtys = $_POST['quantities'] ?? [];
            foreach ($_POST['supply_ids'] as $idx => $sId) {
                $idInt = (int)$sId;
                $qInt = (int)($qtys[$idx] ?? 0);
                if ($idInt > 0 && $qInt > 0) {
                    $items[] = ['supply_id' => $idInt, 'quantity_used' => $qInt];
                }
            }
        } elseif (!empty($_POST['supply_id'])) {
            $items[] = [
                'supply_id'     => (int)$_POST['supply_id'],
                'quantity_used' => (int)($_POST['quantity_used'] ?? 1),
            ];
        }

        if (!$appointmentId || empty($items)) {
            Session::flash('error', 'Please select at least one material/tool and enter a valid quantity.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $loggedIds = Supply::recordBatchUsage($appointmentId, $patientId, $items, $recordedBy, $appointmentTreatmentId, $notes);
            $count = count($loggedIds);
            Session::flash('success', "Logged {$count} material/tool item(s) and updated inventory stock.");

            // Check if any logged item reached low stock threshold
            try {
                foreach ($loggedIds as $sId) {
                    $item = Supply::findById($sId);
                    if ($item && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                        $bId = !empty($item['branch_id']) ? (int)$item['branch_id'] : null;
                        Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                        Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    }
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Error recording supply usage: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }

    /**
     * Assistant prepares default tools/materials for a selected procedure & auto-deducts from mother inventory
     */
    public function prepareProcedureTools(): void {
        Session::requireRole(['assistant', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=inventory');
            exit;
        }

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $treatmentId   = (int)($_POST['treatment_id'] ?? 0);
        $aptTrtId      = !empty($_POST['appointment_treatment_id']) ? (int)$_POST['appointment_treatment_id'] : null;

        if (!$appointmentId || !$treatmentId) {
            Session::flash('error', 'Please select a procedure to prepare tools for.');
            header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
            exit;
        }

        try {
            $apt = Appointment::findById($appointmentId);
            $patientId = !empty($apt['patient_id']) ? (int)$apt['patient_id'] : null;
            $loggedIds = Supply::prepareProcedureTools(
                $appointmentId,
                $patientId,
                $treatmentId,
                (int)Session::user()['id'],
                $aptTrtId
            );
            $count = count($loggedIds);
            Session::flash('success', "Prepared {$count} procedure tool/material item(s) and automatically deducted from clinic mother inventory.");

            try {
                $bId = !empty($apt['branch_id']) ? (int)$apt['branch_id'] : null;
                foreach ($loggedIds as $sId) {
                    $item = Supply::findById($sId);
                    if ($item && (int)$item['current_stock'] <= (int)$item['reorder_level']) {
                        Notification::sendToRole('assistant', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                        Notification::sendToRole('admin', 'inventory', 'Low Stock Alert', "Item '{$item['item_name']}' is low in stock ({$item['current_stock']} {$item['unit_of_measure']} remaining).", BASE_URL . '/index.php?page=inventory', $bId);
                    }
                }
            } catch (Throwable $notifEx) {}
        } catch (Throwable $e) {
            Session::flash('error', 'Unable to prepare procedure tools: ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=appointment_view&id=' . $appointmentId);
        exit;
    }
}


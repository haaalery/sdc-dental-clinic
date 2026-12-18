<?php
/**
 * SDC Dental Care Management System
 * Admin Controller (Doctor Registration & Clinic Branch Management)
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

class AdminController {
    public function doctors(): void {
        Session::requireRole(['admin']);
        $dentists = User::getAllDentists();
        $branches = User::getAllBranches();
        require_once __DIR__ . '/../views/admin/doctors.php';
    }

    public function storeDoctor(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=admin_doctors');
            exit;
        }

        try {
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($fullName) || empty($username) || empty($password)) {
                throw new Exception("Full name, username, and password are required.");
            }
            if (strlen($password) < 6) {
                throw new Exception("Password must be at least 6 characters.");
            }

            User::createDoctor([
                'full_name'               => $fullName,
                'username'                => $username,
                'password'                => $password,
                'email'                   => trim($_POST['email'] ?? ''),
                'phone'                   => trim($_POST['phone'] ?? ''),
                'branch_id'               => (int)($_POST['branch_id'] ?? 1),
                'license_no'              => trim($_POST['license_no'] ?? ''),
                'specialization'          => trim($_POST['specialization'] ?? 'General Dentistry'),
                'default_commission_rate' => (float)($_POST['default_commission_rate'] ?? 30.00),
                'surgery_50'              => isset($_POST['surgery_50']),
            ]);

            Session::flash('success', "Doctor '{$fullName}' registered successfully!");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=admin_doctors');
        exit;
    }

    public function branches(): void {
        Session::requireRole(['admin']);
        $branches = User::getAllBranchesAdmin();
        require_once __DIR__ . '/../views/admin/branches.php';
    }

    public function storeBranch(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=admin_branches');
            exit;
        }

        try {
            $branchName = trim($_POST['branch_name'] ?? '');
            $branchCode = strtoupper(trim($_POST['branch_code'] ?? ''));
            if (empty($branchName) || empty($branchCode)) {
                throw new Exception("Branch name and branch code are required.");
            }

            User::createBranch([
                'branch_name'    => $branchName,
                'branch_code'    => $branchCode,
                'address'        => trim($_POST['address'] ?? ''),
                'contact_number' => trim($_POST['contact_number'] ?? ''),
                'is_active'      => isset($_POST['is_active']) ? 1 : 0,
            ]);

            Session::flash('success', "Branch '{$branchName}' added successfully!");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=admin_branches');
        exit;
    }

    public function toggleBranch(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $branchId = (int)($_POST['branch_id'] ?? 0);
            if ($branchId) {
                User::toggleBranchStatus($branchId);
                Session::flash('success', 'Branch status updated.');
            }
        }
        header('Location: ' . BASE_URL . '/index.php?page=admin_branches');
        exit;
    }

    public function staff(): void {
        Session::requireRole(['admin']);
        $staffMembers = User::getStaffAccounts();
        $branches = User::getAllBranches();
        require_once __DIR__ . '/../views/admin/staff.php';
    }

    public function storeStaff(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=admin_staff');
            exit;
        }

        try {
            $role     = trim($_POST['role'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!in_array($role, ['front_desk', 'assistant'], true)) {
                throw new Exception("Please select a valid role (Receptionist or Dental Assistant).");
            }
            if (empty($fullName) || empty($username) || empty($password)) {
                throw new Exception("Full name, username, and password are required.");
            }
            if (strlen($password) < 6) {
                throw new Exception("Password must be at least 6 characters.");
            }

            User::createStaff([
                'role'      => $role,
                'full_name' => $fullName,
                'username'  => $username,
                'password'  => $password,
                'email'     => trim($_POST['email'] ?? ''),
                'phone'     => trim($_POST['phone'] ?? ''),
                'branch_id' => (int)($_POST['branch_id'] ?? 1),
            ]);

            $roleLabel = ($role === 'front_desk') ? 'Receptionist' : 'Dental Assistant';
            Session::flash('success', "{$roleLabel} '{$fullName}' registered successfully!");
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=admin_staff');
        exit;
    }

    public function toggleStaffStatus(): void {
        Session::requireRole(['admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = (int)($_POST['user_id'] ?? 0);
            if ($userId) {
                User::toggleStaffStatus($userId);
                Session::flash('success', 'Staff account status updated.');
            }
        }
        header('Location: ' . BASE_URL . '/index.php?page=admin_staff');
        exit;
    }
}

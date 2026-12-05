<?php
/**
 * SDC Dental Care Management System
 * Authentication Controller
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public function showLogin(): void {
        if (Session::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/index.php?page=dashboard');
            exit;
        }
        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=login');
            exit;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            Session::flash('error', 'Please enter both username and password.');
            header('Location: ' . BASE_URL . '/index.php?page=login');
            exit;
        }

        $user = User::authenticate($username, $password);

        if ($user) {
            Session::set('user_id', $user['id']);
            Session::set('user', $user);
            Session::flash('success', "Welcome back, " . htmlspecialchars($user['full_name']) . "!");

            // Role-based routing
            if ($user['role'] === 'admin') {
                try {
                    require_once __DIR__ . '/../models/Patient.php';
                    require_once __DIR__ . '/../models/Notification.php';
                    $purged = Patient::purgeInactiveMedicalHistory(3);
                    if ($purged > 0) {
                        Notification::sendToRole(
                            'admin',
                            'retention',
                            '3-Year Inactive Medical History Purged',
                            "{$purged} patient medical history record(s) inactive for 3+ years were automatically purged.",
                            BASE_URL . '/index.php?page=patients'
                        );
                    }
                } catch (Throwable $purgeEx) {}
                header('Location: ' . BASE_URL . '/index.php?page=dashboard');
            } elseif ($user['role'] === 'dentist') {
                header('Location: ' . BASE_URL . '/index.php?page=dentist_dashboard');
            } elseif ($user['role'] === 'assistant') {
                header('Location: ' . BASE_URL . '/index.php?page=inventory');
            } else {
                header('Location: ' . BASE_URL . '/index.php?page=appointments');
            }
            exit;
        } else {
            Session::flash('error', 'Invalid username or password.');
            header('Location: ' . BASE_URL . '/index.php?page=login');
            exit;
        }
    }

    public function logout(): void {
        session_unset();
        session_destroy();
        session_start();
        Session::flash('info', 'You have been successfully logged out.');
        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }

    public function profile(): void {
        Session::requireLogin();
        $sessionUser = Session::user();
        $user = User::findById((int)$sessionUser['id']) ?? $sessionUser;
        Session::set('user', $user);
        require_once __DIR__ . '/../views/auth/profile.php';
    }

    public function uploadAvatar(): void {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=profile');
            exit;
        }

        $sessionUser = Session::user();
        $userId = (int)$sessionUser['id'];
        $existing = User::findById($userId);

        try {
            if (($_POST['action'] ?? '') === 'remove') {
                if (!empty($existing['avatar_path'])) {
                    $oldFull = __DIR__ . '/../' . $existing['avatar_path'];
                    if (is_file($oldFull)) {
                        @unlink($oldFull);
                    }
                }
                User::updateAvatar($userId, null);
                Session::set('user', User::findById($userId));
                Session::flash('success', 'Profile avatar removed.');
                header('Location: ' . BASE_URL . '/index.php?page=profile');
                exit;
            }

            if (empty($_FILES['avatar']['name']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Please choose an image file (JPG, PNG, or WEBP) to upload.');
            }

            $file = $_FILES['avatar'];
            if ($file['size'] > 2 * 1024 * 1024) {
                throw new Exception('Avatar image must be 2 MB or smaller.');
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowedExts, true)) {
                throw new Exception('Only JPG, PNG, and WEBP images are allowed.');
            }

            $imageInfo = @getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                throw new Exception('Uploaded file is not a valid image.');
            }

            $uploadDir = __DIR__ . '/../uploads/avatars';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = 'avatar_' . $userId . '_' . uniqid() . '.' . $ext;
            $targetPath = $uploadDir . '/' . $fileName;
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new Exception('Failed to save uploaded avatar.');
            }

            if (!empty($existing['avatar_path'])) {
                $oldFull = __DIR__ . '/../' . $existing['avatar_path'];
                if (is_file($oldFull)) {
                    @unlink($oldFull);
                }
            }

            $relativePath = 'uploads/avatars/' . $fileName;
            User::updateAvatar($userId, $relativePath);
            Session::set('user', User::findById($userId));
            Session::flash('success', 'Profile avatar updated!');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=profile');
        exit;
    }

    public function updateProfile(): void {
        Session::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php?page=profile');
            exit;
        }

        $sessionUser = Session::user();
        $userId = (int)$sessionUser['id'];
        try {
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            if (empty($fullName)) {
                throw new Exception('Full name cannot be empty.');
            }

            User::updateProfile($userId, [
                'full_name' => $fullName,
                'email'     => $email,
                'phone'     => $phone,
            ]);
            Session::set('user', User::findById($userId));
            Session::flash('success', 'Profile details updated.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/index.php?page=profile');
        exit;
    }
}


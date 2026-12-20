<?php
/**
 * User Profile & Role Action Handler (POST)
 * Actions: update_profile, change_password, become_seller
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profile.php');
}

verify_csrf();
$user = require_login();
$uid = (int)$user['user_id'];
$action = trim((string)($_POST['action'] ?? ''));

try {
    if ($action === 'update_profile') {
        $fullName  = trim((string)($_POST['full_name'] ?? ''));
        $phone     = trim((string)($_POST['phone'] ?? ''));
        $address   = trim((string)($_POST['address'] ?? ''));
        $city      = trim((string)($_POST['city'] ?? ''));
        $storeName = trim((string)($_POST['store_name'] ?? ''));

        if ($fullName === '') {
            flash('error', 'Full name cannot be empty.');
            redirect('profile.php');
        }

        if (strtolower((string)$user['role']) === 'seller') {
            if ($storeName === '') {
                $storeName = $fullName . "'s Store";
            }
            db_exec(
                'UPDATE [users] SET [full_name] = ?, [store_name] = ?, [phone] = ?, [address] = ?, [city] = ? WHERE [user_id] = ?',
                [$fullName, $storeName, $phone, $address, $city, $uid]
            );
        } else {
            db_exec(
                'UPDATE [users] SET [full_name] = ?, [phone] = ?, [address] = ?, [city] = ? WHERE [user_id] = ?',
                [$fullName, $phone, $address, $city, $uid]
            );
        }

        flash('success', 'Your profile details have been saved.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $currentPw = (string)($_POST['current_password'] ?? '');
        $newPw     = (string)($_POST['new_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_password'] ?? '');

        if ($currentPw === '' || strlen($newPw) < 6) {
            flash('error', 'New password must be at least 6 characters long.');
            redirect('profile.php');
        }
        if ($newPw !== $confirmPw) {
            flash('error', 'New password and confirmation do not match.');
            redirect('profile.php');
        }

        $hash = (string)db_scalar('SELECT [password_hash] FROM [users] WHERE [user_id] = ?', [$uid], '');
        if (!password_verify($currentPw, $hash)) {
            flash('error', 'Your current password is incorrect.');
            redirect('profile.php');
        }

        db_exec(
            'UPDATE [users] SET [password_hash] = ? WHERE [user_id] = ?',
            [password_hash($newPw, PASSWORD_DEFAULT), $uid]
        );
        flash('success', 'Your password has been updated.');
        redirect('profile.php');
    }

    if ($action === 'become_seller') {
        $storeName = trim((string)($_POST['store_name'] ?? ''));
        if ($storeName === '') {
            $storeName = $user['full_name'] . "'s Store";
        }
        db_exec(
            'UPDATE [users] SET [role] = ?, [store_name] = ? WHERE [user_id] = ?',
            ['seller', $storeName, $uid]
        );
        flash('success', 'Congratulations! Your seller store "' . $storeName . '" is now active.');
        redirect('seller_panel.php');
    }

    flash('error', 'Invalid action.');
    redirect('profile.php');
} catch (Throwable $e) {
    flash('error', 'Error: ' . $e->getMessage());
    redirect('profile.php');
}

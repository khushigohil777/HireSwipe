<?php
require_once __DIR__ . '/functions.php';

function route_after_login(array $user): never {
    if (empty($user['role']) || (int)$user['onboarding_completed'] !== 1) {
        redirect('onboarding/choose_role.php');
    }
    redirect($user['role'] === 'employer' ? 'employer/home.php' : 'seeker/home.php');
}

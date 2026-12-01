<?php
/**
 * Local test-account seeder for the University Clinic Management System.
 * Run from the project root with:
 *   php database/seed_test_accounts.php
 *
 * This script is CLI-only and is intended for local/demo databases.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This setup script must be run from the command line.\n");
}

require_once __DIR__ . '/../config/db.php';

/** Create or refresh a dedicated test account and return its user_id. */
function ensureTestUser(PDO $pdo, string $name, string $email, string $password, string $role): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $find = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $find->execute([':email' => $email]);
    $existing = $find->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $userId = (int) $existing['user_id'];
        $update = $pdo->prepare(
            'UPDATE users
             SET full_name = :full_name,
                 password_hash = :password_hash,
                 role = :role,
                 status = \'active\'
             WHERE user_id = :user_id'
        );
        $update->execute([
            ':full_name' => $name,
            ':password_hash' => $hash,
            ':role' => $role,
            ':user_id' => $userId,
        ]);
        return $userId;
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, status)
         VALUES (:full_name, :email, :password_hash, :role, \'active\')'
    );
    $insert->execute([
        ':full_name' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':role' => $role,
    ]);

    return (int) $pdo->lastInsertId();
}

$accounts = [
    'admin' => [
        'name' => 'Test Administrator',
        'email' => 'test.admin@deu.ac.kr',
        'password' => 'TestAdmin#2026!',
        'role' => 'admin',
    ],
    'student' => [
        'name' => 'Test Student',
        'email' => 'test.student@deu.ac.kr',
        'password' => 'TestStudent#2026!',
        'role' => 'student',
    ],
    'doctor' => [
        'name' => 'Test Doctor',
        'email' => 'test.doctor@deu.ac.kr',
        'password' => 'TestDoctor#2026!',
        'role' => 'doctor',
    ],
];

try {
    $pdo->beginTransaction();

    $adminId = ensureTestUser($pdo, $accounts['admin']['name'], $accounts['admin']['email'], $accounts['admin']['password'], 'admin');
    $studentId = ensureTestUser($pdo, $accounts['student']['name'], $accounts['student']['email'], $accounts['student']['password'], 'student');
    $doctorUserId = ensureTestUser($pdo, $accounts['doctor']['name'], $accounts['doctor']['email'], $accounts['doctor']['password'], 'doctor');

    // The imported project SQL seeds department_id = 1 as General Medicine.
    $findDoctor = $pdo->prepare('SELECT doctor_id FROM doctors WHERE user_id = :user_id LIMIT 1');
    $findDoctor->execute([':user_id' => $doctorUserId]);
    $existingDoctor = $findDoctor->fetch(PDO::FETCH_ASSOC);

    if ($existingDoctor) {
        $doctorId = (int) $existingDoctor['doctor_id'];
        $updateDoctor = $pdo->prepare(
            "UPDATE doctors
             SET department_id = 1, specialty = 'General Medicine', status = 'active'
             WHERE doctor_id = :doctor_id"
        );
        $updateDoctor->execute([':doctor_id' => $doctorId]);
    } else {
        $insertDoctor = $pdo->prepare(
            "INSERT INTO doctors (user_id, department_id, specialty, status)
             VALUES (:user_id, 1, 'General Medicine', 'active')"
        );
        $insertDoctor->execute([':user_id' => $doctorUserId]);
        $doctorId = (int) $pdo->lastInsertId();
    }

    // Add a future appointment window so the student can test booking.
    $scheduleDate = (new DateTimeImmutable('+7 days'))->format('Y-m-d');
    $findSchedule = $pdo->prepare(
        'SELECT schedule_id
         FROM doctor_schedules
         WHERE doctor_id = :doctor_id
           AND available_date = :available_date
           AND start_time = \'09:00:00\'
           AND end_time = \'17:00:00\'
         LIMIT 1'
    );
    $findSchedule->execute([
        ':doctor_id' => $doctorId,
        ':available_date' => $scheduleDate,
    ]);

    if (!$findSchedule->fetch(PDO::FETCH_ASSOC)) {
        $insertSchedule = $pdo->prepare(
            "INSERT INTO doctor_schedules (doctor_id, available_date, start_time, end_time, status)
             VALUES (:doctor_id, :available_date, '09:00:00', '17:00:00', 'available')"
        );
        $insertSchedule->execute([
            ':doctor_id' => $doctorId,
            ':available_date' => $scheduleDate,
        ]);
    }

    $pdo->commit();

    echo "Test accounts are ready.\n\n";
    echo "ADMIN\nEmail: {$accounts['admin']['email']}\nPassword: {$accounts['admin']['password']}\n\n";
    echo "STUDENT\nEmail: {$accounts['student']['email']}\nPassword: {$accounts['student']['password']}\n\n";
    echo "DOCTOR\nEmail: {$accounts['doctor']['email']}\nPassword: {$accounts['doctor']['password']}\n\n";
    echo "Doctor availability: {$scheduleDate}, 09:00–17:00\n";
    echo "Student user ID: {$studentId}; Admin user ID: {$adminId}; Doctor ID: {$doctorId}\n";
    echo "You can now log in at your local project URL.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Could not create test accounts: " . $e->getMessage() . "\n");
    exit(1);
}

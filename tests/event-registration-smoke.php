<?php
declare(strict_types=1);

putenv('ICSS_ENV_FILE=' . __DIR__ . '/fixtures/smtp.env');
session_save_path(sys_get_temp_dir());
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_POST = [
    'form_type' => 'event_registration',
    'full_name' => 'Test Participant',
    'email' => 'participant@example.net',
    'phone' => '08000000000',
    'organisation' => 'Example Institute',
    'job_title' => 'Researcher',
    'participant_category' => 'Local Participant',
    'attendance_mode' => 'In person',
    'message' => '',
    'website' => '',
];

require __DIR__ . '/../send-mail.php';

<?php
declare(strict_types=1);

/*
 * Set ICSS_CONTACT_EMAIL in the hosting control panel (recommended), or replace
 * the empty fallback below with the institute mailbox that should receive forms.
 */
return [
    'recipient' => getenv('ICSS_CONTACT_EMAIL') ?: '',
    'from_email' => getenv('ICSS_FROM_EMAIL') ?: 'website@' . ($_SERVER['SERVER_NAME'] ?? 'localhost'),
    'from_name' => 'ICSS Website',
];

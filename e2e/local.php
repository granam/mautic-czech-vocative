<?php
// Configuration of the throwaway Mautic the end-to-end test installs; never used outside it.
$parameters = [
    'db_driver'             => 'pdo_mysql',
    'db_host'               => 'db',
    'db_port'               => 3306,
    'db_name'               => 'mautic',
    'db_user'               => 'root',
    'db_password'           => 'mautic',
    'db_table_prefix'       => null,
    'install_source'        => 'Docker',
    'secret_key'            => 'e2e-only-not-a-secret',
    'site_url'              => 'http://mautic',
    'mailer_from_name'      => 'Vocative E2E',
    'mailer_from_email'     => 'e2e@example.com',
    // run.sh creates the file before the test of a batch
    'mailer_transport'      => file_exists('/tmp/e2e-batch') ? 'mautic.transport.batch' : 'smtp',
    'mailer_host'           => 'mailpit',
    'mailer_port'           => 1025,
    'mailer_spool_type'     => 'memory',
    'api_enabled'           => true,
    'api_enable_basic_auth' => true,
];

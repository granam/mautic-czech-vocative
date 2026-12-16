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
    // the second part of the test sends through the batch transport of BatchMailBundle
    'mailer_dsn'            => is_file('/tmp/e2e-batch') ? 'batch://mailpit:1025' : 'smtp://mailpit:1025',
    'api_enabled'           => true,
    'api_enable_basic_auth' => true,
];

<?php

return [
    'debug_enabled_title' => 'Debug mode is enabled',
    'debug_enabled_description' => 'Debug mode should be disabled on production sites because it can expose sensitive information.',

    'php_version_title' => 'PHP version is outdated',
    'php_version_description' => 'ValPress requires PHP :required or newer. You are running PHP :current.',

    'database_connection_title' => 'Database connection failed',
    'database_connection_description' => 'ValPress could not connect to the database. Check your database credentials in the environment configuration.',

    'storage_not_writable_title' => 'Storage directory is not writable',
    'storage_not_writable_description' => 'ValPress cannot write to the storage directory. Check file permissions for :path.',

    'cache_not_writable_title' => 'Cache directory is not writable',
    'cache_not_writable_description' => 'ValPress cannot write to the bootstrap cache directory. Check file permissions for :path.',

    'https_not_enabled_title' => 'HTTPS is not enforced',
    'https_not_enabled_description' => 'Your site is not forcing HTTPS connections. Enable "Force HTTPS" in Security settings to improve security.',

    'pending_updates_title' => 'Updates are available',
    'pending_updates_description' => 'There are :count update(s) available for ValPress core, plugins, or themes.',

    'default_admin_email_title' => 'Default administrator email is in use',
    'default_admin_email_description' => 'The site is using the default administrator email address. Update it under Settings → General.',

    'registration_without_confirmation_title' => 'Registration is open without email confirmation',
    'registration_without_confirmation_description' => 'Anyone can register without verifying their email address. Consider enabling email confirmation under Settings → Membership.',

    'site_health' => 'Site Health',
    'site_health_status' => 'Site Health Status',
    'good' => 'Good',
    'should_be_improved' => 'Should be improved',
    'needs_improvement' => 'Needs improvement',
    'no_issues_detected' => 'Your site has no known issues at this time.',
    'issues_found' => 'Your site has :count issue(s) that should be reviewed.',
    'critical_issues_found' => 'Your site has :count critical issue(s) that should be resolved as soon as possible.',
    'view_site_health' => 'View Site Health',
    'run_health_check' => 'Run health check',
    'health_check_completed' => 'Site health check completed.',
    'issue_marked_fixed' => 'Issue marked as fixed.',
    'mark_as_fixed' => 'Mark as fixed',
    'severity_critical' => 'Critical',
    'severity_recommended' => 'Recommended',
    'last_checked' => 'Last checked: :time',
    'no_issues' => 'No issues have been detected.',
    'confirm_mark_fixed' => 'Mark this issue as fixed? It will be removed from the report. If the problem still exists, it may appear again on the next health check.',
];

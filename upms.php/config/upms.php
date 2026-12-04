<?php

declare(strict_types=1);

return [
    // Default synthetic profile; verified private production configuration is separate.
    'enabled' => env('UPMS_ENABLED', false),
    'labor_classification_enabled' => env('UPMS_LABOR_CLASSIFICATION_ENABLED', false),
    'labor_extension_guard_evidence' => env('UPMS_LABOR_EXTENSION_GUARD_EVIDENCE', ''),
    'employee_hafta_enabled' => env('UPMS_EMPLOYEE_HAFTA_ENABLED', false),
    'employee_hafta_guard_evidence' => env('UPMS_EMPLOYEE_HAFTA_GUARD_EVIDENCE', ''),
    'financial_refunds_enabled' => env('UPMS_FINANCIAL_REFUNDS_ENABLED', false),
    'refund_release_approval' => env('UPMS_REFUND_RELEASE_APPROVAL', ''),
    'expense_masters_enabled' => env('UPMS_EXPENSE_MASTERS_ENABLED', false),
    'expense_guard_evidence' => env('UPMS_EXPENSE_GUARD_EVIDENCE', ''),
    'expense_release_approval' => env('UPMS_EXPENSE_RELEASE_APPROVAL', ''),
    'cheque_management_enabled' => env('UPMS_CHEQUE_MANAGEMENT_ENABLED', false),
    'cheque_extras_enabled' => env('UPMS_CHEQUE_EXTRAS_ENABLED', false),
    'cheque_attachment_pdfinfo' => env('UPMS_CHEQUE_ATTACHMENT_PDFINFO', ''),
    'cheque_guard_evidence' => env('UPMS_CHEQUE_GUARD_EVIDENCE', ''),
    'money_account_creation_writes_enabled' => env('UPMS_MONEY_ACCOUNT_CREATION_WRITES_ENABLED', true),
    'money_account_creation_enabled' => env('UPMS_MONEY_ACCOUNT_CREATION_ENABLED', false),
    'money_account_creation_driver' => env('UPMS_MONEY_ACCOUNT_CREATION_DRIVER', 'routine'),
    'money_account_creation_evidence' => env('UPMS_MONEY_ACCOUNT_CREATION_EVIDENCE', ''),
    'money_account_creation_evidence_sha256' => env('UPMS_MONEY_ACCOUNT_CREATION_EVIDENCE_SHA256', ''),
    'money_accounts_enabled' => env('UPMS_MONEY_ACCOUNTS_ENABLED', false),
    'money_guard_evidence' => env('UPMS_MONEY_GUARD_EVIDENCE'),
    'money_release_approval' => env('UPMS_MONEY_RELEASE_APPROVAL'),
    'production_profile' => env('UPMS_PRODUCTION_PROFILE'),
    'enforce_host_boundary' => env('UPMS_ENFORCE_HOST_BOUNDARY', false),
    'host' => env('UPMS_DB_HOST'),
    'port' => env('UPMS_DB_PORT'),
    'database' => env('UPMS_DB_DATABASE'),
    'username' => env('UPMS_DB_USERNAME'),
    'password' => env('UPMS_DB_PASSWORD'),
    'origin' => env('UPMS_ORIGIN'),
    // Explicit schema-bound admin/haris ID map; absent retains the legacy single-operator policy.
    'designated_operators' => env('UPMS_DESIGNATED_OPERATORS'),
    'cookie' => '__Host-upms-php',
    'idle_ms' => 1800000,
    'absolute_ms' => 28800000,
    'dummy_hash' => '$argon2id$v=19$m=19456,p=1,t=2$wGV+C5duz5NqF4bPOntXjQ$RmxgNx8dmbUtvgrGuCIQroKIxwwSmx78Eh6tiZ5VuZA',
];

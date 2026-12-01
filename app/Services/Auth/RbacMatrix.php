<?php

declare(strict_types=1);

namespace App\Services\Auth;

class RbacMatrix
{
    /**
     * PRD §7.4 — 5 Internal Roles × 24 Modules Matrix.
     * Access levels: 'rw' (read+write), 'r' (read-only). Missing key = denied.
     *
     * @var array<string, array<string, 'r'|'rw'>>
     */
    private const ADMIN_MATRIX = [
        'super_admin' => [
            'dashboard' => 'rw',
            'tenant_list' => 'rw',
            'tenant_suspend' => 'rw',
            'tenant_extend_trial' => 'rw',
            'tenant_change_plan' => 'rw',
            'feature_flag' => 'rw',
            'subscription_billing' => 'rw',
            'addon_management' => 'rw',
            'support_access' => 'rw',
            'device_session' => 'rw',
            'quota_management' => 'rw',
            'support_tools' => 'rw',
            'support_tickets' => 'rw',
            'partner_management' => 'rw',
            'audit_log' => 'r',
            'export_monitoring' => 'rw',
            'deletion_request' => 'rw',
            'staff_role' => 'rw',
            'mfa_reset' => 'rw',
            'release_management' => 'rw',
            'cutover_execution' => 'rw',
            'rollback' => 'rw',
            'monitoring_dashboard' => 'rw',
            'tenant_overview' => 'rw',
        ],
        'support' => [
            'dashboard' => 'r',
            'tenant_list' => 'r',
            'support_access' => 'rw',
            'device_session' => 'r',
            'quota_management' => 'r',
            'support_tools' => 'rw',
            'support_tickets' => 'rw',
            'audit_log' => 'r',
            'export_monitoring' => 'r',
            'deletion_request' => 'rw',
            'monitoring_dashboard' => 'r',
            'tenant_overview' => 'r',
        ],
        'finance' => [
            'dashboard' => 'r',
            'tenant_list' => 'r',
            'tenant_extend_trial' => 'rw',
            'tenant_change_plan' => 'rw',
            'subscription_billing' => 'rw',
            'addon_management' => 'rw',
            'quota_management' => 'rw',
            'support_tickets' => 'r',
            'audit_log' => 'r',
            'tenant_overview' => 'r',
        ],
        'ops' => [
            'dashboard' => 'r',
            'tenant_list' => 'r',
            'tenant_suspend' => 'rw',
            'feature_flag' => 'r',
            'subscription_billing' => 'r',
            'addon_management' => 'rw',
            'support_access' => 'r',
            'device_session' => 'rw',
            'quota_management' => 'rw',
            'support_tickets' => 'r',
            'audit_log' => 'r',
            'export_monitoring' => 'rw',
            'deletion_request' => 'rw',
            'release_management' => 'rw',
            'cutover_execution' => 'rw',
            'rollback' => 'rw',
            'monitoring_dashboard' => 'rw',
            'tenant_overview' => 'r',
        ],
        'partnership' => [
            'dashboard' => 'r',
            'tenant_list' => 'r',
            'support_tickets' => 'r',
            'partner_management' => 'rw',
            'tenant_overview' => 'r',
        ],
    ];

    /**
     * PRD §7.5 — 3 Merchant Roles Matrix.
     *
     * @var array<string, array<string, 'r'|'rw'>>
     */
    private const MERCHANT_MATRIX = [
        'owner' => [
            'dashboard' => 'rw',
            'pos' => 'rw',
            'products' => 'rw',
            'outlets' => 'rw',
            'devices' => 'rw',
            'inventory' => 'rw',
            'modifiers' => 'rw',
            'crm' => 'rw',
            'promotions' => 'rw',
            'reports' => 'rw',
            'shifts' => 'rw',
            'cash_movements' => 'rw',
            'settings' => 'rw',
            'team' => 'rw',
            'team_admin' => 'rw',
            'billing' => 'rw',
            'privacy' => 'rw',
            'delete_tenant' => 'rw',
        ],
        'admin' => [
            'dashboard' => 'rw',
            'pos' => 'rw',
            'products' => 'rw',
            'outlets' => 'rw',
            'devices' => 'rw',
            'inventory' => 'rw',
            'modifiers' => 'rw',
            'crm' => 'rw',
            'promotions' => 'rw',
            'reports' => 'rw',
            'shifts' => 'rw',
            'cash_movements' => 'rw',
            'settings' => 'rw',
            'team' => 'rw',
            'privacy' => 'r',
        ],
        'cashier' => [
            'dashboard' => 'r',
            'pos' => 'rw',
            'shifts' => 'r',
            'cash_movements' => 'rw',
        ],
    ];

    public function adminCan(string $role, string $module, string $mode = 'r'): bool
    {
        $granted = self::ADMIN_MATRIX[$role][$module] ?? null;
        if ($granted === null) {
            return false;
        }

        if ($mode === 'r') {
            return in_array($granted, ['r', 'rw'], true);
        }

        return $granted === 'rw';
    }

    public function merchantCan(string $role, string $module, string $mode = 'r'): bool
    {
        $granted = self::MERCHANT_MATRIX[$role][$module] ?? null;
        if ($granted === null) {
            return false;
        }

        if ($mode === 'r') {
            return in_array($granted, ['r', 'rw'], true);
        }

        return $granted === 'rw';
    }

    /**
     * @return array<string, array<string, 'r'|'rw'>>
     */
    public function adminMatrix(): array
    {
        return self::ADMIN_MATRIX;
    }

    /**
     * @return array<string, array<string, 'r'|'rw'>>
     */
    public function merchantMatrix(): array
    {
        return self::MERCHANT_MATRIX;
    }
}

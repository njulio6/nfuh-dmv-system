<?php

namespace App\Services;

use App\Models\User;

class RoleComplianceService
{
    /**
     * Incompatible role pairs representing segregation of duties conflicts.
     */
    protected static array $conflictPairs = [
        [
            'roles' => ['Treasurer', 'Loan Committee'],
            'title' => 'Approver & Disburser Overlap (Loan Governance)',
            'description' => 'The Loan Committee evaluates and approves member loan applications, while the Treasurer disburses organization cash. Combining both roles on one user bypasses independent financial dual-control.',
        ],
        [
            'roles' => ['Treasurer', 'Financial Secretary'],
            'title' => 'Bookkeeper & Custodian Overlap (Financial Governance)',
            'description' => 'The Financial Secretary records deposits and audits session contributions, while the Treasurer holds and pays out organization funds. Combining record-keeping with cash custody violates segregation of duties.',
        ],
    ];

    /**
     * Check if a proposed set of roles contains segregation of duties conflicts.
     */
    public function checkRoleConflicts(User $user, array $roleNames): array
    {
        $detectedConflicts = [];

        foreach (self::$conflictPairs as $pair) {
            $required = $pair['roles'];
            // Check if both roles are present in the proposed role list
            $intersect = array_intersect($required, $roleNames);
            if (count($intersect) === count($required)) {
                $detectedConflicts[] = [
                    'roles' => $pair['roles'],
                    'title' => $pair['title'],
                    'description' => $pair['description'],
                ];
            }
        }

        $hasConflict = !empty($detectedConflicts);

        $warningMessage = '';
        if ($hasConflict) {
            $titles = array_column($detectedConflicts, 'title');
            $warningMessage = 'Advisory Warning: ' . implode('; ', $titles) . '. While you may proceed as administrator, assigning these overlapping financial duties to a single user reduces internal financial checks and balances.';
        }

        return [
            'has_conflict' => $hasConflict,
            'conflicts' => $detectedConflicts,
            'warning_message' => $warningMessage,
        ];
    }

    /**
     * Get all documented segregation of duties rules.
     */
    public static function getConflictRules(): array
    {
        return self::$conflictPairs;
    }

    /**
     * Human-readable permission metadata dictionary with titles, plain-language
     * descriptions, the exact menus a tick unlocks, and icons.
     */
    public static function getPermissionDefinitions(): array
    {
        return [
            'members.manage' => [
                'label' => 'Manage Members',
                'description' => 'Register, edit, approve and import members, and maintain the traditional title registry.',
                'unlocks' => ['Members', 'Traditional Titles'],
                'icon' => 'user-cog',
            ],
            'njangi.manage' => [
                'label' => 'Manage Njangi',
                'description' => 'Create cycles and sessions, assign beneficiaries, audit member payment submissions and keep the contribution ledger.',
                'unlocks' => ['Cycles', 'Audit Submissions', 'Ledger'],
                'icon' => 'refresh-cw',
            ],
            'savings.manage' => [
                'label' => 'Manage Savings',
                'description' => 'Verify deposit requests, approve then disburse withdrawals, correct balances and read the savings ledger.',
                'unlocks' => ['Balances', 'Deposit Requests', 'Withdrawals', 'Transactions'],
                'icon' => 'piggy-bank',
            ],
            'loans.manage' => [
                'label' => 'Manage Loans',
                'description' => 'Review, approve, disburse and reject loan applications, confirm repayment requests and configure loan sub-statuses.',
                'unlocks' => ['Loans Overview', 'Sub Statuses', 'Repay Requests'],
                'icon' => 'landmark',
            ],
            'attendance.manage' => [
                'label' => 'Manage Attendance',
                'description' => 'Run the attendance desk, open QR check-in windows and clear or correct session records.',
                'unlocks' => ['Attendance Desk'],
                'icon' => 'clipboard-check',
            ],
            'reports.view' => [
                'label' => 'View Reports',
                'description' => 'Download union-wide data for every module as CSV. Read only, it changes no record and opens no admin page.',
                'unlocks' => ['Dashboard export tiles', '13 CSV exports'],
                'icon' => 'bar-chart-2',
            ],
            'settings.manage' => [
                'label' => 'Manage Settings',
                'description' => 'Change branding, theme colours, logos, timezone and the financial limits used across the system.',
                'unlocks' => ['Settings'],
                'sensitive' => true,
                'icon' => 'settings',
            ],
            'roles.manage' => [
                'label' => 'Manage Roles',
                'description' => 'Assign roles to users and edit which permissions every role holds, including this screen.',
                'unlocks' => ['Roles & Segregation of Duties'],
                'sensitive' => true,
                'icon' => 'shield-alert',
            ],
            'tools.manage' => [
                'label' => 'Manage System Tools',
                'description' => 'Run migrations, clear system caches, link storage and use the demonstration reset tool.',
                'unlocks' => ['System Tools'],
                'sensitive' => true,
                'icon' => 'wrench',
            ],
        ];
    }

    /**
     * Role definitions with descriptions, colors, and badge metadata.
     */
    public static function getRoleDefinitions(): array
    {
        return [
            'admin' => [
                'name' => 'admin',
                'display_name' => 'Super Administrator',
                'badge_color' => 'purple',
                'description' => 'Full unconstrained system authority over all organizational modules and administrative tools.',
                'icon' => 'shield-check',
            ],
            'Treasurer' => [
                'name' => 'Treasurer',
                'display_name' => 'Treasurer (Cash Custodian)',
                'badge_color' => 'emerald',
                'description' => 'Sole disburser of organization funds (loans, savings withdrawals, and Njangi pots). Requires dual-control with approvers.',
                'icon' => 'wallet',
            ],
            'Financial Secretary' => [
                'name' => 'Financial Secretary',
                'display_name' => 'Financial Secretary (Bookkeeper)',
                'badge_color' => 'blue',
                'description' => 'Records member deposits, audits Njangi contributions, and manages rotational ledgers. Cannot disburse funds.',
                'icon' => 'file-text',
            ],
            'Loan Committee' => [
                'name' => 'Loan Committee',
                'display_name' => 'Loan Committee Approver',
                'badge_color' => 'indigo',
                'description' => 'Evaluates creditworthiness, approves and rejects loans. Forbidden from disbursing loans to prevent self-dealing.',
                'icon' => 'landmark',
            ],
            'General Secretary' => [
                'name' => 'General Secretary',
                'display_name' => 'General Secretary (Roster & Records)',
                'badge_color' => 'amber',
                'description' => 'Conducts official meeting roll-call, manages attendance desk records, and maintains active member registers.',
                'icon' => 'clipboard-check',
            ],
            'member' => [
                'name' => 'member',
                'display_name' => 'General Member',
                'badge_color' => 'zinc',
                'description' => 'Self-service portal access (own data and personal requests) is inborn for every approved member; this role needs no permissions.',
                'icon' => 'user',
            ],
        ];
    }
}

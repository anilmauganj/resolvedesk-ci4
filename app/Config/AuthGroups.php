<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

/**
 * ResolveDesk platform-level authorization configuration.
 *
 * Organization roles are managed separately by tenant RBAC.
 */
class AuthGroups extends ShieldAuthGroups
{
    /**
     * Default group assigned to registered users.
     */
    public string $defaultGroup = 'user';

    /**
     * Global platform groups.
     */
    public array $groups = [
        'superadmin' => [
            'title' => 'Platform Super Admin',
            'description' => 'Platform-level administrator.',
        ],
        'user' => [
            'title' => 'User',
            'description' => 'Standard registered user.',
        ],
    ];

    /**
     * Platform-level permissions.
     */
    public array $permissions = [
        'platform.access' => 'Can access platform administration.',
    ];

    /**
     * Platform group permission assignments.
     */
    public array $matrix = [
        'superadmin' => [
            'platform.access',
        ],
        'user' => [],
    ];
}

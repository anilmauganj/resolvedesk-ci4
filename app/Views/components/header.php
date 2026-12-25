<?php

/** @var \CodeIgniter\Shield\Entities\User $user */

$displayName = $user->username ?: ($user->email ?: 'User');
$initial = strtoupper(substr($displayName, 0, 1));

?>

<header class="app-header">

    <div class="header-left">

        <button
            type="button"
            class="menu-toggle"
            id="sidebarToggle"
            aria-label="Toggle navigation"
            aria-controls="appSidebar"
            aria-expanded="false"
        >
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <div class="breadcrumb">
            <span>Workspace</span>
            <span class="breadcrumb-separator">/</span>
            <strong><?= esc($pageTitle ?? 'Dashboard') ?></strong>
        </div>

    </div>

    <div class="header-user">

        <div class="user-avatar">
            <?= esc($initial) ?>
        </div>

        <div class="user-details">

            <strong><?= esc($displayName) ?></strong>

            <span>My account</span>

        </div>

    </div>

</header>
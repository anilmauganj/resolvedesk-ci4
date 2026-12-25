<aside class="app-sidebar" id="appSidebar">

    <a href="<?= esc(site_url('dashboard'), 'attr') ?>"
       class="sidebar-brand">

        <span class="brand-icon">R</span>
        <span>ResolveDesk</span>

    </a>

    <div class="sidebar-content">

        <div class="menu-label">WORKSPACE</div>

        <nav class="sidebar-nav" aria-label="Main navigation">

            <a
                href="<?= esc(site_url('dashboard'), 'attr') ?>"
                class="nav-item <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>"
                <?= ($activeMenu ?? '') === 'dashboard' ? 'aria-current="page"' : '' ?>
            >
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.7"
                         aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                </span>

                <span>Dashboard</span>
            </a>

        </nav>

        <div class="menu-label">COMING NEXT</div>

        <?php
        $upcomingModules = [
            'Organizations',
            'Tickets',
            'Customers',
            'Agents',
            'SLA Policies',
            'Reports',
            'Settings',
        ];
        ?>

        <div class="sidebar-nav">

            <?php foreach ($upcomingModules as $module): ?>

                <div class="nav-item nav-disabled"
                     aria-disabled="true">

                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.7"
                             aria-hidden="true">
                            <rect x="4" y="4" width="16" height="16" rx="3"/>
                            <path d="M8 12h8"/>
                        </svg>
                    </span>

                    <span><?= esc($module) ?></span>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

    <div class="sidebar-footer">

        <form action="<?= esc(site_url('logout'), 'attr') ?>"
              method="post">

            <?= csrf_field() ?>

            <button type="submit" class="logout-button">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.7"
                         aria-hidden="true">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>
                    </svg>
                </span>

                <span>Sign out</span>

            </button>

        </form>

    </div>

</aside>
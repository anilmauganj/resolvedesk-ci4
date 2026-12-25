<?php
/** @var \CodeIgniter\View\View $this */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= esc(trim($this->renderSection('title'))) ?> | ResolveDesk</title>

    <link rel="stylesheet"
          href="<?= esc(base_url('assets/css/auth.css'), 'attr') ?>">
</head>

<body>

<main class="auth-layout">

    <aside class="brand-panel">

        <a href="<?= site_url('/') ?>" class="brand-logo">
            <span class="brand-icon">R</span>
            <span>ResolveDesk</span>
        </a>

        <div class="brand-content">

            <span class="brand-label">
                CUSTOMER SUPPORT PLATFORM
            </span>

            <h1>
                Better support.<br>
                <span>Happier customers.</span>
            </h1>

            <p>
                One connected workspace for customer support,
                ticket management and team collaboration.
            </p>

            <div class="brand-features">

                <div class="brand-feature">
                    <span class="feature-icon">&#10003;</span>
                    Centralized ticket management
                </div>

                <div class="brand-feature">
                    <span class="feature-icon">&#10003;</span>
                    Seamless team collaboration
                </div>

                <div class="brand-feature">
                    <span class="feature-icon">&#10003;</span>
                    Secure organization workspaces
                </div>

            </div>

        </div>

        <footer class="brand-footer">
            &copy; <?= date('Y') ?> ResolveDesk.
            All rights reserved.
        </footer>

    </aside>

    <section class="form-panel">

        <div class="auth-container">

            <div class="mobile-brand">
                <span class="brand-icon">R</span>
                ResolveDesk
            </div>

            <?= $this->renderSection('main') ?>

        </div>

    </section>

</main>

<script
    src="<?= esc(base_url('assets/js/auth.js'), 'attr') ?>"
    defer
></script>

</body>
</html>
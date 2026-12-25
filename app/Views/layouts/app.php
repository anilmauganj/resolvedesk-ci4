<?php
/** @var \CodeIgniter\View\View $this */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= esc($pageTitle ?? 'Workspace') ?> | ResolveDesk</title>

    <link rel="stylesheet"
          href="<?= esc(base_url('assets/css/app.css'), 'attr') ?>">
</head>

<body>

<div class="app-layout">

    <?= $this->include('components/sidebar') ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="app-main">

        <?= $this->include('components/header') ?>

        <main class="app-content" id="mainContent">

            <?= $this->include('components/alerts') ?>

            <?= $this->renderSection('content') ?>

        </main>

        <footer class="app-footer">
            &copy; <?= date('Y') ?> ResolveDesk.
        </footer>

    </div>

</div>

<script
    src="<?= esc(base_url('assets/js/app.js'), 'attr') ?>"
    defer
></script>

</body>
</html>
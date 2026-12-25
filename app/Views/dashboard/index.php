<?php
/** @var \CodeIgniter\View\View $this */
?>

<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>

<div class="page-heading">

    <div>
        <h1>Dashboard</h1>
        <p>Welcome to your ResolveDesk workspace.</p>
    </div>

</div>

<section class="welcome-card">

    <div>
        <span class="welcome-label">YOUR SUPPORT WORKSPACE</span>

        <h2>Welcome to ResolveDesk!</h2>

        <p>
            Your account is ready. Organization management
            and ticket management will be available in the
            upcoming development phases.
        </p>
    </div>

    <div class="welcome-icon">
        <svg viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.4"
             aria-hidden="true">
            <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l1.8-4.2A8.5 8.5 0 1 1 21 11.5Z"/>
            <path d="M8 10h8M8 14h5"/>
        </svg>
    </div>

</section>

<?php

$metrics = [
    ['label' => 'Total tickets', 'class' => 'indigo'],
    ['label' => 'Open tickets', 'class' => 'blue'],
    ['label' => 'Pending tickets', 'class' => 'amber'],
    ['label' => 'Resolved tickets', 'class' => 'green'],
];

?>

<section class="stats-grid" aria-label="Ticket statistics">

    <?php foreach ($metrics as $metric): ?>

        <article class="stat-card">

            <div class="stat-icon <?= esc($metric['class'], 'attr') ?>">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7"
                     aria-hidden="true">
                    <rect x="4" y="5" width="16" height="14" rx="2"/>
                    <path d="M8 10h8M8 14h5"/>
                </svg>
            </div>

            <div class="stat-label">
                <?= esc($metric['label']) ?>
            </div>

            <div class="stat-value">&mdash;</div>

            <div class="stat-description">
                Ticket module pending
            </div>

        </article>

    <?php endforeach; ?>

</section>

<section class="content-card">

    <div class="card-header">
        <h2>Recent tickets</h2>
    </div>

    <div class="empty-state">

        <div class="empty-icon">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="3"/>
                <path d="M7 10h10M7 14h6"/>
            </svg>
        </div>

        <h3>Your tickets will appear here</h3>

        <p>
            Ticket management is not available yet.
        </p>

    </div>

</section>

<?php $this->endSection(); ?>
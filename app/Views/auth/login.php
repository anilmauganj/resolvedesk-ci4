<?php
/** @var \CodeIgniter\View\View $this */
?>

<?php $this->extend('layouts/auth'); ?>

<?php $this->section('title'); ?>
Sign in
<?php $this->endSection(); ?>

<?php $this->section('main'); ?>

<div class="auth-heading">
    <h2>Welcome back</h2>
    <p>Sign in to your ResolveDesk account.</p>
</div>

<?= $this->include('components/alerts') ?>

<form action="<?= esc(site_url('login'), 'attr') ?>" method="post">

    <?= csrf_field() ?>

    <div class="form-group">

        <label for="email">Email address</label>

        <input
            type="email"
            id="email"
            name="email"
            class="form-control"
            placeholder="you@company.com"
            value="<?= esc(old('email') ?? '', 'attr') ?>"
            autocomplete="email"
            required
        >

    </div>

    <div class="form-group">

        <label for="password">Password</label>

        <div class="password-field">

            <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <button
                type="button"
                class="password-toggle"
                data-password-toggle="password"
                aria-label="Show password"
                aria-pressed="false"
            >
                Show
            </button>

        </div>

    </div>

    <button type="submit" class="btn-primary">
        Sign in
    </button>

</form>

<?php if (setting('Auth.allowRegistration')): ?>

    <div class="auth-footer">
        Don't have an account?

        <a href="<?= esc(site_url('register'), 'attr') ?>">
            Create an account
        </a>
    </div>

<?php endif; ?>

<?php $this->endSection(); ?>
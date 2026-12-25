<?php
/** @var \CodeIgniter\View\View $this */
?>

<?php $this->extend('layouts/auth'); ?>

<?php $this->section('title'); ?>
Create account
<?php $this->endSection(); ?>

<?php $this->section('main'); ?>

<div class="auth-heading">
    <h2>Create your account</h2>
    <p>Get started with ResolveDesk.</p>
</div>

<?= $this->include('components/alerts') ?>

<form action="<?= esc(site_url('register'), 'attr') ?>" method="post">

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
                placeholder="Create a strong password"
                autocomplete="new-password"
                minlength="<?= (int) setting('Auth.minimumPasswordLength') ?>"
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

        <small class="field-help">
            Use at least
            <?= (int) setting('Auth.minimumPasswordLength') ?>
            characters.
        </small>
    </div>

    <div class="form-group">
        <label for="password_confirm">Confirm password</label>

        <div class="password-field">
            <input
                type="password"
                id="password_confirm"
                name="password_confirm"
                class="form-control"
                placeholder="Confirm your password"
                autocomplete="new-password"
                required
            >

            <button
                type="button"
                class="password-toggle"
                data-password-toggle="password_confirm"
                aria-label="Show password"
                aria-pressed="false"
            >
                Show
            </button>
        </div>
    </div>

    <button type="submit" class="btn-primary">
        Create account
    </button>

</form>

<div class="auth-footer">
    Already have an account?

    <a href="<?= esc(site_url('login'), 'attr') ?>">
        Sign in
    </a>
</div>

<?php $this->endSection(); ?>
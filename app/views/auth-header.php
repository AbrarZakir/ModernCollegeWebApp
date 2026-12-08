<?php
/**
 * Minimal layout for Sign in and Register (wireframe 16): grey page,
 * wordmark on the left, "← Public website" on the right, centred card.
 * Expects $title; optional $scripts.
 */

declare(strict_types=1);

$scripts ??= [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(college_name()) ?></title>
    <meta name="description" content="<?= e($title) ?> to <?= e(college_name()) ?>.">
    <meta name="theme-color" content="#1f1f1f">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <script>
        (function () {
            var root = document.documentElement, theme = null;
            root.classList.add('js');
            try { theme = localStorage.getItem('theme'); } catch (e) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            root.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/main.js')) ?>" defer></script>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= e(asset('js/' . $script)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body class="auth-body">
<a class="skip-link" href="#main">Skip to main content</a>
<header class="container auth-top">
    <a class="wordmark" href="<?= e(url()) ?>"><?= e(college_name()) ?></a>
    <div class="auth-top-actions">
        <div class="theme-switch" role="group" aria-label="Colour theme">
            <button type="button" data-theme-set="light">Light</button>
            <span aria-hidden="true">/</span>
            <button type="button" data-theme-set="dark">Dark</button>
        </div>
        <a href="<?= e(url()) ?>">&larr; Public website</a>
    </div>
</header>
<main id="main" tabindex="-1" class="container">

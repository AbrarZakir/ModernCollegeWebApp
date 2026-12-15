<?php
/**
 * Admin layout (wireframe 17): sidebar with the admin sections, top bar
 * with the signed-in administrator. On phones the sidebar collapses into
 * a "Menu" button. Sections that are not built yet are shown as disabled
 * items, never as links to missing pages.
 *
 * Expects $title, $admin (the signed-in admin) and $adminActive (section key).
 */

declare(strict_types=1);

$adminActive ??= 'dashboard';
$adminSections = [
    'dashboard'    => ['Dashboard', url('admin/')],
    'departments'  => ['Departments', url('admin/catalog.php?section=departments')],
    'courses'      => ['Courses', url('admin/catalog.php?section=courses')],
    'faculty'      => ['Faculty', url('admin/catalog.php?section=faculty')],
    'enquiries'    => ['Admission enquiries', url('admin/enquiries.php')],
    'news'         => ['News', url('admin/catalog.php?section=news')],
    'events'       => ['Events', url('admin/catalog.php?section=events')],
    'gallery'      => ['Gallery', null],
    'testimonials' => ['Testimonials', null],
    'achievements' => ['Achievements', null],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> | Admin | <?= e(college_name()) ?></title>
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
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= e(asset('js/' . $script)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-head">
            <a class="admin-brand" href="<?= e(url('admin/')) ?>"><?= e(college_name()) ?> / Admin</a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="admin-nav">
                <span class="nav-toggle-label">Menu</span>
                <span class="nav-toggle-bar" aria-hidden="true"></span>
            </button>
        </div>
        <nav class="admin-nav" id="admin-nav" aria-label="Admin sections">
            <ul>
                <?php foreach ($adminSections as $key => [$label, $href]): ?>
                    <li>
                        <?php if ($href): ?>
                            <a href="<?= e($href) ?>"<?= $adminActive === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                        <?php else: ?>
                            <span class="is-disabled" aria-disabled="true"><?= e($label) ?> <span class="soon">Soon</span></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="admin-nav-foot">
                <a href="<?= e(url()) ?>">View public website</a>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button">Log out</button>
                </form>
            </div>
        </nav>
    </aside>

    <div>
        <header class="admin-topbar">
            <p>Administration</p>
            <div class="theme-switch" role="group" aria-label="Colour theme">
                <button type="button" data-theme-set="light">Light</button>
                <span aria-hidden="true">/</span>
                <button type="button" data-theme-set="dark">Dark</button>
            </div>
            <strong><?= e($admin['full_name']) ?></strong>
        </header>
        <main id="main" tabindex="-1" class="admin-content">

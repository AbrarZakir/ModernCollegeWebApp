<?php
/**
 * Public page start, following the wireframes:
 *   utility bar  - "Admissions & college information", Contact, Light / Dark,
 *                  and the account links (Sign in / Register or My account / Sign out)
 *   main navbar  - wordmark, Home, Academics, Campus, News & events, Contact,
 *                  and the primary "Admission enquiry" button
 * On phones the links collapse into a "Menu" button.
 *
 * Variables a page may set before including this file:
 *   $title        page title (required)
 *   $description  meta description
 *   $scripts      extra JS files from public/assets/js/, e.g. ['courses.js']
 *   $navActive    which menu item to highlight: home, academics, campus, news, contact
 *   $preload      image URL to preload (the home hero image)
 */

declare(strict_types=1);

$description ??= 'Explore courses and departments and send an admission enquiry.';
$scripts ??= [];
$navActive ??= '';
$preload ??= null;
try {
    $viewer = current_user();
} catch (Throwable) {
    $viewer = null; // the error page must render even if the database is down
}
$home = url();
// Campus and News & events link to their sections on the home page until
// those pages are built.
$nav = [
    'home'      => ['Home', $home],
    'academics' => ['Academics', url('courses.php')],
    'campus'    => ['Campus', $home . '#campus'],
    'news'      => ['News & events', $home . '#news-events'],
    'contact'   => ['Contact', '#contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(college_name()) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#1f1f1f">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <?php if ($preload): ?><link rel="preload" as="image" href="<?= e($preload) ?>"><?php endif; ?>
    <script>
        // Apply the saved theme before the page paints (no light/dark flash).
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
<body>
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header">
    <div class="utility-bar">
        <div class="container utility-inner">
            <p class="utility-note">Admissions &amp; college information</p>
            <div class="utility-actions">
                <a href="#contact">Contact</a>
                <span class="utility-sep" aria-hidden="true">|</span>
                <div class="theme-switch" role="group" aria-label="Colour theme">
                    <button type="button" data-theme-set="light">Light</button>
                    <span aria-hidden="true">/</span>
                    <button type="button" data-theme-set="dark">Dark</button>
                </div>
                <span class="utility-sep" aria-hidden="true">|</span>
                <?php require __DIR__ . '/account-links.php'; ?>
            </div>
        </div>
    </div>

    <nav class="navbar container" aria-label="Main">
        <a class="wordmark" href="<?= e($home) ?>"><?= e(college_name()) ?></a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-menu">
            <span class="nav-toggle-label">Menu</span>
            <span class="nav-toggle-bar" aria-hidden="true"></span>
        </button>

        <div class="nav-menu" id="nav-menu">
            <ul class="nav-links">
                <?php foreach ($nav as $key => [$label, $href]): ?>
                    <li><a href="<?= e($href) ?>"<?= $navActive === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <!-- On phones the utility bar is hidden, so its controls live here. -->
            <div class="nav-mobile-extra">
                <a class="btn btn-primary btn-block" href="<?= e(url('enquiry.php')) ?>">Admission enquiry</a>
                <div class="nav-mobile-row">
                    <div class="theme-switch" role="group" aria-label="Colour theme">
                        <button type="button" data-theme-set="light">Light</button>
                        <span aria-hidden="true">/</span>
                        <button type="button" data-theme-set="dark">Dark</button>
                    </div>
                    <div class="nav-mobile-account"><?php require __DIR__ . '/account-links.php'; ?></div>
                </div>
            </div>
        </div>

        <a class="btn btn-primary nav-cta" href="<?= e(url('enquiry.php')) ?>">Admission enquiry</a>
    </nav>
</header>

<main id="main" tabindex="-1">

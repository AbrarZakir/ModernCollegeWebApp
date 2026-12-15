<?php
/**
 * Public page end: footer (wordmark, Explore links, Get in touch with
 * quick-contact buttons) and the back-to-top button.
 * Contact details come from the site_settings table.
 */

declare(strict_types=1);

$phone = setting('contact_phone');
$email = setting('contact_email');
$address = setting('contact_address');
$hours = setting('office_hours');
$telHref = 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
?>
</main>

<footer class="site-footer" id="contact">
    <div class="container footer-grid">
        <section aria-labelledby="footer-about">
            <h2 id="footer-about" class="wordmark wordmark-footer"><?= e(college_name()) ?></h2>
            <p class="muted">A place to learn, explore and build your future.</p>
        </section>

        <nav aria-labelledby="footer-explore">
            <h2 id="footer-explore" class="footer-title">Explore</h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('courses.php')) ?>">Courses</a></li>
                <li><a href="<?= e(url('departments.php')) ?>">Departments</a></li>
                <li><a href="<?= e(url('faculty.php')) ?>">Faculty directory</a></li>
                <li><a href="<?= e(url('news.php')) ?>">News</a></li>
                <li><a href="<?= e(url('events.php')) ?>">Events</a></li>
                <li><a href="<?= e(url('enquiry.php')) ?>">Admission enquiry</a></li>
                <li><a href="<?= e(url('register.php')) ?>">Create an account</a></li>
                <li><a href="<?= e(url('login.php')) ?>">Sign in</a></li>
            </ul>
        </nav>

        <section aria-labelledby="footer-contact">
            <h2 id="footer-contact" class="footer-title">Get in touch</h2>
            <address class="footer-address">
                <?php if ($email): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
                <?php if ($phone): ?><span><?= e($phone) ?></span><?php endif; ?>
                <?php if ($address): ?><span><?= nl2br(e($address)) ?></span><?php endif; ?>
                <?php if ($hours): ?><span class="muted">Office hours: <?= e($hours) ?></span><?php endif; ?>
            </address>
            <?php if ($phone || $email): ?>
                <p class="quick-contact">
                    <?php if ($phone): ?><a class="btn btn-secondary btn-sm" href="<?= e($telHref) ?>">Call us</a><?php endif; ?>
                    <?php if ($email): ?><a class="btn btn-secondary btn-sm" href="mailto:<?= e($email) ?>">Email us</a><?php endif; ?>
                </p>
            <?php endif; ?>
        </section>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= gmdate('Y') ?> <?= e(college_name()) ?></p>
    </div>
</footer>

<button class="back-to-top" type="button" aria-label="Back to top" hidden>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>
</body>
</html>

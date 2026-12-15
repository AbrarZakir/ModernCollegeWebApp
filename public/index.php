<?php
/**
 * Home page (wireframe 01): hero with image carousel, introduction,
 * "Find your program" featured courses, campus life, latest news and
 * upcoming events, and student voices.
 * Every content section copes with an empty table: it shows fallback text
 * or is left out, so the page works before seed-home.sql is imported.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$slides = hero_slides();
$featured = array_slice(active_courses(featuredOnly: true), 0, 3);
$news = latest_news(2);
$events = upcoming_events(2);
$voices = home_testimonials();

$title = 'Home';
$description = 'Explore ' . college_name() . ': academic programs, campus life and admission enquiries.';
$navActive = 'home';
$preload = $slides ? image_url($slides[0]['image_path']) : url('assets/img/hero-campus.svg');
require VIEW_DIR . '/header.php';
?>
<section class="hero" aria-labelledby="hero-title">
    <div class="container hero-grid">
        <div>
            <span class="pill">Admissions open</span>
            <h1 class="hero-title" id="hero-title">Your next chapter starts here.</h1>
            <p class="hero-lead">Explore our academic programs, meet our faculty and discover life on campus.</p>
            <p class="button-row">
                <a class="btn btn-primary" href="<?= e(url('courses.php')) ?>">Explore courses</a>
                <a class="btn btn-secondary" href="<?= e(url('enquiry.php')) ?>">Admission enquiry</a>
            </p>
        </div>

        <?php if ($slides): ?>
            <div class="carousel" data-carousel data-autoplay="6000" role="region" aria-roledescription="carousel" aria-label="Campus highlights">
                <div class="carousel-viewport">
                    <?php foreach ($slides as $i => $slide): ?>
                        <figure class="carousel-slide" data-slide role="group" aria-roledescription="slide"
                                aria-label="<?= $i + 1 ?> of <?= count($slides) ?>"<?= $i ? ' hidden' : '' ?>>
                            <img src="<?= e(image_url($slide['image_path'])) ?>" alt="<?= e($slide['alt_text']) ?>"
                                 width="1200" height="800"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
                            <figcaption>
                                <strong><?= e($slide['heading']) ?></strong>
                                <?php if ($slide['subheading']): ?><span><?= e($slide['subheading']) ?></span><?php endif; ?>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
                <?php if (count($slides) > 1): ?>
                    <div class="carousel-controls no-js-hidden">
                        <span class="carousel-count" data-count aria-hidden="true">01 / <?= sprintf('%02d', count($slides)) ?></span>
                        <div class="carousel-buttons">
                            <button type="button" data-pause>Pause</button>
                            <button type="button" data-prev aria-label="Previous slide">Prev</button>
                            <button type="button" data-next aria-label="Next slide">Next</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="carousel-viewport">
                <img src="<?= e(url('assets/img/hero-campus.svg')) ?>" alt="Illustration of the main college building"
                     width="1200" height="800" fetchpriority="high">
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="container">
    <section class="intro" aria-labelledby="intro-title">
        <h2 id="intro-title">Learn with purpose.</h2>
        <p>
            <?= e(college_name()) ?> brings together <?= count(active_departments()) ?> academic departments, practical teaching
            and close student support, so you can learn with confidence and graduate ready for what comes next.
        </p>
    </section>
</div>

<?php if ($featured): ?>
<section class="section" aria-labelledby="programs-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="programs-title">Find your program</h2>
                <p>Explore a course that matches your interests.</p>
            </div>
            <a class="btn btn-secondary" href="<?= e(url('courses.php')) ?>">All courses</a>
        </div>
        <div class="course-grid">
            <?php $withImage = true; foreach ($featured as $course): ?>
                <?php require VIEW_DIR . '/course-card.php'; ?>
            <?php endforeach; $withImage = false; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="campus" aria-labelledby="campus-title">
    <div class="container">
        <h2 id="campus-title">Life beyond the classroom</h2>
        <div class="campus-block reveal">
            <figure>
                <img src="<?= e(url('assets/img/campus-life.svg')) ?>" alt="Illustration of students on the campus green"
                     width="1160" height="500" loading="lazy">
            </figure>
            <div>
                <h3>Discover our campus</h3>
                <p>Explore our library, laboratories, shared spaces and student activities. Visits can be arranged through the admissions office.</p>
                <a class="btn btn-secondary" href="<?= e(url('enquiry.php')) ?>">Ask about a campus visit</a>
            </div>
        </div>
    </div>
</section>

<section class="section" id="news-events" aria-label="News and events">
    <div class="container news-events">
        <div>
            <h2 class="feed-title">Latest news</h2>
            <?php if ($news): ?>
                <ul class="feed">
                    <?php foreach ($news as $item): ?>
                        <li>
                            <p class="feed-meta">College news &middot; <time datetime="<?= e(format_date($item['published_at'], 'c')) ?>"><?= e(format_date($item['published_at'])) ?></time></p>
                            <h3><a href="<?= e(url('article.php?slug=' . rawurlencode($item['slug']))) ?>"><?= e($item['title']) ?></a></h3>
                            <p><?= e($item['excerpt']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="feed-empty">News will appear here soon.</p>
            <?php endif; ?>
            <p><a href="<?= e(url('news.php')) ?>">All news</a></p>
        </div>
        <div>
            <h2 class="feed-title">Upcoming events</h2>
            <?php if ($events): ?>
                <ul class="feed">
                    <?php foreach ($events as $event): ?>
                        <li>
                            <p class="feed-meta">
                                <time datetime="<?= e(format_date($event['starts_at'], 'c')) ?>"><?= e(format_date($event['starts_at'], 'j M Y, H:i')) ?></time>
                                &middot; <?= e($event['venue']) ?>
                            </p>
                            <h3><a href="<?= e(url('event.php?slug=' . rawurlencode($event['slug']))) ?>"><?= e($event['title']) ?></a></h3>
                            <p><?= e($event['description']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="feed-empty">No upcoming events right now. Please check back soon.</p>
            <?php endif; ?>
            <p><a href="<?= e(url('events.php')) ?>">All events</a></p>
        </div>
    </div>
</section>

<?php if ($voices): ?>
<section class="section" aria-labelledby="voices-title">
    <div class="container">
        <div class="voices" data-carousel data-autoplay="8000" role="region" aria-roledescription="carousel" aria-labelledby="voices-title">
            <div>
                <h2 id="voices-title">Student voices &amp; achievements</h2>
                <?php foreach ($voices as $i => $voice): ?>
                    <blockquote class="voice-slide" data-slide role="group" aria-roledescription="slide"
                                aria-label="<?= $i + 1 ?> of <?= count($voices) ?>"<?= $i ? ' hidden' : '' ?>>
                        <p>&ldquo;<?= e($voice['quote']) ?>&rdquo;</p>
                        <cite>
                            <?= e($voice['student_name']) ?><?= $voice['course_name'] ? ', ' . e($voice['course_name']) : '' ?><?= $voice['graduation_year'] ? ' (' . (int) $voice['graduation_year'] . ')' : '' ?>
                        </cite>
                    </blockquote>
                <?php endforeach; ?>
            </div>
            <?php if (count($voices) > 1): ?>
                <div class="carousel-controls no-js-hidden">
                    <span class="carousel-count" data-count aria-hidden="true">01 / <?= sprintf('%02d', count($voices)) ?></span>
                    <div class="carousel-buttons">
                        <button type="button" data-pause>Pause</button>
                        <button type="button" data-prev aria-label="Previous story">Prev</button>
                        <button type="button" data-next aria-label="Next story">Next</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require VIEW_DIR . '/footer.php'; ?>

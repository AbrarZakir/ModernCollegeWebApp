<?php
/** Navigation for the news and event listings. */
declare(strict_types=1);
?>
<nav class="subnav" aria-label="News and events">
    <ul>
        <li><a href="<?= e(url('news.php')) ?>"<?= $contentSection === 'news' ? ' aria-current="page"' : '' ?>>News</a></li>
        <li><a href="<?= e(url('events.php')) ?>"<?= $contentSection === 'events' ? ' aria-current="page"' : '' ?>>Upcoming events</a></li>
        <li><a href="<?= e(url('events.php?when=past')) ?>"<?= $contentSection === 'past' ? ' aria-current="page"' : '' ?>>Past events</a></li>
    </ul>
</nav>

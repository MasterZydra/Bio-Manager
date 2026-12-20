<?php use Framework\Authentication\Auth; ?>
</main>

<footer>
    <a href="imprint"><?= __('Imprint') ?></a>
    <?php if (Auth::isLoggedIn()) {
        ?><a href="about">Systeminformationen</a><?php
    } ?>
    <span>&copy; <?= date("Y") ?> David Hein</span>
</footer>

</body>

</html>

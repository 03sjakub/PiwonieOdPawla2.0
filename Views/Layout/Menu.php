<?php

$current_url = $_SERVER['REQUEST_URI'];

?>

<?php if ($showMenuToggle): ?>

    <div class="menu-toggle" id="menu-toggle">
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
    </div>

<?php endif; ?>

<?php

$menuClass = $showMenuToggle
        ? 'nav main-nav'
        : 'nav order-nav';

echo '<ul id="nav" class="'.$menuClass.'">';

foreach ($buttons as $btn) {

    $label = $btn['label'];

    $link = isset($btn['link'])
        ? BASE_URL . '/' . ltrim($btn['link'], '/')
        : null;

    $submenu = $btn['submenu'] ?? [];

    $disabled = $btn['disabled'] ?? false;

    $is_active = $link &&
        strpos(
            $current_url,
            parse_url($link, PHP_URL_PATH)
        ) !== false;

    echo '<li class="' .
        ($is_active ? 'active ' : '') .
        ($disabled ? 'disabled' : '') .
        '">';

    if ($link && !$disabled && !empty($btn['post'])) {
        echo '<form method="post" action="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" class="nav-post-form" data-clear-storage>';
        echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(\App\Helpers\Csrf::token(), ENT_QUOTES, 'UTF-8') . '">';
        echo '<button type="submit" class="nav-post-button">' . $label . '</button>';
        echo '</form>';

    } elseif ($link && !$disabled) {

        echo '<a href="' . $link . '">';
        echo $label;

        if (!empty($submenu)) {
            echo ' <span class="arrow">&#9662;</span>';
        }

        echo '</a>';

    } else {

        echo '<span>';
        echo $label;

        if (!empty($submenu)) {
            echo ' <span class="arrow">&#9662;</span>';
        }

        echo '</span>';
    }

    if (!empty($submenu)) {

        echo '<ul>';

        foreach ($submenu as $sub) {

            $subLink = BASE_URL . '/' . ltrim($sub['link'], '/');

            $is_active_sub = strpos(
                    $current_url,
                    parse_url($subLink, PHP_URL_PATH)
                ) !== false;

            echo '<li class="' .
                ($is_active_sub ? 'active' : '') .
                '">';

            echo '<a href="' . $subLink . '">';
            echo $sub['label'];
            echo '</a>';

            echo '</li>';
        }

        echo '</ul>';
    }

    echo '</li>';
}

echo '</ul>';
?>
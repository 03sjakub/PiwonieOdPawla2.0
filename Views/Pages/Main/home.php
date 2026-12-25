<?php
function wyswietl_slide($slides, $translations) {
    $slajdy = [];

    foreach ($slides as $i => $slide) {
        $slajdy[] = ["src" => $slide, "alt" => $translations['home']['slide' . ($i + 1) . '_alt'] ?? $translations['home']['slide1_alt']];
    }

    $output = '<div class="slideshow-container">';
    foreach ($slajdy as $index => $slajd) {
        $ver = file_exists($slajd['src']) ? filemtime($slajd['src']) : time();
        $src = htmlspecialchars($slajd['src'] . '?v=' . $ver);
        $alt = htmlspecialchars($slajd['alt']);

        $loading = $index === 0 ? "fetchpriority='high'" : "loading='lazy'";

        $output .= "<div class='mySlides fade'><img class='zdjecie' src='$src' style='width:100%' alt='$alt' $loading></div>";
    }

    $output .= '<div class="dot-container">';
    $output .= '<a class="prev" data-on-click="plusSlides" data-arg="-1">&#10094;</a>';
    foreach (range(1, count($slajdy)) as $i) {
        $output .= "<span class='dot' data-on-click='currentSlide' data-arg='$i'></span>";
    }
    $output .= '<button id="toggleButton" data-on-click="toggleSlideshow" aria-label="Pauza">
                <span class="pause-icon"></span>
            </button>';    $output .= '<a class="next" data-on-click="plusSlides" data-arg="1">&#10095;</a>';
    $output .= '</div></div>';

    return $output;
}

function wyswietl_sekcje($id, $obraz, $alt, $tytul, $podtytul, $nr, $opis, $przycisk_klasa, $translations, $odwrócony = false) {
    $opis_klasa = $odwrócony ? 'opis-right' : 'opis-left';
    $zdjecie_klasa = $odwrócony ? 'zdjecie-right' : 'zdjecie-left';
    $naglowek = $nr === '1' ? 'h1' : 'h2';
    $podnaglowek = $nr === '1' ? 'h2' : 'h3';

    return "
    <div id='{$id}' class='sekcja'>
        <div class='sekcja-zawartosc'>
            <div class='zdjecie {$zdjecie_klasa}'>
                <img src='{$obraz}' alt='{$alt}' loading='lazy' style='display:block;margin:0 auto;'>
            </div>
            <div class='opis {$opis_klasa}'>
                <{$naglowek} class='sekcja-tytul'>{$tytul}</{$naglowek}>
                <{$podnaglowek} class='sekcja-podtytul'>{$podtytul}</{$podnaglowek}>
                <div id='opis{$nr}'>{$opis}</div>
                <button class='{$przycisk_klasa}' data-href='" . url('zamow') . "'>{$translations['home']['button_text']}</button>            </div>
        </div>
    </div>";
}

$e = fn(string $text) => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

$payload = wyswietl_slide($slides, $translations);

foreach ([
             'roots' => ['kwiaty', '1', 'button1', false],
             'flowers' => ['korzenie', '2', 'button2', true],
             'plant' => ['plantpassport', '3', 'button2', false],
         ] as $key => [$id, $nr, $przycisk_klasa, $odwrocony]) {
    $section = $sections[$key];

    $payload .= wyswietl_sekcje(
        $id,
        $e($section['image']),
        $e($section['title']),
        $e($section['title']),
        $e($section['subtitle']),
        $nr,
        nl2br($e($section['description'])),
        $przycisk_klasa,
        $translations,
        $odwrocony
    );
}

echo $payload;
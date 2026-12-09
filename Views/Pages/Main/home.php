<?php
function wyswietl_slide($translations) {
    $slajdy = [
        ["src" => "Public/img/slider/slide1.jpg", "alt" => $translations['home']['slide1_alt']],
        ["src" => "Public/img/slider/slide2.jpg", "alt" => $translations['home']['slide2_alt']],
        ["src" => "Public/img/slider/slide3.jpg", "alt" => $translations['home']['slide3_alt']],
        ["src" => "Public/img/slider/slide4.jpg", "alt" => $translations['home']['slide4_alt']]
    ];

    $output = '<div class="slideshow-container">';
    foreach ($slajdy as $index => $slajd) {
        $ver = file_exists($slajd['src']) ? filemtime($slajd['src']) : time();
        $src = htmlspecialchars($slajd['src'] . '?v=' . $ver);
        $alt = htmlspecialchars($slajd['alt']);

        $output .= "<div class='mySlides fade'><img class='zdjecie' src='$src' style='width:100%' alt='$alt'></div>";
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

    return "
    <div id='{$id}' class='sekcja'>
        <div class='sekcja-zawartosc'>
            <div class='zdjecie {$zdjecie_klasa}'>
                <img src='{$obraz}' alt='{$alt}' style='display:block;margin:0 auto;'>
            </div>
            <div class='opis {$opis_klasa}'>
                <h4>{$tytul}</h4>
                <h5>{$podtytul}</h5>
                <div id='opis{$nr}'>{$opis}</div>
                <button class='{$przycisk_klasa}' data-href='" . url('zamow') . "'>{$translations['home']['button_text']}</button>            </div>
        </div>
    </div>";
}

$payload = wyswietl_slide($translations);
$payload .= wyswietl_sekcje(
    'kwiaty',
    'Public/img/home/roots.jpg',
    $translations['roots']['title'],
    $translations['roots']['title'],
    $translations['roots']['subtitle'],
    '1',
    $translations['roots']['description'],
    'button1',
    $translations
);
$payload .= wyswietl_sekcje(
    'korzenie',
    'Public/img/home/cut_flowers.jpg',
    $translations['flowers']['title'],
    $translations['flowers']['title'],
    $translations['flowers']['subtitle'],
    '2',
    $translations['flowers']['description'],
    'button2',
    $translations,
    true
);
$payload .= wyswietl_sekcje(
    'plantpassport',
    'Public/img/home/plant-passport.png',
    $translations['plant']['title'],
    $translations['plant']['title'],
    $translations['plant']['subtitle'],
    '3',
    $translations['plant']['description'],
    'button2',
    $translations
);

echo $payload;
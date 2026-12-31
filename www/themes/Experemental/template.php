<?php
function club_icon(string $name): void {
    $paths = [
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0ZM15 15l6 6',
        'mail' => 'M2 5h20v14H2zM3 6l9 7 9-7',
        'down' => 'M6 9l6 6 6-6',
    ];
    echo '<svg class="glyph" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

function begin_main_frame(string $title = '') {
    begin_my_frame(htmlspecialchars($title));
}

function end_main_frame() {
    end_my_frame();
}

function begin_my_frame($title) {
    echo '<section class="sheet content">';
    if ($title !== '') {
        echo '<h1 class="c_title">' . $title . '</h1>';
    }
}

function end_my_frame() {
    echo '</section>';
}

function begin_table($fullwidth = false, $padding = 5) {
    echo '<table cellspacing="0" cellpadding="' . (int)$padding . '"' . ($fullwidth ? ' width="100%"' : '') . '>';
}

function end_table() {
    echo '</table>';
}

function begin_frame($caption = '', $center = false, $padding = 10) {
    if ($caption) {
        echo "<h2>$caption</h2>";
    }
    echo '<div class="frame' . ($center ? ' centered' : '') . '" style="--pad:' . (int)$padding . 'px">';
}

function attach_frame($padding = 10) {
    end_frame();
    begin_frame('', false, $padding);
}

function end_frame() {
    echo '</div>';
}

function insert_smilies_frame() {
    global $smilies, $DEFAULTBASEURL;
    begin_frame('Смайлы', true);
    begin_table();
    echo '<tr><th>Написание</th><th>Смайл</th></tr>';
    foreach ($smilies as $code => $url) {
        echo "<tr><td>$code</td><td><img src=\"$DEFAULTBASEURL/pic/smilies/$url\" alt=\"\"></td></tr>";
    }
    end_table();
    end_frame();
}

function blok_menu($title, $content, $width = '155') {
    echo "<section class=\"sheet\"><h2>$title</h2>$content</section>";
}

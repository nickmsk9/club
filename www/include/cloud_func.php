<?php

function get_tags(): array {
    $rows = blockRows('tags', 1800, 'SELECT name, howmuch FROM tags WHERE howmuch > 0 ORDER BY name');
    return array_column($rows, 'howmuch', 'name');
}

// Построение HTML-облака тегов
function cloud($small, $big, $colour = false) {
    $tags = get_tags();

    if (empty($tags)) {
        $data = "Нет тэгов";
    } else {
        $minimum_count = min(array_values($tags));
        $maximum_count = max(array_values($tags));
        $spread = $maximum_count - $minimum_count;

        if ($spread == 0) {
            $spread = 1;
        }

        $cloud = [];

        foreach ($tags as $tag => $count) {
            $size = $small + ($count - $minimum_count) * ($big - $small) / $spread;
            $colours = ['#990000', '#aa0000', '#bc5349', '#c26458', '#D08A80']; // Цвета

            $cloud[] = "<a href=\"browse.php?tag=" . urlencode($tag) . "\" style=\"" .
                ($colour ? "color:" . $colours[mt_rand(0, 4)] . "; " : "") .
                "font-size:" . floor($size) . "px;\" title=\"Содержится в $count торрентах\">" .
                htmlentities($tag, ENT_QUOTES, "utf-8") . "</a>\n";
        }

        $data = join($cloud);
    }

    return $data;
}

function simple_cloud($small, $big) {
    $data = '<style>
        #tag_cloud a {padding : 3px;text-decoration: none;font-family : verdana;font-weight: normal;}
        #tag_cloud a:link {text-decoration: none;border : 1px solid transparent;}
        #tag_cloud a:visited {border : 1px solid transparent;}
        #tag_cloud a:hover {background: #ddd;border : 1px solid #bbb;}
        #tag_cloud a:active {background : #fff;border : 1px solid transparent;}
        #tag_cloud p {line-height : 28px;text-align : justify;}
        </style>';
    $data .= '<div id="tag_cloud">';
    $data .= '<p>' . cloud($small, $big, true) . '</p>';
    $data .= '</div>';
    return $data;
}
?>
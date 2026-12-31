<?php
//выаывааыва
function benc($obj) {
	if (!is_array($obj) || !isset($obj["type"]) || !isset($obj["value"]))
		return;
	$c = $obj["value"];
	switch ($obj["type"]) {
		case "string":
			return benc_str($c);
		case "integer":
			return benc_int($c);
		case "list":
			return benc_list($c);
		case "dictionary":
			return benc_dict($c);
		default:
			return;
	}
}
function benc_str($s) {
	return strlen($s) . ":$s";
}
function benc_int($i) {
	return "i" . $i . "e";
}
function benc_list($a) {
	$s = "l";
	foreach ($a as $e) {
		$s .= benc($e);
	}
	$s .= "e";
	return $s;
}
function benc_dict($d) {
	$s = "d";
	$keys = array_keys($d);
	sort($keys, SORT_STRING);
	foreach ($keys as $k) {
		$v = $d[$k];
		$s .= benc_str($k);
		$s .= benc($v);
	}
	$s .= "e";
	return $s;
}
function bdec_file($f, $ms) {
    $data = @file_get_contents($f, false, null, 0, $ms + 1);
    return $data !== false && strlen($data) <= $ms ? bdec($data) : null;
}

function bdec(string $data): ?array {
    $offset = $nodes = 0;
    $result = bdec_node($data, $offset, $nodes, 0);
    return $offset === strlen($data) ? $result : null;
}

function bdec_node(string $data, int &$offset, int &$nodes, int $depth): ?array {
    if ($depth > 32 || ++$nodes > 50000 || !isset($data[$offset])) {
        return null;
    }
    $start = $offset;
    $tag = $data[$offset];
    if ($tag === 'd' || $tag === 'l') {
        $type = $tag === 'd' ? 'dictionary' : 'list';
        $value = [];
        ++$offset;
        while (($data[$offset] ?? '') !== 'e') {
            if ($tag === 'd') {
                $key = bdec_node($data, $offset, $nodes, $depth+1);
                if (!$key || $key['type'] !== 'string' || isset($value[$key['value']])) {
                    return null;
                }
            }
            $child = bdec_node($data, $offset, $nodes, $depth+1);
            if (!$child) {
                return null;
            }
            if ($tag === 'd') {
                $value[$key['value']] = $child;
            } else {
                $value[] = $child;
            }
        }
        ++$offset;
    } elseif (preg_match('/\Gi(0|-?[1-9][0-9]{0,18})e/', $data, $m, 0, $offset)) {
        $type = 'integer';
        $value = $m[1];
        if ((string)(int)$value !== $value) {
            return null;
        }
        $offset += strlen($m[0]);
    } elseif (preg_match('/\G(0|[1-9][0-9]{0,8}):/', $data, $m, 0, $offset)) {
        $type = 'string';
        $offset += strlen($m[0]);
        $size = (int)$m[1];
        if ($size > strlen($data)-$offset) {
            return null;
        }
        $value = substr($data, $offset, $size);
        $offset += $size;
    } else {
        return null;
    }
    return ['type'=>$type, 'value'=>$value, 'strlen'=>$offset-$start, 'string'=>substr($data,$start,$offset-$start)];
}

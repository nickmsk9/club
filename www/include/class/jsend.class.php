<?php

class jSEND
{
    /**
     * Распаковка и декодирование строки
     */
    public function getData($s)
    {
        // Разделение строки на две части, если есть символ ==
        if (!is_string($s) || $s === '') return '';
        [$s1, $s2] = explode('==', $s, 2) + [null, null];

        $tmp1 = self::decompressLZW(self::decodeBinary(self::decode847($s1)));
        $tmp2 = $s2 ? self::decompressLZW(self::decodeBinary(self::decode847($s2))) : '';

        static $unicodeMap = [
            128 => 8364, 130 => 8218, 131 => 402, 132 => 8222, 133 => 8230, 134 => 8224,
            135 => 8225, 136 => 710, 137 => 8240, 138 => 352, 139 => 8249, 140 => 338,
            142 => 381, 145 => 8216, 146 => 8217, 147 => 8220, 148 => 8221, 149 => 8226,
            150 => 8211, 151 => 8212, 152 => 732, 153 => 8482, 154 => 353, 155 => 8250,
            156 => 339, 158 => 382, 159 => 376
        ];

        if ($tmp2 !== '') {
            if (strlen($tmp1) !== strlen($tmp2)) return '';
            // jSEND передаёт два потока байтов UTF-16. 224 обозначает нулевой старший байт.
            $bytes = '';
            for ($i = 0, $len = strlen($tmp1); $i < $len; ++$i) {
                $bytes .= $tmp1[$i] . ($tmp2[$i] === "\xe0" ? "\0" : $tmp2[$i]);
            }
            $data = mb_convert_encoding($bytes, 'UTF-8', 'UTF-16LE');
        } else {
            $data = mb_convert_encoding($tmp1, 'UTF-8', 'ISO-8859-1');
        }

        static $replacements = [];
        if (!$replacements) {
            foreach ($unicodeMap as $from => $to) {
                $replacements[mb_chr($from, 'UTF-8')] = mb_chr($to, 'UTF-8');
            }
        }
        return strtr(substr($data, 1), $replacements);
    }

    /**
     * Декодирование 847-кодировки (внутренний формат)
     */
    private static function decode847($input)
    {
        $byte = 7;
        $mask = 0;
        $codes = [];

        for ($i = 0, $len = strlen($input); $i < $len; $i++) {
            $value = ord($input[$i]);

            if ($value === 61 && isset($input[$i + 1])) {
                $i++;
                $value = ord($input[$i]) - 16;
            }

            if ($byte > 6) {
                $mask = $value;
                $byte = 0;
            } else {
                $bit = 1 << $byte;
                if (($mask & $bit) === $bit) {
                    $value += 128;
                }

                $codes[] = $value;
                $byte++;
            }
        }

        return $codes;
    }

    /**
     * Декодирование битового потока
     */
    private static function decodeBinary(array $codes)
    {
        $result = [];
        $dictSize = 256;
        $bits = 8;
        $buffer = 0;
        $bufferLen = 0;

        foreach ($codes as $code) {
            $buffer = ($buffer << 8) + $code;
            $bufferLen += 8;

            while ($bufferLen >= $bits) {
                $bufferLen -= $bits;
                $result[] = $buffer >> $bufferLen;
                $buffer &= (1 << $bufferLen) - 1;
                $dictSize++;
                if ($dictSize >> $bits) {
                    $bits++;
                }
            }
        }

        return $result;
    }

    /**
     * Распаковка LZW (сжатые данные)
     */
    private static function decompressLZW(array $codes)
    {
        $output = '';
        $dict = range("\x00", "\xff");
        $prevWord = '';

        foreach ($codes as $index => $code) {
            if ($code > count($dict) || ($code === count($dict) && $prevWord === '')) return '';
            $entry = $dict[$code] ?? ($prevWord . $prevWord[0]);

            $output .= $entry;

            if ($index > 0) {
                $dict[] = $prevWord . $entry[0];
            }

            $prevWord = $entry;
        }

        return $output;
    }
}

<?php
require_once("include/bittorrent.php");
dbconn();

header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);

if (!isset($CURUSER) || !is_array($CURUSER)) {
    die("Not logged in");
}

$userId = (int)$CURUSER["id"];


$do      = $_POST["action"] ?? "";
$choice  = (int)($_POST["choice"] ?? 0);
$pollId  = (int)($_POST["pollId"] ?? 0);

if ($do === "load") {

    $a_op = blockRows('poll:latest', 300, "SELECT * FROM polls ORDER BY id DESC LIMIT 1")[0] ?? null;
    if ($a_op) {
        $current = (int)$a_op['id'];
        $answer = blockRows("poll:$current:user:$userId", 300,
            "SELECT selection FROM pollanswers WHERE pollid=$current AND userid=$userId LIMIT 1");

        $options = [];
        for ($i = 0; $i < 20; $i++) {
            if (!empty($a_op["option$i"])) {
                $options[$i] = $a_op["option$i"];
            }
        }

        echo "<div id=\"poll_title\">" . htmlspecialchars($a_op["question"]) . "</div>\n";

        if (!$answer) {
            foreach ($options as $op_id => $op_val) {
                echo "<div align=\"left\">
                    <input type=\"radio\" onclick=\"addvote({$op_id})\" name=\"choices\" value=\"{$op_id}\" id=\"opt_{$op_id}\" />
                    <label for=\"opt_{$op_id}\">&nbsp;" . htmlspecialchars($op_val) . "</label>
                </div>\n";
            }

            echo "<div align=\"left\">
                <input type=\"radio\" onclick=\"addvote(255)\" name=\"choices\" value=\"255\" id=\"opt_255\" />
                <label for=\"opt_255\">&nbsp;Пустой голос! Хочу увидеть результаты</label>
            </div>\n";

            echo "<input type=\"hidden\" value=\"\" name=\"choice\" id=\"choice\"/>";
            echo "<input type=\"hidden\" value=\"" . (int)$a_op["id"] . "\" name=\"pollId\" id=\"pollId\"/>";
            echo "<div align=\"center\">
                <input type=\"button\" value=\"Голосовать\" style=\"display:none;\" id=\"vote_b\" onclick=\"vote();\"/>
            </div>";

        } else {
            $r = blockRows("poll:$current:results", 60,
                "SELECT COUNT(*) AS count, selection FROM pollanswers
                 WHERE pollid=$current AND selection < 20 GROUP BY selection");

            $total = 0;
            $votes = [];
            foreach ($r as $a) {
                $total += $a["count"];
                $votes[$a["selection"]] = (int)$a["count"];
            }

            $results = [];
            foreach ($options as $k => $op) {
                $results[] = [(int)($votes[$k] ?? 0), $op];
            }

            usort($results, function ($a, $b) {
                return $b[0] <=> $a[0];
            });

            // Таблица результатов без видимой рамки
            echo "<table width=\"100%\" border=\"0\" cellspacing=\"0\" cellpadding=\"2\" id=\"results\" class=\"results\" style=\"border:none; border-collapse: collapse;\">";
            $i = 0;
            foreach ($results as $result) {
                $percent = $total > 0 ? ($result[0] / $total * 100) : 0;
                echo "<tr>
                    <td align=\"left\" width=\"40%\" style=\"border:none;\">" . htmlspecialchars($result[1]) . "</td>
                    <td align=\"left\" width=\"60%\" valign=\"middle\" style=\"border:none;\">
                        <div class=\"bar" . ($i === 0 ? "max" : "") . "\" name=\"{$percent}\" id=\"poll_result\">&nbsp;</div>
                    </td>
                    <td style=\"border:none;\">&nbsp;<b><nobr>" . number_format($percent, 2) . "% ({$result[0]})</nobr></b></td>
                </tr>\n";
                $i++;
            }
            echo "</table>";

            $modop = "<b>[</b><a href=\"makepoll.php?action=edit&pollid={$a_op['id']}&returnto=main\">Редактировать</a><b>]</b> - <b>[</b><a href=\"makepoll.php?action=delete&pollid={$a_op['id']}&returnto=main\">Удалить</a><b>]</b>";

            echo "<div align=\"center\"><b>Голосов</b> : {$total}</div><br>";
            echo "<div align=\"right\">" . (get_user_class() >= UC_MODERATOR ? $modop : "") . "</div>";
        }

    } else {
        echo "Нет опросов";
    }

} elseif ($do === "vote") {

    if ($pollId === 0) {
        echo json_encode(["status" => 0, "msg" => "Произошла ошибка. Ваш голос не был принят."]);
        exit;
    }

    $check = mysqli_fetch_row(sql_query("
        SELECT count(id)
        FROM pollanswers
        WHERE pollid = {$pollId} AND userid = {$userId}
    "))[0];

    if ($check == 0) {
        sql_query("
            INSERT INTO pollanswers VALUES (0, {$pollId}, {$userId}, {$choice})
        ") or sqlerr(__FILE__, __LINE__);

        if (mysqli_affected_rows($mysqli) !== 1) {
            echo json_encode(["status" => 0, "msg" => "Ошибка при засчитывании голоса, попробуйте еще раз"]);
        } else {
            echo json_encode(["status" => 1]);
        }

        forgetBlocks("poll:$pollId:results", "poll:$pollId:user:$userId");

    } else {
        echo json_encode(["status" => 0, "msg" => "Двойной голос"]);
    }
}

?>
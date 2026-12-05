<?php

$files = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$result = [];
foreach ($files as $path => $source) {
    $offset = 0;
    $comments = [];
    foreach (token_get_all($source) as $token) {
        $text = is_array($token) ? $token[1] : $token;
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            $comments[] = ['start' => $offset, 'end' => $offset + strlen($text)];
        }
        $offset += strlen($text);
    }
    $result[$path] = $comments;
}
echo json_encode($result, JSON_THROW_ON_ERROR);

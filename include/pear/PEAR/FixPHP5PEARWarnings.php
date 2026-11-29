<?php
if ($skipmsg) {
    //olfak$a = &new $ec($code, $mode, $options, $userinfo);
    $a = new $ec($code, $mode, $options, $userinfo);
} else {
    //olfak$a = &new $ec($message, $code, $mode, $options, $userinfo);
    $a = new $ec($message, $code, $mode, $options, $userinfo);
}
?>

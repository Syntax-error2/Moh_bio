<?php
function hrisVerify($plain,$stored){
    return password_verify($plain,$stored) || hash_equals('a1Bz20ydqelm8m1wql'.md5($plain),$stored);
}

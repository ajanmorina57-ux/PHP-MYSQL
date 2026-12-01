<?php
    $age = 16;
    $allowed_age = 18;
    $citizenship = "Kosovo";
    if (($age >= $allowed_age) && ($citizenship == "Kosovo")) {
        echo "You are $age old and eligible to vote.";
    } else {
        echo "You are $age old and not eligible to vote.";
    }

    $a = 50;
    $b = 10;
    if ($a == $b){
        echo "yes";
    } else {
        echo "no";
        
    }
?>
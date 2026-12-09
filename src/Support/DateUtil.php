<?php

namespace App\Support;

class DateUtil
{
    public static function today(): string
    {
        return (new \DateTime('now'))->format('Y-m-d');
    }
}

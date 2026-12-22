<?php

/** RM1,234.50, with a real minus sign for negative amounts. */
function rm(float|string|null $amount): string
{
    $amount = round((float) $amount, 2);

    return ($amount < 0 ? '−' : '').'RM'.number_format(abs($amount), 2);
}

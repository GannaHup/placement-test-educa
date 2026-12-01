<?php

function rupiah($amount): string
{
    return 'Rp ' . number_format((int) $amount, 0, ',', '.');
}

function local_date(string $date): string
{
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y, H:i');
}

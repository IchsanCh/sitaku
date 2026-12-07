<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat ada yang mencoba membalas / mengubah status tiket yang sudah Resolved.
 * Resolved itu final: percakapan terkunci dan tiket tidak bisa dibuka kembali.
 */
class TicketResolvedException extends RuntimeException
{
    public function __construct(string $message = 'Tiket ini sudah Resolved. Percakapan ditutup dan tidak bisa dibuka kembali.')
    {
        parent::__construct($message);
    }
}
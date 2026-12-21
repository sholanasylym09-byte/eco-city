<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class Letter extends Mailable
{
    public function __construct(public string $bodyText) {}

    public function build()
    {
        return $this->subject('Новости EcoCity')->view('letter');
    }
}

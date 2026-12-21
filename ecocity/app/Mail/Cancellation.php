<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class Cancellation extends Letter implements ShouldQueue
{
    use Queueable;
}

<?php

namespace App\Services;

use RuntimeException;

/** A status change that isn't allowed; the message can be shown to the user, the code is the HTTP status. */
class StatusChangeException extends RuntimeException
{
}

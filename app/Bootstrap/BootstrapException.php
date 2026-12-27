<?php

declare(strict_types=1);

namespace App\Bootstrap;

use RuntimeException;

/** The project files or its environment are not valid. Messages carry names, never values. */
final class BootstrapException extends RuntimeException
{
}

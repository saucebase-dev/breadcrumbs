<?php

namespace Saucebase\Breadcrumbs\Exceptions;

/**
 * Exception thrown if the user attempts to register two breadcrumbs with the same name.
 */
class DuplicateBreadcrumbException extends \RuntimeException
{
    public function __construct(string $name)
    {
        parent::__construct("Breadcrumb name \"{$name}\" has already been registered");
    }
}

<?php

namespace Saucebase\Breadcrumbs\Exceptions;

/**
 * Exception thrown if the user attempts to generate breadcrumbs for a page that is not registered.
 */
class InvalidBreadcrumbException extends \RuntimeException
{
    private bool $isRouteBound = false;

    public function __construct(string $name)
    {
        parent::__construct("Breadcrumb not found with name \"{$name}\"");
    }

    public function setIsRouteBound(): void
    {
        $this->isRouteBound = true;
    }

    public function isRouteBound(): bool
    {
        return $this->isRouteBound;
    }
}

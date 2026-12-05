<?php
declare(strict_types=1);

namespace Base\Navigation;

/** Consumer-owned named routes, independent of the classic MVC router. */
interface PathGenerator
{
    public function __invoke(?string $route,array $params=[],array $options=[]):string;
}

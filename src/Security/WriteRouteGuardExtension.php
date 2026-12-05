<?php

declare(strict_types=1);

namespace App\Security;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `write_guard_patterns()` for the click handler in base.html.twig; see WriteRouteGuard. */
final class WriteRouteGuardExtension extends AbstractExtension
{
    public function __construct(private readonly WriteRouteGuard $guard)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('write_guard_patterns', $this->guard->pathPatterns(...))];
    }
}

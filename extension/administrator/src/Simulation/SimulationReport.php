<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation;

/** This type cannot express a grant of effective access. */
final class SimulationReport
{
    public readonly bool $draftMatch;
    public readonly bool $effectiveAccess;

    public function __construct(public readonly array $checks)
    {
        $this->draftMatch = $checks !== [] && array_reduce($checks, static fn (bool $ok, mixed $value): bool => $ok && $value === true, true);
        $this->effectiveAccess = false;
    }

    public static function rejected(string $reason): self
    {
        return new self([$reason => false]);
    }
}

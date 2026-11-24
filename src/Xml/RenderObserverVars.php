<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Xml;

/**
 * Variables of an observer's execute() before its element check, by name: those that hold
 * the observer or its event, the rendered block, and the element name.
 */
final class RenderObserverVars
{
    /** @var array<string, true> */
    public array $observers;

    /** @var array<string, true> */
    public array $blocks = [];

    /** @var array<string, true> */
    public array $names = [];

    public function __construct(string $observer)
    {
        $this->observers = [$observer => true];
    }
}

<?php

declare(strict_types=1);

namespace AsymmetricVisibilityVarAnnotation;

class AsymmetricVisibilityVarAnnotation
{
    /** @var array<string, mixed> */
    private(set) array $privateSet = [];

    /** @var list<string> */
    protected(set) array $protectedSet = [];

    /** @var list<string> */
    public(set) array $publicSet = [];

    /** @var list<string> */
    public private(set) array $withLeadingVisibility = [];

    /** @var list<string> */
    #[Deprecated]
    private(set) array $behindAnAttribute = [];

    /** @var list<string> */
    private array $plainProperty = [];

    public function inlineAnnotationsAreStillChecked(): void
    {
        /** @var list<string> */
        $missingVariableName = $this->privateSet;

        /** @var list<string> $documented */
        $documented = $this->privateSet;
    }
}

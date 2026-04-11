<?php

declare(strict_types=1);

namespace PropertyHooks;

class PropertyHooks
{
    public function __construct(private string $first, private string $last)
    {
    }

    public string $fullName {
        get {
            return $this->first . ' ' . $this->last;
        }
    }

    public string $uppercaseName {
        get {
            return strtoupper($this->uppercaseName);
        }
        set(string $value) {
            $this->uppercaseName = strtolower($value);
        }
    }

    public int $number {
        get {
            return $this->number + 1;
        }
        set(int $value) {
            $this->number = $value - 1;
        }
    }

    public int $oneline {
        get {
            return $this->oneline + 1;
        }
        set(int $value) {
            $this->oneline = $value - 1;
        }
    }
}

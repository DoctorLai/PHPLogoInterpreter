<?php

class Storage
{
    private array $_pairs = [];

    public function __construct(iterable $pairs = [])
    {
        $this->Storage($pairs);
    }

    /** Retained for callers that explicitly initialized an existing store. */
    public function Storage(iterable $pairs = []): void
    {
        foreach ($pairs as $name => $value) {
            $this->setVar($name, $value);
        }
    }

    public function getSize(): int
    {
        return count($this->_pairs);
    }

    public function keys(): array
    {
        return array_keys($this->_pairs);
    }

    public function values(): array
    {
        return array_values($this->_pairs);
    }

    public function isVar(string|int $name): bool
    {
        return array_key_exists($name, $this->_pairs);
    }

    public function getVar(string|int $name): mixed
    {
        return $this->_pairs[$name] ?? null;
    }

    public function delVar(string|int $name): void
    {
        unset($this->_pairs[$name]);
    }

    public function setVar(string|int $name, mixed $value): void
    {
        $this->delVar($name);
        if ($value !== null) {
            $this->_pairs[$name] = $value;
        }
    }

    public function _setVar(string|int $name, mixed $value): void
    {
        if ($name) {
            $this->delVar($name);
            $this->_pairs[$name] = $value;
        }
    }

    public function getAll(): array
    {
        return $this->_pairs;
    }

    public function _print(): void
    {
        print_r($this->_pairs);
    }

    public function toQs(): string
    {
        return $this->queryString('&amp;');
    }

    public function toQs2(): string
    {
        return $this->queryString('&');
    }

    private function queryString(string $separator): string
    {
        $parts = [];
        foreach ($this->_pairs as $key => $value) {
            $key = urlencode(trim((string) $key));
            $value = urlencode(trim((string) $value));
            if ($key !== '' && $value !== '') {
                $parts[] = "$key=$value";
            }
        }

        return '?' . implode($separator, $parts);
    }
}

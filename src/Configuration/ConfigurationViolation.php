<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Configuration;

/**
 * One problem found in a configuration, located by the path of the faulty key.
 *
 * Paths use dots for keys and brackets for list indexes, e.g. "fields[3].steps[1].options.decimal_separator".
 */
final readonly class ConfigurationViolation
{
    /**
     * @param array<string, scalar|null> $parameters
     */
    public function __construct(
        public string $path,
        public ConfigurationViolationCode $code,
        public string $message,
        public array $parameters = [],
    ) {
    }

    /**
     * Returns a copy of the violation located under the given path prefix.
     */
    public function withPathPrefix(string $prefix): self
    {
        return new self(self::joinPath($prefix, $this->path), $this->code, $this->message, $this->parameters);
    }

    /**
     * Joins two path segments: "a" + "b" gives "a.b", "a" + "[0]" gives "a[0]".
     */
    public static function joinPath(string $prefix, string $path): string
    {
        if ('' === $prefix) {
            return $path;
        }

        if ('' === $path) {
            return $prefix;
        }

        return str_starts_with($path, '[') ? $prefix.$path : $prefix.'.'.$path;
    }
}

<?php

/*
 * This file is part of package ang3/php-etl-engine
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\ETL\Exception;

use Ang3\Component\ETL\Configuration\ConfigurationViolation;
use Ang3\Component\ETL\Contract\Enum\ErrorStage;
use Ang3\Component\ETL\Contract\Enum\EtlErrorCode;
use Webmozart\Assert\Assert;

/**
 * Thrown when a configuration is invalid. Carries every violation found, not only the first one.
 */
final class InvalidConfigurationException extends TechnicalEtlException implements StagedExceptionInterface
{
    /**
     * @param list<ConfigurationViolation> $violations
     */
    public function __construct(
        private readonly array $violations,
        ?string $message = null,
        ?\Throwable $previous = null,
    ) {
        Assert::notEmpty($violations, 'An invalid configuration exception requires at least one violation.');

        parent::__construct(
            message: $message ?? self::buildMessage($violations),
            errorCode: EtlErrorCode::InvalidConfiguration,
            errorParameters: [
                'violations' => \count($violations),
            ],
            previous: $previous,
        );
    }

    /**
     * @return list<ConfigurationViolation>
     */
    public function violations(): array
    {
        return $this->violations;
    }

    /**
     * Returns a copy of the exception whose violations are located under the given path prefix.
     */
    public function withPathPrefix(string $prefix): self
    {
        return new self(array_map(
            static fn (ConfigurationViolation $violation): ConfigurationViolation => $violation->withPathPrefix($prefix),
            $this->violations,
        ), previous: $this->getPrevious());
    }

    public function stage(): ErrorStage
    {
        return ErrorStage::Configuration;
    }

    /**
     * @param list<ConfigurationViolation> $violations
     */
    private static function buildMessage(array $violations): string
    {
        $lines = array_map(
            static fn (ConfigurationViolation $violation): string => '' === $violation->path
                ? $violation->message
                : sprintf('%s: %s', $violation->path, $violation->message),
            $violations,
        );

        return sprintf("Invalid configuration:\n- %s", implode("\n- ", $lines));
    }
}

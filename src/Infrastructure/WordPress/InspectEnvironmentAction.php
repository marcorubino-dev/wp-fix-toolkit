<?php

namespace MWS\WPFixToolkit\Infrastructure\WordPress;

use InvalidArgumentException;
use Throwable;
use MWS\WPFixToolkit\Domain\Actions\ActionDefinition;
use MWS\WPFixToolkit\Domain\Actions\ActionRiskLevel;
use MWS\WPFixToolkit\Domain\Actions\ActionReversibility;
use MWS\WPFixToolkit\Domain\Context\ActionContext;
use MWS\WPFixToolkit\Domain\Contracts\FixActionInterface;
use MWS\WPFixToolkit\Domain\Results\ExecutionResult;
use MWS\WPFixToolkit\Domain\Results\ValidationResult;
use MWS\WPFixToolkit\Domain\Results\VerificationResult;

/**
 * Read-only WordPress environment inspection action.
 *
 * The optional reader keeps the action independently testable. Production
 * integrations should omit it and use the native WordPress APIs.
 */
final class InspectEnvironmentAction implements FixActionInterface
{
    private $environment_reader;

    public function __construct($environment_reader = null)
    {
        if ($environment_reader !== null && !is_callable($environment_reader)) {
            throw new InvalidArgumentException('Environment reader must be callable.');
        }

        $this->environment_reader = $environment_reader;
    }

    public function get_definition(): ActionDefinition
    {
        return new ActionDefinition(
            'mws/inspect-environment',
            '1.0.0',
            'Inspect WordPress environment',
            'Collects a minimal read-only snapshot of WordPress and PHP runtime versions and site configuration.',
            ActionRiskLevel::LOW,
            array('manage_options'),
            ActionReversibility::NOT_APPLICABLE
        );
    }

    public function validate(ActionContext $context): ValidationResult
    {
        if (count($context->get_parameters()) !== 0) {
            return ValidationResult::blocked(array());
        }

        if ($this->environment_reader === null
            && (!function_exists('get_bloginfo') || !function_exists('is_multisite') || !function_exists('get_option'))) {
            return ValidationResult::blocked(array());
        }

        return ValidationResult::valid();
    }

    public function execute(ActionContext $context): ExecutionResult
    {
        try {
            $snapshot = $this->environment_reader !== null
                ? call_user_func($this->environment_reader)
                : $this->read_wordpress_environment();

            if (!$this->is_valid_snapshot($snapshot)) {
                return new ExecutionResult(
                    ExecutionResult::UNKNOWN,
                    'environment.snapshot_invalid',
                    'The environment reader returned an invalid snapshot; no site changes were made.',
                    array(),
                    false
                );
            }

            return new ExecutionResult(
                ExecutionResult::SUCCEEDED,
                'environment.inspected',
                'The WordPress environment was inspected without modifying the site.',
                array('snapshot' => $snapshot),
                false
            );
        } catch (Throwable $exception) {
            return new ExecutionResult(
                ExecutionResult::UNKNOWN,
                'environment.inspection_failed',
                'The environment could not be inspected reliably; no site changes were made.',
                array('exception' => get_class($exception)),
                false
            );
        }
    }

    public function verify(ActionContext $context, ExecutionResult $result): VerificationResult
    {
        $metadata = $result->get_metadata();
        $snapshot = isset($metadata['snapshot']) ? $metadata['snapshot'] : null;

        if ($result->get_status() !== ExecutionResult::SUCCEEDED
            || $result->has_modified_site()
            || !$this->is_valid_snapshot($snapshot)) {
            return new VerificationResult(
                VerificationResult::FAILED,
                'environment.verification_failed',
                'The inspection result was incomplete or reported an unexpected site modification.'
            );
        }

        return new VerificationResult(
            VerificationResult::PASSED,
            'environment.snapshot_verified',
            'The environment snapshot contains the expected fields and reports no site modifications.',
            array('fields' => array_keys($snapshot), 'modified' => false)
        );
    }

    private function read_wordpress_environment()
    {
        return array(
            'wordpress_version' => (string) get_bloginfo('version'),
            'php_version' => PHP_VERSION,
            'multisite' => (bool) is_multisite(),
            'timezone' => (string) get_option('timezone_string', ''),
        );
    }

    private function is_valid_snapshot($snapshot)
    {
        if (!is_array($snapshot)) {
            return false;
        }

        return isset($snapshot['wordpress_version'])
            && is_string($snapshot['wordpress_version'])
            && $snapshot['wordpress_version'] !== ''
            && isset($snapshot['php_version'])
            && is_string($snapshot['php_version'])
            && $snapshot['php_version'] !== ''
            && array_key_exists('multisite', $snapshot)
            && is_bool($snapshot['multisite'])
            && array_key_exists('timezone', $snapshot)
            && is_string($snapshot['timezone']);
    }
}

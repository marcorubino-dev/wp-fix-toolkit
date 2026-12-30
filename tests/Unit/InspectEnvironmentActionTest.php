<?php

namespace MWS\WPFixToolkit\Tests\Unit;

use MWS\WPFixToolkit\Domain\Context\ActionContext;
use MWS\WPFixToolkit\Domain\Results\ExecutionResult;
use MWS\WPFixToolkit\Domain\Results\VerificationResult;
use MWS\WPFixToolkit\Infrastructure\WordPress\InspectEnvironmentAction;
use PHPUnit\Framework\TestCase;

final class InspectEnvironmentActionTest extends TestCase
{
    private function context(array $parameters = array())
    {
        return new ActionContext(
            '123e4567-e89b-12d3-a456-426614174000',
            'mws/inspect-environment',
            '1.0.0',
            7,
            $parameters,
            1700000000
        );
    }

    public function test_inspects_environment_without_modifying_site()
    {
        $snapshot = array(
            'wordpress_version' => '6.7.1',
            'php_version' => '8.3.0',
            'multisite' => false,
            'timezone' => 'America/Argentina/Cordoba',
        );
        $action = new InspectEnvironmentAction(function () use ($snapshot) {
            return $snapshot;
        });

        $this->assertTrue($action->validate($this->context())->is_valid());

        $execution = $action->execute($this->context());
        $verification = $action->verify($this->context(), $execution);

        $this->assertSame(ExecutionResult::SUCCEEDED, $execution->get_status());
        $this->assertSame($snapshot, $execution->get_metadata()['snapshot']);
        $this->assertFalse($execution->has_modified_site());
        $this->assertSame(VerificationResult::PASSED, $verification->get_status());
    }

    public function test_rejects_unexpected_parameters()
    {
        $action = new InspectEnvironmentAction(function () {
            return array();
        });

        $this->assertFalse($action->validate($this->context(array('unexpected' => true)))->is_valid());
    }

    public function test_marks_invalid_snapshot_as_unknown()
    {
        $action = new InspectEnvironmentAction(function () {
            return array('wordpress_version' => array('invalid'));
        });

        $execution = $action->execute($this->context());

        $this->assertSame(ExecutionResult::UNKNOWN, $execution->get_status());
        $this->assertFalse($execution->has_modified_site());
    }

    public function test_marks_reader_exception_as_unknown()
    {
        $action = new InspectEnvironmentAction(function () {
            throw new \RuntimeException('Internal details must not leak.');
        });

        $execution = $action->execute($this->context());

        $this->assertSame(ExecutionResult::UNKNOWN, $execution->get_status());
        $this->assertSame('environment.inspection_failed', $execution->get_code());
        $this->assertStringNotContainsString('Internal details', $execution->get_message());
    }

    public function test_rejects_unverified_or_modified_execution_result()
    {
        $action = new InspectEnvironmentAction(function () {
            return array();
        });
        $execution = new ExecutionResult(
            ExecutionResult::SUCCEEDED,
            'environment.inspected',
            'Unexpected modification.',
            array('snapshot' => array(
                'wordpress_version' => '6.7.1',
                'php_version' => '8.3.0',
                'multisite' => false,
                'timezone' => '',
            )),
            true
        );

        $verification = $action->verify($this->context(), $execution);

        $this->assertSame(VerificationResult::FAILED, $verification->get_status());
    }
}

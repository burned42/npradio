<?php

declare(strict_types=1);

namespace Tests\Functional\Command;

use Codeception\Attribute\Examples;
use Codeception\Example;
use InvalidArgumentException;
use Tests\Support\FunctionalTester;

final class StreamInfoCommandCest
{
    #[Examples([], ['Metal Only', 'RauteMusik Club', 'HouseTime.FM'], [])]
    #[Examples(['radio-name' => 'TechnoBase.FM'], ['HouseTime.FM', 'HardBase.FM'], ['Metal Only', 'RauteMusik'])]
    #[Examples(
        ['radio-name' => 'TechnoBase.FM', 'stream-name' => 'HouseTime.FM'],
        ['HouseTime.FM'],
        ['HardBase.FM', 'RauteMusik'],
    )]
    public function testCommand(FunctionalTester $I, Example $example): void
    {
        $output = $I->runSymfonyConsoleCommand('app:stream-info', $example[0]);

        foreach ($example[1] as $expectedOutput) {
            $I->assertStringContainsString($expectedOutput, $output);
        }
        foreach ($example[2] as $unexpectedOutput) {
            $I->assertStringNotContainsString($unexpectedOutput, $output);
        }
    }

    #[Examples(['radio-name' => 'foobar'], 'Invalid radio name given: foobar')]
    #[Examples(['radio-name' => 'STAR FM', 'stream-name' => 'foobar'], 'Invalid stream name given')]
    public function testExceptionOnInvalidArguments(FunctionalTester $I, Example $example): void
    {
        $I->expectThrowable(
            new InvalidArgumentException($example[1]),
            fn () => $I->runSymfonyConsoleCommand('app:stream-info', $example[0])
        );
    }
}

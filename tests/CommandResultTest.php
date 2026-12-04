<?php

declare(strict_types=1);

use Base\Command\Command;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\{ArrayInput, InputArgument, InputDefinition, InputInterface, InputOption};
use Symfony\Component\Console\Output\{NullOutput, OutputInterface};

final class CommandResultTest extends TestCase
{
    /** @dataProvider outcomes */
    public function testActionResultIsFinal(?Throwable $failure, int $code, array $events): void
    {
        $command = new class('fixture') extends Command {
            public ?Throwable $failure = null;
            public array $events = [];
            public function invoke(InputInterface $input): int { return $this->execute($input, new NullOutput()); }
            protected function loginAsVirtualUser($login = null) {}
            protected function isExecuting($command) { return false; }
            protected function setCommandExecuting($command) { $this->events[] = 'started'; }
            protected function executeAction(InputInterface $input, OutputInterface $output) { if ($this->failure) throw $this->failure; }
            protected function setCommandMessage($command, $message = self::MESSAGE_SUCCESS) { $this->events[] = 'success'; }
            protected function setCommandExecuted($command) { $this->events[] = 'finished'; }
            protected function setCommandError($command, $message) { $this->events[] = 'failed'; }
            protected function logMessage($message, $messageType = null, $additionalData = []) {}
        };
        $command->failure = $failure;
        $input = new ArrayInput(['command' => 'fixture'], new InputDefinition([
            new InputArgument('command'), new InputOption('no-output'),
        ]));
        self::assertSame($code, $command->invoke($input));
        self::assertSame($events, $command->events);
    }

    public static function outcomes(): array
    {
        return [
            [null, 0, ['started', 'success', 'finished']],
            [new RuntimeException('fixture'), 1, ['started', 'failed']],
            [new TypeError('fixture'), 1, ['started', 'failed']],
        ];
    }
}

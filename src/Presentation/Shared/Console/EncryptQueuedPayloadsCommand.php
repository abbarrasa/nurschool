<?php

namespace Nurschool\Presentation\Shared\Console;

use Nurschool\Application\Shared\Messaging\EncryptLegacyQueuedMessages;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:queue:encrypt-existing', description: 'Encrypt legacy SendGrid and failed queue payloads before starting the upgraded workers.')]
final class EncryptQueuedPayloadsCommand extends Command
{
    public function __construct(private readonly EncryptLegacyQueuedMessages $encryptor)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $encrypted = $this->encryptor->encryptExisting();
        } catch (\JsonException | \UnexpectedValueException) {
            $output->writeln('<error>Queue encryption failed: check the encryption key and message format. No changes were committed.</error>');

            return Command::FAILURE;
        }
        $output->writeln(sprintf('Encrypted %d queued messages.', $encrypted));

        return Command::SUCCESS;
    }
}

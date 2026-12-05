<?php

declare(strict_types=1);

use Base\Services\Transport\Mail;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;

final class LegacyMailArchiveTest extends TestCase
{
    /** @dataProvider deliveries */
    public function testArchiveTracksTransportResult(bool $success, bool $existing): void
    {
        if (!interface_exists(TransportInterface::class)) {
            self::markTestSkipped('Symfony Mailer is an optional transport provided by the application');
        }
        $mail = new class extends Mail {
            public array $created = [];
            public array $updated = [];

            protected function createMailSentRow($data)
            {
                $this->created[] = $data;
                return 27;
            }

            public function updateMailSentRow($id, $data)
            {
                $this->updated[$id] = $data;
            }
        };
        $transport = $this->createMock(TransportInterface::class);
        $attempt = $transport->expects(self::once())->method('send');
        if (!$success) {
            $attempt->willThrowException(new TransportException('fixture failure'));
        }
        $mail->setMailerTransport($transport);
        $mail->setDefaultSender('sender@example.test', 'Nadawca');
        $email = (new Email())->to('first@example.test', 'second@example.test')->subject('Tytuł')->text('Treść');
        try {
            $mail->sendEmail($email, $existing ? ['id' => 28] : ['body' => 'Treść archiwum']);
            self::assertTrue($success);
        } catch (TransportException $error) {
            self::assertFalse($success);
        }

        self::assertSame('Nadawca', $email->getFrom()[0]->getName());
        if ($existing) {
            self::assertSame([], $mail->created);
        } else {
            self::assertSame([['subject' => 'Tytuł', 'body' => 'Treść archiwum',
                'email' => 'first@example.test;second@example.test', 'sender_email' => 'sender@example.test;']], $mail->created);
        }
        self::assertSame($success ? '1' : null, $mail->updated[$existing ? 28 : 27]['is_sent'] ?? null);
    }

    public static function deliveries(): iterable
    {
        yield 'new row' => [true, false];
        yield 'prior row' => [true, true];
        yield 'transport failure' => [false, false];
    }
}

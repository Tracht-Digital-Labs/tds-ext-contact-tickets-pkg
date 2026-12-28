<?php
declare(strict_types=1);

namespace Tds\Ext\ContactTickets\Tests;

use DI\Container;
use PDO;
use PHPUnit\Framework\TestCase;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Tds\Ext\ContactTickets\ContactMailTemplates;
use Tds\Ext\ContactTickets\ContactTicketsModule;
use Tds\Frontend\Contract\Email;
use Tds\Frontend\Contract\Mailer;

/** The confirmation goes to an address nobody verified, so what it may carry and how often is pinned here. */
final class ContactConfirmationTest extends TestCase
{
    private PDO $pdo;

    /** @var list<Email> */
    private array $sent = [];

    private bool $broken = false;

    protected function setUp(): void
    {
        putenv('CONTACT_ADMIN_EMAIL=admin@example.de');
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('CREATE TABLE contact_message (id INTEGER PRIMARY KEY, name TEXT, email TEXT, company TEXT,
            subject TEXT, message TEXT, ip_hash TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    }

    protected function tearDown(): void
    {
        putenv('CONTACT_ADMIN_EMAIL');
    }

    /** @param array<string,string> $extra */
    private function submit(array $extra = []): int
    {
        $record = function (Email $email): void {
            if ($this->broken) {
                throw new \RuntimeException('smtp down');
            }
            $this->sent[] = $email;
        };
        $container = new Container();
        $container->set(PDO::class, $this->pdo);
        $container->set(Mailer::class, new class ($record) implements Mailer {
            public function __construct(private \Closure $record)
            {
            }

            public function send(Email $email): void
            {
                ($this->record)($email);
            }

            public function isConfigured(): bool
            {
                return true;
            }
        });
        $app = AppFactory::createFromContainer($container);
        (new ContactTicketsModule())->register($app);
        return $app->handle((new ServerRequestFactory())->createServerRequest('POST', '/contact')->withParsedBody($extra + [
            'name' => 'SPAMNAME',
            'email' => 'erika@example.de',
            'subject' => 'SPAMSUBJECT',
            'message' => 'SPAMTEXT https://spam.example und noch mehr',
        ]))->getStatusCode();
    }

    /** @return list<Email> */
    private function confirmations(): array
    {
        return array_values(array_filter($this->sent, static fn (Email $e): bool => $e->toEmail !== 'admin@example.de'));
    }

    public function testTheSenderGetsAConfirmationWithNothingFromTheForm(): void
    {
        self::assertSame(201, $this->submit());
        self::assertCount(2, $this->sent, 'admin and sender');
        $mail = $this->confirmations()[0];
        self::assertSame('erika@example.de', $mail->toEmail);
        self::assertSame(ContactMailTemplates::confirmation('de')->subject, $mail->subject);
        self::assertStringNotContainsString('SPAM', serialize($mail));
        self::assertSame([], ContactMailTemplates::confirmation('de')->placeholders);
        self::assertSame([], ContactMailTemplates::confirmation('en')->placeholders);
    }

    public function testAnEnglishFormGetsTheEnglishText(): void
    {
        $this->submit(['lang' => 'en']);
        self::assertSame('contact-tickets:confirmation-en', $this->confirmations()[0]->templateId);
    }

    public function testAnAddressIsConfirmedOnceADay(): void
    {
        $this->submit();
        $this->submit(['email' => 'ERIKA@example.de']);
        self::assertCount(1, $this->confirmations());
        self::assertCount(3, $this->sent, 'the admin hears about every request');

        $this->pdo->exec("UPDATE contact_message SET created_at = datetime('now', '-3 days')");
        $this->submit();
        self::assertCount(2, $this->confirmations());
    }

    public function testAFailedMailDoesNotFailAStoredRequest(): void
    {
        $this->broken = true;
        $log = ini_set('error_log', '/dev/null');
        try {
            self::assertSame(201, $this->submit());
        } finally {
            ini_set('error_log', (string) $log);
        }
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM contact_message')->fetchColumn());
    }
}

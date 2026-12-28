<?php
declare(strict_types=1);

namespace Tds\Ext\ContactTickets\Tests;

use PHPUnit\Framework\TestCase;
use Tds\Ext\ContactTickets\ContactMailTemplates;
use Tds\Frontend\Contract\MailTemplateRenderer;

final class ContactMailTemplatesTest extends TestCase
{
    public function testTheNotificationCarriesTheWholeRequest(): void
    {
        $mail = MailTemplateRenderer::render(ContactMailTemplates::newRequest(), [
            'number' => 7,
            'name' => 'Erika',
            'email' => 'erika@example.de',
            'company' => null,
            'subject' => 'Website',
            'message' => "Erste Zeile\n<b>Zweite</b>",
        ]);
        self::assertSame('Neue Kontaktanfrage #7 von Erika', $mail['subject']);
        self::assertStringContainsString("Erste Zeile\n<b>Zweite</b>", $mail['text']);
        self::assertStringContainsString('&lt;b&gt;Zweite', $mail['html']);
        self::assertStringNotContainsString('Firma', $mail['text'], 'no row for a company nobody gave');
    }
}

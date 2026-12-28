<?php
declare(strict_types=1);

namespace Tds\Ext\ContactTickets;

use Tds\Frontend\Contract\MailPlaceholder;
use Tds\Frontend\Contract\MailTemplate;

/** The default wording of this module's mails; an admin can change it in the panel. */
final class ContactMailTemplates
{
    /** To the admin, for every request the form stores. */
    public static function newRequest(): MailTemplate
    {
        return new MailTemplate(
            'contact-tickets:new',
            'Neue Kontaktanfrage',
            'Geht an die Verwaltung, sobald jemand das Kontaktformular abschickt.',
            'Neue Kontaktanfrage #{{number}} von {{name}}',
            "Über das Kontaktformular ist eine Anfrage eingegangen.\n\n"
                . "> **Name:** {{name}}\n> **E-Mail:** {{email}}\n> **Firma:** {{company}}\n> **Betreff:** {{subject}}\n\n"
                . "{{message}}\n\n"
                . 'Eine Antwort auf diese E-Mail geht direkt an {{name}}.',
            [
                new MailPlaceholder('number', 'Nummer der Anfrage', '128'),
                new MailPlaceholder('name', 'Name des Absenders', 'Erika Muster'),
                new MailPlaceholder('email', 'E-Mail-Adresse des Absenders', 'erika@example.de'),
                new MailPlaceholder('company', 'Firma, falls angegeben', 'Muster GmbH'),
                new MailPlaceholder('subject', 'Betreff, falls angegeben', 'Neue Website'),
                new MailPlaceholder('message', 'Nachricht', "Guten Tag,\n\nwir suchen Unterstützung für unsere neue Website. Wann passt ein kurzes Telefonat?"),
            ],
            'Neue Kontaktanfrage',
        );
    }

    /** To the sender, written by hand in the inbox. */
    public static function reply(): MailTemplate
    {
        return new MailTemplate(
            'contact-tickets:reply',
            'Antwort auf eine Kontaktanfrage',
            'Rahmen um die Antwort, die im Posteingang geschrieben und an den Absender geschickt wird.',
            'Re: {{subject}}',
            '{{message}}',
            [
                new MailPlaceholder('message', 'Die geschriebene Antwort', "Guten Tag Frau Muster,\n\nvielen Dank für Ihre Anfrage. Passt Ihnen Dienstag um 10 Uhr?\n\nMit freundlichen Grüßen\nTracht Digital Solutions", 'body'),
                new MailPlaceholder('subject', 'Betreff der Anfrage', 'Neue Website'),
                new MailPlaceholder('name', 'Name des Absenders', 'Erika Muster'),
            ],
        );
    }
}

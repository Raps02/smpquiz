<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Kirim email lewat API HTTPS Brevo (bukan SMTP).
 *
 * Render paket gratis memblokir port SMTP (25/465/587), jadi email dikirim lewat
 * https://api.brevo.com/v3/smtp/email. Butuh env BREVO_API_KEY dan alamat pengirim
 * (MAIL_FROM_ADDRESS) yang sudah diverifikasi di dasbor Brevo.
 */
class BrevoApiTransport extends AbstractTransport
{
    public function __construct(private readonly ?string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (empty($this->apiKey)) {
            throw new TransportException('BREVO_API_KEY belum diisi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;
        $map = fn (array $addresses) => array_map(
            fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName() ?: null]),
            $addresses
        );

        $payload = array_filter([
            'sender' => $from ? array_filter(['email' => $from->getAddress(), 'name' => $from->getName() ?: null]) : null,
            'to' => $map($email->getTo()),
            'cc' => $email->getCc() ? $map($email->getCc()) : null,
            'bcc' => $email->getBcc() ? $map($email->getBcc()) : null,
            'replyTo' => ($reply = $email->getReplyTo()[0] ?? null) ? ['email' => $reply->getAddress()] : null,
            'subject' => (string) $email->getSubject(),
            'htmlContent' => $email->getHtmlBody() ? (string) $email->getHtmlBody() : null,
            'textContent' => $email->getTextBody() ? (string) $email->getTextBody() : null,
        ]);

        $response = Http::withHeaders(['api-key' => $this->apiKey, 'accept' => 'application/json'])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            // Isi respons Brevo tidak memuat kunci API; aman dicatat untuk diagnosis.
            throw new TransportException('Brevo menolak email: HTTP '.$response->status().' '.mb_substr($response->body(), 0, 300));
        }
    }

    public function __toString(): string
    {
        return 'brevo+api://default';
    }
}

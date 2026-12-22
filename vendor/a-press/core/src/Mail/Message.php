<?php

declare(strict_types=1);

namespace APress\Core\Mail;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Courriel UTF-8, en texte brut ou en deux versions (texte et HTML).
 *
 * Les en-têtes sont vérifiés à la construction : une adresse invalide ou un
 * saut de ligne dans le sujet (injection d'en-têtes, « Bcc: ») est refusé.
 * Le corps part en base64 : aucun caractère ne peut y être interprété par
 * le serveur, pas même un point seul en début de ligne.
 */
final class Message
{
    /**
     * @param list<string> $to
     */
    public function __construct(
        public readonly string $from,
        public readonly array $to,
        public readonly string $subject,
        public readonly string $text,
        public readonly ?string $replyTo = null,
        public readonly ?string $html = null,
        public readonly string $fromName = '',
        /** Nom du premier destinataire. */
        public readonly string $toName = '',
    ) {
        if ($to === []) {
            throw new InvalidArgumentException('Un courriel a au moins un destinataire.');
        }
        foreach ([$from, ...$to, ...($replyTo !== null ? [$replyTo] : [])] as $address) {
            if (!self::isAddress($address)) {
                throw new InvalidArgumentException('Adresse de courriel invalide.');
            }
        }
        if (preg_match('/[\r\n]/', $subject) === 1) {
            throw new InvalidArgumentException('Le sujet ne peut pas contenir de saut de ligne.');
        }
        if (preg_match('/[\r\n\0]/', $fromName . $toName) === 1) {
            throw new InvalidArgumentException('Un nom ne peut pas contenir de saut de ligne.');
        }
    }

    public static function isAddress(string $address): bool
    {
        return preg_match('/[\r\n<>,;\s]/', $address) !== 1
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function toMime(DateTimeImmutable $date, string $messageId): string
    {
        $headers = [
            'From' => self::mailbox($this->from, $this->fromName),
            'To' => implode(', ', [self::mailbox($this->to[0], $this->toName), ...array_slice($this->to, 1)]),
        ];
        if ($this->replyTo !== null) {
            $headers['Reply-To'] = $this->replyTo;
        }
        $headers += [
            'Subject' => self::encodeHeader($this->subject),
            'Date' => $date->format(DATE_RFC2822),
            'Message-ID' => $messageId,
            'MIME-Version' => '1.0',
        ];
        $boundary = 'apress-' . substr(hash('sha256', $messageId), 0, 32);
        $headers += $this->html === null ? self::partHeaders('text/plain') : [
            'Content-Type' => "multipart/alternative;\r\n boundary=\"" . $boundary . '"',
        ];

        if ($this->html === null) {
            return self::lines($headers) . "\r\n" . self::encodeBody($this->text);
        }

        // Le texte d'abord : le lecteur affiche la dernière version qu'il sait lire.
        $body = '';
        foreach (['text/plain' => $this->text, 'text/html' => $this->html] as $type => $content) {
            $body .= '--' . $boundary . "\r\n" . self::lines(self::partHeaders($type)) . "\r\n" . self::encodeBody($content);
        }

        return self::lines($headers) . "\r\n" . $body . '--' . $boundary . "--\r\n";
    }

    /**
     * @return array<string, string>
     */
    private static function partHeaders(string $type): array
    {
        return ['Content-Type' => $type . '; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
    }

    /**
     * @param array<string, string> $headers
     */
    private static function lines(array $headers): string
    {
        $lines = '';
        foreach ($headers as $name => $value) {
            $lines .= $name . ': ' . $value . "\r\n";
        }

        return $lines;
    }

    private static function encodeBody(string $content): string
    {
        return chunk_split(base64_encode((string) preg_replace('/\r\n|\r|\n/', "\r\n", $content)), 76, "\r\n");
    }

    private static function mailbox(string $address, string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return $address;
        }

        if (preg_match('/^[\x20-\x7e]{1,60}$/', $name) === 1) {
            return '"' . addcslashes($name, '"\\') . "\" <" . $address . '>';
        }

        // Longue adresse : à la ligne suivante, l'en-tête reste sous 78 caractères.
        return self::encodeHeader($name) . "\r\n <" . $address . '>';
    }

    private static function encodeHeader(string $value): string
    {
        if (preg_match('/^[\x20-\x7e]{0,60}$/', $value) === 1) {
            return $value;
        }
        $encoded = iconv_mime_encode('Subject', $value, [
            'scheme' => 'B',
            'input-charset' => 'UTF-8',
            'output-charset' => 'UTF-8',
            'line-length' => 76,
            'line-break-chars' => "\r\n",
        ]);
        if ($encoded === false) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }

        return substr($encoded, strlen('Subject: '));
    }
}

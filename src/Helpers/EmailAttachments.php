<?php

namespace NextDeveloper\Communication\Helpers;

use InvalidArgumentException;

/**
 * File attachments of an outgoing email, shared by the channels that send through a mailbox API
 * (Gmail, Microsoft 365).
 *
 * A channel message may carry `attachments`: a list of
 *   ['filename' => 'Q-2026-000123.pdf', 'content' => <raw bytes>, 'mime_type' => 'application/pdf']
 * `content_base64` may be given instead of `content`. `mime_type` defaults to application/octet-stream.
 */
class EmailAttachments
{
    /**
     * Normalises the attachments of a channel message: every entry gets a safe filename, its raw bytes and a
     * MIME type. Throws when an entry has no content or no filename, so a broken attachment is never dropped
     * silently (the customer would get the email without the document).
     *
     * @param  mixed  $attachments  the message's `attachments` value
     * @return array<int, array{filename: string, content: string, mime_type: string}>
     */
    public static function normalize(mixed $attachments): array
    {
        if (empty($attachments)) {
            return [];
        }

        if (! is_array($attachments)) {
            throw new InvalidArgumentException('Email attachments must be a list.');
        }

        $normalized = [];

        foreach (array_values($attachments) as $index => $attachment) {
            if (! is_array($attachment)) {
                throw new InvalidArgumentException("Email attachment #{$index} is not valid.");
            }

            $content = $attachment['content'] ?? null;

            if ($content === null && isset($attachment['content_base64'])) {
                $content = base64_decode((string) $attachment['content_base64'], true);

                if ($content === false) {
                    throw new InvalidArgumentException("Email attachment #{$index} is not valid base64.");
                }
            }

            $filename = self::safeFilename((string) ($attachment['filename'] ?? ''));

            if ($content === null || $content === '' || $filename === '') {
                throw new InvalidArgumentException("Email attachment #{$index} needs a filename and content.");
            }

            $mimeType = (string) ($attachment['mime_type'] ?? '');

            $normalized[] = [
                'filename' => $filename,
                'content' => (string) $content,
                'mime_type' => preg_match('#^[\w.+-]+/[\w.+-]+$#', $mimeType) ? $mimeType : 'application/octet-stream',
            ];
        }

        return $normalized;
    }

    /**
     * The `to` of a channel message as a list of addresses: it may be one address, a comma separated string or a
     * list (an email to several people).
     *
     * @return array<int, string>
     */
    public static function recipients(mixed $to): array
    {
        $list = is_array($to) ? $to : explode(',', (string) $to);

        return array_values(array_filter(array_map(fn ($address) => trim((string) $address), $list), fn ($address) => $address !== ''));
    }

    /**
     * Total size of the attachments in bytes.
     *
     * @param  array<int, array{content: string}>  $attachments
     */
    public static function totalBytes(array $attachments): int
    {
        return array_sum(array_map(fn ($attachment) => strlen($attachment['content']), $attachments));
    }

    /**
     * Builds the RFC 2822 message Gmail's users.messages.send takes as `raw`: an HTML body, plus a
     * multipart/mixed envelope with one base64 part per attachment when there are any.
     *
     * @param  array<int, string>  $cc
     * @param  array<int, array{filename: string, content: string, mime_type: string}>  $attachments
     */
    public static function buildMime(string $from, string $to, string $subject, string $html, array $cc = [], array $attachments = []): string
    {
        $headers = 'From: '.self::headerValue($from)."\r\n";
        $headers .= 'To: '.self::headerValue($to)."\r\n";

        if (! empty($cc)) {
            $headers .= 'Cc: '.self::headerValue(implode(', ', $cc))."\r\n";
        }

        $headers .= 'Subject: '.self::encodeHeader($subject)."\r\n";
        $headers .= "MIME-Version: 1.0\r\n";

        $htmlPart = "Content-Type: text/html; charset=utf-8\r\n"
            ."Content-Transfer-Encoding: base64\r\n\r\n"
            .chunk_split(base64_encode($html), 76, "\r\n");

        if (empty($attachments)) {
            return $headers.$htmlPart;
        }

        $boundary = 'nd_'.bin2hex(random_bytes(12));

        $raw = $headers."Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n\r\n";
        $raw .= "--{$boundary}\r\n".$htmlPart;

        foreach ($attachments as $attachment) {
            $name = self::encodeHeader($attachment['filename']);

            $raw .= "--{$boundary}\r\n";
            $raw .= "Content-Type: {$attachment['mime_type']}; name=\"{$name}\"\r\n";
            $raw .= "Content-Disposition: attachment; filename=\"{$name}\"\r\n";
            $raw .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $raw .= chunk_split(base64_encode($attachment['content']), 76, "\r\n");
        }

        return $raw."--{$boundary}--\r\n";
    }

    /**
     * RFC 2047 encoded-word for non-ASCII header text; plain ASCII stays readable.
     */
    public static function encodeHeader(string $value): string
    {
        $value = self::headerValue($value);

        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?'.base64_encode($value).'?=' : $value;
    }

    /**
     * Header values must never carry line breaks: a CR/LF would let a recipient or subject inject headers.
     */
    private static function headerValue(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }

    private static function safeFilename(string $filename): string
    {
        $filename = basename(str_replace('\\', '/', $filename));

        return trim(preg_replace('/[\x00-\x1F\x7F"]/', '', $filename) ?? '');
    }
}

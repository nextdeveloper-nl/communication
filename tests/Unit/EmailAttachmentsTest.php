<?php

namespace NextDeveloper\Tests\Unit;

use InvalidArgumentException;
use NextDeveloper\Communication\Helpers\EmailAttachments;
use PHPUnit\Framework\TestCase;

class EmailAttachmentsTest extends TestCase
{
    public function test_no_attachments_builds_a_plain_html_message(): void
    {
        $raw = EmailAttachments::buildMime('me', 'buyer@example.com', 'Your quote', '<p>Hello</p>');

        $this->assertStringContainsString("Content-Type: text/html; charset=utf-8\r\n", $raw);
        $this->assertStringNotContainsString('multipart/mixed', $raw);
        $this->assertStringContainsString(base64_encode('<p>Hello</p>'), $raw);
    }

    public function test_attachments_build_a_multipart_message_with_the_file(): void
    {
        $pdf = "%PDF-1.7\n".random_bytes(2000);
        $files = EmailAttachments::normalize([['filename' => 'Q-2026-000123.pdf', 'content' => $pdf, 'mime_type' => 'application/pdf']]);

        $raw = EmailAttachments::buildMime('me', 'buyer@example.com', 'Teklifiniz – Q-2026-000123', '<p>Merhaba</p>', ['cc@example.com'], $files);

        $this->assertMatchesRegularExpression('/Content-Type: multipart\/mixed; boundary="(nd_[0-9a-f]+)"/', $raw);
        preg_match('/boundary="(nd_[0-9a-f]+)"/', $raw, $match);
        $boundary = $match[1];

        $this->assertSame(3, substr_count($raw, "--{$boundary}"), 'html part, file part, closing boundary');
        $this->assertStringContainsString("--{$boundary}--\r\n", $raw);
        $this->assertStringContainsString("Cc: cc@example.com\r\n", $raw);
        $this->assertStringContainsString('Subject: =?UTF-8?B?'.base64_encode('Teklifiniz – Q-2026-000123').'?=', $raw);
        $this->assertStringContainsString('Content-Disposition: attachment; filename="Q-2026-000123.pdf"', $raw);

        //  The file part decodes back to the exact bytes
        $filePart = explode("--{$boundary}", $raw)[2];
        $encoded = substr($filePart, strpos($filePart, "\r\n\r\n") + 4);
        $this->assertSame($pdf, base64_decode(str_replace("\r\n", '', $encoded)));
    }

    public function test_header_values_cannot_inject_headers(): void
    {
        $raw = EmailAttachments::buildMime('me', "buyer@example.com\r\nBcc: evil@example.com", "Hi\r\nBcc: evil@example.com", 'x');

        $this->assertStringNotContainsString("\r\nBcc:", $raw);
    }

    public function test_normalize_accepts_base64_and_cleans_the_filename(): void
    {
        $files = EmailAttachments::normalize([['filename' => '../../etc/"quote".pdf', 'content_base64' => base64_encode('abc'), 'mime_type' => 'bad type']]);

        $this->assertSame('quote.pdf', $files[0]['filename']);
        $this->assertSame('abc', $files[0]['content']);
        $this->assertSame('application/octet-stream', $files[0]['mime_type']);
        $this->assertSame(3, EmailAttachments::totalBytes($files));
    }

    public function test_an_empty_attachment_is_refused_not_dropped(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailAttachments::normalize([['filename' => 'quote.pdf', 'content' => '']]);
    }
}

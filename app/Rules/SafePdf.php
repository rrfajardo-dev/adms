<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Accepts a file only if its CONTENT is a PDF; the client-supplied name, extension and MIME type are
 * never trusted. Besides the magic number and detected MIME type, PDFs that carry active content
 * (JavaScript, launch actions, embedded files, rich media, XFA forms) are rejected.
 */
class SafePdf implements ValidationRule
{
    private const ACTIVE_CONTENT = '#/(JavaScript|JS|Launch|EmbeddedFiles?|RichMedia|XFA)(?![A-Za-z0-9])#i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || ! is_readable($value->getRealPath())) {
            $fail('The :attribute must be a valid uploaded file.');

            return;
        }

        $path = $value->getRealPath();

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        if ($finfo->file($path) !== 'application/pdf') {
            $fail('The :attribute must be a PDF document.');

            return;
        }

        $handle = fopen($path, 'rb');
        $head = fread($handle, 1024);
        fseek($handle, max(0, filesize($path) - 8192));
        $tail = fread($handle, 8192);
        fclose($handle);

        if (! str_contains($head, '%PDF-') || ! str_contains($tail, '%%EOF')) {
            $fail('The :attribute is not a complete PDF document. Please re-export it and try again.');

            return;
        }

        if (preg_match(self::ACTIVE_CONTENT, (string) file_get_contents($path))) {
            $fail('The :attribute contains scripts or embedded content, which is not allowed. Please upload a flattened PDF.');
        }
    }
}

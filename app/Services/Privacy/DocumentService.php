<?php

namespace App\Services\Privacy;

use App\Models\Document;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Private, encrypted-at-rest document storage. Files are never web-accessible; serving goes through an authorised controller. */
final class DocumentService
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public const TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public static function store(User $u, Student $s, UploadedFile $f, string $title, bool $restricted = true): Document
    {
        $bytes = (string) file_get_contents($f->getRealPath());
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => 'File must be between 1 byte and 5 MB.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes); // magic bytes, not the client-declared type
        if (! isset(self::TYPES[$mime])) {
            throw ValidationException::withMessages(['file' => 'Only PDF, JPEG or PNG files are accepted.']);
        }
        if ($mime === 'application/pdf' && ! str_starts_with($bytes, '%PDF-')) {
            throw ValidationException::withMessages(['file' => 'Not a valid PDF.']);
        }
        if ($mime !== 'application/pdf') { // re-encode images: strips metadata and any appended payload
            $img = @imagecreatefromstring($bytes);
            if (! $img) {
                throw ValidationException::withMessages(['file' => 'Image could not be read.']);
            }
            ob_start();
            $mime === 'image/png' ? imagepng($img) : imagejpeg($img, null, 88);
            $bytes = (string) ob_get_clean();
        }
        $path = 'documents/'.$u->school_id.'/'.Str::ulid().'.bin';
        Storage::disk('local')->put($path, Crypt::encryptString(base64_encode($bytes)));
        $doc = Document::create(['student_id' => $s->id, 'uploaded_by' => $u->id, 'title' => mb_substr(trim($title), 0, 120), 'path' => $path, 'mime' => $mime, 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes), 'restricted' => $restricted]);
        AccessLogger::record($u, $s, 'document.uploaded');

        return $doc;
    }

    public static function read(Document $d): string
    {
        return base64_decode(Crypt::decryptString(Storage::disk('local')->get($d->path)));
    }

    public static function delete(Document $d): void
    {
        Storage::disk('local')->delete($d->path);
        $d->delete();
    }
}

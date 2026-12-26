<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Customer;
use App\Models\Receivable;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentService
{
    public const DISK = 'local';

    /** Attachable type key => model class. */
    public const TYPES = [
        'receivable' => Receivable::class,
        'customer' => Customer::class,
    ];

    /**
     * Resolve the parent record. Tenant global scope makes foreign ids 404.
     */
    public function resolveAttachable(string $type, int $id): Model
    {
        return (self::TYPES[$type])::query()->findOrFail($id);
    }

    public function store(Model $attachable, UploadedFile $file): Attachment
    {
        $path = $file->store('attachments/'.TenantContext::tenantId(), self::DISK);

        return $attachable->attachments()->create([
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
        ]);
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk(self::DISK)->delete($attachment->path);
        $attachment->delete();
    }

    public function deleteAllFor(Model $attachable): void
    {
        $attachable->attachments()->get()->each(fn (Attachment $a) => $this->delete($a));
    }

    public function respond(Attachment $attachment, bool $download = false): StreamedResponse
    {
        $inline = ! $download && (
            $attachment->isImage() || $attachment->mime_type === 'application/pdf'
        );

        return Storage::disk(self::DISK)->response(
            $attachment->path,
            $attachment->original_name,
            ['X-Content-Type-Options' => 'nosniff'],
            $inline ? 'inline' : 'attachment',
        );
    }
}

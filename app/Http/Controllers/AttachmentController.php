<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private AttachmentService $attachments) {}

    public function store(StoreAttachmentRequest $request): RedirectResponse
    {
        $attachable = $this->attachments->resolveAttachable(
            $request->validated('attachable_type'),
            (int) $request->validated('attachable_id'),
        );

        foreach ($request->file('files') as $file) {
            $this->attachments->store($attachable, $file);
        }

        return back()->with('success', 'Dosya yüklendi.');
    }

    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        return $this->attachments->respond($attachment, $request->boolean('download'));
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $this->attachments->delete($attachment);

        return back()->with('success', 'Dosya silindi.');
    }
}

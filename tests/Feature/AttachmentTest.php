<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Customer;
use App\Models\Receivable;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\WithTenant;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase, WithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpTenant();
    }

    private function receivable(): Receivable
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

        return Receivable::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id]);
    }

    private function upload(string $type, int $id, array $files)
    {
        return $this->actingAs($this->user)->post(route('attachments.store'), [
            'attachable_type' => $type,
            'attachable_id' => $id,
            'files' => $files,
        ]);
    }

    public function test_can_upload_image_to_receivable(): void
    {
        $receivable = $this->receivable();

        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->image('dekont.jpg')])
            ->assertSessionHasNoErrors();

        $attachment = Attachment::firstOrFail();
        $this->assertSame($receivable->id, $attachment->attachable_id);
        $this->assertSame('dekont.jpg', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_can_upload_pdf_to_customer(): void
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->upload('customer', $customer->id, [UploadedFile::fake()->create('senet.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $customer->attachments()->count());
    }

    public function test_rejects_dangerous_and_oversized_files(): void
    {
        $receivable = $this->receivable();

        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->create('x.php', 1, 'text/x-php')])
            ->assertSessionHasErrors('files.0');
        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])
            ->assertSessionHasErrors('files.0');

        $this->assertSame(0, Attachment::count());
    }

    public function test_cannot_attach_to_other_tenants_record(): void
    {
        $other = Tenant::create(['name' => 'Other', 'is_active' => true]);
        $customer = Customer::factory()->create(['tenant_id' => $other->id]);

        $this->upload('customer', $customer->id, [UploadedFile::fake()->image('a.png')])->assertNotFound();
    }

    public function test_other_tenant_cannot_view_or_delete_attachment(): void
    {
        $receivable = $this->receivable();
        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->image('a.png')]);
        $attachment = Attachment::firstOrFail();

        $other = Tenant::create(['name' => 'Other', 'is_active' => true]);
        $intruder = User::factory()->owner()->create(['tenant_id' => $other->id]);
        TenantContext::setTenantId($other->id);

        $this->actingAs($intruder)->get(route('attachments.show', $attachment->id))->assertNotFound();
        $this->actingAs($intruder)->delete(route('attachments.destroy', $attachment->id))->assertNotFound();
    }

    public function test_owner_can_view_and_delete_attachment(): void
    {
        $receivable = $this->receivable();
        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->image('a.png')]);
        $attachment = Attachment::firstOrFail();

        $this->actingAs($this->user)->get(route('attachments.show', $attachment))->assertOk();

        $this->actingAs($this->user)->delete(route('attachments.destroy', $attachment))->assertRedirect();
        $this->assertSame(0, Attachment::count());
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_deleting_customer_removes_files_of_its_receivables(): void
    {
        $receivable = $this->receivable();
        $this->upload('receivable', $receivable->id, [UploadedFile::fake()->image('a.png')]);
        $path = Attachment::firstOrFail()->path;

        $this->actingAs($this->user)->delete(route('customers.destroy', $receivable->customer_id));

        Storage::disk('local')->assertMissing($path);
    }

    public function test_edit_pages_show_upload_area(): void
    {
        $receivable = $this->receivable();

        $this->actingAs($this->user)->get(route('receivables.edit', $receivable))->assertSee('Dosyalar & Resimler', false);
        $this->actingAs($this->user)->get(route('customers.edit', $receivable->customer))->assertSee('Dosyalar & Resimler', false);
    }
}

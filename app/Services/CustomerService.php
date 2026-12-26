<?php

namespace App\Services;

use App\Contracts\Repositories\CustomerRepositoryInterface;
use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerService
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private QuotaService $quota,
        private AttachmentService $attachments,
    ) {}

    public function getPaginated(?string $search = null): LengthAwarePaginator
    {
        return $this->customers->paginate($search);
    }

    public function getDropdownList(): Collection
    {
        return $this->customers->allForDropdown();
    }

    public function create(array $data): Customer
    {
        $this->quota->assertCanCreate('customers');

        return $this->customers->create($data);
    }

    public function update(Customer $customer, array $data): bool
    {
        return $this->customers->update($customer, $data);
    }

    public function delete(Customer $customer): bool
    {
        // Receivables cascade at DB level, so their files must be removed here.
        $customer->receivables()->get()->each(fn ($r) => $this->attachments->deleteAllFor($r));
        $this->attachments->deleteAllFor($customer);

        return $this->customers->delete($customer);
    }
}

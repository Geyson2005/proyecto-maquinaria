<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    private const AUDITED = [
        'document_type', 'document_number', 'name', 'contact_name',
        'phone', 'email', 'address', 'notes', 'is_active',
    ];

    public function __construct(private readonly AuditService $audit) {}

    
    public function create(array $data, User $actor): Customer
    {
        try {
            return DB::transaction(function () use ($data, $actor): Customer {
                $customer = new Customer;
                $customer->fill($data);
                $customer->forceFill(['is_active' => true, 'created_by' => $actor->id]);
                $customer->save();

                $this->audit->log(
                    'customer.created',
                    $customer,
                    null,
                    $this->audit->snapshot($customer, self::AUDITED),
                    $actor,
                );

                return $customer;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateDocument();
        }
    }

    
    public function update(Customer $customer, array $data, User $actor): Customer
    {
        try {
            return DB::transaction(function () use ($customer, $data, $actor): Customer {
                $customer->fill($data);

                [$old, $new] = $this->audit->changes($customer);

                if ($new !== []) {
                    $customer->forceFill(['updated_by' => $actor->id])->save();
                    $this->audit->log('customer.updated', $customer, $old, $new, $actor);
                }

                return $customer;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateDocument();
        }
    }

    public function setActive(Customer $customer, bool $active, User $actor): Customer
    {
        return DB::transaction(function () use ($customer, $active, $actor): Customer {
            if ($customer->is_active === $active) {
                return $customer;
            }

            $customer->forceFill(['is_active' => $active, 'updated_by' => $actor->id])->save();

            $this->audit->log(
                $active ? 'customer.activated' : 'customer.deactivated',
                $customer,
                ['is_active' => ! $active],
                ['is_active' => $active],
                $actor,
            );

            return $customer;
        });
    }

    private function duplicateDocument(): ValidationException
    {
        return ValidationException::withMessages([
            'document_number' => ['Ya existe un cliente con ese tipo y número de documento.'],
        ]);
    }
}
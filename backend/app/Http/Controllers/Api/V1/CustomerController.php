<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\ListCustomersRequest;
use App\Http\Requests\Customers\SaveCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\Customers\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $search = $request->searchTerm();

        $customers = Customer::query()
            ->when($search !== null, fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'ilike', $search)->orWhere('document_number', 'ilike', $search)
            ))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('document_type'), fn ($query) => $query->where('document_type', $request->input('document_type')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function store(SaveCustomerRequest $request): JsonResponse
    {
        $customer = $this->customers->create($request->validated(), $request->user());

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    public function update(SaveCustomerRequest $request, Customer $customer): CustomerResource
    {
        return new CustomerResource($this->customers->update($customer, $request->validated(), $request->user()));
    }

    public function deactivate(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('changeStatus', $customer);

        return new CustomerResource($this->customers->setActive($customer, false, $request->user()));
    }

    public function activate(Request $request, Customer $customer): CustomerResource
    {
        Gate::authorize('changeStatus', $customer);

        return new CustomerResource($this->customers->setActive($customer, true, $request->user()));
    }

    /**
     * Historial de alquileres del cliente.
     * Sprint 4: se reemplaza por la consulta real cuando exista la tabla de alquileres.
     */
    public function rentals(ListCustomersRequest $request, Customer $customer): AnonymousResourceCollection
    {
        Gate::authorize('view', $customer);

        $empty = new LengthAwarePaginator(
            [],
            0,
            $request->perPage(),
            (int) $request->input('page', 1),
            ['path' => $request->url()],
        );

        return JsonResource::collection($empty);
    }
}

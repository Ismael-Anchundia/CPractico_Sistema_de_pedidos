<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Address::class);

        return view('customer.addresses.index', [
            'addresses' => request()->user()->addresses()->orderByDesc('is_default')->orderBy('label')->paginate(10),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Address::class);

        return view('customer.addresses.create', ['address' => null]);
    }

    public function store(StoreAddressRequest $request, AddressService $addressService): RedirectResponse
    {
        $addressService->create($request->user(), $request->validated());

        return to_route('customer.addresses.index')->with('status', 'Dirección guardada correctamente.');
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('customer.addresses.edit', compact('address'));
    }

    public function update(UpdateAddressRequest $request, Address $address, AddressService $addressService): RedirectResponse
    {
        $addressService->update($address, $request->validated());

        return to_route('customer.addresses.index')->with('status', 'Dirección actualizada correctamente.');
    }

    public function destroy(Address $address, AddressService $addressService): RedirectResponse
    {
        Gate::authorize('delete', $address);
        $addressService->delete($address);

        return to_route('customer.addresses.index')->with('status', 'Dirección eliminada correctamente.');
    }
}

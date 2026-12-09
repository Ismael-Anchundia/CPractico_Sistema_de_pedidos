<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddressService
{
    /**
     * @param  array{label: string, street: string, reference: string, phone: string, is_default: bool|int|string}  $data
     */
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data): Address {
            $isDefault = (bool) $data['is_default'] || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $data['is_default'] = $isDefault;

            return $user->addresses()->create($data);
        });
    }

    /**
     * @param  array{label: string, street: string, reference: string, phone: string, is_default: bool|int|string}  $data
     */
    public function update(Address $address, array $data): Address
    {
        return DB::transaction(function () use ($address, $data): Address {
            $isDefault = (bool) $data['is_default'];

            if ($isDefault) {
                $address->user->addresses()
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $data['is_default'] = $isDefault;
            $address->update($data);

            return $address->refresh();
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $wasDefault = $address->is_default;
            $user = $address->user;
            $address->delete();

            if ($wasDefault) {
                $nextDefaultAddress = $user->addresses()->oldest('id')->first();

                if ($nextDefaultAddress !== null) {
                    $nextDefaultAddress->update(['is_default' => true]);
                }
            }
        });
    }
}

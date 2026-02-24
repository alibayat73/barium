<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Financial\BalanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLoadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'driver_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where('role', UserRole::Driver->value),
            ],
            'total_amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public function after(BalanceService $balanceService): array
    {
        return [
            function (Validator $validator) use ($balanceService): void {
                $senderBalance = $balanceService->getBalance(auth()->id());
                if ($senderBalance < $this->integer('total_amount')) {
                    $validator->errors()->add(
                        'total_amount',
                        'You have insufficient balance therefore you cannot create the load.'
                    );
                }
            },
        ];
    }
}

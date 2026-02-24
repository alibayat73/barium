<?php

namespace App\Http\Requests;

use App\Enums\LoadStatus;
use App\Services\Financial\BalanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CompleteLoadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->load->status !== LoadStatus::Shipped;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    public function after(BalanceService $balanceService): array
    {
        return [
            function (Validator $validator) use ($balanceService): void {
                $settlement = $this->load->getSettlementBreakdown();
                $platformDebitTotal = $settlement['driver_amount'] + $settlement['tax_amount'];
                $platformBalance = $balanceService->getBalance(app()->get('platform')->id);
                if ($platformBalance < $platformDebitTotal) {
                    $validator->errors()->add(
                        'Platform Balance',
                        'Platform account has insufficient balance for settlement.',
                    );
                }
            }
        ];
    }
}

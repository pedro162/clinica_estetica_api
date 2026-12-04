<?php

declare(strict_types=1);

namespace App\Application\Services\WorkOrder\Integration;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class WorkOrderCreationPayloadValidator
{
    public function validate(array $payload): array
    {
        $validated = Validator::make($payload, [
            'customer' => [
                'required',
                'array:first_name,last_name,document',
            ],

            'customer.first_name' => [
                'required',
                'string',
                'max:100',
            ],

            'customer.last_name' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'customer.document' => [
                'sometimes',
                'string',
                'max:30',
            ],

            'address' => [
                'required',
                'array:zip_code,street,number,'
                    . 'complement,neighborhood,city,state,country',
            ],

            'address.zip_code' => [
                'required',
                'string',
                'max:20',
            ],

            'address.street' => [
                'required',
                'string',
                'max:255',
            ],

            'address.number' => [
                'sometimes',
                'string',
                'max:30',
            ],

            'address.complement' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'address.neighborhood' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'address.city' => [
                'required',
                'string',
                'max:100',
            ],

            'address.state' => [
                'required',
                'string',
                'max:100',
            ],

            'address.country' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'work_order' => [
                'required',
                'array:external_code,total_amount_cents,items,installments',
            ],

            'work_order.external_code' => [
                'required',
                'string',
                'max:100',
            ],

            'work_order.total_amount_cents' => [
                'required',
                $this->strictInteger(),
                'integer',
                'min:0',
                'max:99999999999',
            ],

            'work_order.items' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'work_order.items.*' => [
                'required',
                'array:external_code,service_name,quantity,unit_amount_cents',
            ],

            'work_order.items.*.external_code' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'work_order.items.*.service_name' => [
                'required',
                'string',
                'max:255',
            ],

            'work_order.items.*.quantity' => [
                'required',
                $this->strictInteger(),
                'integer',
                'min:1',
                'max:100000',
            ],

            'work_order.items.*.unit_amount_cents' => [
                'required',
                $this->strictInteger(),
                'integer',
                'min:0',
                'max:99999999999',
            ],

            'work_order.installments' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'work_order.installments.*' => [
                'required',
                'array:payment_method,amount_cents',
            ],

            'work_order.installments.*.payment_method' => [
                'required',
                'string',
                'max:50',
            ],

            'work_order.installments.*.amount_cents' => [
                'required',
                $this->strictInteger(),
                'integer',
                'min:0',
                'max:99999999999',
            ],
        ])->validate();

        $order = $validated['work_order'];

        if (
            !array_is_list($order['items'])
            || !array_is_list($order['installments'])
        ) {
            throw ValidationException::withMessages([
                'work_order' => [
                    'Items and installments must be lists.',
                ],
            ]);
        }

        $this->validateTotals($order);

        return $validated;
    }

    private function validateTotals(array $order): void
    {
        $itemsTotal = 0;

        foreach ($order['items'] as $item) {
            $itemsTotal +=
                $item['quantity'] * $item['unit_amount_cents'];
        }

        $installmentsTotal = 0;

        foreach ($order['installments'] as $installment) {
            $installmentsTotal += $installment['amount_cents'];
        }

        $expectedTotal = $order['total_amount_cents'];

        $errors = [];

        if ($itemsTotal !== $expectedTotal) {
            $errors['work_order.items'] = [
                'The sum of items must match the work order total.',
            ];
        }

        if ($installmentsTotal !== $expectedTotal) {
            $errors['work_order.installments'] = [
                'The sum of installments must match the work order total.',
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function strictInteger(): Closure
    {
        return static function (
            string $attribute,
            mixed $value,
            Closure $fail
        ): void {
            if (!is_int($value)) {
                $fail(
                    "The {$attribute} field must be a JSON integer."
                );
            }
        };
    }
}

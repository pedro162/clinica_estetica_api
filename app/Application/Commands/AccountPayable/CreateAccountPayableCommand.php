<?php

namespace App\Application\Commands\AccountPayable;

use App\Utilitarios;

/**
 * Dados de entrada do contas a pagar.
 * Aceita as chaves da API (colunas em português) ou as propriedades em inglês (camelCase).
 */
class CreateAccountPayableCommand
{
    /** Propriedade => chaves aceitas na entrada. */
    protected const FIELDS = [
        'id' => ['id'],
        'reference' => ['reference', 'referencia'],
        'referenceId' => ['referenceId', 'referencia_id'],
        'personId' => ['personId', 'pessoa_id'],
        'branchId' => ['branchId', 'filial_id'],
        'category' => ['category', 'categoria'],
        'description' => ['description', 'descricao'],
        'document' => ['document', 'documento'],
        'originalDueDate' => ['originalDueDate', 'dtVencimentoOriginal'],
        'dueDate' => ['dueDate', 'dtVencimento'],
        'grossValue' => ['grossValue', 'vrBruto'],
        'netValue' => ['netValue', 'vrLiquido'],
        'returnedValue' => ['returnedValue', 'vrDevolvido'],
        'paidValue' => ['paidValue', 'vrPago'],
        'feeValue' => ['feeValue', 'vrTaxa'],
        'discountValue' => ['discountValue', 'vrDesconto'],
        'interestValue' => ['interestValue', 'vrJuros'],
        'paymentMethodId' => ['paymentMethodId', 'forma_pagamento_id'],
        'paymentPlanId' => ['paymentPlanId', 'plano_pagamento_id'],
        'financialOperatorId' => ['financialOperatorId', 'operador_financeiro_id'],
        'responsibleId' => ['responsibleId', 'responsavel_id'],
        'isImportedData' => ['isImportedData', 'importacao_dados'],
        'status' => ['status'],
        'cashboxId' => ['cashboxId', 'caixa_id'],
        'userId' => ['userId', 'user_id'],
        'userUpdateId' => ['userUpdateId', 'user_update_id'],
        'tenantId' => ['tenantId', 'tenant_id'],
        'active' => ['active'],
    ];

    protected const MONEY = ['grossValue', 'netValue', 'returnedValue', 'paidValue', 'feeValue', 'discountValue', 'interestValue'];

    protected array $data = [];

    public static function build(array $input): static
    {
        $command = new static();

        foreach (static::FIELDS as $property => $keys) {
            foreach ($keys as $key) {
                if (!array_key_exists($key, $input) || $input[$key] === null) {
                    continue;
                }

                $value = $input[$key];

                if (is_string($value)) {
                    $value = trim($value);
                }

                if ($value === '') {
                    break;
                }

                if (in_array($property, static::MONEY, true)) {
                    $value = Utilitarios::removeMaskMoney((string) $value);
                }

                $command->data[$property] = (string) $value;
                break;
            }
        }

        return $command;
    }

    public function get(string $property, $default = null)
    {
        return $this->data[$property] ?? $default;
    }

    public function getId(): ?string
    {
        return $this->data['id'] ?? null;
    }

    /**
     * Somente as propriedades informadas.
     */
    public function getDataProperties(): array
    {
        return $this->data;
    }
}

<?php

namespace App\Domain\AccountPayableItem\Entities;

use App\ContaPagarItem;
use App\Domain\AccountPayable\ValueObjects\AccountPayableAmount;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemStatus;
use App\Domain\BaseEntity\Entities\BaseEntity;
use App\Domain\BaseEntity\ValueObjects\BaseEntityTenantId;
use App\Domain\BaseEntity\ValueObjects\BaseEntityUserId;

class AccountPayableItem extends BaseEntity
{
    /** Propriedade da entidade => coluna de conta_pagar_items. */
    public const AMOUNTS = [
        'grossValue' => 'vrBruto',
        'netValue' => 'vrLiquido',
        'returnedValue' => 'vrDevolvido',
        'paidValue' => 'vrPago',
        'feeValue' => 'vrTaxa',
        'discountValue' => 'vrDesconto',
        'interestValue' => 'vrJuros',
    ];

    public const ATTRIBUTES = [
        'payableAccountId' => 'conta_pagar_id',
        'document' => 'documento',
        'paymentDate' => 'dtPagamento',
        'clearanceDate' => 'dtBaixa',
        'description' => 'descricao',
        'reversalDescription' => 'ds_estorno',
        'paymentMethodId' => 'forma_pagamentos_id',
        'paymentPlanId' => 'plano_pagamento_id',
        'financialOperatorId' => 'operador_financeiro_id',
        'cashboxId' => 'caixa_id',
        'clearanceType' => 'tpBaixa',
        'clearanceHash' => 'rashBaixa',
        'clearancePersonId' => 'pessoa_baixa_id',
        'reversalPersonId' => 'pessoa_estorno_id',
        'refundPersonId' => 'pessoa_devolucao_id',
    ];

    protected AccountPayableItemId $id;
    protected AccountPayableItemStatus $status;

    /** @var array<string, AccountPayableAmount> */
    protected array $amounts = [];

    /** @var array<string, string> */
    protected array $attributes = [];

    public function id(AccountPayableItemId $id): AccountPayableItem
    {
        $this->id = $id;
        return $this;
    }

    public function getId(): ?AccountPayableItemId
    {
        return $this->id ?? null;
    }

    public function status(AccountPayableItemStatus $status): AccountPayableItem
    {
        $this->status = $status;
        return $this;
    }

    public function getStatus(): ?AccountPayableItemStatus
    {
        return $this->status ?? null;
    }

    public function amount(string $property, AccountPayableAmount $amount): AccountPayableItem
    {
        $this->assertKnown($property, self::AMOUNTS);
        $this->amounts[$property] = $amount;
        return $this;
    }

    public function getAmount(string $property): ?AccountPayableAmount
    {
        return $this->amounts[$property] ?? null;
    }

    public function attribute(string $property, string $value): AccountPayableItem
    {
        $this->assertKnown($property, self::ATTRIBUTES);
        $this->attributes[$property] = $value;
        return $this;
    }

    public function getAttribute(string $property): ?string
    {
        return $this->attributes[$property] ?? null;
    }

    /**
     * Monta a entidade a partir das propriedades do command (camelCase) ou das colunas da tabela.
     */
    public static function buildEntity(array $data): AccountPayableItem
    {
        $entity = new self();
        $value = static function (string $property, string $column) use ($data) {
            foreach ([$property, $column] as $key) {
                if (isset($data[$key]) && $data[$key] !== '') {
                    return $data[$key];
                }
            }

            return null;
        };

        if (($id = $value('id', 'id')) !== null && (string) $id !== '0') {
            $entity->id(new AccountPayableItemId((string) $id));
        }

        if (($status = $value('status', 'status')) !== null) {
            $entity->status(new AccountPayableItemStatus((string) $status));
        }

        foreach (self::AMOUNTS as $property => $column) {
            if (($amount = $value($property, $column)) !== null) {
                $entity->amount($property, new AccountPayableAmount($amount));
            }
        }

        foreach (self::ATTRIBUTES as $property => $column) {
            if (($attribute = $value($property, $column)) !== null) {
                $entity->attribute($property, (string) $attribute);
            }
        }

        if (($tenantId = $value('tenantId', 'tenant_id')) !== null) {
            $entity->tenantId(new BaseEntityTenantId((string) $tenantId));
        }

        if (($userId = $value('userId', 'user_id')) !== null) {
            $entity->userId(new BaseEntityUserId((string) $userId));
        }

        if (($userUpdateId = $value('userUpdateId', 'user_update_id')) !== null) {
            $entity->userUpdateId(new BaseEntityUserId((string) $userUpdateId));
        }

        if (($active = $value('active', 'active')) !== null) {
            $entity->active((string) $active);
        }

        return $entity;
    }

    /**
     * Somente os campos informados (os ausentes não são enviados ao banco).
     */
    public function toArray(): array
    {
        $data = [
            'id' => isset($this->id) ? (string) $this->id : null,
            'status' => isset($this->status) ? (string) $this->status : null,
            'tenant_id' => $this->getTenantId() ? (string) $this->getTenantId() : null,
            'user_id' => $this->getUserId() ? (string) $this->getUserId() : null,
            'user_update_id' => $this->getUserUpdateId() ? (string) $this->getUserUpdateId() : null,
            'active' => $this->getActive(),
        ];

        foreach (self::AMOUNTS as $property => $column) {
            $data[$column] = isset($this->amounts[$property]) ? (string) $this->amounts[$property] : null;
        }

        foreach (self::ATTRIBUTES as $property => $column) {
            $data[$column] = $this->attributes[$property] ?? null;
        }

        return array_filter($data, fn ($value) => $value !== null);
    }

    public function build(): ContaPagarItem
    {
        return new ContaPagarItem($this->toArray());
    }

    private function assertKnown(string $property, array $map): void
    {
        if (!array_key_exists($property, $map)) {
            throw new \InvalidArgumentException("Unknown account payable item property: {$property}");
        }
    }
}

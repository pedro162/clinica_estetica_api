<?php

namespace App\Domain\AccountPayable\Entities;

use App\ContaPagar;
use App\Domain\AccountPayable\ValueObjects\AccountPayableAmount;
use App\Domain\AccountPayable\ValueObjects\AccountPayableCategory;
use App\Domain\AccountPayable\ValueObjects\AccountPayableDate;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;
use App\Domain\AccountPayable\ValueObjects\AccountPayableStatus;
use App\Domain\BaseEntity\Entities\BaseEntity;
use App\Domain\BaseEntity\ValueObjects\BaseEntityTenantId;
use App\Domain\BaseEntity\ValueObjects\BaseEntityUserId;

class AccountPayable extends BaseEntity
{
    /** Propriedade da entidade => coluna de conta_pagars. */
    public const AMOUNTS = [
        'grossValue' => 'vrBruto',
        'netValue' => 'vrLiquido',
        'returnedValue' => 'vrDevolvido',
        'paidValue' => 'vrPago',
        'feeValue' => 'vrTaxa',
        'discountValue' => 'vrDesconto',
        'interestValue' => 'vrJuros',
    ];

    public const DATES = [
        'originalDueDate' => 'dtVencimentoOriginal',
        'dueDate' => 'dtVencimento',
    ];

    public const ATTRIBUTES = [
        'reference' => 'referencia',
        'referenceId' => 'referencia_id',
        'personId' => 'pessoa_id',
        'branchId' => 'filial_id',
        'description' => 'descricao',
        'document' => 'documento',
        'paymentMethodId' => 'forma_pagamento_id',
        'paymentPlanId' => 'plano_pagamento_id',
        'financialOperatorId' => 'operador_financeiro_id',
        'responsibleId' => 'responsavel_id',
        'isImportedData' => 'importacao_dados',
    ];

    protected AccountPayableId $id;
    protected AccountPayableStatus $status;
    protected AccountPayableCategory $category;

    /** @var array<string, AccountPayableAmount> */
    protected array $amounts = [];

    /** @var array<string, AccountPayableDate> */
    protected array $dates = [];

    /** @var array<string, string> */
    protected array $attributes = [];

    public function id(AccountPayableId $id): AccountPayable
    {
        $this->id = $id;
        return $this;
    }

    public function getId(): ?AccountPayableId
    {
        return $this->id ?? null;
    }

    public function status(AccountPayableStatus $status): AccountPayable
    {
        $this->status = $status;
        return $this;
    }

    public function getStatus(): ?AccountPayableStatus
    {
        return $this->status ?? null;
    }

    public function category(AccountPayableCategory $category): AccountPayable
    {
        $this->category = $category;
        return $this;
    }

    public function getCategory(): ?AccountPayableCategory
    {
        return $this->category ?? null;
    }

    public function amount(string $property, AccountPayableAmount $amount): AccountPayable
    {
        $this->assertKnown($property, self::AMOUNTS);
        $this->amounts[$property] = $amount;
        return $this;
    }

    public function getAmount(string $property): ?AccountPayableAmount
    {
        return $this->amounts[$property] ?? null;
    }

    public function date(string $property, AccountPayableDate $date): AccountPayable
    {
        $this->assertKnown($property, self::DATES);
        $this->dates[$property] = $date;
        return $this;
    }

    public function getDate(string $property): ?AccountPayableDate
    {
        return $this->dates[$property] ?? null;
    }

    public function attribute(string $property, string $value): AccountPayable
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
    public static function buildEntity(array $data): AccountPayable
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
            $entity->id(new AccountPayableId((string) $id));
        }

        if (($status = $value('status', 'status')) !== null) {
            $entity->status(new AccountPayableStatus((string) $status));
        }

        if (($category = $value('category', 'categoria')) !== null) {
            $entity->category(new AccountPayableCategory((string) $category));
        }

        foreach (self::AMOUNTS as $property => $column) {
            if (($amount = $value($property, $column)) !== null) {
                $entity->amount($property, new AccountPayableAmount($amount));
            }
        }

        foreach (self::DATES as $property => $column) {
            if (($date = $value($property, $column)) !== null) {
                $entity->date($property, new AccountPayableDate((string) $date));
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
            'categoria' => isset($this->category) ? (string) $this->category : null,
            'tenant_id' => $this->getTenantId() ? (string) $this->getTenantId() : null,
            'user_id' => $this->getUserId() ? (string) $this->getUserId() : null,
            'user_update_id' => $this->getUserUpdateId() ? (string) $this->getUserUpdateId() : null,
            'active' => $this->getActive(),
        ];

        foreach (self::AMOUNTS as $property => $column) {
            $data[$column] = isset($this->amounts[$property]) ? (string) $this->amounts[$property] : null;
        }

        foreach (self::DATES as $property => $column) {
            $data[$column] = isset($this->dates[$property]) ? (string) $this->dates[$property] : null;
        }

        foreach (self::ATTRIBUTES as $property => $column) {
            $data[$column] = $this->attributes[$property] ?? null;
        }

        return array_filter($data, fn ($value) => $value !== null);
    }

    public function build(): ContaPagar
    {
        return new ContaPagar($this->toArray());
    }

    private function assertKnown(string $property, array $map): void
    {
        if (!array_key_exists($property, $map)) {
            throw new \InvalidArgumentException("Unknown account payable property: {$property}");
        }
    }
}

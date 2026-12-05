<?php

namespace App\Application\Services\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Handlers\AccountPayable\GetAccountPayableByIdHandler;
use App\Application\Handlers\AccountPayable\GetAllAccountPayableHandler;
use App\Application\Handlers\AccountPayable\UpdateAccountPayableHandler;
use App\ContaPagar;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;
use App\Exceptions\ContaPagarException;
use App\Exceptions\ContaPagarNotFoundException;
use App\Helpers\ContaPagarHelper;
use Illuminate\Support\Collection;

class AccountPayableApplicationService implements AccountPayableApplicationServiceInterface
{
    /** Campos que só podem mudar enquanto não houver pagamento (realizado ou programado). */
    protected const LOCKED_WHEN_PAID = ['personId', 'grossValue', 'netValue', 'paymentMethodId', 'paymentPlanId', 'financialOperatorId'];

    /** Campos atualizáveis pelo usuário; valores pagos e situação mudam só pela baixa/estorno. */
    protected const UPDATABLE = [
        'personId', 'branchId', 'category', 'description', 'document', 'dueDate',
        'grossValue', 'netValue', 'paymentMethodId', 'paymentPlanId', 'financialOperatorId', 'responsibleId',
    ];

    public function __construct(
        protected GetAllAccountPayableHandler $getAllHandler,
        protected UpdateAccountPayableHandler $updateHandler,
        protected GetAccountPayableByIdHandler $getByIdHandler,
        protected AccountPayableRepositoryInterface $repository,
        protected ContaPagarHelper $helper
    ) {
    }

    public function store(CreateAccountPayableCommand $command): Collection
    {
        return $this->helper->gerarContaPagar($command);
    }

    public function getAll(array $data = []): ?Collection
    {
        return $this->getAllHandler->handler($data);
    }

    public function findById(CreateAccountPayableCommand $command): ?ContaPagar
    {
        return $this->getByIdHandler->handler($command);
    }

    public function update(CreateAccountPayableCommand $command): void
    {
        $record = $this->findOrFail($command);

        if ($record->status !== 'aberto') {
            throw new ContaPagarException(__('account_payable.not_open_cannot_update', [
                'status' => __('account_payable.status.' . $record->status),
            ]));
        }

        $data = array_intersect_key($command->getDataProperties(), array_flip(self::UPDATABLE));
        $hasPayments = $record->possuiPagamento()
            || $this->repository->sumOpenNetAmounts(new AccountPayableId((string) $record->id)) > 0;

        if ($hasPayments) {
            foreach (self::LOCKED_WHEN_PAID as $field) {
                if (array_key_exists($field, $data) && !$this->sameValue($field, $data[$field], $record)) {
                    throw new ContaPagarException(__('account_payable.values_locked'));
                }
            }
        }

        // O valor bruto acompanha o líquido quando só um deles é informado.
        if (isset($data['netValue']) && !isset($data['grossValue'])) {
            $data['grossValue'] = $data['netValue'];
        } elseif (isset($data['grossValue']) && !isset($data['netValue'])) {
            $data['netValue'] = $data['grossValue'];
        }

        if (isset($data['netValue']) && !((float) $data['netValue'] > 0)) {
            throw new ContaPagarException(__('account_payable.invalid_amount'));
        }

        $data['id'] = (string) $record->id;
        $this->updateHandler->handler(CreateAccountPayableCommand::build($data));
    }

    public function payOff(CreateAccountPayableCommand $command, array $data = []): ContaPagar
    {
        return $this->helper->baixar((int) $command->getId(), $data);
    }

    public function destroy(CreateAccountPayableCommand $command): void
    {
        $record = $this->findOrFail($command);

        // Pagamentos realizados precisam ser estornados antes (o estorno devolve o valor ao caixa).
        if ($record->status !== 'aberto' || $record->possuiPagamento()) {
            throw new ContaPagarException(__('account_payable.has_payments_cannot_delete'));
        }

        $this->repository->delete(new AccountPayableId((string) $record->id));
    }

    protected function findOrFail(CreateAccountPayableCommand $command): ContaPagar
    {
        $record = $this->getByIdHandler->handler($command);

        if (!$record) {
            throw new ContaPagarNotFoundException(__('account_payable.not_found'));
        }

        return $record;
    }

    protected function sameValue(string $field, $value, ContaPagar $record): bool
    {
        $columns = [
            'personId' => 'pessoa_id',
            'grossValue' => 'vrBruto',
            'netValue' => 'vrLiquido',
            'paymentMethodId' => 'forma_pagamento_id',
            'paymentPlanId' => 'plano_pagamento_id',
            'financialOperatorId' => 'operador_financeiro_id',
        ];
        $current = $record->{$columns[$field]};

        if (in_array($field, ['grossValue', 'netValue'], true)) {
            return abs((float) $current - (float) $value) < 0.005;
        }

        return (string) $current === (string) $value;
    }
}

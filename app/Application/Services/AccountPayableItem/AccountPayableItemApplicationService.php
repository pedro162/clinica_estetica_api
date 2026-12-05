<?php

namespace App\Application\Services\AccountPayableItem;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\Application\Handlers\AccountPayable\GetAccountPayableByIdHandler;
use App\Application\Handlers\AccountPayableItem\GetAccountPayableItemByIdHandler;
use App\Application\Handlers\AccountPayableItem\GetAllAccountPayableItemHandler;
use App\Application\Handlers\AccountPayableItem\UpdateAccountPayableItemHandler;
use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;
use App\Exceptions\ContaPagarException;
use App\Exceptions\ContaPagarNotFoundException;
use App\Helpers\ContaPagarItemHelper;
use Illuminate\Support\Collection;

class AccountPayableItemApplicationService implements AccountPayableItemApplicationServiceInterface
{
    public function __construct(
        protected GetAllAccountPayableItemHandler $getAllHandler,
        protected UpdateAccountPayableItemHandler $updateHandler,
        protected GetAccountPayableItemByIdHandler $getByIdHandler,
        protected GetAccountPayableByIdHandler $getAccountPayableByIdHandler,
        protected AccountPayableItemRepositoryInterface $repository,
        protected ContaPagarItemHelper $helper
    ) {
    }

    /**
     * Programa um pagamento (em aberto) para o contas a pagar.
     */
    public function store(CreateAccountPayableItemCommand $command): ContaPagarItem
    {
        $data = $command->getDataProperties();
        $accountPayable = $this->getAccountPayableByIdHandler->handler(
            CreateAccountPayableCommand::build(['id' => $data['payableAccountId'] ?? 0])
        );

        if (!$accountPayable) {
            throw new ContaPagarNotFoundException(__('account_payable.not_found'));
        }

        return $this->helper->gerarPagamentoItem(
            $accountPayable,
            (float) ($data['grossValue'] ?? 0),
            (float) ($data['interestValue'] ?? 0),
            (float) ($data['feeValue'] ?? 0),
            (float) ($data['discountValue'] ?? 0),
            $data
        );
    }

    public function getAll(array $data = []): ?Collection
    {
        return $this->getAllHandler->handler($data);
    }

    public function findById(CreateAccountPayableItemCommand $command): ?ContaPagarItem
    {
        return $this->getByIdHandler->handler($command);
    }

    /**
     * Somente dados descritivos; a data programada só muda enquanto o pagamento está em aberto.
     */
    public function update(CreateAccountPayableItemCommand $command): void
    {
        $record = $this->findOrFail($command);
        $data = array_intersect_key($command->getDataProperties(), array_flip(['document', 'description', 'paymentDate']));

        if ($record->status !== 'aberto' && array_key_exists('paymentDate', $data)) {
            throw new ContaPagarException(__('account_payable_item.paid_locked_fields'));
        }

        $data['id'] = (string) $record->id;
        $this->updateHandler->handler(CreateAccountPayableItemCommand::build($data));
    }

    public function payOff(int $id, array $data): ContaPagarItem
    {
        return $this->helper->baixar($id, $data);
    }

    public function reverse(CreateAccountPayableItemCommand $command): ContaPagarItem
    {
        return $this->helper->estornar($command);
    }

    public function destroy(CreateAccountPayableItemCommand $command): void
    {
        $record = $this->findOrFail($command);

        // Pagamento realizado precisa ser estornado antes (o estorno devolve o valor ao caixa).
        if ($record->status !== 'aberto') {
            throw new ContaPagarException(__('account_payable_item.not_open_cannot_delete'));
        }

        $this->repository->delete(new AccountPayableItemId((string) $record->id));
    }

    protected function findOrFail(CreateAccountPayableItemCommand $command): ContaPagarItem
    {
        $record = $this->getByIdHandler->handler($command);

        if (!$record) {
            throw new ContaPagarNotFoundException(__('account_payable_item.not_found'));
        }

        return $record;
    }
}

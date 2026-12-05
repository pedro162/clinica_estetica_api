<?php

namespace App\Helpers;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\Application\Handlers\AccountPayable\UpdateAccountPayableHandler;
use App\Application\Handlers\AccountPayableItem\CreateAccountPayableItemHandler;
use App\Application\Handlers\AccountPayableItem\GetAccountPayableItemByIdHandler;
use App\Application\Handlers\AccountPayableItem\UpdateAccountPayableItemHandler;
use App\Caixa;
use App\ContaPagar;
use App\ContaPagarItem;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;
use App\Exceptions\ContaPagarException;
use App\Exceptions\ContaPagarNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Pagamentos (parcelas/baixas) do contas a pagar.
 *
 * Um pagamento nasce "aberto" (programado) e é baixado em um caixa: a baixa gera uma
 * movimentação negativa (saída) e o estorno devolve o valor ao caixa.
 */
class ContaPagarItemHelper
{
    /** Tolerância de arredondamento (centavos). */
    public const TOLERANCE = 0.01;

    public function __construct(
        protected CreateAccountPayableItemHandler $createItemHandler,
        protected UpdateAccountPayableItemHandler $updateItemHandler,
        protected GetAccountPayableItemByIdHandler $getItemByIdHandler,
        protected UpdateAccountPayableHandler $updateAccountPayableHandler,
        protected AccountPayableRepositoryInterface $accountPayableRepository
    ) {
    }

    /**
     * Principal ainda disponível para novos pagamentos: saldo menos o que já está programado.
     */
    public function saldoDisponivel(ContaPagar $accountPayable): float
    {
        $scheduled = $this->accountPayableRepository->sumOpenNetAmounts(
            new AccountPayableId((string) $accountPayable->id)
        );

        return round($accountPayable->saldoPrincipal() - $scheduled, 2);
    }

    /**
     * Cria um pagamento em aberto.
     *
     * @param float $principal Parte do principal quitada.
     * @param float $interest  Juros pagos.
     * @param float $fee       Multa e acréscimos pagos.
     * @param float $discount  Desconto obtido.
     */
    public function gerarPagamentoItem(
        ContaPagar $accountPayable,
        float $principal,
        float $interest = 0,
        float $fee = 0,
        float $discount = 0,
        array $data = []
    ): ContaPagarItem {
        $errors = [];

        if ($accountPayable->status !== 'aberto') {
            throw new ContaPagarException(__('account_payable.status_not_payable', [
                'id' => $accountPayable->id,
                'status' => __('account_payable.status.' . $accountPayable->status),
            ]));
        }

        if (!($principal > 0)) {
            $errors[] = __('account_payable.invalid_payoff_amount');
        }

        if ($interest < 0) {
            $errors[] = __('account_payable.invalid_interest');
        }

        if ($fee < 0) {
            $errors[] = __('account_payable.invalid_fine');
        }

        if ($discount < 0) {
            $errors[] = __('account_payable.invalid_discount');
        }

        $available = $this->saldoDisponivel($accountPayable);

        if ($principal > 0 && $principal - $available > self::TOLERANCE) {
            $errors[] = __('account_payable.available_balance', ['balance' => $this->money(max($available, 0))]);
        }

        $finalAmount = round($principal + $interest + $fee - $discount, 2);

        if (!($finalAmount > 0)) {
            $errors[] = __('account_payable.final_amount_invalid');
        }

        if ($errors) {
            throw new ContaPagarException(implode('<br/>', array_unique($errors)));
        }

        $item = $this->createItemHandler->handler(CreateAccountPayableItemCommand::build([
            'conta_pagar_id' => $accountPayable->id,
            'documento' => $data['documento'] ?? $data['document'] ?? $accountPayable->documento,
            'descricao' => $data['descricao'] ?? $data['description']
                ?? __('account_payable.payoff_history', ['id' => $accountPayable->id]),
            'dtPagamento' => $data['dtPagamento'] ?? $data['paymentDate'] ?? null,
            'vrBruto' => $finalAmount,
            'vrLiquido' => $finalAmount,
            'vrPago' => 0,
            'vrJuros' => round($interest, 2),
            'vrTaxa' => round($fee, 2),
            'vrDesconto' => round($discount, 2),
            'status' => 'aberto',
            'tpBaixa' => 'user',
            'forma_pagamentos_id' => $data['forma_pagamentos_id'] ?? $data['paymentMethodId'] ?? $accountPayable->forma_pagamento_id,
            'plano_pagamento_id' => $data['plano_pagamento_id'] ?? $data['paymentPlanId'] ?? $accountPayable->plano_pagamento_id,
            'operador_financeiro_id' => $data['operador_financeiro_id'] ?? $data['financialOperatorId']
                ?? $accountPayable->operador_financeiro_id,
        ]));

        if (!$item) {
            throw new ContaPagarException(__('account_payable.generate_error'));
        }

        return $item;
    }

    /**
     * Baixa integral do pagamento no caixa informado (saída de caixa).
     */
    public function baixar(int $id, array $data): ContaPagarItem
    {
        $cashierId = (int) ($data['caixa_id'] ?? $data['cashboxId'] ?? 0);

        if ($id <= 0) {
            throw new ContaPagarException(__('messages.invalid_parameter'));
        }

        if ($cashierId <= 0) {
            throw new ContaPagarException(__('messages.invalid_cashier_parameter'));
        }

        $item = $this->findItem($id);

        if ($item->status !== 'aberto') {
            throw new ContaPagarException(__('account_payable_item.status_not_payable', [
                'id' => $item->id,
                'status' => __('account_payable_item.status.' . $item->status),
            ]));
        }

        $accountPayable = $item->contaPagar;

        if (!$accountPayable) {
            throw new ContaPagarException(__('account_payable_item.header_not_identified'));
        }

        if ($accountPayable->status !== 'aberto') {
            throw new ContaPagarException(__('account_payable.status_not_payable', [
                'id' => $accountPayable->id,
                'status' => __('account_payable.status.' . $accountPayable->status),
            ]));
        }

        if ($item->valorPrincipal() - $accountPayable->saldoPrincipal() > self::TOLERANCE) {
            throw new ContaPagarException(__('account_payable.available_balance', [
                'balance' => $this->money(max($accountPayable->saldoPrincipal(), 0)),
            ]));
        }

        $cashierHelper = app(CaixaHelper::class);
        // getSaldoCaixa trava a linha do caixa até o fim da transação.
        $previousBalance = (float) $cashierHelper->getSaldoCaixa($cashierId);
        $cashier = Caixa::where('active', '=', 'yes')->where('id', '=', $cashierId)->first();

        if (!$cashier) {
            throw new ContaPagarException(__('messages.cashier_not_identified'));
        }

        if (($cashier->status_bloqueio ?? 'liberado') === 'bloqueado') {
            throw new ContaPagarException(__('account_payable_item.cashier_blocked'));
        }

        $amount = round((float) $item->vrLiquido, 2);
        $newBalance = round($previousBalance - $amount, 2);

        if (($cashier->tpSaldo ?? 'positivo') === 'positivo' && $newBalance < 0) {
            throw new ContaPagarException(__('account_payable_item.cashier_insufficient_balance', [
                'balance' => $this->money($previousBalance),
            ]));
        }

        $hash = (string) Str::uuid();
        $now = date('Y-m-d H:i:s');
        $user = Auth::user();

        $movement = app(FinanceiroMovimentacoeHelper::class)->store([
            'referencia' => 'conta_pagars',
            'referencia_id' => $accountPayable->id,
            'sub_referencia' => 'conta_pagar_items',
            'sub_referencia_id' => $item->id,
            'historico' => __('account_payable.movement_history', [
                'id' => $accountPayable->id,
                'supplier' => $accountPayable->pessoa->name ?? $accountPayable->pessoa_id,
            ]),
            'caixa_id' => $cashierId,
            'vr_movimentacao' => -1 * $amount,
            'tp_movimentacao' => 'negativa',
            'conciliado' => 'no',
            'estornado' => 'no',
            'hash_operacao' => $hash,
            'pess_autor_id' => $user->pessoa->id ?? null,
        ]);

        if (!$movement) {
            throw new ContaPagarException(__('account_payable_item.cash_movement_error'));
        }

        $cashierHelper->atualizar(['id' => $cashierId, 'vrSaldo' => $newBalance], $cashierId);

        $this->updateItemHandler->handler(CreateAccountPayableItemCommand::build([
            'id' => $item->id,
            'status' => 'pago',
            'vrPago' => $amount,
            'dtPagamento' => $now,
            'dtBaixa' => $now,
            'caixa_id' => $cashierId,
            'rashBaixa' => $hash,
            'pessoa_baixa_id' => $user->pessoa->id ?? null,
            'descricao' => $data['ds_observacao'] ?? null,
        ]));

        $this->atualizarCabecalho($accountPayable, $item, 1);

        return $this->findItem($id);
    }

    /**
     * Estorna um pagamento: devolve o valor ao caixa e o pagamento volta a ficar em aberto.
     */
    public function estornar(CreateAccountPayableItemCommand $command): ContaPagarItem
    {
        $item = $this->findItem((int) $command->getId());

        if ($item->status !== 'pago') {
            throw new ContaPagarException(__('account_payable_item.status_not_reversible', [
                'id' => $item->id,
                'status' => __('account_payable_item.status.' . $item->status),
            ]));
        }

        $cashierId = (int) ($command->get('cashboxId') ?? $item->caixa_id);
        $cashier = Caixa::where('active', '=', 'yes')->where('id', '=', $cashierId)->first();

        if (!$cashier) {
            throw new ContaPagarException(__('messages.cashier_not_identified'));
        }

        $reversed = app(FinanceiroMovimentacoeHelper::class)->estornarMovimentacaoContaPagar($item, $cashier);

        if (!$reversed) {
            throw new ContaPagarException(__('account_payable_item.movement_not_found'));
        }

        $this->updateItemHandler->handler(CreateAccountPayableItemCommand::build([
            'id' => $item->id,
            'status' => 'aberto',
            'vrPago' => 0,
            'pessoa_estorno_id' => Auth::user()->pessoa->id ?? null,
            'ds_estorno' => $command->get('description') ?? $command->get('reversalDescription'),
        ]));

        // A baixa desfeita deixa de ter data e identificador de baixa.
        ContaPagarItem::where('id', '=', $item->id)->update(['dtBaixa' => null, 'rashBaixa' => null]);

        $this->atualizarCabecalho($item->contaPagar, $item, -1);

        return $this->findItem($item->id);
    }

    /**
     * Soma (+1) ou retira (-1) o pagamento dos totais do cabeçalho e recalcula a situação.
     */
    protected function atualizarCabecalho(ContaPagar $accountPayable, ContaPagarItem $item, int $signal): void
    {
        $accountPayable->refresh();

        $totals = [
            'vrPago' => max(0, round((float) $accountPayable->vrPago + $signal * (float) $item->vrLiquido, 2)),
            'vrJuros' => max(0, round((float) $accountPayable->vrJuros + $signal * (float) $item->vrJuros, 2)),
            'vrTaxa' => max(0, round((float) $accountPayable->vrTaxa + $signal * (float) $item->vrTaxa, 2)),
            'vrDesconto' => max(0, round((float) $accountPayable->vrDesconto + $signal * (float) $item->vrDesconto, 2)),
        ];

        $preview = (new ContaPagar())->forceFill(array_merge([
            'vrLiquido' => $accountPayable->vrLiquido,
            'vrDevolvido' => $accountPayable->vrDevolvido,
        ], $totals));

        $totals['id'] = $accountPayable->id;
        $totals['status'] = $preview->saldoPrincipal() <= self::TOLERANCE ? 'pago' : 'aberto';

        $this->updateAccountPayableHandler->handler(CreateAccountPayableCommand::build($totals));
    }

    protected function findItem(int $id): ContaPagarItem
    {
        $item = $this->getItemByIdHandler->handler(CreateAccountPayableItemCommand::build(['id' => $id]));

        if (!$item) {
            throw new ContaPagarNotFoundException(__('account_payable_item.not_found'));
        }

        return $item;
    }

    protected function money(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }
}

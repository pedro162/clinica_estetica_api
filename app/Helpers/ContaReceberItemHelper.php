<?php

namespace App\Helpers;

use App\Application\Commands\AccountReceivable\CreateAccountReceivableCommand;
use App\Application\Commands\AccountReceivableItem\CreateAccountReceivableItemCommand;
use App\Application\Commands\Cashier\CreateCashierCommand;
use App\Application\Handlers\AccountReceivable\GetAccountReceivableByIdHandler;
use App\Application\Handlers\AccountReceivable\GetAllAccountReceivableHandler;
use App\Application\Handlers\AccountReceivable\UpdateAccountReceivableHandler;
use App\Application\Handlers\AccountReceivableItem\CreateAccountReceivableItemHandler;
use App\Application\Handlers\AccountReceivableItem\GetAccountReceivableItemByIdHandler;
use App\Application\Handlers\AccountReceivableItem\GetAllAccountReceivableItemHandler;
use App\Application\Handlers\AccountReceivableItem\UpdateAccountReceivableItemHandler;
use App\Application\Services\Cashier\CashierApplicationServiceInterface;
use App\Caixa;
use App\ContaReceber;
use App\ContaReceberItem;
use App\Domain\AccountReceivable\Repositories\AccountReceivableRepositoryInterface;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableId;
use App\Domain\Cashier\Repositories\CashierRepositoryInterface;
use App\Domain\Cashier\ValueObjects\CashierId;
use App\Exceptions\CobrancaReceberException;
use App\FormaPagamento;
use App\Utilitarios;
use App\Validators\AccountReceivable\AccountReceivableValidator;
use App\Validators\CaixaValidator;
use App\Validators\ContaReceberItemValidator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ContaReceberItemHelper
{
    protected GetAllAccountReceivableHandler $getAllAccountReceivableHandler;
    protected GetAllAccountReceivableItemHandler $getAllAccountReceivableItemHandler;
    protected UpdateAccountReceivableHandler $updateAccountReceivableHandler;
    protected UpdateAccountReceivableItemHandler $updateAccountReceivableItemHandler;
    protected GetAccountReceivableByIdHandler $getAccountReceivableByIdHandler;
    protected GetAccountReceivableItemByIdHandler $getAccountReceivableItemByIdHandler;
    protected AccountReceivableValidator $accountReceivableValidator;
    protected CreateAccountReceivableItemHandler $createAccountReceivableItemHandler;
    private AccountReceivableRepositoryInterface $repository;
    private CashierRepositoryInterface $cashierRepository;

    public function __construct(
        GetAllAccountReceivableHandler $getAllAccountReceivableHandler,
        GetAllAccountReceivableItemHandler $getAllAccountReceivableItemHandler,
        UpdateAccountReceivableItemHandler $updateAccountReceivableItemHandler,
        GetAccountReceivableItemByIdHandler $getAccountReceivableItemByIdHandler,
        GetAccountReceivableByIdHandler $getAccountReceivableByIdHandler,
        CreateAccountReceivableItemHandler $createAccountReceivableItemHandler,
        UpdateAccountReceivableHandler $updateAccountReceivableHandler,
        AccountReceivableRepositoryInterface $repository,
        CashierRepositoryInterface $cashierRepository
    ) {
        $this->getAllAccountReceivableItemHandler = $getAllAccountReceivableItemHandler;
        $this->getAllAccountReceivableHandler = $getAllAccountReceivableHandler;
        $this->updateAccountReceivableHandler = $updateAccountReceivableHandler;
        $this->updateAccountReceivableItemHandler = $updateAccountReceivableItemHandler;
        $this->getAccountReceivableByIdHandler = $getAccountReceivableByIdHandler;
        $this->getAccountReceivableItemByIdHandler = $getAccountReceivableItemByIdHandler;
        $this->createAccountReceivableItemHandler = $createAccountReceivableItemHandler;
        $this->repository = $repository;
        $this->cashierRepository = $cashierRepository;
    }

    public function validaGerCobrancaItem(ContaReceber $accountReceivableObject, float $billingAmount, int $paymentMethodId, int $paymentPlanId, $financialOperatorId = null, array $data = []): array
    {
        $erros = [];

        $paymentMethodObject = FormaPagamento::where('active', '=', 'yes')
            ->where('id', '=', $paymentMethodId)->first();

        $planOfPaymentObject = $paymentMethodObject
            ? $paymentMethodObject->planoPagamento()
            ->where('plano_pagamentos.active', '=', 'yes')
            ->where('plano_pagamentos.id', '=', $paymentPlanId)->first()
            : null;

        $financialOperatorObject = $paymentMethodObject
            ? $paymentMethodObject->operadorFinanceiro()
            ->where('operador_financeiros.active', '=', 'yes')
            ->where('operador_financeiros.id', '=', $financialOperatorId)->first()
            : null;
        $personObject = $accountReceivableObject->pessoa;
        $openNettAmoun = $this->repository->sumOpenNetAmounts(
            new AccountReceivableId((string) $accountReceivableObject->id)
        );

        $interestValue = $this->moneyValue($data, ['vrJuros', 'interestValue']);
        $feeValue = $this->moneyValue($data, ['vrTaxa', 'feeValue']);
        $discountValue = $this->moneyValue($data, ['vrDesconto', 'discountValue']);

        $interestValue = $interestValue  >= 0 ? $interestValue : 0;
        $feeValue = $feeValue  >= 0 ? $feeValue : 0;
        $discountValue = $discountValue  >= 0 ? $discountValue : 0;

        // Saldo do principal: o que já foi quitado e o que já está em cobranças abertas.
        $billingBalance = round($accountReceivableObject->saldoPrincipal() - abs((float) $openNettAmoun), 2);

        // O valor da cobrança é o valor final (principal + juros + taxa - desconto);
        // para comparar com o saldo considera-se somente o principal.
        $billingPrincipal = round($billingAmount - ($interestValue + $feeValue) + $discountValue, 2);

        $balanceDifference =  $billingBalance - $billingPrincipal;
        $balanceDifferenceFormat = number_format(max($billingBalance, 0), 2, ',', '.');

        if ($billingBalance <= 0) {
            $erros[] = __('account_receivable_item.no_balance_for_charges');
        } elseif ($balanceDifference < -0.02) {
            $erros[] = __('account_receivable_item.new_charges_balance', ['balance' => $balanceDifferenceFormat]);
        }

        if (! $personObject) {
            $erros[] = __('messages.person_code_not_found', ['id' => $accountReceivableObject->pessoa_id]);
        }

        if (! $paymentMethodObject) {
            $erros[] = __('messages.payment_method_not_found', ['id' => $paymentMethodId]);
        }

        if (! $planOfPaymentObject) {
            $erros[] = __('messages.payment_plan_not_found', ['id' => $paymentPlanId]);
        }

        if (!$financialOperatorObject) {
            if ($paymentMethodObject && $paymentMethodObject->hasOperadorFinanceiro == 'yes') {
                $erros[] = __('messages.financial_operator_not_found', ['id' => $financialOperatorId]);
            }
        }

        if (!$billingAmount) {
            $erros[] = __('account_receivable.invalid_charge_amount');
        }

        return $erros;
    }

    public function gerarCobrancaItem(
        ContaReceber $accountReceivableObject,
        float $billingAmount,
        int $paymentMethodId,
        int $paymentPlanId,
        $financialOperatorId = null,
        array $data = []
    ) {
        $paymentMethodObject      = FormaPagamento::where('active', '=', 'yes')
            ->where('id', '=', $paymentMethodId)->first();

        $planOfPaymentObject = $paymentMethodObject
            ? $paymentMethodObject->planoPagamento()
            ->where('plano_pagamentos.active', '=', 'yes')
            ->where('plano_pagamentos.id', '=', $paymentPlanId)->first()
            : null;

        $financialOperatorObject = $paymentMethodObject
            ? $paymentMethodObject->operadorFinanceiro()
            ->where('operador_financeiros.active', '=', 'yes')
            ->where('operador_financeiros.id', '=', $financialOperatorId)->first()
            : null;

        $interestValue = $this->moneyValue($data, ['vrJuros', 'interestValue']);
        $feeValue = $this->moneyValue($data, ['vrTaxa', 'feeValue']);
        $discountValue = $this->moneyValue($data, ['vrDesconto', 'discountValue']);
        $document = $data['documento'] ?? $data['document'] ?? null;
        $document = $document !== null && trim((string) $document) !== '' ? $document : null;
        $description = $data['descricao'] ?? $data['description'] ?? null;

        $erros = $this->validaGerCobrancaItem(
            $accountReceivableObject,
            $billingAmount,
            $paymentMethodId,
            $paymentPlanId,
            $financialOperatorId,
            $data
        );

        if ((is_array($erros) && count($erros) > 0)) {
            throw new CobrancaReceberException(implode('<br/>', $erros));
        }

        $installmentCount = (int) ($data['qtdParcelas'] ?? $planOfPaymentObject->qtdParcelas ?? 1);
        $installmentCount = max(1, $installmentCount);
        $installmentListData = [];

        // Valores arredondados em centavos; o resíduo do arredondamento vai para a primeira parcela.
        $installmentBaseAmount = round($billingAmount / $installmentCount, 2);
        $interestBaseAmount = round($interestValue / $installmentCount, 2);
        $feeBaseAmount = round($feeValue / $installmentCount, 2);
        $discountBaseAmount = round($discountValue / $installmentCount, 2);

        $billingStatus      = 'aberto';
        $settlementType     = 'user';
        $cashRegisterId     = null;
        $isCreditCardPayment = false;

        if (
            trim($paymentMethodObject->tipo) == 'cartao_credito'
            || trim($paymentMethodObject->tipo) == 'cartao_debito'
        ) {
            $isCreditCardPayment = true;

            if ($document !== null && strlen(trim($document)) >= 3) {
                $billingStatus = 'pago';
            }
        }

        for ($i = 0; $i < $installmentCount; $i++) {
            //--- Preparo os dados para salvar -----------------------------------
            $installmentListData[] = [
                'documento' => $document,
                'dtPagamento' => null,
                'dtBaixa' => null,
                'descricao' => $description ?? __('account_receivable.payoff_history', ['id' => $accountReceivableObject->id]),
                'vrBruto' => $installmentBaseAmount,
                'vrLiquido' => $installmentBaseAmount,
                'vrPago' => 0,
                'vrTaxa' => $feeBaseAmount,
                'vrDesconto' => $discountBaseAmount,
                'vrJuros' => $interestBaseAmount,
                'status' => $billingStatus,
                'forma_pagamentos_id' => $paymentMethodObject->id,
                'plano_pagamento_id' => $planOfPaymentObject->id,
                'operador_financeiro_id' => $financialOperatorObject->id ?? null,
                'conta_receber_id' => $accountReceivableObject->id,
                'caixa_id' => $cashRegisterId,
                'tpBaixa' => $settlementType,
                'rashBaixa' => null,
                'bandeira_cartao_id' => $data['bandeira_cartao_id'] ?? null,
                'is_cartao' => $isCreditCardPayment,
            ];
        }

        //-- Jogo a diferença de arredondamento das parcelas na primeira parcela
        $difParcelas = round($billingAmount - ($installmentBaseAmount * $installmentCount), 2);
        $difInterest = round($interestValue - ($interestBaseAmount * $installmentCount), 2);
        $difFeeValue = round($feeValue - ($feeBaseAmount * $installmentCount), 2);
        $difDiscountValue = round($discountValue - ($discountBaseAmount * $installmentCount), 2);

        $installmentListData[0]['vrBruto']    = round($installmentListData[0]['vrBruto'] + $difParcelas, 2);
        $installmentListData[0]['vrLiquido']  = round($installmentListData[0]['vrLiquido'] + $difParcelas, 2);
        $installmentListData[0]['vrJuros']    = round($installmentListData[0]['vrJuros'] + $difInterest, 2);
        $installmentListData[0]['vrTaxa']     = round($installmentListData[0]['vrTaxa'] + $difFeeValue, 2);
        $installmentListData[0]['vrDesconto'] = round($installmentListData[0]['vrDesconto'] + $difDiscountValue, 2);

        if ($billingStatus == 'pago') {
            foreach ($installmentListData as $key => $installmentData) {
                $installmentListData[$key]['dtPagamento'] = date('Y-m-d H:i:s');
                $installmentListData[$key]['dtBaixa'] = date('Y-m-d H:i:s');
                $installmentListData[$key]['vrPago'] = $installmentData['vrLiquido'];
                $installmentListData[$key]['rashBaixa'] = (string) Str::uuid();
            }
        }

        $datacobReceberObjArr = [
            'data_cob_receber_item' => [],
            'data_cob_receber_cartoes' => [],
            'data_cob_receber_boletos' => [],
        ];

        $totalValuePayed = 0;

        if (is_array($installmentListData) && count($installmentListData) > 0) {
            foreach ($installmentListData as $key => $val) {
                $accountReceivableItem = $this->createAccountReceivableItemHandler->handler(
                    CreateAccountReceivableItemCommand::build($val)
                );

                if (! $accountReceivableItem) {
                    throw new CobrancaReceberException(__('account_receivable.generate_error'));
                }

                if ($billingStatus == 'pago') {
                    $totalValuePayed += $accountReceivableItem->vrPago;
                }

                if (!empty($val['is_cartao']) && $val['is_cartao']) {
                    $objCobCartHelper   = app(ContaReceberCartaoHelper::class);
                    $idBandeira         = $data['bandeira_cartao_id'] ?? 1;
                    $dataCartoes        = $objCobCartHelper->gerarCarteiraCartao(
                        $accountReceivableItem->id,
                        $idBandeira,
                        [
                            'status' => 'aberto',
                            'nr_doc' => $val['nr_doc'] ?? $val['documento']
                        ]
                    );

                    if (! $dataCartoes) {
                        throw new CobrancaReceberException(__('account_receivable_item.card_wallet_error'));
                    }

                    $datacobReceberObjArr['data_cob_receber_cartoes'][] = $dataCartoes;
                }

                $datacobReceberObjArr['data_cob_receber_item'][] = $accountReceivableItem;
            }
        } else {
            throw new CobrancaReceberException(__('account_receivable.installments_not_identified'));
        }

        return $datacobReceberObjArr;
    }

    public function baixar(array $data, int $id)
    {
        $erros = [];

        $id = $id ?? $data['id'];
        $cashierRegisterId  = $data['caixa_id'] ?? 0;

        if ($id <= 0) {
            throw new CobrancaReceberException(__('messages.invalid_parameter'));
        }

        if (! ($cashierRegisterId > 0)) {
            throw new CobrancaReceberException(__('messages.invalid_cashier_parameter'));
        }

        $cashierRegisterValidator  = new CaixaValidator();
        $errosEncontrados = $cashierRegisterValidator->validarCaixaBaixar($cashierRegisterId, $data);

        if (is_array($errosEncontrados) && count($errosEncontrados) > 0) {
            $erros = array_merge($erros, $errosEncontrados);
        }

        $objContaReceberItemValidator   = new ContaReceberItemValidator();
        $errosEncontrados               = $objContaReceberItemValidator->validarBaixar($id, $data);

        if (is_array($errosEncontrados) && count($errosEncontrados) > 0) {
            $erros = array_merge($erros, $errosEncontrados);
        }

        if (is_array($erros) && count($erros) > 0) {
            throw new CobrancaReceberException(implode('<br/>', $erros));
        }

        $cashierRegister = $this->cashierRepository->findById(new CashierId((string) $cashierRegisterId));

        if (! $cashierRegister) {
            throw new CobrancaReceberException(__('messages.cashier_not_identified'));
        }

        if (($cashierRegister->status_bloqueio ?? 'liberado') == 'bloqueado') {
            throw new CobrancaReceberException(__('account_receivable_item.cashier_blocked'));
        }

        $registro = $this->getAccountReceivableItemByIdHandler->handler(CreateAccountReceivableItemCommand::build(['id' => $id]));

        if (! $registro) {
            throw new CobrancaReceberException(__('account_receivable_item.account_not_identified'));
        }

        $objCobrancaReceber = $registro->contaReceber;

        if (! $objCobrancaReceber) {
            throw new CobrancaReceberException(__('account_receivable_item.header_not_identified'));
        }

        //--------------------- Gerar movimentação de caixa ----------------------------------------
        $objCaixaHelper = app(CaixaHelper::class);
        $previousBalance = $objCaixaHelper->getSaldoCaixa($cashierRegister->id);

        $objMovimentacaoHelper = new FinanceiroMovimentacoeHelper();
        $settlementHash = Str::uuid();

        $newBalance = $previousBalance + $registro->vrLiquido;

        $dataRequest = [];
        $dataRequest['referencia']         = 'conta_recebers';
        $dataRequest['referencia_id']      = $registro->conta_receber_id;
        $dataRequest['sub_referencia']     = 'conta_receber_items';
        $dataRequest['sub_referencia_id']  = $registro->id;
        $dataRequest['historico']          = __('account_receivable.partial_payoff_history', [
            'id' => $registro->conta_receber_id,
            'customer' => $objCobrancaReceber->pessoa->name,
        ]);
        $dataRequest['caixa_id']           = $cashierRegister->id;
        $dataRequest['vr_movimentacao']    = $registro->vrLiquido;
        $dataRequest['conciliado']         = 'no';
        $dataRequest['estornado']          = 'no';
        $dataRequest['hash_operacao']      = $settlementHash;
        $dataRequest['tp_movimentacao']     = 'positiva';
        $dataRequest['vr_saldo_anterior']   = $previousBalance;
        $dataRequest['vr_saldo']            = $newBalance;

        $registroMovimentacao = $objMovimentacaoHelper->store($dataRequest);

        if (! $registroMovimentacao) {
            throw new CobrancaReceberException(__('account_receivable_item.cash_movement_error'));
        }

        $objCaixaHelper->atualizar(
            ['id' => $cashierRegister->id, 'vrSaldo' => $newBalance],
            $cashierRegister->id
        );

        //--------------------- Marcar o contas a receber como pago ----------------------------------------
        $dataRequest = [];
        $dataRequest['status']         = 'pago';
        $dataRequest['vrPago']         = $registro->vrLiquido;
        $dataRequest['user_update_id'] = Auth::user()->id;
        $dataRequest['id'] = $registro->id;
        $dataRequest['rashBaixa'] = (string) $settlementHash;
        $dataRequest['dtPagamento'] = date('Y-m-d H:i:s');
        $dataRequest['dtBaixa'] = date('Y-m-d H:i:s');
        $dataRequest['caixa_id'] = $cashierRegister->id;
        $dataRequest['pessoa_baixa_id'] = Auth::user()->pessoa->id ?? null;

        $registro->status = 'pago';
        $registro->user_update_id = Auth::user()->id;
        $registro->vrPago = $registro->vrLiquido;

        $this->updateAccountReceivableItemHandler->handler(
            CreateAccountReceivableItemCommand::build($dataRequest)
        );

        //---Atualizo o cabeçalho-------------------------
        $dataRequestBKP = $dataRequest;
        $amountPaidToal = $objCobrancaReceber->vrPago + $dataRequestBKP['vrPago'];
        $dataRequest = [
            'vrPago' => $amountPaidToal,
            'vrTaxa' => $objCobrancaReceber->vrTaxa + $registro->vrTaxa,
            'vrDesconto' => $objCobrancaReceber->vrDesconto + $registro->vrDesconto,
            'vrJuros' => $objCobrancaReceber->vrJuros + $registro->vrJuros,
            'id' => $objCobrancaReceber->id
        ];

        // O cabeçalho é quitado quando o principal (sem juros/taxa, com desconto) cobre o valor líquido.
        $headerPreview = (new ContaReceber())->forceFill([
            'vrLiquido' => $objCobrancaReceber->vrLiquido,
            'vrDevolvido' => $objCobrancaReceber->vrDevolvido,
            'vrPago' => $dataRequest['vrPago'],
            'vrTaxa' => $dataRequest['vrTaxa'],
            'vrDesconto' => $dataRequest['vrDesconto'],
            'vrJuros' => $dataRequest['vrJuros'],
        ]);

        if ($headerPreview->saldoPrincipal() <= 0.02) {
            $dataRequest['status'] = 'pago';
        }

        $this->updateAccountReceivableHandler->handler(
            CreateAccountReceivableCommand::build($dataRequest)
        );

        return $registro;
    }

    /**
     * Lê um valor monetário aceitando as chaves em português (legado) ou em inglês (commands).
     */
    protected function moneyValue(array $data, array $keys): float
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                return (float) Utilitarios::removeMaskMoney($data[$key]);
            }
        }

        return 0.0;
    }

    public function estornarCobrancaItem(
        CreateAccountReceivableItemCommand $command
    ): ?ContaReceberItem {
        $id = $command->getId();
        $caixaId = $command->getCashboxId();

        $registro = $this->getAccountReceivableItemByIdHandler
            ->handler($command);

        if (! $registro) {
            throw new CobrancaReceberException(__('account_receivable_item.account_not_identified'));
        }

        if ($registro->status != 'pago') {
            throw new CobrancaReceberException(
                __('account_receivable_item.status_not_reversible', ['id' => $registro->id, 'status' => $registro->status])
            );
        }

        $objMovimentacaoHelper = app(FinanceiroMovimentacoeHelper::class);
        $caixa = app(CashierApplicationServiceInterface::class)
            ->findById(CreateCashierCommand::build(['id' => $caixaId]));

        if (! $caixa) {
            throw new CobrancaReceberException(__('messages.cashier_not_identified'));
        }

        $objMovimentacaoHelper->estornarMovimentacaoContaReceber(
            $registro,
            $caixa
        );

        $dataRequest = [];
        $dataRequest['status']         = 'aberto';
        $dataRequest['vrPago']         = 0;
        $dataRequest['id'] = $registro->id;
        $dataRequest['pessoa_estorno_id'] = Auth::user()->pessoa->id ?? null;
        $dataRequest['ds_estorno'] = $command->getDataProperties()['description'] ?? null;

        $this->updateAccountReceivableItemHandler->handler(
            CreateAccountReceivableItemCommand::build($dataRequest)
        );

        //---Atualizo o cabeçalho-------------------------
        $objCobrancaReceber = $registro->contaReceber;
        $dataRequest = [
            'vrPago' => $objCobrancaReceber->vrPago - $registro->vrPago,
            'vrTaxa' => $objCobrancaReceber->vrTaxa - $registro->vrTaxa,
            'vrDesconto' => $objCobrancaReceber->vrDesconto - $registro->vrDesconto,
            'vrJuros' => $objCobrancaReceber->vrJuros - $registro->vrJuros,
            'id' => $objCobrancaReceber->id
        ];

        $headerPreview = (new ContaReceber())->forceFill([
            'vrLiquido' => $objCobrancaReceber->vrLiquido,
            'vrDevolvido' => $objCobrancaReceber->vrDevolvido,
            'vrPago' => $dataRequest['vrPago'],
            'vrTaxa' => $dataRequest['vrTaxa'],
            'vrDesconto' => $dataRequest['vrDesconto'],
            'vrJuros' => $dataRequest['vrJuros'],
        ]);

        if ($headerPreview->saldoPrincipal() > 0.02) {
            $dataRequest['status'] = 'aberto';
        }

        $this->updateAccountReceivableHandler->handler(
            CreateAccountReceivableCommand::build($dataRequest)
        );

        return $this->getAccountReceivableItemByIdHandler
            ->handler($command);
    }
}

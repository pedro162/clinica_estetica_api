<?php

namespace App\Helpers;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Handlers\AccountPayable\CreateAccountPayableHandler;
use App\Application\Handlers\AccountPayable\GetAccountPayableByIdHandler;
use App\ContaPagar;
use App\Exceptions\ContaPagarException;
use App\Exceptions\ContaPagarNotFoundException;
use App\FormaPagamento;
use App\Pessoa;
use App\Utilitarios;
use Illuminate\Support\Collection;

/**
 * Lançamento e pagamento do contas a pagar.
 */
class ContaPagarHelper
{
    public function __construct(
        protected CreateAccountPayableHandler $createHandler,
        protected GetAccountPayableByIdHandler $getByIdHandler,
        protected ContaPagarItemHelper $itemHelper
    ) {
    }

    /**
     * Regras do lançamento: credor, forma/plano/operador de pagamento e valor.
     */
    public function validarLancamento(array $data, ?FormaPagamento $paymentMethod, $paymentPlan, $financialOperator): array
    {
        $errors = [];
        $personId = $data['personId'] ?? null;

        if (!Pessoa::where('active', '=', 'yes')->where('id', '=', $personId)->exists()) {
            $errors[] = __('messages.person_code_not_found', ['id' => $personId]);
        }

        if (!$paymentMethod) {
            $errors[] = __('messages.payment_method_not_found', ['id' => $data['paymentMethodId'] ?? '']);
        }

        if (!$paymentPlan) {
            $errors[] = __('messages.payment_plan_not_found', ['id' => $data['paymentPlanId'] ?? '']);
        }

        if (!$financialOperator && $paymentMethod && $paymentMethod->hasOperadorFinanceiro == 'yes') {
            $errors[] = __('messages.financial_operator_not_found', ['id' => $data['financialOperatorId'] ?? '']);
        }

        if (!((float) ($data['netValue'] ?? $data['grossValue'] ?? 0) > 0)) {
            $errors[] = __('account_payable.invalid_amount');
        }

        return $errors;
    }

    /**
     * Gera um contas a pagar por parcela do plano de pagamento.
     *
     * - O vencimento informado é o da primeira parcela; sem ele, hoje + dias da primeira parcela do plano.
     * - O valor é dividido em centavos e o resíduo vai para a primeira parcela.
     * - Com caixa informado (pagamento à vista) gera parcela única e já registra o pagamento.
     */
    public function gerarContaPagar(CreateAccountPayableCommand $command): Collection
    {
        $data = $command->getDataProperties();

        $paymentMethod = FormaPagamento::where('active', '=', 'yes')->where('id', '=', $data['paymentMethodId'] ?? null)->first();
        $paymentPlan = $paymentMethod
            ? $paymentMethod->planoPagamento()->where('plano_pagamentos.active', '=', 'yes')
                ->where('plano_pagamentos.id', '=', $data['paymentPlanId'] ?? null)->first()
            : null;
        $financialOperator = $paymentMethod && !empty($data['financialOperatorId'])
            ? $paymentMethod->operadorFinanceiro()->where('operador_financeiros.active', '=', 'yes')
                ->where('operador_financeiros.id', '=', $data['financialOperatorId'])->first()
            : null;

        $errors = $this->validarLancamento($data, $paymentMethod, $paymentPlan, $financialOperator);

        if ($errors) {
            throw new ContaPagarException(implode('<br/>', $errors));
        }

        $total = round((float) ($data['netValue'] ?? $data['grossValue']), 2);
        $payNow = !empty($data['cashboxId']);
        $installments = $payNow ? 1 : max(1, (int) ($paymentPlan->qtdParcelas ?? 1));
        $interval = (int) ($paymentPlan->qtdDiasIntervaloParcelas ?? 0);

        if (!empty($data['dueDate'])) {
            $dueDate = new \DateTime(substr($data['dueDate'], 0, 10));
        } else {
            $dueDate = new \DateTime(date('Y-m-d'));
            $firstDays = (int) ($paymentPlan->qtd_dias_pri_parcela ?? 0);

            if ($firstDays > 0) {
                $dueDate->add(new \DateInterval('P' . $firstDays . 'D'));
            }
        }

        $installmentAmount = round($total / $installments, 2);
        $residue = round($total - $installmentAmount * $installments, 2);
        $description = $data['description'] ?? __('account_payable.default_description');
        $created = collect();

        for ($i = 1; $i <= $installments; $i++) {
            $amount = $i === 1 ? round($installmentAmount + $residue, 2) : $installmentAmount;
            $date = $dueDate->format('Y-m-d');

            $record = $this->createHandler->handler(CreateAccountPayableCommand::build([
                'pessoa_id' => $data['personId'],
                'filial_id' => $data['branchId'] ?? null,
                'categoria' => $data['category'] ?? 'outros',
                'descricao' => $installments > 1
                    ? __('account_payable.installment_description', [
                        'description' => $description,
                        'current' => $i,
                        'total' => $installments,
                    ])
                    : $description,
                'documento' => $data['document'] ?? null,
                'dtVencimentoOriginal' => $date,
                'dtVencimento' => $date,
                'vrBruto' => $amount,
                'vrLiquido' => $amount,
                'vrDevolvido' => 0,
                'vrPago' => 0,
                'vrTaxa' => 0,
                'vrDesconto' => 0,
                'vrJuros' => 0,
                'referencia' => $data['reference'] ?? null,
                'referencia_id' => $data['referenceId'] ?? null,
                'responsavel_id' => $data['responsibleId'] ?? null,
                'forma_pagamento_id' => $paymentMethod->id,
                'plano_pagamento_id' => $paymentPlan->id,
                'operador_financeiro_id' => $financialOperator->id ?? null,
                'importacao_dados' => 'no',
                'status' => 'aberto',
            ]));

            if (!$record) {
                throw new ContaPagarException(__('account_payable.generate_error'));
            }

            $created->push($record);

            if ($interval > 0) {
                $dueDate->add(new \DateInterval('P' . $interval . 'D'));
            } elseif ($installments > 1) {
                $dueDate->add(new \DateInterval('P1M'));
            }
        }

        if ($payNow) {
            $paid = $this->baixar((int) $created->first()->id, [
                'caixa_id' => $data['cashboxId'],
                'vr_pago' => $total,
                'ds_observacao' => $description,
            ]);

            return collect([$paid]);
        }

        return $created;
    }

    /**
     * Pagamento (total ou parcial) do contas a pagar a partir de um caixa.
     *
     * vr_pago é o principal quitado; o valor que sai do caixa é
     * principal + juros + multa + acréscimo - desconto.
     */
    public function baixar(int $id, array $data): ContaPagar
    {
        if ($id <= 0) {
            throw new ContaPagarException(__('messages.invalid_parameter'));
        }

        $interest = $this->money($data['vr_juros'] ?? 0);
        $fee = $this->money($data['vr_multa'] ?? 0);
        $addition = $this->money($data['vr_acrescimo'] ?? 0);
        $discount = $this->money($data['vr_desconto'] ?? 0);

        if (isset($data['vr_pago']) && $data['vr_pago'] !== '') {
            $principal = $this->money($data['vr_pago']);
        } else {
            // Compatível com o contas a receber: somente o valor final informado.
            $principal = round($this->money($data['vr_final'] ?? 0) - $interest - $fee - $addition + $discount, 2);
        }

        if ($addition < 0) {
            throw new ContaPagarException(__('account_payable.invalid_addition'));
        }

        $accountPayable = $this->getByIdHandler->handler(CreateAccountPayableCommand::build(['id' => $id]));

        if (!$accountPayable) {
            throw new ContaPagarNotFoundException(__('account_payable.not_found'));
        }

        $item = $this->itemHelper->gerarPagamentoItem(
            $accountPayable,
            $principal,
            $interest,
            $fee + $addition,
            $discount,
            [
                'descricao' => $data['ds_observacao'] ?? null,
                'documento' => $data['documento'] ?? null,
            ]
        );

        $this->itemHelper->baixar((int) $item->id, ['caixa_id' => $data['caixa_id'] ?? null]);

        return $this->getByIdHandler->handler(CreateAccountPayableCommand::build(['id' => $id]));
    }

    protected function money($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return round((float) Utilitarios::removeMaskMoney((string) $value), 2);
    }
}

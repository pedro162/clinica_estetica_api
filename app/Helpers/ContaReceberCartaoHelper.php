<?php

namespace App\Helpers;

use App\BandeiraCartao;
use App\ContaReceberCartao;
use App\ContaReceberItem;
use App\Domain\AccountReceivable\Repositories\AccountReceivableRepositoryInterface;
use App\Exceptions\CobrancaReceberException;

class ContaReceberCartaoHelper
{
    public function __construct(protected AccountReceivableRepositoryInterface $accountReceivableRepository)
    {
    }

    public function gerarCarteiraCartao(int $idCobrancaReceberItem, int $idBandeira, array $dados): array
    {
        if (! ($idCobrancaReceberItem > 0)) {
            throw new CobrancaReceberException(__('account_receivable_item.invalid_account_parameter'));
        }

        if (! ($idBandeira > 0)) {
            throw new CobrancaReceberException(__('account_receivable_item.invalid_account_parameter'));
        }

        if (! (is_array($dados) && count($dados) > 0)) {
            throw new CobrancaReceberException(__('account_receivable_item.invalid_additional_data_parameter'));
        }

        $cobrancaReceberItem = ContaReceberItem::where('active', '=', 'yes')->where('id', '=', $idCobrancaReceberItem)->first();

        if (! $cobrancaReceberItem) {
            throw new CobrancaReceberException(__('account_receivable_item.account_code_not_found', ['id' => $idCobrancaReceberItem]));
        }

        $cobrancaReceber = $cobrancaReceberItem->contaReceber;
        if (! $cobrancaReceber) {
            throw new CobrancaReceberException(__('account_receivable_item.account_code_not_found', ['id' => $cobrancaReceberItem->conta_receber_id]));
        }

        $objBandeira = BandeiraCartao::where('active', '=', 'yes')
            ->where('id', '=', $idBandeira)->first();

        if (! $objBandeira) {
            throw new CobrancaReceberException(__('account_receivable_item.card_brand_not_found', ['id' => $idBandeira]));
        }

        $objPessoa              = $cobrancaReceber->pessoa;
        $objFormaPagamento      = $cobrancaReceber->formaPagamento;
        $objPlanoPagamento      = $cobrancaReceber->planoPagamento;
        $objOperadorFinanceiro  = $cobrancaReceber->operadorFinanceiro;
        // A carteira de cartões corresponde ao valor da parcela (item), não ao total do cabeçalho.
        $vrCobranca             = (float) $cobrancaReceberItem->vrLiquido;

        if (! $objPessoa) {
            throw new CobrancaReceberException(__('account_receivable_item.header_person_not_found', ['id' => $cobrancaReceber->id]));
        }

        if (! $objFormaPagamento) {
            throw new CobrancaReceberException(__('account_receivable_item.header_payment_method_not_found', ['id' => $cobrancaReceber->id]));
        }

        if (! $objPlanoPagamento) {
            throw new CobrancaReceberException(__('account_receivable_item.header_payment_plan_not_found', ['id' => $cobrancaReceber->id]));
        }

        if (!$objOperadorFinanceiro) {
            if ($objFormaPagamento->hasOperadorFinanceiro == 'yes') {
                throw new CobrancaReceberException(__('account_receivable_item.header_financial_operator_not_found', ['id' => $cobrancaReceber->id]));
            }
        }

        if (!$vrCobranca) {
            throw new CobrancaReceberException(__('account_receivable_item.invalid_item_charge_amount', ['id' => $cobrancaReceber->id]));
        }

        $qtdParcela         = max(1, (int) ($objPlanoPagamento->qtdParcelas ?? 1));
        $dataParcelas       = [];
        $qtdDiasIntervalo   = $objPlanoPagamento->qtdDiasIntervaloParcelas ?? 0;
        $qtdDiasPriParcela  = $objPlanoPagamento->qtd_dias_pri_parcela ?? 0;
        $vrParcelaBase      = round($vrCobranca / $qtdParcela, 2);

        $objDtVencimento = new \DateTime();

        if ($qtdDiasPriParcela > 0) {
            $objDtVencimento->add(new \DateInterval('P' . $qtdDiasPriParcela . 'D'));
        }

        $vrTotalParelasGeradas = 0;

        for ($i = 0; $i < $qtdParcela; $i++) {
            $dtVencimento = $objDtVencimento->format('Y-m-d H:i:s');
            $dataParcelas[] = [
                'nr_doc' => $dados['nr_doc'] ?? $dados['documento'] ?? null,
                'dt_emissao' => date('Y-m-d H:i:s'),
                'dt_vencimento' => $dtVencimento,
                'dt_baixa' => null,
                'bandeira_cartao_id' => $objBandeira->id,
                'bandeira_name' => $objBandeira->name,
                'vr_bruto' => $vrParcelaBase,
                'vr_liquido' => 0,
                'vr_taxa' => 0,
                'pct_taxa' => 0,
                'vr_outrasTaxas' => 0,
                'status' => $dados['status'] ?? 'aberto',
                'conta_receber_id' => $cobrancaReceber->id,
                'cont_receb_item_id' => $cobrancaReceberItem->id,
                'user_id' => \Auth::User()->id,

            ];

            if ($qtdDiasIntervalo > 0) {
                $objDtVencimento->add(new \DateInterval('P' . $qtdDiasIntervalo . 'D'));
            }

            $vrTotalParelasGeradas += $vrParcelaBase;
        }

        if (! (is_array($dataParcelas) && count($dataParcelas) > 0)) {
            throw new CobrancaReceberException(__('account_receivable_item.invalid_card_wallet_data'));
        }

        $difParcelas = round($vrCobranca - $vrTotalParelasGeradas, 2);

        //-- Jogo a diferença de arredondamento das parcelas na primeira parcela
        if (abs($difParcelas) > 0) {
            $dataParcelas[0]['vr_bruto'] = round($dataParcelas[0]['vr_bruto'] + $difParcelas, 2);
        }

        $cartoesGerados = [];
        foreach ($dataParcelas as $key => $val) {
            $objCobReceberCartao = ContaReceberCartao::create($val);
            if (! $objCobReceberCartao) {
                throw new CobrancaReceberException(__('account_receivable_item.card_wallet_error'));
            }
            $cartoesGerados[] = $objCobReceberCartao;
        }

        return $cartoesGerados;
    }
}

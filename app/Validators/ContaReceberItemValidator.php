<?php

namespace App\Validators;

use App\Caixa;
use App\ContaReceberItem;
use App\Exceptions\CobrancaReceberException;
use Illuminate\Support\Facades\Validator;

class ContaReceberItemValidator
{
    public function validarBaixar(int $id, array $dados = [])
    {
        $erros = [];

        $id                     = $id ?? $dados['id'];
        $caixa_id               = $dados['caixa_id'] ?? 0;
        $dados['receber_id']     = $id;

        $errosEncontrados = $this->validaBaixaRequest($dados);

        if (is_array($errosEncontrados) && count($errosEncontrados) > 0) {
            $erros =  array_merge($errosEncontrados, $erros);
        }

        if (is_array($erros) && count($erros) > 0) {
            throw new CobrancaReceberException(implode('<br/>', $erros));
        }

        if ($id > 0) {
            $registro = ContaReceberItem::where('active', '=', 'yes')
                ->where('id', '=', $id)->first();

            if (! $registro) {
                throw new CobrancaReceberException(__('account_receivable_item.account_not_identified'));
            } else {
                if (! ($registro->status == 'aberto')) {
                    $erros[] = __('account_receivable.status_not_payable', ['id' => $registro->id, 'status' => $registro->status]);
                }

                $objCobrancaReceber = $registro->contaReceber;

                if (! $objCobrancaReceber) {
                    throw new CobrancaReceberException(__('account_receivable_item.header_not_identified'));
                }

                // Compara somente o principal: juros/taxa não consomem saldo e o desconto quita principal.
                $saldoPrincipal = $objCobrancaReceber->saldoPrincipal();
                $principalItem = (float) $registro->vrLiquido
                    - (float) $registro->vrJuros
                    - (float) $registro->vrTaxa
                    + (float) $registro->vrDesconto;
                $saldoFormat = number_format(max($saldoPrincipal, 0), 2, ',', '.');

                if (($saldoPrincipal - $principalItem) < -0.02) {
                    $erros[] = __('account_receivable_item.available_balance', ['balance' => $saldoFormat]);
                }
            }
        }

        if ($caixa_id > 0) {
            $objCaixa = Caixa::where('active', '=', 'yes')
                ->where('id', '=', $caixa_id)->first();

            if (! $objCaixa) {
                throw new CobrancaReceberException(__('messages.cashier_not_identified'));
            }
        }

        return $erros;
    }

    protected function validaBaixaRequest(array $dados)
    {
        $errosEncontrados = [];

        $validator = Validator::make($dados, [
            'ds_observacao' => 'nullable|max:255|min:2',
            'caixa_id' => 'required|integer|min:1',
            'receber_id' => 'required|integer|min:1',
            'vr_pago'   => 'nullable|numeric|min:0',
        ], [
            'ds_observacao.max' => __('account_receivable_item.note_max'),
            'ds_observacao.min' => __('account_receivable_item.note_min'),
            'caixa_id.required' => __('account_receivable_item.cashier_required'),
            'caixa_id.min' => __('account_receivable_item.invalid_cashier_code'),
            'receber_id.required' => __('account_receivable_item.account_required'),
            'receber_id.min' => __('account_receivable_item.invalid_account_code'),
            'vr_pago.numeric' => __('account_receivable_item.invalid_paid_amount'),
            'vr_pago.min' => __('account_receivable_item.negative_paid_amount'),
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = '';

            foreach ($errors->all() as $mensagem) {
                $msg .= $mensagem . '<br/>';
            }

            $errosEncontrados[] = $msg;
            ;
        }

        return $errosEncontrados;
    }
}

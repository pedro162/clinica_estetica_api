<?php

namespace App\Http\Resources\V1\AccountPayableItem;

use Illuminate\Http\Resources\Json\JsonResource;

class GetAllAccountPayableItemResource extends JsonResource
{
    /**
     * Mesmo formato do contas a receber: { data: <lista ou paginação> }.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => parent::toArray($request),
        ];
    }
}

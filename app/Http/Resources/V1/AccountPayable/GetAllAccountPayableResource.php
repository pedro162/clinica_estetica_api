<?php

namespace App\Http\Resources\V1\AccountPayable;

use Illuminate\Http\Resources\Json\JsonResource;

class GetAllAccountPayableResource extends JsonResource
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

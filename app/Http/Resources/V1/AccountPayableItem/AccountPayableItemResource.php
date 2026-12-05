<?php

namespace App\Http\Resources\V1\AccountPayableItem;

use Illuminate\Http\Resources\Json\JsonResource;

class AccountPayableItemResource extends JsonResource
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return parent::toArray($request);
    }
}

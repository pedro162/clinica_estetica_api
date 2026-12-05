<?php

namespace App\Http\Resources\V1\AccountPayable;

use Illuminate\Http\Resources\Json\JsonResource;

class AccountPayableResource extends JsonResource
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

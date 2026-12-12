<?php

namespace App\Http\Resources\Web;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'branch'     => $this->whenLoaded('branch', fn () => [
                'id'   => $this->branch->id,
                'name' => $this->branch->name,
            ]),
            'wilaya'     => $this->whenLoaded('wilaya', fn () => [
                'id'   => $this->wilaya->id,
                'name' => $this->wilaya->name,
            ]),
            'firstname'  => $this->firstname,
            'lastname'   => $this->lastname,
            'phone'      => $this->phone,
            'birthdate'  => $this->birthdate?->toDateString(),
            'address'    => $this->address,
            'occupation' => $this->occupation,
            'employer'   => $this->employer,
            'nin'        => $this->nin,
            'ccp_number' => $this->ccp_number,
            'ccp_key'    => $this->ccp_key,
            'eccp'       => $this->eccp,
            'is_banned'  => $this->is_banned,
            'rating'     => $this->rating,
            'total_paid' => $this->when($this->relationLoaded('draws'), fn () => $this->total_paid),
            'total_unpaid' => $this->when($this->relationLoaded('draws'), fn () => $this->total_unpaid),
            'draws'      => DrawResource::collection($this->whenLoaded('draws')),
            'image'      => $this->getFirstMediaUrl('image') ?: null,
            'documents'  => $this->getMedia('documents')->map(fn ($media) => [
                'id'  => $media->id,
                'url' => $media->getUrl(),
                'name' => $media->file_name,
            ])->values(),
            'metadata'   => $this->metadata,
            // Financial records hidden with the contracts (installment sales) feature.
            // 'financial_records' => FinancialRecordResource::collection($this->whenLoaded('financialRecords')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'created_by' => new AvatarResource($this->whenLoaded('creator')),
            'updated_by' => new AvatarResource($this->whenLoaded('updater')),
        ];
    }
}

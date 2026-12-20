<?php

namespace App\Http\Resources\Profile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'login' => $this->login,
            'is_admin' => $this->is_admin,
            'avatar_id' => $this->avatar_image_id,
            'logo_text' => $this->logo_text,
            'status' => $this->status,
            'requests' => \App\Models\Subscription::where('target_id', $this->id)->whereNull('accepted_at')->count(),
        ];
    }
}
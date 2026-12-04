<?php

namespace App\View\Components;

use App\Models\Advertisement;
use App\Services\AdService;
use Illuminate\View\Component;

class AdSlot extends Component
{
    public ?Advertisement $ad;

    public function __construct(public string $placement, public ?string $device = null)
    {
        try {
            $this->ad = app(AdService::class)->pick($placement, $device);
        } catch (\Throwable $e) {
            report($e);
            $this->ad = null;
        }
    }

    public function shouldRender(): bool
    {
        return $this->ad !== null;
    }

    public function render()
    {
        return view('components.ad-slot', ['clickUrl' => app(AdService::class)->clickUrl($this->ad)]);
    }
}

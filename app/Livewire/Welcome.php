<?php

namespace App\Livewire;

use App\Actions\Profile\CloseWelcome;
use App\Support\Actor\ResolveActor;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The card that points a person to the overview, until they close it.
 */
class Welcome extends Component
{
    public function close(): void
    {
        app(CloseWelcome::class)->handle(app(ResolveActor::class)->current());
    }

    public function render(): View
    {
        return view('livewire.welcome');
    }
}

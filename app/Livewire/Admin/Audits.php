<?php

namespace App\Livewire\Admin;

use App\Models\Audit;
use Illuminate\Contracts\View\View;
use Livewire\{Component, WithPagination};

class Audits extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.admin.audits', ['audits' => Audit::with('user:id,name')->latest('id')->paginate(50)])->title('Auditoria');
    }
}

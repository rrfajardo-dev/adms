<?php

namespace App\View\Components;

use App\Support\Navigation\MenuBuilder;
use App\Support\Portal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;

/** <x-sidebar /> renders the menu for the current portal and signed-in person. */
class Sidebar extends Component
{
    public array $menu;

    public function __construct(MenuBuilder $builder, Request $request)
    {
        $portal = Portal::current();

        $this->menu = $builder->build($portal, Portal::actor($portal), $request);
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}

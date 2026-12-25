{{-- Rendered from config/navigation.php by App\Support\Navigation\MenuBuilder. Do not hard-code menu items here. --}}
<div class="sidebar" id="sidebar">
    <div class="sidebar-inner slimscroll">
        <nav class="sidebar-menu" data-sidebar-menu aria-label="Main navigation">
            <ul>
                @foreach ($menu as $item)
                    @include('partials.sidebar-item', ['item' => $item, 'level' => 0])
                @endforeach
            </ul>
        </nav>
    </div>
</div>

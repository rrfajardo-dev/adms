@if (isset($item['heading']))
    <li class="menu-heading"><span>{{ $item['heading'] }}</span></li>
@else
    @php($hasChildren = ! empty($item['children']))

    @if ($hasChildren)
        {{-- Parent: the "active" class goes on the link, never on the <li>, because the theme styles every link inside li.active. --}}
        <li class="submenu {{ $item['open'] ? 'open' : '' }}">
            <a href="javascript:void(0);" role="button"
               class="{{ $item['open'] || $item['active'] ? 'active' : '' }} {{ $item['open'] ? 'subdrop' : '' }}"
               aria-expanded="{{ $item['open'] ? 'true' : 'false' }}">
                @include('partials.sidebar-icon', ['item' => $item, 'level' => $level])
                <span>{{ $item['label'] }}</span>
                <span class="menu-arrow"></span>
            </a>
            <ul style="display: {{ $item['open'] ? 'block' : 'none' }}">
                @foreach ($item['children'] as $child)
                    @include('partials.sidebar-item', ['item' => $child, 'level' => $level + 1])
                @endforeach
            </ul>
        </li>
    @else
        <li>
            <a href="{{ $item['url'] ?? 'javascript:void(0);' }}"
               class="{{ $item['active'] ? 'active' : '' }}"
               @if ($item['active']) aria-current="page" @endif>
                @include('partials.sidebar-icon', ['item' => $item, 'level' => $level])
                <span>{{ $item['label'] }}</span>
            </a>
        </li>
    @endif
@endif

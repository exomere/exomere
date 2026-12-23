<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">

    <!-- ! Hide app brand if navbar-full -->
    <div class="app-brand demo">
        <a href="{{url('/')}}" class="app-brand-link">
            <span class="app-brand-logo demo">
                
            </span>
            <img style='width:200px;' src="{{asset('img/logo_horizontal.png')}}" alt="" class=" h-full object-cover ">
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        @can('manage-about')
            <li class="menu-item {{ request()->routeIs('erp.about.*') ? 'active' : '' }}">
                <a class="menu-link" href="{{ route('erp.about.edit') }}">
                    <i class="menu-icon tf-icons bx bx-edit"></i><div>ABOUT US 관리</div>
                </a>
            </li>
        @endcan
        @foreach ($menuData[0]['menu'] as $menu)
            <?php $menu = (object) $menu?>
         
            {{-- adding active and open class if child is active --}}
            @if($menu->read == 'all' || $menu->read == request()->session()->get("member_type") || request()->session()->get("member_level") > 90) 
                {{-- menu headers --}}
                @if (isset($menu->menuHeader))
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">{{ __($menu->menuHeader) }}</span>
                        </li>
                @else

                    {{-- active menu method --}}
                    @php
                        $activeClass = null;
                        $currentRouteName = Route::currentRouteName();

                        if ($currentRouteName === $menu->slug) {
                        $activeClass = 'active';
                        }
                        elseif (isset($menu->submenu)) {
                        if (gettype($menu->slug) === 'array') {
                        foreach($menu->slug as $slug){
                        if (str_contains($currentRouteName,$slug) and strpos($currentRouteName,$slug) === 0) {
                        $activeClass = 'active open';
                        }
                        }
                        }
                        else{
                        if (str_contains($currentRouteName,$menu->slug) and strpos($currentRouteName,$menu->slug) === 0) {
                        $activeClass = 'active open';
                        }
                        }

                        }
                    @endphp

                    {{-- main menu --}}
                    <li class="menu-item {{$activeClass}}">
                        <a href="{{ isset($menu->url) ? url($menu->url) : 'javascript:void(0);' }}" class="{{ isset($menu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}" @if (isset($menu->target) and !empty($menu->target)) target="_blank" @endif>
                            @isset($menu->icon)
                                <i class="{{ $menu->icon }}"></i>
                            @endisset
                            <div>{{ isset($menu->name) ? __($menu->name) : '' }}</div>
                            @isset($menu->badge)
                                <div class="badge bg-{{ $menu->badge[0] }} rounded-pill ms-auto">{{ $menu->badge[1] }}</div>
                            @endisset
                        </a>

                        {{-- submenu --}}

                      
                        @isset($menu->submenu)
                        
                                @include('layouts.sections.menu.submenu',['menu' => $menu->submenu])
                            
                            
                        @endisset
                    </li>
                @endif
            @endif
        @endforeach
    </ul>

</aside>

<nav x-data="{ open: false, emailMenuOpen: false, networkMenuOpen: false, offerMenuOpen: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center">
                        <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center mr-2">
                            <span class="text-white font-bold text-sm">MTM</span>
                        </div>
                        <span class="text-xl font-bold text-gray-800">SMTP_PRO</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    
                    <x-nav-link :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')">
                        {{ __('Campaigns') }}
                    </x-nav-link>
                    
                    <!-- Email Management Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" 
                                @click.away="open = false"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out {{ request()->routeIs('email-lists.*') || request()->routeIs('isps.*') || request()->routeIs('geos.*') || request()->routeIs('blacklist.*') || request()->routeIs('hardbounce.*') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            {{ __('Email Management') }}
                            <svg class="ml-2 -mr-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 w-48 mt-2 origin-top-right bg-white border border-gray-200 divide-y divide-gray-100 rounded-md shadow-lg outline-none z-50">
                            <div class="py-1">
                                <a href="{{ route('email-lists.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('email-lists.*') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-list mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    Email Lists
                                </a>
                                <a href="{{ route('email-lists.create') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-plus mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    Add Email List
                                </a>
                                <a href="{{ route('isps.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('isps.*') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-server mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    ISP Management
                                </a>
                                <a href="{{ route('geos.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('geos.*') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-globe mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    Geo Management
                                </a>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('blacklist.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('blacklist.*') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-ban mr-3 text-red-400 group-hover:text-red-500"></i>
                                    Blacklist
                                </a>
                                <a href="{{ route('hardbounce.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('hardbounce.*') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-exclamation-triangle mr-3 text-yellow-400 group-hover:text-yellow-500"></i>
                                    Hard Bounce
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <x-nav-link :href="route('smtp-accounts.index')" :active="request()->routeIs('smtp-accounts.*')">
                        {{ __('SMTP Accounts') }}
                    </x-nav-link>
                    
                    <!-- Networks Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" 
                                @click.away="open = false"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out {{ request()->routeIs('networks.*') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            {{ __('Networks') }}
                            <svg class="ml-2 -mr-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 w-48 mt-2 origin-top-right bg-white border border-gray-200 divide-y divide-gray-100 rounded-md shadow-lg outline-none z-50">
                            <div class="py-1">
                                <a href="{{ route('networks.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('networks.index') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-network-wired mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    All Networks
                                </a>
                                <a href="{{ route('networks.create') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('networks.create') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-plus mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    Add Network
                                </a>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('networks.index', ['api_driver' => 'everflow']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-bolt mr-3 text-blue-400 group-hover:text-blue-500"></i>
                                    Everflow Networks
                                </a>
                                <a href="{{ route('networks.index', ['api_driver' => 'cake']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-birthday-cake mr-3 text-pink-400 group-hover:text-pink-500"></i>
                                    Cake Networks
                                </a>
                                <a href="{{ route('networks.index', ['api_driver' => 'hitpath']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-crosshairs mr-3 text-green-400 group-hover:text-green-500"></i>
                                    HitPath Networks
                                </a>
                                <a href="{{ route('networks.index', ['api_driver' => 'hasoffers']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-handshake mr-3 text-purple-400 group-hover:text-purple-500"></i>
                                    HasOffers Networks
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Offers Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" 
                                @click.away="open = false"
                                class="inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out {{ request()->routeIs('offers.*') ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            {{ __('Offers') }}
                            <svg class="ml-2 -mr-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 w-48 mt-2 origin-top-right bg-white border border-gray-200 divide-y divide-gray-100 rounded-md shadow-lg outline-none z-50">
                            <div class="py-1">
                                <a href="{{ route('offers.index') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('offers.index') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-tags mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    All Offers
                                </a>
                                <a href="{{ route('offers.create') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('offers.create') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-plus mr-3 text-gray-400 group-hover:text-gray-500"></i>
                                    Create Offer
                                </a>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('offers.index', ['status' => 'active']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-check-circle mr-3 text-green-400 group-hover:text-green-500"></i>
                                    Active Offers
                                </a>
                                <a href="{{ route('offers.index', ['status' => 'inactive']) }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-pause-circle mr-3 text-yellow-400 group-hover:text-yellow-500"></i>
                                    Inactive Offers
                                </a>
                                <a href="{{ route('offers.creatives') }}" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('offers.creatives') ? 'bg-gray-100' : '' }}">
                                    <i class="fas fa-palette mr-3 text-purple-400 group-hover:text-purple-500"></i>
                                    Creative Assets
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <x-nav-link :href="route('queue.index')" :active="request()->routeIs('queue.*')">
                        {{ __('Queue') }}
                    </x-nav-link>
                    
                    <x-nav-link :href="route('ai-analytics.index')" :active="request()->routeIs('ai-analytics.*')">
                        {{ __('Analytics') }}
                    </x-nav-link>
                    
                    <x-nav-link :href="route('logs.index')" :active="request()->routeIs('logs.*')">
                        {{ __('Logs') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @auth
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}" x-data>
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                $el.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
                @else
                <div class="flex items-center space-x-4">
                    <a href="{{ route('login') }}" class="text-sm text-gray-500 hover:text-gray-700">Log in</a>
                </div>
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            
            <x-responsive-nav-link :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')">
                {{ __('Campaigns') }}
            </x-responsive-nav-link>
            
            <!-- Email Management Mobile Menu -->
            <div x-data="{ emailMenuOpen: false }">
                <button @click="emailMenuOpen = !emailMenuOpen" class="w-full flex items-center px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-100">
                    <span>Email Management</span>
                    <svg class="ml-auto h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
                
                <div x-show="emailMenuOpen" class="pl-4 space-y-1">
                    <x-responsive-nav-link :href="route('email-lists.index')" :active="request()->routeIs('email-lists.*')">
                        {{ __('Email Lists') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('email-lists.create')">
                        {{ __('Add Email List') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('isps.index')" :active="request()->routeIs('isps.*')">
                        {{ __('ISP Management') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('geos.index')" :active="request()->routeIs('geos.*')">
                        {{ __('Geo Management') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('blacklist.index')" :active="request()->routeIs('blacklist.*')">
                        {{ __('Blacklist') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('hardbounce.index')" :active="request()->routeIs('hardbounce.*')">
                        {{ __('Hard Bounce') }}
                    </x-responsive-nav-link>
                </div>
            </div>
            
            <x-responsive-nav-link :href="route('smtp-accounts.index')" :active="request()->routeIs('smtp-accounts.*')">
                {{ __('SMTP Accounts') }}
            </x-responsive-nav-link>
            
            <!-- Networks Mobile Menu -->
            <div x-data="{ networkMenuOpen: false }">
                <button @click="networkMenuOpen = !networkMenuOpen" class="w-full flex items-center px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-100">
                    <span>Networks</span>
                    <svg class="ml-auto h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
                
                <div x-show="networkMenuOpen" class="pl-4 space-y-1">
                    <x-responsive-nav-link :href="route('networks.index')" :active="request()->routeIs('networks.index')">
                        {{ __('All Networks') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('networks.create')" :active="request()->routeIs('networks.create')">
                        {{ __('Add Network') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('networks.index', ['api_driver' => 'everflow'])">
                        {{ __('Everflow Networks') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('networks.index', ['api_driver' => 'cake'])">
                        {{ __('Cake Networks') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('networks.index', ['api_driver' => 'hitpath'])">
                        {{ __('HitPath Networks') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('networks.index', ['api_driver' => 'hasoffers'])">
                        {{ __('HasOffers Networks') }}
                    </x-responsive-nav-link>
                </div>
            </div>
            
            <!-- Offers Mobile Menu -->
            <div x-data="{ offerMenuOpen: false }">
                <button @click="offerMenuOpen = !offerMenuOpen" class="w-full flex items-center px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-100">
                    <span>Offers</span>
                    <svg class="ml-auto h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
                
                <div x-show="offerMenuOpen" class="pl-4 space-y-1">
                    <x-responsive-nav-link :href="route('offers.index')" :active="request()->routeIs('offers.index')">
                        {{ __('All Offers') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('offers.create')" :active="request()->routeIs('offers.create')">
                        {{ __('Import Single Offer') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('offers.index', ['status' => 'active'])">
                        {{ __('Active Offers') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('offers.index', ['status' => 'inactive'])">
                        {{ __('Inactive Offers') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('offers.creatives')" :active="request()->routeIs('offers.creatives')">
                        {{ __('Creative Assets') }}
                    </x-responsive-nav-link>
                </div>
            </div>
            
            <x-responsive-nav-link :href="route('queue.index')" :active="request()->routeIs('queue.*')">
                {{ __('Queue') }}
            </x-responsive-nav-link>
            
            <x-responsive-nav-link :href="route('ai-analytics.index')" :active="request()->routeIs('ai-analytics.*')">
                {{ __('Analytics') }}
            </x-responsive-nav-link>
            
            <x-responsive-nav-link :href="route('logs.index')" :active="request()->routeIs('logs.*')">
                {{ __('Logs') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            @auth
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
            @else
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">Guest</div>
                <div class="font-medium text-sm text-gray-500">Please login to continue</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('login')">
                    {{ __('Login') }}
                </x-responsive-nav-link>
            </div>
            @endauth
        </div>
    </div>
</nav>

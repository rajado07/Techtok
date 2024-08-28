<!-- ========== Left Sidebar Start ========== -->
<div class="leftside-menu">

    <!-- Brand Logo Light -->
    <a href="{{ route('any', 'index') }}" class="logo logo-light">
        <span class="logo-lg">
            <img src="/images/logo.png" alt="logo">
        </span>
        <span class="logo-sm">
            <img src="/images/logo-sm.png" alt="small logo">
        </span>
    </a>

    <!-- Brand Logo Dark -->
    <a href="{{ route('any', 'index') }}" class="logo logo-dark">
        <span class="logo-lg">
            <img src="/images/logo-dark.png" alt="logo">
        </span>
        <span class="logo-sm">
            <img src="/images/logo-sm.png" alt="small logo">
        </span>
    </a>

    <!-- Sidebar Hover Menu Toggle Button -->
    <div class="button-sm-hover" data-bs-toggle="tooltip" data-bs-placement="right" title="Show Full Sidebar">
        <i class="ri-checkbox-blank-circle-line align-middle"></i>
    </div>

    <!-- Full Sidebar Menu Close Button -->
    <div class="button-close-fullsidebar">
        <i class="ri-close-fill align-middle"></i>
    </div>

    <!-- Sidebar -left -->
    <div class="h-100" id="leftside-menu-container" data-simplebar>
        <!-- Leftbar User -->
        <div class="leftbar-user">
            <a href="{{ route('second', ['pages', 'profile']) }}">
                <img src="/images/users/avatar-1.jpg" alt="user-image" height="42" class="rounded-circle shadow-sm">
                <span class="leftbar-user-name mt-2">Tosha Minner</span>
            </a>
        </div>

        <!--- Sidemenu -->
        <ul class="side-nav">

            <li class="side-nav-title">Navigation</li>

            <li class="side-nav-item">
                <a href="{{ route('any', 'index') }}" class="side-nav-link">
                    <i class="ri-dashboard-line"></i>
                    <span> Dashboards </span>
                </a>
            </li>

            <li class="side-nav-title">Task</li>

            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarUpload" aria-expanded="false" aria-controls="sidebarEmail"
                    class="side-nav-link">
                    <i class=" ri-upload-2-line"></i>
                    <span> Uploads </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarUpload">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['uploads', 'task']) }}">Task</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['uploads', 'exception']) }}">Exception</a>
                        </li>
                    </ul>
                </div>
            </li>

            @can('access engagements')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarEnggagment" aria-expanded="false"
                    aria-controls="sidebarTasks" class="side-nav-link">
                    <i class="ri-share-line"></i>
                    <span> Engagements </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarEnggagment">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['engagements', 'dashboard']) }}">Dashboard</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['engagements', 'views']) }}">Views</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['engagements', 'comments']) }}">Comments</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @can('access orders')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarOrder" aria-expanded="false" aria-controls="sidebarTasks"
                    class="side-nav-link">
                    <i class="ri-shopping-cart-line"></i>
                    <span> Orders </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarOrder">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['task', 'list']) }}">Orders</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['task', 'details']) }}">Waiting Payment</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['task', 'details']) }}">Address Management</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @can('access lives')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarLiveStreaming" aria-expanded="false"
                    aria-controls="sidebarTasks" class="side-nav-link">
                    <i class="ri-signal-tower-line"></i>
                    <span> Live Streamings </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarLiveStreaming">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['live', 'comments']) }}">Comments & Share</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['live', 'views']) }}">Tap-tap Like & Views</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @if(Auth::user()->can('access devices') || Auth::user()->can('access accounts') || Auth::user()->can('access users') || Auth::user()->can('access channels') || Auth::user()->can('access brands') || Auth::user()->can('access comments'))
                <li class="side-nav-title">Manage</li>
            @endif

            @can('access devices')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarDevice" aria-expanded="false" aria-controls="sidebarTasks"
                    class="side-nav-link">
                    <i class="ri-smartphone-line"></i>
                    <span> Device </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarDevice">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['devices', 'manage']) }}">Manage</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['devices', 'groups']) }}">Groups</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @can('access accounts')
            <li class="side-nav-item">
                <a href="{{ route('second', ['accounts', 'list']) }}" class="side-nav-link">
                    <i class="ri-contacts-book-2-line"></i>
                    <span> Accounts </span>
                </a>
            </li>
            @endcan

            @can('access users')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarUsers" aria-expanded="false" aria-controls="sidebarTasks"
                    class="side-nav-link">
                    <i class="ri-user-line"></i>
                    <span> Users </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarUsers">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['users', 'index']) }}">All Users</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['roles', 'index']) }}">User Roles</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['permissions', 'index']) }}">User Permissions</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @can('access channels')
            <li class="side-nav-item">
                <a href="{{ route('second', ['channels', 'channel']) }}" class="side-nav-link">
                    <i class="ri-bubble-chart-line"></i>
                    <span> Channels </span>
                </a>
            </li>
<<<<<<< HEAD
            @endcan
=======
>>>>>>> 8932c4eeec6d3acf737012af433700eea541d63f

            @can('access brands')
            <li class="side-nav-item">
                <a href="{{ route('second', ['brands', 'brand']) }}" class="side-nav-link">
                    <i class="ri-leaf-line"></i>
                    <span> Brands </span>
                </a>
            </li>
            @endcan

            @can('access comments')
            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarComments" aria-expanded="false" aria-controls="sidebarTasks"
                    class="side-nav-link">
                    <i class="ri-message-line"></i>
                    <span> Comments </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarComments">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['comments', 'comment-categories']) }}">Category Comments</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['comments', 'comment-list']) }}">List Comments</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan

            @can('access actions')
            <li class="side-nav-title">Action</li>

            <li class="side-nav-item">
                <a data-bs-toggle="collapse" href="#sidebarActions" aria-expanded="false" aria-controls="sidebarTasks"
                    class="side-nav-link">
                    <i class="ri-code-line"></i>
                    <span> Actions </span>
                    <span class="menu-arrow"></span>
                </a>
                <div class="collapse" id="sidebarActions">
                    <ul class="side-nav-second-level">
                        <li>
                            <a href="{{ route('second', ['actions', 'cron']) }}">Cron</a>
                        </li>
                        <li>
                            <a href="{{ route('second', ['actions', 'log']) }}">Log</a>
                        </li>
                    </ul>
                </div>
            </li>
            @endcan


        </ul>
        <!--- End Sidemenu -->

        <div class="clearfix"></div>
    </div>
</div>
<!-- ========== Left Sidebar End ========== -->

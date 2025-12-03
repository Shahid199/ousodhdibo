<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trans('panel.site_title') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" href="{{asset('favicon.png')}}" />
    <!-- App css -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />

    <!-- icons -->
    <link href="{{ asset('assets/libs/select2/css/select2.min.css') }}" rel="stylesheet" />
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datetimepicker/4.17.47/css/bootstrap-datetimepicker.min.css"
        rel="stylesheet" />

    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.datatables.net/1.10.19/css/jquery.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/select/1.3.0/css/select.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/buttons/1.2.4/css/buttons.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.5.1/min/dropzone.min.css" rel="stylesheet" />
    <link href="{{ asset('assets/libs/toastr/build/toastr.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet" />
    @yield('styles')

    <style>
        .scrollbar::-webkit-scrollbar {
            width: 7px;
        }

        .scrollbar::-webkit-scrollbar-track {
            -webkit-border-radius: 0px;
            border-radius: 0px;
            background: rgba(0, 0, 0, 0.25);
        }

        .scrollbar::-webkit-scrollbar-thumb {
            -webkit-border-radius: 5px;
            border-radius: 0px;
            /*background: rgba(0, 0, 0, 0.5);*/
            background-color: #00695c;
            cursor: move;
            /* fallback if grab cursor is unsupported */
            cursor: grab;
            cursor: -moz-grab;
            cursor: -webkit-grab;
        }

        .scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.6);
            cursor: move;
            /* fallback if grab cursor is unsupported */
            cursor: grab;
            cursor: -moz-grab;
            cursor: -webkit-grab;
        }

        .scrollbar::-webkit-scrollbar-thumb:window-inactive {
            background: rgba(0, 0, 0, 0.1);
        }

        .scrollbar::-webkit-scrollbar-thumb {
            border-radius: 0px;
            background-color: #26759c;
        }

        .scrollbar::-webkit-scrollbar {
            width: 5px;
            border-radius: 0px;
        }

        .m-height-max {
            max-height: calc(94vh - 160px);
            overflow-y: auto;
        }

        .table-sticky th{
            /*background-color: #26759c !important;*/
            background-color: #00695c !important;
            color: #fff;
            position: sticky;
            top: 0;
            padding: 0.5rem 0.85rem;
        }
        .table-head,
        .last-row  {
            /*background-color: #26759c !important;*/
            background-color: #00695c !important;
            color: #fff;
        }

        .table-sticky .last-row {
            position: sticky;
            bottom: 0;
        }

        .relative {
            position: relative !important;
        }

        .navbar-custom {
            /*background-color: #26759c;*/
             background-color: #00695c;
             height: 100px;
        }
        
        /*.navbar-custom {*/
        /*    background-color: #00695c;*/
            padding: 25px 0; /* increase top/bottom padding for height */
        /*    display: flex;*/
            align-items: center; /* vertically center items */
        /*    min-height: 100px;*/
        /*}*/

        .modal-header {
            background-color: #edeff1;
            border-bottom: 0 solid #f7f7f7;
        }

        .btn-flat {
            border-radius: 0 !important;
        }

        .select2-container--default .select2-selection--single {
            display: block;
            width: 100%;
            height: calc(1.5em + .9rem + 2px);
            padding: .45rem .9rem;
            font-size: .875rem;
            font-weight: 400;
            line-height: 1.5;
            color: #6c757d;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid #ced4da;
            border-radius: .2rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: unset;
            padding-left: 0;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 34px;
        }

        .select2-container {
            width: 100% !important;
        }

        .input-group-addon {
            align-items: center;
            justify-content: center;
            display: flex;
        }


        li.select2-results__option span {
            background: #85af49;
            color: white;
            position: absolute;
            top: 5px;
            right: 17px;
            padding: 2px;
            border-radius: 5px;
        }
        li.select2-results__option span.red {
            background: #e01f60;
            color: white;
            position: absolute;
            top: 40px;
            right: 17px;
            padding: 2px;
            border-radius: 5px;
        }

        li.select2-results__option {
            position: relative;
            border-bottom: 1px solid #9e9e9e63;
        }

        #select2-product_id-container {
            overflow: hidden;
            height: 20px;
        }


.logo-box img {
    height: 70px !important;
    width: 70px;
}
@media (max-width: 768px) {
    .logo-box img {
        height: 100px !important;
    }
}
        /*@media print {*/
        /*    .mediaOnly {*/
        /*        display: none !important;*/
        /*    }*/
        /*}*/
    </style>

</head>

<body class="enlarged menuitem-active" data-topbar-color="dark" data-sidebar-size="default" class="enlarged"
    data-keep-enlarged="true">

    <!-- Begin page -->
    <div id="wrapper">

        <!-- Topbar Start -->
        <div class="navbar-custom">
            <div class="container-fluid">
                <ul class="list-unstyled topnav-menu float-right mb-0 w-75">

                    <li class="d-none d-lg-block w-75">
                        <form class="app-search w-100 mw-100">
                            <div class="app-search-box dropdown">
                                <div class="input-group">
                                    <input type="search" class="form-control rounded" placeholder="Search..."
                                        id="top-search">
                                </div>
                            </div>
                        </form>
                    </li>


                    <li class="dropdown notification-list topbar-dropdown float-right">
                        <a class="nav-link dropdown-toggle nav-user mr-0 waves-effect waves-light"
                            data-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                            aria-expanded="false">
                            {{-- <img src="{{ asset('assets/images/users/user-1.jpg') }}" alt="user-image"
                                class="rounded-circle"> --}}
                            <span class="pro-user-name ml-1">
                                {{auth()->user()->name}} <i class="mdi mdi-chevron-down"></i>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right profile-dropdown ">
                            <!-- item-->
                            {{-- <div class="dropdown-header noti-title">
                                <h6 class="text-overflow m-0">Welcome !</h6>
                            </div> --}}

                            <!-- item-->
                            <a href="{{route('admin.get.profile')}}" class="dropdown-item notify-item">
                                <i class="fe-user"></i>
                                <span>My Account</span>
                            </a>

                            <!-- item-->
                            {{-- <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <i class="fe-settings"></i>
                                <span>Settings</span>
                            </a> --}}

                            <!-- item-->
                            {{-- <a href="javascript:void(0);" class="dropdown-item notify-item">
                                <i class="fe-lock"></i>
                                <span>Lock Screen</span>
                            </a> --}}

                            {{-- <div class="dropdown-divider"></div> --}}

                            <!-- item-->
                            <a href="javascript:void(0);"
                                onclick="event.preventDefault();document.getElementById('logout-form').submit();"
                                class="dropdown-item notify-item">
                                <i class="fe-log-out"></i>
                                <span>Logout</span>
                            </a>

                        </div>
                    </li>


                </ul>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
                <!-- LOGO -->
                <div class="logo-box">
                    <a href="{{ url('/') }}" class="logo logo-light text-center">
                        <span class="logo-sm">
                            <img src="{{ asset('Curehealth.png') }}" alt="">
                        </span>
                        
                        <span class="logo-lg">
                            <img src="{{ asset('Curehealth.png') }}" alt="">
                        </span>
                    </a>
                </div>

                <ul class="list-unstyled topnav-menu topnav-menu-left m-0">
                    <li>
                        <button class="button-menu-mobile waves-effect waves-light">
                            <i class="fe-menu"></i>
                        </button>
                    </li>

                    <!--<li>-->
                    <!--     Mobile menu toggle (Horizontal Layout)-->
                    <!--    <a class="navbar-toggle nav-link" data-toggle="collapse" data-target="#topnav-menu-content">-->
                    <!--        <div class="lines">-->
                    <!--            <span></span>-->
                    <!--            <span></span>-->
                    <!--            <span></span>-->
                    <!--        </div>-->
                    <!--    </a>-->
                    <!--     End mobile menu toggle-->
                    <!--</li>-->
                </ul>
                <div class="clearfix"></div>
            </div>
        </div>
        <!-- end Topbar -->

        <!-- ========== Left Sidebar Start ========== -->

        @include('partials.menu')

        <!-- Left Sidebar End -->

        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->


        <div class="content-page">
            <div class="content">
                <br>
                @if (session('message'))
                    <div class="row mb-2">
                        <div class="col-lg-12">
                            <div class="alert alert-success" role="alert">{{ session('message') }}</div>
                        </div>
                    </div>
                @endif
                @if (session('success'))
                    <div class="row mb-2" id="successMessageContainer">
                        <div class="col-lg-12">
                            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                        </div>
                    </div>
                @endif
                @if ($errors->count() > 0)
                    <div class="alert alert-danger" id="errorMessageContainer">
                        <ul class="list-unstyled">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')

            </div> <!-- content -->

            <!-- Footer Start -->
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            2015 -
                            <script>
                                document.write(new Date().getFullYear())
                            </script>
                        </div>
                        <div class="col-md-6">
                            <div class="text-md-right footer-links d-none d-sm-block">
                                <a href="javascript:void(0);">About Us</a>
                                <a href="javascript:void(0);">Help</a>
                                <a href="javascript:void(0);">Contact Us</a>
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
            <!-- end Footer -->

        </div>

        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->
    </div>
    <!-- END wrapper -->

    <!-- Vendor js -->
    <script src="{{ asset('assets/js/vendor.min.js') }}"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.5/js/select2.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.22.2/moment.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/1.2.4/js/dataTables.buttons.min.js"></script>

    <script type="text/javascript"
        src="//gyrocode.github.io/jquery-datatables-checkboxes/1.2.12/js/dataTables.checkboxes.min.js"></script>

    <script src="https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js"></script>

    <script src="//cdn.datatables.net/buttons/1.2.4/js/buttons.flash.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/1.2.4/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/1.2.4/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/1.2.4/js/buttons.colVis.min.js"></script>
    <script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/pdfmake.min.js"></script>
    <script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/vfs_fonts.js"></script>
    <script src="//cdnjs.cloudflare.com/ajax/libs/jszip/2.5.0/jszip.min.js"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/16.0.0/classic/ckeditor.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datetimepicker/4.17.47/js/bootstrap-datetimepicker.min.js">
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.5.1/min/dropzone.min.js"></script>
    <script src="{{ asset('assets/libs/toastr/build/toastr.min.js') }}"></script>



    <script src="{{ asset('js/main.js') }}"></script>
    <script>
        $(function() {
            let copyButtonTrans = '{{ trans('global.datatables.copy') }}'
            let csvButtonTrans = '{{ trans('global.datatables.csv') }}'
            let excelButtonTrans = '{{ trans('global.datatables.excel') }}'
            let pdfButtonTrans = '{{ trans('global.datatables.pdf') }}'
            let printButtonTrans = '{{ trans('global.datatables.print') }}'
            let colvisButtonTrans = '{{ trans('global.datatables.colvis') }}'
            let selectAllButtonTrans = '{{ trans('global.select_all') }}'
            let selectNoneButtonTrans = '{{ trans('global.deselect_all') }}'

            let languages = {
                'en': 'https://cdn.datatables.net/plug-ins/1.10.19/i18n/English.json'
            };

            $.extend(true, $.fn.dataTable.Buttons.defaults.dom.button, {
                className: 'btn'
            })
            $.extend(true, $.fn.dataTable.defaults, {
                language: {
                    url: languages['{{ app()->getLocale() }}']
                },
                columnDefs: [{
                    orderable: false,
                    checkboxes: {
                        selectRow: true
                    },
                    targets: 0
                }],
                select: {
                    style: 'multi+shift',
                    selector: 'td:first-child'
                },
                order: [],
                scrollX: true,
                pageLength: 100,
                dom: 'lBfrtip<"actions">',
                buttons: [{
                        extend: 'selectAll',
                        className: 'btn-primary',
                        text: selectAllButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        },
                        action: function(e, dt) {
                            e.preventDefault()
                            dt.rows().deselect();
                            dt.rows({
                                search: 'applied'
                            }).select();
                        }
                    },
                    {
                        extend: 'selectNone',
                        className: 'btn-primary',
                        text: selectNoneButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'copy',
                        className: 'btn-default',
                        text: copyButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'csv',
                        className: 'btn-default',
                        text: csvButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'excel',
                        className: 'btn-default',
                        text: excelButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'pdf',
                        className: 'btn-default',
                        text: pdfButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'print',
                        className: 'btn-default',
                        text: printButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'colvis',
                        className: 'btn-default',
                        text: colvisButtonTrans,
                        exportOptions: {
                            columns: ':visible'
                        }
                    }
                ]
            });

            $.fn.dataTable.ext.classes.sPageButton = '';
        });
    </script>
    @yield('scripts')

    <script src="{{ asset('assets/js/app.js') }}"></script>

    <script>
        $(function() {
            const container = $("#successMessageContainer");
            const containerError = $("#errorMessageContainer");
            if (container.length === 1) {
                setTimeout(() => {
                    container.slideUp();
                }, 3500);
            }
            if (containerError.length === 1) {
                setTimeout(() => {
                    containerError.slideUp();
                }, 5000);
            }
        });
    </script>

</body>

</html>

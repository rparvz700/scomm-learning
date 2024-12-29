
<footer>
    <div class="footer-bottom py-2 px-5">

        <div class="containers">

            <div class="row">
                <div class="col-md-12">
                    <div class="footer-bottom-contents-wrap d-flex flex-column-reverse flex-md-row py-4">

                        <div class="d-flex align-items-center">
                            {{-- <h4 class="" style="color: #ffcc00;">{{ get_option('site_title') }} </h4> --}}
                            <span class="ml-4">Copyright {{ date("Y") }} Summit Communications Ltd. All rights reserved.</span>
                        </div>

                        <div class="footer-bottom-right flex-grow-1 text-right">
                            <ul class="footer-bottom-right-links text-light">
                                <li>
                                    <a href="" class="btn bg-theme rounded-border-25">
                                        <i class="la la-facebook text-light"></i>
                                    </a>
                                </li>
                                <li>
                                    <a href="" class="btn bg-theme rounded-border-25">
                                        <i class="la la-youtube text-light"></i>
                                    </a>
                                </li>
                                <li>
                                    <a href="" class="btn bg-theme rounded-border-25">
                                        <i class="la la-linkedin text-light"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>

</footer>


<form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
    {{ csrf_field() }}
</form>

@if( ! auth()->check() && request()->path() != 'login')
    @include(theme('template-part.login-modal-form'))
@endif

<!-- jquery latest version -->
<script src="{{asset('assets/js/vendor/jquery-1.12.0.min.js')}}"></script>
<!-- bootstrap js -->
<script src="{{asset('assets/js/bootstrap.bundle.min.js')}}"></script>

@yield('page-js')

<!-- main js -->
<script src="{{theme_asset('js/main.js')}}"></script>



</body>
</html>

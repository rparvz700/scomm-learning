<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login to SComm Learning</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" type="image/png" href="{{ asset('themes/edugator/favicon.png') }}"/>

    <link rel="stylesheet" type="text/css"
          href="https://colorlib.com/etc/lf/Login_v11/fonts/font-awesome-4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet" type="text/css" href="https://colorlib.com/etc/lf/Login_v11/vendor/animate/animate.css">

    <link rel="stylesheet" type="text/css"
          href="https://colorlib.com/etc/lf/Login_v11/vendor/css-hamburgers/hamburgers.min.css">

    <link rel="stylesheet" type="text/css" href="https://colorlib.com/etc/lf/Login_v11/css/util.css">
    <link rel="stylesheet" href="{{asset('assets/css/bootstrap.min.css')}}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/login.css') }}">
    <style>
        input:-webkit-autofill,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0px 1000px #015CA1 inset;
            -webkit-text-fill-color: white !important;
            font-family:Montserrat;
            font-size:18px;
        }
    </style>

    <meta name="robots" content="noindex, follow">
    <script nonce="45ab2174-c42e-4dfb-945a-153b35192232">(function (w, d) {
            !function (a, b, c, d) {
                a[c] = a[c] || {};
                a[c].executed = [];
                a.zaraz = {deferred: [], listeners: []};
                a.zaraz.q = [];
                a.zaraz._f = function (e) {
                    return function () {
                        var f = Array.prototype.slice.call(arguments);
                        a.zaraz.q.push({m: e, a: f})
                    }
                };
                for (const g of ["track", "set", "debug"]) a.zaraz[g] = a.zaraz._f(g);
                a.zaraz.init = () => {
                    var h = b.getElementsByTagName(d)[0], i = b.createElement(d),
                        j = b.getElementsByTagName("title")[0];
                    j && (a[c].t = b.getElementsByTagName("title")[0].text);
                    a[c].x = Math.random();
                    a[c].w = a.screen.width;
                    a[c].h = a.screen.height;
                    a[c].j = a.innerHeight;
                    a[c].e = a.innerWidth;
                    a[c].l = a.location.href;
                    a[c].r = b.referrer;
                    a[c].k = a.screen.colorDepth;
                    a[c].n = b.characterSet;
                    a[c].o = (new Date).getTimezoneOffset();
                    if (a.dataLayer) for (const n of Object.entries(Object.entries(dataLayer).reduce(((o, p) => ({...o[1], ...p[1]})), {}))) zaraz.set(n[0], n[1], {scope: "page"});
                    a[c].q = [];
                    for (; a.zaraz.q.length;) {
                        const q = a.zaraz.q.shift();
                        a[c].q.push(q)
                    }
                    i.defer = !0;
                    for (const r of [localStorage, sessionStorage]) Object.keys(r || {}).filter((t => t.startsWith("_zaraz_"))).forEach((s => {
                        try {
                            a[c]["z_" + s.slice(7)] = JSON.parse(r.getItem(s))
                        } catch {
                            a[c]["z_" + s.slice(7)] = r.getItem(s)
                        }
                    }));
                    i.referrerPolicy = "origin";
                    i.src = "/cdn-cgi/zaraz/s.js?z=" + btoa(encodeURIComponent(JSON.stringify(a[c])));
                    h.parentNode.insertBefore(i, h)
                };
                ["complete", "interactive"].includes(b.readyState) ? zaraz.init() : a.addEventListener("DOMContentLoaded", zaraz.init)
            }(w, d, "zarazData", "script");
        })(window, document);</script>
</head>
<body>
<div class="limiter">
    <div class="container-login100">
        <div class="wrap-login100">
            <form class="login100-form validate-form" method="POST" action="{{ route('login') }}">
                @csrf

                <div class="text-center w-full container-login101 p-b-25">
                    <div class="login100-form-title">
                        Welcome to <br> SComm LMS
                    </div>
                    <div class="txt1 m-t-15">
                        Welcome to <b>Summit Communications Learning Management System. </b>
                        We are dedicated to fostering a vibrant learning culture, empowering individuals to unlock their full potential. Please login to joing us on this exciting journey of knowledge and growth.
                    </div>
                </div>
                <div class="w-full p-r-25 p-l-25">
                    <div class="p-b-15 p-t-40 text-center">
                       USER LOGIN

                    </div>
                    @include('inc.flash_msg')

                    <div class="wrap-input100 validate-input m-b-10 p-b-25 p-l-25 p-r-25 p-t-25" data-validate="Valid email is required: ex@abc.xyz">
                        <input class="input100" type="text" value="{{ old('email') }}" name="email" placeholder="Email">

                        <span class="symbol-input100">
                        <span class="fa fa-user"></span>
                        </span>
                        @if ($errors->has('email'))
                            <span class="invalid-feedback">
                                                <strong>{{ $errors->first('email') }}</strong>
                                            </span>
                        @endif
                    </div>
                    <div class="wrap-input100 validate-input m-b-25 p-l-25 p-r-25" data-validate="Password is required">
                        <input class="input100" type="password" name="password" placeholder="Password">

                        <span class="symbol-input100">
                        <span class="fa fa-lock"></span>
                        </span>
                    </div>
                    <div class="contact100-form-checkbox m-l-4 p-b-25 p-l-25 p-r-25" style="">
                        <div>
                            <input class="input-checkbox100" id="ckb1" type="checkbox" {{ old('remember') ? 'checked' : '' }} name="remember">
                            <label class="label-checkbox100" for="ckb1">
                                Remember me
                            </label>
                        </div>
                        <a class="btn btn-link" href="{{ route('forgot_password') }}" style="text-decoration: none;">
                            {{ __('Forgot Password?') }}
                        </a>
                    </div>
                    <div class="container-login100-form-btn p-t-25 p-b-25 p-l-25 p-r-25">
                        <button class="login100-form-btn">
                            Login
                        </button>
                    </div>
                </div>


            </form>
        </div>
    </div>
</div>

<script src="https://colorlib.com/etc/lf/Login_v11/vendor/jquery/jquery-3.2.1.min.js"></script>

<script src="https://colorlib.com/etc/lf/Login_v11/vendor/bootstrap/js/popper.js"></script>
<script src="https://colorlib.com/etc/lf/Login_v11/vendor/bootstrap/js/bootstrap.min.js"></script>

<script src="https://colorlib.com/etc/lf/Login_v11/js/main.js"></script>

<script async src="https://www.googletagmanager.com/gtag/js?id=UA-23581568-13"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }

    gtag('js', new Date());

    gtag('config', 'UA-23581568-13');
</script>
<script defer src="https://static.cloudflareinsights.com/beacon.min.js/v52afc6f149f6479b8c77fa569edb01181681764108816"
        integrity="sha512-jGCTpDpBAYDGNYR5ztKt4BQPGef1P0giN6ZGVUi835kFF88FOmmn8jBQWNgrNd8g/Yu421NdgWhwQoaOPFflDw=="
        data-cf-beacon='{"rayId":"7cfd8d4bbb2f3e07","token":"cd0b4b3a733644fc843ef0b185f98241","version":"2023.4.0","si":100}'
        crossorigin="anonymous"></script>
</body>
</html>

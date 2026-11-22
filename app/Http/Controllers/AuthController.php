<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\View;
use App\Mail\SendPasswordResetLink;
use App\User;
use App\UserLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{

    protected $keycloakUrl;
    protected $clientId;
    protected $clientSecret;

    public function __construct()
    {
        // $clientId = env('KEYCLOAK_CLIENT_ID');
        // $redirectUri = url('/callback');
        // $responseType = 'code';
        // $clientSecret = env('KEYCLOAK_CLIENT_SECRET');

        // $this->middleware('guest')->except('logout');
        $this->keycloakUrl = config('services.keycloak.base_url') . '/realms/' . config('services.keycloak.realms') . '/protocol/openid-connect';

        $this->clientId = config('services.keycloak.client_id');
        $this->clientSecret = config('services.keycloak.client_secret');
    }

    public function login(){
        $title = __t('login');
        return view('login', compact('title'));

    }

    public function loginPost(Request $request){
        $rules = [
            'email' => 'required|email',
            'password' => 'required'
        ];
        // dd($request->all());


        $this->validate($request, $rules);

        $credential = [
            'email'     => $request->email,
            'password'     => $request->password
        ];


        if ( Auth::attempt($credential, $request->has('remember'))){
            $auth = Auth::user();

            // if(Auth::user()->company_name == 'stl'){
            //     // dd('In Maintenance');
            //     $title = "";
            //     return view(theme('maintenance'), compact('title'));
            // }

            if ($request->_redirect_back_to){
                return redirect($request->_redirect_back_to);
            }

            if ($auth->isAdmin()){
                return redirect()->intended(route('admin'));
            }else{
                $ip_address = $request->ip();
                $log_user = new UserLog();
                $log_user->email = $request->email;
                $log_user->ip_address = $ip_address;
                $log_user->save();
                if(!$auth->first_login_success){
                    return redirect()->intended(route('profile_reset_password'));
                }
                return redirect()->intended(route('home'));
            }
        }

        return redirect()->back()->with('error', __t('login_failed'))->withInput($request->input());
    }


    public function register(){
        $title = __t('signup');
        return view_template('register', compact('title'));
    }

    public function registerPost(Request $request){
        $rules = [
            'name' => 'required|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|min:6|confirmed',
        ];

        $this->validate($request, $rules);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'user_type' => $request->user_as,
            'active_status' => 1
        ]);

        if ($user){
            $this->loginPost($request);
        }
        return back()->with('error', __t('failed_try_again'))->withInput($request->input());
    }

    public function logoutPost(){
        // Auth::logout();
        // return redirect('login');
        // dd("ok");

        $client = new \GuzzleHttp\Client();
        $user = Auth::user();
        $refresh_token = session()->get('refreshToken');

        $redirectUri = url('/callback');
        $responseType = 'code';

        try {
            $res = $client->post($this->keycloakUrl.'/logout', [
                        'form_params' => [
                        'client_id' => $this->clientId,
                        'client_secret' => $this->clientSecret,
                        'refresh_token' => $refresh_token,
                    ]
            ]);

            // Logout the user from Laravel's Auth system
            Auth::logout();

            return redirect()->route('login');
        } catch (\Exception $e) {
            Auth::logout();
            return redirect()->route('login');
            // return response()->json(['error' => 'Logout failed '.$e->getMessage()], 500);
        }
    }

    public function forgotPassword(){
        $title = __t('forgot_password');
        return view(theme('auth.forgot_password'), compact('title'));
    }

    public function loginKeycloak()
    {
        return Socialite::driver('keycloak')->redirect();
       dd(Socialite::driver('keycloak'));
        //print_r(Socialite::with('keycloak')->redirect());
        return  Socialite::with('keycloak')->redirect();
    }

    public function callback()
    {
        // dd("ok");
        // dd(config('services.keycloak.guzzle'));

        $guzzleClient = new \GuzzleHttp\Client(['verify' => false]);

        $user = Socialite::with('keycloak')->setHttpClient($guzzleClient)->user();
        
        if (!$user) {
            return redirect()->route('login.keycloak');
        }

        $existingUser = User::where('email', $user->getEmail())->first();
        $keycloakToken = $user->token;
        $refreshToken = $user->refreshToken;


        if (!$existingUser) {
            $newUser = User::create([
                'keycloak_id' => $user->getId(),
                'email' => $user->getEmail(),
                'name' => $user->name,
            ]);

            $remember = true;
            Auth::login($newUser, $remember);
            session()->put('keycloakToken', $keycloakToken);
            session()->put('refreshToken', $refreshToken);
        } else {
            $remember = true;
            Auth::login($existingUser, true);

            session()->put('keycloakToken', $keycloakToken);
            session()->put('refreshToken', $refreshToken);
        }

        return redirect()->route('home');
    }


    public function sendResetToken(Request $request){
        $this->validate($request, ['email' => 'required']);

        $email = $request->email;

        $user = User::whereEmail($email)->first();
        if ( ! $user){
            return back()->with('error', __t('email_not_found'));
        }

        $user->reset_token = str_random(32);
        $user->save();

        // dd(new SendPasswordResetLink($user));
        $html = View::make('emails.send_password_reset_link', compact('user'))->render();
        // $html = view('emails.send_password_reset_link', compact('user'))->render();
            // dd($html);
        //   return  new SendPasswordResetLink($user);
        //     die();


        try {
            $email_to = 'azizul.hoque@summitcommunications.net,farhad.hossain@summitcommunications.net';
            $email_cc = "mdazizulhoquerimon@gmail.com";

            $json_array = array();
            $json_array["user_name"] = 'oss';
            $json_array["fromName"] = ''.env("APP_NAME");
            $json_array["fromEmail"] = 'scomm.learning@summitcommunications.net';
            $json_array["password"] = 'oss';
            $json_array["subject"] = env('APP_NAME')." Forgot Password";
            $json_array["to"] = $email;
            $json_array["cc"] = $email;
            $html = View::make('emails.send_password_reset_link', compact('user'))->render();
            // dd($html);
            $json_array["body"] = $html;
            $json_object = json_encode($json_array);
            if(!empty($email)){
                // $response = $this->callAPI("POST", "http://172.20.17.50/faisal_generic_services/public/api/send_email_summit_server", $json_object);
                // $response = $this->callAPI("POST", "http://103.26.245.36:9002/api/v1/sendEmail", $json_object);
                $response = $this->callAPI("POST", "https://oss.summitcommunications.net/api/v1/sendEmail", $json_object);
                // print_r($response);
                return back()->with('success', "An email has been sent to you. Please check your inbox!");

            } else {
            return back()->with('error', "Something went wrong!");
        // user_e
        // \url
        // reset pass, forgot pass,


        // image resize
            }


        } catch (Exception $e){
            return back()->with('error', $e->getMessage());

        }

        // try {
        //     Mail::to($email)->send(new SendPasswordResetLink($user));
        // }catch (\Exception $e){
        //     dd($e->getMessage());
        //     return back()->with('error', $e->getMessage());
        // }
    }

    public function callAPI($method, $url, $data)
    {
        $curl = curl_init();

        switch ($method) {
            case "GET":
                curl_setopt($curl, CURLOPT_POST, 0);
                break;

            case "POST":
                curl_setopt($curl, CURLOPT_POST, 1);
                if ($data)
                    curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                break;
            case "PUT":
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "PUT");
                if ($data)
                    curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                break;
            default:
                if ($data)
                    $url = sprintf("%s?%s", $url, http_build_query($data));
        }

        // OPTIONS:
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
        ));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

        // EXECUTE:
        $result = curl_exec($curl);
        if (!$result) {
            die("Connection Failure");
        }
        curl_close($curl);
        return $result;
    }

    public function passwordResetForm(){
        $title = __t('reset_your_password');
        return view(theme('auth.reset_form'), compact('title'));
    }

    public function passwordReset(Request $request, $token){
        if(config('app.is_demo')){
            return redirect()->back()->with('error', 'This feature has been disable for demo');
        }
        $rules = [
            'password'  => 'required|confirmed',
            'password_confirmation'  => 'required',
        ];
        $this->validate($request, $rules);

        $user = User::whereResetToken($token)->first();
        if ( ! $user){
            return back()->with('error', __t('invalid_reset_token'));
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect(route('login'))->with('success', __t('password_reset_success'));
    }

    /**
     * Social Login Settings
     */

    public function redirectFacebook(){
        return Socialite::driver('facebook')->redirect();
    }
    public function redirectGoogle(){
        return Socialite::driver('google')->redirect();
    }
    public function redirectTwitter(){
        return Socialite::driver('twitter')->redirect();
    }
    public function redirectLinkedIn(){
        return Socialite::driver('linkedin')->redirect();
    }

    public function callbackFacebook(){
        try {
            $socialUser = Socialite::driver('facebook')->user();
            $user = $this->getSocialUser($socialUser, 'facebook');
            auth()->login($user);
            return redirect()->intended(route('dashboard'));
        } catch (\Exception $e){
            return redirect(route('login'))->with('error', $e->getMessage());
        }
    }

    public function callbackGoogle(){
        try {
            $socialUser = Socialite::driver('google')->user();
            $user = $this->getSocialUser($socialUser, 'google');
            auth()->login($user);
            return redirect()->intended(route('dashboard'));
        } catch (\Exception $e){
            return redirect(route('login'))->with('error', $e->getMessage());
        }
    }
    public function callbackTwitter(){
        try {
            $socialUser = Socialite::driver('twitter')->user();
            $user = $this->getSocialUser($socialUser, 'twitter');
            auth()->login($user);
            return redirect()->intended(route('dashboard'));
        } catch (\Exception $e){
            return redirect(route('login'))->with('error', $e->getMessage());
        }
    }
    public function callbackLinkedIn(){
        try {
            $socialUser = Socialite::driver('linkedin')->user();
            $user = $this->getSocialUser($socialUser, 'linkedin');
            auth()->login($user);
            return redirect()->intended(route('dashboard'));
        } catch (\Exception $e){
            return redirect(route('login'))->with('error', $e->getMessage());
        }
    }

    public function getSocialUser($providerUser, $provider = ''){
        $user = User::whereProvider($provider)->whereProviderUserId($providerUser->getId())->first();

        if ($user) {
            return $user;
        } else {

            $user = User::whereEmail($providerUser->getEmail())->first();
            if ($user) {

                $user->provider_user_id = $providerUser->getId();
                $user->provider = $provider;
                $user->save();

            }else{
                $user = User::create([
                    'email'             => $providerUser->getEmail(),
                    'name'              => $providerUser->getName(),
                    'user_type'         => 'user',
                    'active_status'     => 1,
                    'provider_user_id'  => $providerUser->getId(),
                    'provider'          => $provider,
                ]);
            }

            return $user;
        }
    }

}

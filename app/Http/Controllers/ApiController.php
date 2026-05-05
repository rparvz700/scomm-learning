<?php

namespace App\Http\Controllers;

use App\Mail\SendPasswordResetLink;
use App\User;
use App\Enroll;
use App\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use DateTime;

class ApiController extends Controller
{

    public function addNewUser(Request $request){
        // return 'test';

        $rules = [
            'name' => 'required|max:255',
            'hr_id' => 'required',
            'gender' => 'required',
            'company_name' => 'required',
            'designation' => 'required',
            'phone' => 'required',
            'email' => 'required|email|max:255|unique:users'
        ];
    
        $validator = \Validator::make($request->all(), $rules);
    
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }
    
        try {
            $existingUser = User::where('email', $request->email)->first();

            if ($existingUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User already exists with this email',
                    'user' => $existingUser
                ], 409);
            }
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => bcrypt("abc123"),
                'user_type' => "student",
                'active_status' => 1,
                'emp_id' => $request->hr_id,
                'gender' => $request->gender,
                'company_name' => $request->company_name,
                'job_title' => $request->designation,
                'phone' => $request->phone,
                'address' => null,
                'city' => null,
                'zip_code' => null,
                'postcode' => null,
                'about_me' => null
            ]);
    
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User creation failed'
                ], 500);
            }
    
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage()
            ], 500);
        }


        if($request->company_name == "stl"){
            $course_id = 8;
        } else {
            $course_id = 7;
        }

        $enroll = new Enroll();
        $enroll->course_id = $course_id;
        $enroll->user_id = $user->id;
        $enroll->status = "success";

        $enroll->save();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'user' => $user
        ], 201);

        return "successfully inserted in Learning Portal";
    }

    public function sendReminder(){
        // $email = $user->email;
        // $email = "farhad.hossain@summitcommunications.net";
        // $result = $this->sendReminderMail($email);
        // // return "done";
        // dd($result);


        

        $users = User::where('user_type', '=', 'student')->where('company_name', '=', 'scomm')->where('id', '>', 4)->where('id', '<', 351)->get();
        // $users = User::where('user_type', '=', 'student')->where('company_name', '=', 'scomm')->get();
        // dd(count($users));
        $course = Course::find(7);

        // dd(count($users));

        $est_completion_date = new DateTime($course->est_completion_date);
        $currentDateTime = new DateTime();
        // if($est_completion_date != null){
        //     if($est_completion_date > $currentDateTime){
        //         dd("not exceed");
        //     }else {
        //         dd("exceed");
        //     }
            
        // } else {
        //     dd("not found");
        // }

        $currentDateTime = Carbon::now();


        $completion_count = 0;
        $failed = false;
        $text = "Email sending failed: ";
        $textSuccess = "Email sending success: ";

        foreach ($users as $user){
            $completed_courses                          = (array) $user->get_option( 'completed_courses' );
            if(count($completed_courses) > 0){
                if(isset( $completed_courses[ 7 ])){
                    $percent = $completed_courses[ 7 ]['percent'];
                    if($percent < 100){
                        //send reminder mail
                        //echo $user->id. " - Name: ".$user->name." - Percent: ".$percent;
                        //echo "<br>";

                        $email = $user->email;
                        // $email = "farhad.hossain@summitcommunications.net";
                        $result = $this->sendReminderMail($email);
                        print_r($email);
                        print_r($result);
                        echo "<br>";
                        if(!$result){
                            $text .= "\n".$email;
                        } else {
                            $textSuccess .= "\n".$email;
                        }
                        sleep(1);
                        // return true;
                    } 
                    
                }
                
            } else {
                $email = $user->email;
                // $email = "farhad.hossain@summitcommunications.net";
                $result = $this->sendReminderMail($email);
                print_r($email);
                print_r($result);
                echo "<br>";
                if(!$result){
                    $text .= "\n".$email;
                } else {
                    $textSuccess .= "\n".$email;
                }
                sleep(1);
                // return true;
            }

            
            
            //dd($percent);
            
            // if($user->is_completed_course(7)){
            //     $completion_count = $completion_count + 1;
            //     dd($user->get_option('completed_course'));
            //     //echo "<pre>";
            //     //print_r($user);
            //     //echo "Has Completed ------------------------ <br>";
            // } else {
            //     //echo "<pre>";
            //     //print_r($user);
            //     //echo "Not Completed ----------------- <br>";
            // }
            
        // dd($user->is_completed_course(7));
        }
        $chat_id = "-537626655"; // TEST BOT GROUP
        $this->send_telegram_notification($textSuccess,$chat_id);
        $this->send_telegram_notification($text,$chat_id);
        //dd($completion_count);
        
    }
    
    public function sendReminderMail($email){
        try {
            //$email = "farhad.hossain@summitcommunications.net";
            $email_to = 'azizul.hoque@summitcommunications.net,farhad.hossain@summitcommunications.net';
            $email_cc = "";

            $json_array = array();
            $json_array["user_name"] = 'oss';
            $json_array["fromName"] = ''.env("APP_NAME");
            $json_array["fromEmail"] = 'scomm.learning@summitcommunications.net';
            $json_array["password"] = 'oss';
            $json_array["subject"] = "Humble Reminder: Complete Code of Conduct E-Learning by August 31, 2023";
            $json_array["to"] = $email;
            $json_array["cc"] = $email_cc;
            $json_array["replyEmail"] = 'scomm.learning@summitcommunications.net';
            $json_array["replyName"] = ''.env("APP_NAME");
            $html = "Dear Colleagues,<br><br>

            We hope this email finds you well. We would like to remind you of the ongoing Code of Conduct E-Learning that all employees are required to complete by August 31, 2023. <br>As of now, some members of our team have already successfully completed the training, and we appreciate their prompt action.
            
            <br><br>For those of you who haven't yet had the opportunity to complete the e-learning module, this is a humble reminder that the deadline is fast approaching. The Code of Conduct E-Learning is an essential component of our commitment to maintaining the highest standards of ethical conduct and professionalism within Summit Communications. By understanding and adhering to our Code of Conduct, we contribute to a workplace that fosters trust, respect, and integrity.
            
            To access the e-learning module, simply log in to the SComm Learning platform using your credentials. The course is designed to be informative and engaging, providing you with valuable insights into our company's values and guidelines. The time invested in this training will undoubtedly benefit you in navigating ethical challenges that might arise in your role.
            
            We understand that work commitments can sometimes be demanding, but completing this training is mandatory for all employees. <br><br>If you have encountered any technical issues or have questions regarding the content, please don't hesitate to reach out to the SComm Learning support team at [<a href='mailto:farhad.hossain@summitcommunications.net'>Farhad Hossain/OSS SComm</a>].
            
            Remember, you have until August 31, 2023, to finalize the e-learning module. Automated reminders will continue to be sent until the deadline to ensure that everyone has the opportunity to fulfill this requirement.
            
            <br>Thank you for your attention to this important matter. Let's collectively contribute to a work environment that exemplifies the values we hold dear at Summit Communications.<br><br>
            
            Regards,<br>
            
            Learning & Development Team
            ";
            //$html = View::make('emails.send_password_reset_link', compact('user'))->render();
            // dd($html);
            $json_array["body"] = $html;
            $json_object = json_encode($json_array);
            if(!empty($email)){
                $response = $this->callAPI("POST", "http://172.20.17.50/faisal_generic_services/public/api/send_email_summit_server", $json_object);
                // print_r($response);
                return "An email has been sent to you. Please check your inbox!";
            
            } else {
            return "Something went wrong!";

            }
            

        } catch (Exception $e){
            return back()->with('error', $e->getMessage());

        }
    }

    

    public function send_telegram_notification($msg,$chat_id){
        $telegram_message = urlencode($msg);

        $postdata = http_build_query(
            array(
                'msg' => $telegram_message,
                'chat_id' => $chat_id
            )
        );

        $opts = array('http' =>
            array(
                'method'  => 'POST',
                'header'  => 'Content-type: application/x-www-form-urlencoded',
                'content' => $postdata
            )
        );
        $context  = stream_context_create($opts);
        $result = file_get_contents('http://172.16.136.80/send_telegram/public/api/send_msg_to_group', false, $context);

        return $result;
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

}

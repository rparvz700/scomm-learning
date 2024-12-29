Hi {{$user->name}}
<br>
A request to reset your password has been made. If you did not make this request, simply ignore this email. If you did make this request, please reset your password:
<br>
<br>
<p>{{route('reset_password_link', $user->reset_token)}}</p>
<br>
If clicking on the link doesn't redirect then please copy the url and paste into a browser and hit Go!
<br><br>
Thanks,<br>
{{ env("APP_NAME") }}

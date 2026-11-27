<?php

return [
    /*
    | Delivery of the monthly manager e-mails (what the old application called HoD notifications):
    |   log      write the e-mail to the application log, send nothing
    |   redirect send every e-mail to TRAINING_MAIL_REDIRECT instead of the manager (for a rehearsal)
    |   live     send to the managers
    */
    'mail_mode' => env('TRAINING_MAIL_MODE', 'log'),
    'mail_redirect' => env('TRAINING_MAIL_REDIRECT'),
];

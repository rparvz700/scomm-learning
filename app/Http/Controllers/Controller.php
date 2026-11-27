<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Error markup used by the ajax curriculum builder forms (they render it as-is).
     */
    protected function ajaxErrorHtml(array $errors): string
    {
        $html = "<div class='alert alert-danger mb-3'>";
        foreach ($errors as $messages) {
            $html .= "<p class='m-0'>".e($messages[0]).'</p>';
        }

        return $html.'</div>';
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LegalController
{
    public function terminos(): View
    {
        return view('legal.terminos');
    }

    public function privacidad(): View
    {
        return view('legal.privacidad');
    }

    public function avisoLegal(): View
    {
        return view('legal.aviso-legal');
    }
}

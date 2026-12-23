<?php

namespace App\Http\Controllers;

use App\Support\ReleaseNotes;

class ReleaseNotesController extends Controller
{
    public function index()
    {
        return view('releases.index', ['releases' => ReleaseNotes::all()]);
    }
}

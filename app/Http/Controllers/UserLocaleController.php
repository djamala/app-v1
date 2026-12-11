<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserLocaleController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['locale' => ['required', 'in:en,fr']]);

        $request->user()->update($data);

        return back();
    }
}

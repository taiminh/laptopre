<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Laptop\IndexController;
use Illuminate\Http\Request;

class RouteFallbackController extends Controller
{
    public function redirectPublic($slug = '')
    {
        return redirect('/' . ltrim((string) $slug, '/'), 301);
    }

    public function orderSuccess()
    {
        return view('laptop.cart.order-success');
    }

    public function localizedAbout(Request $request)
    {
        $ctrl = app(IndexController::class);
        return app()->getLocale() === 'en' ? $ctrl->about_en($request) : $ctrl->about($request);
    }

    public function notFound()
    {
        return response()->view('errors.404', [], 404);
    }

    public function apiUser(Request $request)
    {
        return $request->user();
    }
}

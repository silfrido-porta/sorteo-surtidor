<?php

namespace App\Http\Middleware;

use App\Support\Promotion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePromotionOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Promotion::isOpen()) {
            return redirect()->to(route('home').'#participar')
                ->with('error', 'La promoción no está abierta en este momento.');
        }

        return $next($request);
    }
}

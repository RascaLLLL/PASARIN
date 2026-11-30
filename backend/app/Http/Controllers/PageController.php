<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PageController
{
    public function __invoke(Request $request, string $path = 'index.html'): Response
    {
        $pages = config('pages');
        [$page, $title] = $pages[$path] ?? $pages['404.html'];
        $viewer = $request->user();
        $ownerPage = str_starts_with($page, 'owner-');
        $adminPage = str_starts_with($page, 'admin-');
        $private = $ownerPage || $adminPage || in_array($page, ['account', 'blocked'], true);

        if ($private && ! $viewer) {
            return redirect('/masuk.html?'.http_build_query(['next' => ltrim($request->getRequestUri(), '/')]));
        }
        if ($private && $viewer->blocked && $page !== 'blocked') {
            return redirect('/status-akun.html');
        }
        if ($page === 'blocked' && ! $viewer->blocked) {
            return redirect('/akun.html');
        }
        if ($ownerPage && $viewer->isAdmin()) {
            return redirect('/admin/index.html');
        }
        if ($ownerPage && $viewer->role !== 'owner' && $page !== 'owner-identity') {
            return redirect('/umkm/identitas.html');
        }

        $resetValid = false;
        if ($page === 'reset') {
            $email = Str::lower($request->string('email')->limit(254, '')->toString());
            $token = $request->string('token')->limit(128, '')->toString();
            if ($email && $token) {
                $user = User::where('email', $email)->first();
                $resetValid = $user && Password::tokenExists($user, $token);
            }
        }

        $status = match (true) {
            $adminPage && ! $viewer->isAdmin() => 403,
            $page === 'notfound' => 404,
            default => 200,
        };
        return response()->view('pasarin', compact('page', 'title', 'resetValid'), $status)
            ->header('Cache-Control', 'private, no-store');
    }
}

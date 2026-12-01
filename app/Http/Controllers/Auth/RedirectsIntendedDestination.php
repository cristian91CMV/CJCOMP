<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

trait RedirectsIntendedDestination
{
    protected function rememberIntendedDestination(Request $request): void
    {
        $destination = $request->query('redirect');
        if (is_string($destination) && $this->isLocalDestination($destination, $request)) {
            $request->session()->put('url.intended', $this->localPath($destination, $request));
        }
    }

    protected function redirectToIntendedDestination(Request $request, string $fallback): RedirectResponse
    {
        $destination = $request->session()->pull('url.intended');
        if (! is_string($destination) || ! $this->isLocalDestination($destination, $request)) {
            $destination = $fallback;
        } else {
            $destination = $this->localPath($destination, $request);
        }

        return redirect()->to($destination);
    }

    private function isLocalDestination(string $destination, Request $request): bool
    {
        if (str_contains($destination, '\\') || preg_match('/[\r\n\x00-\x1F]/', $destination)) {
            return false;
        }

        $parts = parse_url($destination);
        if ($parts === false) {
            return false;
        }

        if (isset($parts['host'])) {
            return strcasecmp($parts['host'], $request->getHost()) === 0;
        }

        return str_starts_with($destination, '/') && ! str_starts_with($destination, '//');
    }

    private function localPath(string $destination, Request $request): string
    {
        $parts = parse_url($destination);
        if (isset($parts['host'])) {
            $destination = ($parts['path'] ?? '/')
                .(isset($parts['query']) ? '?'.$parts['query'] : '')
                .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
        }

        return $destination;
    }
}

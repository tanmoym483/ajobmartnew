<?php

namespace App\Controllers;
use App\Controllers\BaseController;

/**
 * PWA entry points: Share Target and web+ajobmart:// protocol handler.
 * Adjust the route constants below to match your real URLs.
 */
class Pwa extends BaseController
{
    private const OWN_HOSTS   = ['ajobmart.com', 'www.ajobmart.com'];
    private const SEARCH_PATH = 'search';        // expects ?q=
    private const DEALS_PATH  = 'mega-deals';
    private const PRODUCT_PATH = 'product/';     // + slug or id

    /** GET /share-target?title=&text=&url= */
    public function share()
    {
        $title = (string) $this->request->getGet('title');
        $text  = (string) $this->request->getGet('text');
        $url   = (string) $this->request->getGet('url');

        // Android often puts the link inside "text", so look in all three.
        $blob = trim($url . ' ' . $text . ' ' . $title);

        if (preg_match('~https?://[^\s]+~i', $blob, $m)) {
            $p = parse_url($m[0]);
            if ($p && in_array(strtolower($p['host'] ?? ''), self::OWN_HOSTS, true)) {
                // Same-site link: open it. Collapse leading slashes to block //evil.com redirects.
                $path = preg_replace('~^/+~', '/', $p['path'] ?? '/');
                if (!empty($p['query'])) {
                    $path .= '?' . $p['query'];
                }
                return redirect()->to($path);
            }
        }

        // Anything else: treat the shared text as a search term.
        $q = trim(preg_replace('~https?://\S+~i', '', $text !== '' ? $text : $title));
        $q = mb_substr($q, 0, 100);

        return redirect()->to(site_url(self::SEARCH_PATH) . ($q !== '' ? '?q=' . rawurlencode($q) : ''));
    }

    /** GET /protocol?url=web+ajobmart://product/123  |  deals  |  search/shoes */
    public function protocol()
    {
        $raw  = (string) $this->request->getGet('url');
        $rest = preg_replace('~^web\+ajobmart:/*~i', '', $raw);
        [$type, $arg] = array_pad(explode('/', $rest, 2), 2, '');
        $type = strtolower($type);
        $arg  = trim($arg, '/');

        switch ($type) {
            case 'product':
                if (preg_match('~^[A-Za-z0-9._~-]{1,120}$~', $arg)) {
                    return redirect()->to(site_url(self::PRODUCT_PATH . $arg));
                }
                break;
            case 'deals':
                return redirect()->to(site_url(self::DEALS_PATH));
            case 'search':
                return redirect()->to(site_url(self::SEARCH_PATH) . '?q=' . rawurlencode(mb_substr(urldecode($arg), 0, 100)));
        }

        return redirect()->to(site_url('/'));
    }
}

<?php

namespace App\Services\Article;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\IpUtils;

class ArticleImageDownloader
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function download(string $url): array
    {
        for ($redirects = 0; $redirects <= 3; $redirects++) {
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $allowedHosts = array_map('strtolower', config('mcp.article_image_hosts', []));
            if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! in_array($host, $allowedHosts, true)
                || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null
                || ! in_array(parse_url($url, PHP_URL_PORT), [null, 443], true)) {
                throw ValidationException::withMessages(['image_url' => 'Host gambar HTTPS belum diizinkan. Hubungi administrator untuk mengatur MCP_ARTICLE_IMAGE_HOSTS.']);
            }
            $ip = $this->resolveHost($host);
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                || IpUtils::checkIp($ip, ['100.64.0.0/10', '169.254.0.0/16', '::ffff:0:0/96'])) {
                throw ValidationException::withMessages(['image_url' => 'Alamat jaringan sumber gambar tidak diizinkan.']);
            }
            $resolvedIp = str_contains($ip, ':') ? '['.$ip.']' : $ip;
            $response = Http::timeout(15)->connectTimeout(5)->accept('image/*')->withOptions([
                'allow_redirects' => false, 'stream' => true, 'read_timeout' => 10,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$resolvedIp}"]],
            ])->get($url);
            if ($response->redirect()) {
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));
                $response->toPsrResponse()->getBody()->close();

                continue;
            }
            $stream = $response->toPsrResponse()->getBody();
            try {
                if (! $response->successful() || (int) $response->header('Content-Length') > self::MAX_BYTES) {
                    throw ValidationException::withMessages(['image_url' => 'Gambar gagal diunduh atau melebihi 5 MB.']);
                }
                $body = '';
                while (! $stream->eof() && strlen($body) <= self::MAX_BYTES) {
                    $chunk = $stream->read(min(65536, self::MAX_BYTES + 1 - strlen($body)));
                    if ($chunk === '' && ! $stream->eof()) {
                        throw ValidationException::withMessages(['image_url' => 'Unduhan gambar terhenti.']);
                    }
                    $body .= $chunk;
                }
            } finally {
                $stream->close();
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $size = @getimagesizefromstring($body);
            if (strlen($body) > self::MAX_BYTES || ! isset($extensions[$mime]) || $size === false || $size[0] * $size[1] > 40000000) {
                throw ValidationException::withMessages(['image_url' => 'Gunakan JPEG, PNG, atau WebP valid hingga 5 MB dan 40 megapiksel.']);
            }

            return ['body' => $body, 'mime_type' => $mime, 'extension' => $extensions[$mime], 'width' => $size[0], 'height' => $size[1], 'bytes' => strlen($body)];
        }

        throw ValidationException::withMessages(['image_url' => 'Terlalu banyak pengalihan URL gambar.']);
    }

    protected function resolveHost(string $host): string
    {
        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        foreach ($records ?: [] as $record) {
            if (isset($record['ip']) || isset($record['ipv6'])) {
                return $record['ip'] ?? $record['ipv6'];
            }
        }

        throw ValidationException::withMessages(['image_url' => 'Host gambar tidak dapat ditemukan.']);
    }
}

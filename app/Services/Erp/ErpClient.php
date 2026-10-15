<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

/**
 * Klien REST API ERP HPY.
 *
 * Mendukung dua mode autentikasi:
 *  - Kunci API (server-to-server), memakai ERP_API_KEY & ERP_API_SECRET.
 *  - Sesi pengguna, memakai cookie sesi yang diperoleh saat login.
 */
class ErpClient
{
    protected Client $http;

    protected ?string $sid = null;

    protected bool $useApiKey = false;

    public function __construct(protected array $config)
    {
        $this->http = new Client([
            'base_uri' => $this->config['url'].'/',
            'timeout' => $this->config['timeout'],
            'connect_timeout' => min(10, $this->config['timeout']),
            'verify' => $this->config['verify_ssl'],
            'http_errors' => false,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent' => 'HPY-Karyawan/1.0',
            ],
        ]);
    }

    /* ---------------------------------------------------------------------
     | Mode autentikasi
     |-------------------------------------------------------------------- */

    /** Pakai sesi pengguna tertentu untuk permintaan berikutnya. */
    public function withSession(?string $sid): static
    {
        $this->sid = $sid;
        $this->useApiKey = false;

        return $this;
    }

    /** Pakai kunci API (hak akses sistem, bukan atas nama pengguna). */
    public function withApiKey(): static
    {
        $this->useApiKey = true;

        return $this;
    }

    public function getSessionId(): ?string
    {
        return $this->sid;
    }

    public function hasApiKey(): bool
    {
        return filled($this->config['api_key']) && filled($this->config['api_secret']);
    }

    /* ---------------------------------------------------------------------
     | Autentikasi
     |-------------------------------------------------------------------- */

    /**
     * Login ke ERP HPY. Mengembalikan data sesi berikut cookie sesinya.
     *
     * @return array{sid: string, full_name: ?string, message: ?string}
     */
    public function login(string $usr, string $pwd): array
    {
        $jar = new CookieJar();

        $response = $this->kirim('POST', $this->config['endpoints']['login'], [
            'json' => ['usr' => $usr, 'pwd' => $pwd],
            'cookies' => $jar,
        ], autentikasi: false);

        $status = $response->getStatusCode();
        $body = $this->uraikan($response);

        if ($status === 401 || $status === 403) {
            throw ErpException::kredensialSalah();
        }

        $this->pastikanSukses($response, $body, 'Login ke ERP HPY gagal.');

        $cookies = collect($jar->toArray());
        $sid = $cookies->firstWhere('Name', 'sid')['Value'] ?? null;
        $userId = $cookies->firstWhere('Name', 'user_id')['Value'] ?? null;

        if (! $sid) {
            throw new ErpException('Server ERP HPY tidak mengirimkan sesi login yang valid.', $status);
        }

        $this->withSession($sid);

        return [
            'sid' => $sid,
            'user_id' => $userId ? rawurldecode($userId) : null, // email akun ERP, walau masuk memakai username
            'full_name' => $body['full_name'] ?? null,
            'message' => $body['message'] ?? null,
        ];
    }

    /** Akhiri sesi pengguna di ERP HPY. */
    public function logout(): bool
    {
        if (! $this->sid) {
            return true;
        }

        try {
            $response = $this->kirim('GET', $this->config['endpoints']['logout']);
            $this->sid = null;

            return $response->getStatusCode() < 400;
        } catch (ErpException $e) {
            // Sesi mungkin sudah tidak berlaku di sisi server; anggap selesai.
            Log::info('Logout ERP HPY diabaikan: '.$e->getMessage());
            $this->sid = null;

            return true;
        }
    }

    /** Nama pengguna yang sedang login pada sesi ini, atau null bila sesi tidak berlaku. */
    public function penggunaAktif(): ?string
    {
        try {
            $hasil = $this->callMethod($this->config['methods']['logged_user']);
        } catch (ErpException $e) {
            return null;
        }

        $nama = $hasil['message'] ?? null;

        return ($nama && $nama !== 'Guest') ? $nama : null;
    }

    /* ---------------------------------------------------------------------
     | Operasi dokumen
     |-------------------------------------------------------------------- */

    /**
     * Ambil daftar dokumen.
     *
     * @param  array  $filters  Contoh: [['status', '=', 'Active']] atau ['status' => 'Active']
     * @param  array  $fields   Contoh: ['name', 'employee_name']
     */
    public function getResource(
        string $doctype,
        array $filters = [],
        array $fields = ['*'],
        int $limit = 20,
        int $start = 0,
        ?string $orderBy = null,
    ): array {
        $query = [
            'limit_page_length' => $limit,
            'limit_start' => $start,
        ];

        if ($fields) {
            $query['fields'] = json_encode(array_values($fields));
        }

        if ($filters) {
            $query['filters'] = json_encode($this->normalkanFilter($filters));
        }

        if ($orderBy) {
            $query['order_by'] = $orderBy;
        }

        $response = $this->kirim('GET', $this->urlDoctype($doctype), ['query' => $query]);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, "Gagal mengambil data {$doctype}.");

        return $body['data'] ?? [];
    }

    /** Jumlah dokumen yang cocok dengan filter (untuk paginasi). */
    public function countResource(string $doctype, array $filters = []): int
    {
        $query = ['fields' => json_encode(['count(name) as jumlah']), 'limit_page_length' => 0];

        if ($filters) {
            $query['filters'] = json_encode($this->normalkanFilter($filters));
        }

        $response = $this->kirim('GET', $this->urlDoctype($doctype), ['query' => $query]);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, "Gagal menghitung data {$doctype}.");

        return (int) ($body['data'][0]['jumlah'] ?? 0);
    }

    /** Ambil satu dokumen lengkap beserta tabel anaknya. */
    public function getDocument(string $doctype, string $name): array
    {
        $response = $this->kirim('GET', $this->urlDoctype($doctype).'/'.rawurlencode($name));
        $body = $this->uraikan($response);

        if ($response->getStatusCode() === 404) {
            throw ErpException::tidakDitemukan($doctype.' '.$name);
        }

        $this->pastikanSukses($response, $body, "Gagal mengambil {$doctype} {$name}.");

        return $body['data'] ?? [];
    }

    /** Buat dokumen baru. */
    public function createDocument(string $doctype, array $data): array
    {
        $response = $this->kirim('POST', $this->urlDoctype($doctype), ['json' => $data]);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, "Gagal menyimpan {$doctype} baru.");

        return $body['data'] ?? [];
    }

    /** Perbarui dokumen yang sudah ada. */
    public function updateDocument(string $doctype, string $name, array $data): array
    {
        $response = $this->kirim('PUT', $this->urlDoctype($doctype).'/'.rawurlencode($name), ['json' => $data]);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, "Gagal memperbarui {$doctype} {$name}.");

        return $body['data'] ?? [];
    }

    /** Hapus dokumen. */
    public function deleteDocument(string $doctype, string $name): bool
    {
        $response = $this->kirim('DELETE', $this->urlDoctype($doctype).'/'.rawurlencode($name));
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, "Gagal menghapus {$doctype} {$name}.");

        return true;
    }

    /** Panggil metode server (GET untuk baca, POST untuk aksi). */
    public function callMethod(string $method, array $params = [], string $verb = 'GET'): array
    {
        $path = $this->config['endpoints']['method'].'/'.$method;

        $options = strtoupper($verb) === 'GET'
            ? ['query' => $this->rataFilterParam($params)]
            : ['json' => $params];

        $response = $this->kirim(strtoupper($verb), $path, $options);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, 'Permintaan ke ERP HPY gagal diproses.');

        return $body;
    }

    /** Unduh berkas mentah (mis. PDF) dari sebuah metode server. */
    public function downloadRaw(string $method, array $params = []): string
    {
        $response = $this->kirim(
            'GET',
            $this->config['endpoints']['method'].'/'.$method,
            ['query' => $this->rataFilterParam($params)],
        );

        if ($response->getStatusCode() >= 400) {
            throw new ErpException('Berkas tidak dapat diunduh dari ERP HPY.', $response->getStatusCode());
        }

        return (string) $response->getBody();
    }

    /**
     * Unggah berkas ke ERP HPY (upload_file). Mengembalikan dokumen File,
     * termasuk `file_url` yang bisa dipakai pada field Attach/Attach Image.
     */
    public function uploadFile(string $path, string $namaBerkas, bool $privat = false, ?string $doctype = null, ?string $docname = null, ?string $folder = null): array
    {
        $multipart = [
            ['name' => 'file', 'contents' => fopen($path, 'r'), 'filename' => $namaBerkas],
            ['name' => 'is_private', 'contents' => $privat ? '1' : '0'],
            ['name' => 'folder', 'contents' => $folder ?? 'Home'],
        ];

        if ($doctype && $docname) {
            $multipart[] = ['name' => 'doctype', 'contents' => $doctype];
            $multipart[] = ['name' => 'docname', 'contents' => $docname];
        }

        $response = $this->kirim('POST', $this->config['endpoints']['method'].'/upload_file', ['multipart' => $multipart]);
        $body = $this->uraikan($response);

        $this->pastikanSukses($response, $body, 'Berkas gagal diunggah ke ERP HPY.');

        return $body['message'] ?? [];
    }

    /* ---------------------------------------------------------------------
     | Internal
     |-------------------------------------------------------------------- */

    protected function urlDoctype(string $doctype): string
    {
        return $this->config['endpoints']['resource'].'/'.rawurlencode($doctype);
    }

    /**
     * Ubah filter bergaya asosiatif menjadi bentuk daftar yang dipahami server.
     * ['status' => 'Active'] menjadi [['status', '=', 'Active']].
     */
    protected function normalkanFilter(array $filters): array
    {
        $hasil = [];

        foreach ($filters as $key => $value) {
            if (is_int($key) && is_array($value)) {
                $hasil[] = $value;

                continue;
            }

            $hasil[] = is_array($value) ? [$key, $value[0], $value[1]] : [$key, '=', $value];
        }

        return $hasil;
    }

    /** Nilai array pada query string harus dikirim sebagai JSON. */
    protected function rataFilterParam(array $params): array
    {
        return array_map(
            fn ($v) => is_array($v) ? json_encode($v) : $v,
            $params
        );
    }

    protected function kirim(string $verb, string $path, array $options = [], bool $autentikasi = true): ResponseInterface
    {
        if ($autentikasi) {
            $options['headers'] = array_merge($options['headers'] ?? [], $this->headerAutentikasi());
        }

        try {
            return $this->http->request($verb, $path, $options);
        } catch (ConnectException $e) {
            Log::error('Koneksi ERP HPY gagal: '.$e->getMessage());

            throw ErpException::koneksi($e);
        } catch (RequestException $e) {
            Log::error('Permintaan ERP HPY gagal: '.$e->getMessage());

            throw ErpException::koneksi($e);
        }
    }

    protected function headerAutentikasi(): array
    {
        if ($this->useApiKey || (! $this->sid && $this->hasApiKey())) {
            return ['Authorization' => 'token '.$this->config['api_key'].':'.$this->config['api_secret']];
        }

        return $this->sid ? ['Cookie' => 'sid='.$this->sid] : [];
    }

    protected function uraikan(ResponseInterface $response): array
    {
        $isi = (string) $response->getBody();

        if ($isi === '') {
            return [];
        }

        $data = json_decode($isi, true);

        return is_array($data) ? $data : ['raw' => $isi];
    }

    protected function pastikanSukses(ResponseInterface $response, array $body, string $pesanUmum): void
    {
        $status = $response->getStatusCode();

        if ($status < 400) {
            return;
        }

        if ($status === 401) {
            throw ErpException::tidakBerwenang();
        }

        if ($status === 403) {
            throw ErpException::tidakBerwenang();
        }

        $pesan = $this->pesanKesalahan($body) ?? $pesanUmum;

        Log::warning('ERP HPY membalas galat', ['status' => $status, 'pesan' => $pesan]);

        throw new ErpException($pesan, $status, $body);
    }

    /** Ambil pesan galat yang bisa dibaca pengguna dari balasan server. */
    protected function pesanKesalahan(array $body): ?string
    {
        if (! empty($body['_server_messages'])) {
            $pesan = json_decode($body['_server_messages'], true);
            $pertama = is_array($pesan) ? ($pesan[0] ?? null) : null;

            if (is_string($pertama)) {
                $terurai = json_decode($pertama, true);
                $teks = is_array($terurai) ? ($terurai['message'] ?? null) : $pertama;

                if ($teks) {
                    return trim(strip_tags($teks));
                }
            }
        }

        foreach (['message', 'exception', 'exc_type'] as $kunci) {
            if (! empty($body[$kunci]) && is_string($body[$kunci])) {
                return trim(strip_tags($body[$kunci]));
            }
        }

        return null;
    }
}

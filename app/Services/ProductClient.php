<?php

namespace App\Services;

use App\Exceptions\ProductUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Client de l'API d'administration d'un produit. */
class ProductClient
{
    public function __construct(public readonly string $key, private readonly array $config) {}

    public static function for(string $key): self
    {
        $config = config("products.$key");
        abort_unless($config, 404);

        return new self($key, $config);
    }

    /** @return Collection<string, self> */
    public static function all(): Collection
    {
        return collect(config('products'))->map(fn ($c, $k) => new self($k, $c));
    }

    public function name(): string
    {
        return $this->config['name'];
    }

    public function desc(): string
    {
        return $this->config['desc'] ?? '';
    }

    public function url(): string
    {
        return rtrim($this->config['url'], '/');
    }

    /** Description du produit (formules, champs…), gardée 5 minutes. */
    public function meta(bool $fresh = false): array
    {
        $key = "product.{$this->key}.meta";
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 300, fn () => $this->get('meta'));
    }

    public function forgetMeta(): void
    {
        Cache::forget("product.{$this->key}.meta");
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, $query);
    }

    public function post(string $path, array $data = []): array
    {
        return $this->send('post', $path, $data);
    }

    public function put(string $path, array $data = []): array
    {
        return $this->send('put', $path, $data);
    }

    public function delete(string $path, array $data = []): array
    {
        return $this->send('delete', $path, $data);
    }

    private function send(string $method, string $path, array $data): array
    {
        if (blank($this->config['token'] ?? null)) {
            throw new ProductUnavailable($this->name(), 'jeton d\'API non configuré (PRODUCT_'.strtoupper($this->config['env'] ?? $this->key).'_TOKEN).');
        }

        try {
            // créer un compte peut être long (ex. gammes Dolibarr : copie d'une base complète)
            $timeout = ($method === 'post' && $path === 'accounts') || $method === 'delete' ? 180 : 15;
            $response = Http::withToken($this->config['token'])->acceptJson()->timeout($timeout)
                ->{$method}($this->url().'/'.trim($this->config['api'] ?? 'api/admin', '/').'/'.ltrim($path, '/'), $data);
        } catch (ConnectionException) {
            throw new ProductUnavailable($this->name(), 'le service ne répond pas ('.$this->url().'). Est-il démarré ?');
        }

        if ($response->status() === 422) {
            $errors = $response->json('errors');
            throw ValidationException::withMessages($errors ?: ['error' => [$response->json('message') ?? 'Données refusées.']]);
        }
        if ($response->status() === 401) {
            throw new ProductUnavailable($this->name(), 'jeton d\'API refusé : vérifiez PRODUCT_'.strtoupper($this->key).'_TOKEN.');
        }
        if ($response->status() === 404) {
            throw new ProductUnavailable($this->name(), 'compte introuvable (déjà supprimé ?).', 404);
        }
        if ($response->failed()) {
            throw new ProductUnavailable($this->name(), 'erreur '.$response->status().($response->json('message') ? ' : '.$response->json('message') : '.'), $response->status(), (array) $response->json());
        }

        return $response->json() ?? [];
    }
}

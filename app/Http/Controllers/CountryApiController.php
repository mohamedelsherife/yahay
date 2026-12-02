<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CountryApiController extends Controller
{
    private const BASE_URL = 'https://api.restcountries.com/countries/v5';

    private const FIELDS = 'names.common,names.official,codes.alpha_2,capitals,region,population,flag.url_png';

    // Free plan allows at most 100 records per request
    private const PAGE_SIZE = 100;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        // Search by name (common, official, native...) or list all countries
        $url = $search === '' ? self::BASE_URL : self::BASE_URL . '/name';

        $countries = [];
        $demo = null;
        $offset = 0;

        try {
            do {
                $query = [
                    'response_fields' => self::FIELDS,
                    'limit' => self::PAGE_SIZE,
                    'offset' => $offset,
                ];
                if ($search !== '') {
                    $query['q'] = $search;
                }

                $response = Http::timeout(10)
                    ->withToken(config('services.restcountries.key'))
                    ->get($url, $query);

                if ($response->status() === 404) {
                    break; // no country matched the search
                }

                if (! $response->successful()) {
                    return $this->errorView($search, $response->json('errors.0.message'));
                }

                $data = $response->json('data');
                $countries = array_merge($countries, $data['objects'] ?? []);
                $demo = $data['_demo']['message'] ?? $demo;
                $offset += self::PAGE_SIZE;
            } while (! empty($data['meta']['more']));
        } catch (ConnectionException $e) {
            return $this->errorView($search);
        }

        return view('countries', compact('countries', 'search', 'demo'));
    }

    private function errorView(string $search, ?string $message = null)
    {
        return view('countries', [
            'countries' => [],
            'search' => $search,
            'demo' => null,
            'error' => $message ?? 'Could not retrieve data from the API',
        ]);
    }
}
